<?php

namespace Tests\Feature;

use App\Filament\Agent\Pages\SalesReports;
use App\Filament\Agent\Resources\TripResource\Pages\EditTrip;
use App\Filament\Agent\Resources\TripResource\Pages\ListTrips;
use App\Filament\Agent\Widgets\MonthlyTripsWidget;
use App\Filament\Agent\Widgets\UnpaidTripsWidget;
use App\Mail\TripMessageMail;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\Reminder;
use App\Models\Tenant;
use App\Models\Trip;
use App\Models\User;
use App\Services\ReceiptService;
use App\Services\TripDocumentationService;
use App\Services\TripMessageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class TripMessagingAndItineraryTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleTrip(string $lang = 'he'): Trip
    {
        $tenant = Tenant::create([
            'name' => $lang === 'ar' ? 'وكالة السفر' : 'אסף טורס',
            'email' => 'agency@example.com',
            'phone' => '050-1234567',
            'status' => 'active',
            'currency' => 'ILS',
            'language' => $lang,
            'receipt_prefix' => 'REC',
            'receipt_next_number' => 1001,
        ]);

        $customer = Customer::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'name' => $lang === 'ar' ? 'أحمد علي' : 'דוד כהן',
            'phone' => '052-9876543',
            'email' => 'customer@example.com',
        ]);

        $trip = Trip::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'title' => $lang === 'ar' ? 'رحلة سانتوريني' : 'חופשה בסנטוריני',
            'destination' => 'Santorini',
            'start_date' => '2026-07-10',
            'end_date' => '2026-07-15',
            'total_amount' => 10000,
            'status' => 'confirmed',
            'hotels' => [
                ['name' => 'Katikies Hotel', 'from' => '2026-07-10', 'until' => '2026-07-15', 'rooms' => 2],
            ],
            'flights' => [
                ['type' => 'outbound', 'airline' => 'El Al', 'flight_number' => 'LY541', 'departure_time' => '2026-07-10 08:30:00'],
            ],
            'passengers' => [
                ['name' => 'David Cohen'],
                ['name' => 'Sarah Cohen'],
            ],
            'trip_summary' => '<p>Breakfast included.</p>',
        ]);

        Payment::withoutGlobalScopes()->create([
            'tenant_id' => $tenant->id,
            'trip_id' => $trip->id,
            'amount' => 3500,
            'method' => 'credit',
            'paid_at' => '2026-06-01',
        ]);

        return $trip->fresh(['tenant', 'customer', 'payments']);
    }

    public function test_itinerary_pdf_renders_cleanly_in_hebrew_arabic_and_english(): void
    {
        $service = app(TripDocumentationService::class);

        foreach (['he', 'ar', 'en'] as $lang) {
            $trip = $this->createSampleTrip($lang);
            $pdf = $service->getItineraryPdfContent($trip);

            $this->assertNotEmpty($pdf);
            $this->assertStringStartsWith('%PDF-', $pdf);
        }

        // Arabic contextual glyph shaping connects letters (Presentation Forms-B) and forms Lam-Alef ligatures
        $shapedArabic = \App\Helpers\PdfHelper::fixRtl('السلام عليكم');
        $this->assertMatchesRegularExpression('/[\x{FE70}-\x{FEFF}]/u', $shapedArabic);
        $this->assertStringContainsString("\u{FEFC}", $shapedArabic); // final Lam-Alef ligature in السلام

        // Hebrew embedded inside an English (LTR) PDF is visually reversed so "פריז, France" never prints backwards
        $fixedMixedLtr = \App\Helpers\PdfHelper::fixForPdf('פריז, France', false);
        $this->assertSame('זירפ, France', $fixedMixedLtr);

        // Downloading PDF in an explicit override language works regardless of tenant default language
        $heTrip = $this->createSampleTrip('he');
        $heTrip->update([
            'destination' => 'פריז, France',
            'hotels' => [
                [
                    'type' => 'apartment',
                    'name' => 'Champs-Élysées Suite',
                    'address' => '18 Rue Marbeuf, Paris',
                    'from' => '2026-07-10',
                    'until' => '2026-07-15',
                    'rooms' => 2,
                ],
            ],
            'passengers' => [
                ['name' => 'דוד כהן', 'passport_number' => 'IL99887766'],
            ],
        ]);
        $heTrip->refresh();

        foreach (['he', 'ar', 'en'] as $overrideLang) {
            $overridePdf = $service->getItineraryPdfContent($heTrip, $overrideLang);
            $this->assertStringStartsWith('%PDF-', $overridePdf);

            $this->get(route('trip.portal.itinerary', ['token' => $heTrip->getOrCreatePublicToken(), 'lang' => $overrideLang]))
                ->assertOk()
                ->assertHeader('Content-Type', 'application/pdf');
        }

        $this->get($heTrip->getPortalUrl())
            ->assertOk()
            ->assertSee('Champs-Élysées Suite')
            ->assertSee('18 Rue Marbeuf, Paris')
            ->assertSee('IL99887766');
    }

    public function test_builds_hebrew_and_arabic_trip_summary_and_payment_reminder_messages(): void
    {
        $trip = $this->createSampleTrip('he');
        $service = app(TripMessageService::class);

        // Hebrew trip summary
        $heSummary = $service->buildMessage($trip, TripMessageService::TEMPLATE_TRIP_SUMMARY, 'he');
        $this->assertStringContainsString('סיכום נסיעה', $heSummary['subject']);
        $this->assertStringContainsString('דוד כהן', $heSummary['body']);
        $this->assertStringContainsString('Katikies Hotel', $heSummary['body']);
        $this->assertStringContainsString('LY541', $heSummary['body']);

        // Arabic trip summary
        $arSummary = $service->buildMessage($trip, TripMessageService::TEMPLATE_TRIP_SUMMARY, 'ar');
        $this->assertStringContainsString('ملخص الرحلة', $arSummary['subject']);
        $this->assertStringContainsString('الفنادق', $arSummary['body']);
        $this->assertStringContainsString('الرحلات الجوية', $arSummary['body']);

        // Hebrew payment reminder (balance = 10,000 - 3,500 = 6,500)
        $hePayment = $service->buildMessage($trip, TripMessageService::TEMPLATE_PAYMENT_REMINDER, 'he');
        $this->assertStringContainsString('תזכורת לתשלום', $hePayment['subject']);
        $this->assertStringContainsString('6,500.00', $hePayment['body']);

        // Arabic payment reminder
        $arPayment = $service->buildMessage($trip, TripMessageService::TEMPLATE_PAYMENT_REMINDER, 'ar');
        $this->assertStringContainsString('تذكير بالدفع', $arPayment['subject']);
        $this->assertStringContainsString('6,500.00', $arPayment['body']);
    }

    public function test_normalizes_israeli_phone_number_for_whatsapp(): void
    {
        $service = app(TripMessageService::class);

        $url = $service->buildWhatsAppUrl('052-987-6543', 'שלום');
        $this->assertStringStartsWith('https://api.whatsapp.com/send?phone=972529876543&text=', $url);
    }

    public function test_sends_email_with_optional_pdf_attachment_and_logs_reminder(): void
    {
        Mail::fake();

        $trip = $this->createSampleTrip('he');
        $service = app(TripMessageService::class);
        $built = $service->buildMessage($trip, TripMessageService::TEMPLATE_TRIP_SUMMARY, 'he');

        $service->sendEmail(
            trip: $trip,
            recipientEmail: 'customer@example.com',
            subject: $built['subject'],
            body: $built['body'],
            locale: 'he',
            attachItinerary: true,
        );

        Mail::assertSent(TripMessageMail::class, function (TripMessageMail $mail) use ($trip) {
            return $mail->hasTo('customer@example.com')
                && $mail->hasFrom(config('mail.from.address'), $trip->tenant->name)
                && $mail->hasReplyTo('agency@example.com', $trip->tenant->name)
                && count($mail->attachments()) === 1;
        });

        $this->assertDatabaseHas('reminders', [
            'tenant_id' => $trip->tenant_id,
            'trip_id' => $trip->id,
            'channel' => 'email',
            'status' => 'sent',
        ]);
    }

    public function test_sales_report_downloads_pdf_and_csv_and_receipt_renders(): void
    {
        $trip = $this->createSampleTrip('he');
        $agent = User::factory()->create([
            'role' => 'agent',
            'tenant_id' => $trip->tenant_id,
            'language' => 'he',
        ]);

        // Receipt PDF renders cleanly
        $receipt = Receipt::withoutGlobalScopes()->create([
            'tenant_id' => $trip->tenant_id,
            'trip_id' => $trip->id,
            'receipt_number' => 'REC-1001',
        ]);
        $trip->payments->first()->update(['receipt_id' => $receipt->id]);
        $receiptPdf = app(ReceiptService::class)->getPdfContent($receipt->fresh(['payments', 'trip.customer', 'tenant']));
        $this->assertStringStartsWith('%PDF-', $receiptPdf);

        // Sales report PDF & CSV download actions work
        Livewire::actingAs($agent)
            ->test(SalesReports::class)
            ->call('downloadPdf')
            ->assertFileDownloaded();

        Livewire::actingAs($agent)
            ->test(SalesReports::class)
            ->call('downloadCsv')
            ->assertFileDownloaded();
    }

    public function test_send_trip_message_action_switches_channel_to_email_with_valid_utf8_snapshot(): void
    {
        Mail::fake();

        $trip = $this->createSampleTrip('he');
        $trip->update([
            'flights' => [
                [
                    'type' => 'outbound',
                    'from_airport' => 'TLV — Tel Aviv',
                    'to_airport' => 'VIE — Vienna',
                    'airline' => 'Austrian Airlines',
                    'flight_number' => 'OS858',
                    'departure_time' => '2026-07-10 08:30:00',
                    'arrival_time' => '2026-07-10 11:30:00',
                ],
                [
                    'type' => 'return',
                    'from_airport' => 'FCO — Rome',
                    'to_airport' => 'TLV — Tel Aviv',
                    'airline' => 'El Al',
                    'flight_number' => 'LY386',
                    'departure_time' => '2026-07-15 16:00:00',
                    'arrival_time' => '2026-07-15 20:15:00',
                ],
            ],
        ]);
        $trip->refresh();

        $service = app(TripMessageService::class);
        foreach (['he', 'ar', 'en'] as $loc) {
            foreach ([
                TripMessageService::TEMPLATE_TRIP_SUMMARY,
                TripMessageService::TEMPLATE_PRE_TRIP_REMINDER,
                TripMessageService::TEMPLATE_PAYMENT_REMINDER,
                TripMessageService::TEMPLATE_CUSTOM,
            ] as $tpl) {
                $built = $service->buildMessage($trip, $tpl, $loc);
                $this->assertNotFalse(json_encode($built), "Invalid UTF-8 in {$tpl} ({$loc})");
            }
        }

        $heSummary = $service->buildMessage($trip, TripMessageService::TEMPLATE_TRIP_SUMMARY, 'he');
        $this->assertStringContainsString('אוסטריה', $heSummary['body']);
        $this->assertStringContainsString('איטליה', $heSummary['body']);

        $agent = User::factory()->create([
            'role' => 'agent',
            'tenant_id' => $trip->tenant_id,
            'language' => 'he',
        ]);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('agent'));

        // 1. Table action on ListTrips: switch channel from whatsapp -> email and send
        Livewire::actingAs($agent)
            ->test(ListTrips::class)
            ->mountTableAction('send_message', $trip)
            ->assertTableActionDataSet(['channel' => 'whatsapp'])
            ->setTableActionData([
                'channel' => 'email',
                'template' => TripMessageService::TEMPLATE_PRE_TRIP_REMINDER,
                'message_language' => 'he',
            ])
            ->assertTableActionDataSet(['channel' => 'email'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        Mail::assertSent(TripMessageMail::class, 1);

        // 2. Header action on EditTrip: switch channel -> email and send
        Livewire::actingAs($agent)
            ->test(EditTrip::class, ['record' => $trip->getRouteKey()])
            ->mountAction('send_message')
            ->setActionData([
                'channel' => 'email',
                'message_language' => 'ar',
            ])
            ->assertActionDataSet(['channel' => 'email'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        Mail::assertSent(TripMessageMail::class, 2);

        // 3. Table action on MonthlyTripsWidget & UnpaidTripsWidget
        Livewire::actingAs($agent)
            ->test(MonthlyTripsWidget::class)
            ->mountTableAction('send_message', $trip)
            ->setTableActionData(['channel' => 'email'])
            ->assertTableActionDataSet(['channel' => 'email'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        Livewire::actingAs($agent)
            ->test(UnpaidTripsWidget::class)
            ->mountTableAction('send_payment_reminder', $trip)
            ->setTableActionData(['channel' => 'email'])
            ->assertTableActionDataSet(['channel' => 'email'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        Mail::assertSent(TripMessageMail::class, 4);
    }

    public function test_send_trip_message_action_supports_sms_when_enabled_and_shows_request_when_disabled(): void
    {
        config()->set('services.inforu.basic_auth', 'dGVzdDp0ZXN0');
        config()->set('services.inforu.endpoint', 'https://capi.inforu.co.il/api/v2/SMS/SendSms');

        Http::fake([
            'https://capi.inforu.co.il/*' => Http::response(['StatusId' => 1, 'StatusDescription' => 'Success'], 200),
        ]);

        $trip = $this->createSampleTrip('he');
        $trip->tenant->update([
            'reminders_enabled' => true,
            'allowed_channels' => ['push', 'email', 'whatsapp', 'sms'],
        ]);

        $agent = User::factory()->create([
            'role' => 'agent',
            'tenant_id' => $trip->tenant_id,
            'language' => 'he',
        ]);
        \Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getPanel('agent'));

        // 1. With SMS enabled -> can select 'sms' and send directly via InforU
        Livewire::actingAs($agent)
            ->test(ListTrips::class)
            ->mountTableAction('send_message', $trip)
            ->setTableActionData([
                'channel' => 'sms',
                'recipient_phone' => '052-9876543',
            ])
            ->assertTableActionDataSet(['channel' => 'sms'])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        Http::assertSent(function ($request) {
            $data = $request->data()['Data'] ?? [];

            return str_contains($request->url(), 'SendSms')
                && ($data['Recipients'][0]['Phone'] ?? null) === '0529876543'
                && ! str_contains((string) ($data['Message'] ?? ''), '*');
        });

        $this->assertDatabaseHas('reminders', [
            'tenant_id' => $trip->tenant_id,
            'trip_id' => $trip->id,
            'channel' => 'sms',
            'status' => 'sent',
        ]);

        // 2. With SMS disabled -> inline request button appears in modal
        $trip->tenant->update([
            'allowed_channels' => ['push', 'email', 'whatsapp'],
        ]);

        Livewire::actingAs($agent)
            ->test(ListTrips::class)
            ->mountTableAction('send_message', $trip)
            ->assertSee(__('ui.request_sms_access'));
    }

    public function test_trip_message_email_embeds_agency_logo_in_header(): void
    {
        $trip = $this->createSampleTrip('he');
        $logoRelPath = 'logos/test-agency-logo-' . uniqid() . '.png';
        $logoAbsPath = storage_path('app/public/' . $logoRelPath);
        @mkdir(dirname($logoAbsPath), 0775, true);
        // 1x1 transparent PNG
        file_put_contents($logoAbsPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII='));

        try {
            $trip->tenant->update(['logo_path' => $logoRelPath]);
            $trip->refresh();

            $mailable = new TripMessageMail(
                trip: $trip,
                subjectLine: 'סיכום נסיעה',
                bodyText: 'שלום דוד',
                localeCode: 'he',
            );

            $html = $mailable->render();
            $this->assertStringContainsString('<img', $html);

            // Actual mail build via array transport embeds the logo as an inline CID image
            config()->set('mail.default', 'array');
            Mail::mailer('array')->to('customer@example.com')->send($mailable);
            $sentMessages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();
            $this->assertNotEmpty($sentMessages);
            $rawEmail = $sentMessages->last()->toString();
            $this->assertStringContainsString('cid:', $rawEmail);
        } finally {
            @unlink($logoAbsPath);
        }
    }
}
