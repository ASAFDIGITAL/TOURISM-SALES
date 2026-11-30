<?php

namespace App\Filament\Agent\Pages;

use App\Filament\Resources\AgencyReviewResource;
use App\Models\AgencyReview;
use App\Models\User;
use App\Services\AdminAlertMailService;
use App\Services\WebPushService;
use Filament\Notifications\Actions\Action as NotificationAction;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;

class RateUs extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-star';

    protected static ?int $navigationSort = 92;

    protected static string $view = 'filament.agent.pages.rate-us';

    public int $rating = 5;

    public string $authorName = '';

    public string $agencyName = '';

    public string $city = '';

    public string $reviewText = '';

    public ?int $existingReviewId = null;

    public bool $isApproved = false;

    public static function getNavigationLabel(): string
    {
        return __('ui.rate_us_nav');
    }

    public function getTitle(): string
    {
        return __('ui.rate_us_title');
    }

    public function getSubheading(): ?string
    {
        return __('ui.rate_us_subtitle');
    }

    public function mount(): void
    {
        $user = Auth::user();
        $tenant = $user?->getActiveTenant();

        $existing = $tenant
            ? AgencyReview::query()->where('tenant_id', $tenant->id)->latest()->first()
            : null;

        if ($existing) {
            $this->existingReviewId = $existing->id;
            $this->rating = (int) $existing->rating;
            $this->authorName = (string) $existing->author_name;
            $this->agencyName = (string) ($existing->agency_name ?? '');
            $this->city = (string) ($existing->city ?? '');
            $this->reviewText = (string) $existing->review_text;
            $this->isApproved = (bool) $existing->is_approved;
        } else {
            $firstName = trim(explode(' ', (string) ($user?->name ?? ''))[0] ?? '');
            $this->authorName = $firstName;
            $this->agencyName = (string) ($tenant?->name ?? '');
        }
    }

    public function setRating(int $stars): void
    {
        $this->rating = max(1, min(5, $stars));
    }

    public function submitReview(): void
    {
        $user = Auth::user();
        $tenant = $user?->getActiveTenant();

        if (! $user || ! $tenant) {
            return;
        }

        $this->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'authorName' => ['required', 'string', 'min:2', 'max:120'],
            'agencyName' => ['nullable', 'string', 'max:160'],
            'city' => ['nullable', 'string', 'max:100'],
            'reviewText' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        $locale = in_array(app()->getLocale(), ['he', 'ar', 'en'], true) ? app()->getLocale() : 'he';

        $review = AgencyReview::query()->updateOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'user_id' => $user->id,
                'author_name' => trim($this->authorName),
                'agency_name' => trim($this->agencyName) ?: null,
                'city' => trim($this->city) ?: null,
                'rating' => $this->rating,
                'review_text' => trim($this->reviewText),
                'language' => $locale,
                'is_approved' => false,
            ],
        );

        $this->existingReviewId = $review->id;
        $this->isApproved = false;

        // Notify Admin so they can review & approve it onto the landing page
        $reviewUrl = AgencyReviewResource::getUrl('index', panel: 'admin');
        $admins = User::where('role', 'super_admin')->get();
        $webPush = app(WebPushService::class);

        foreach ($admins as $admin) {
            $origLocale = App::getLocale();
            $adminLocale = $admin->language ?: 'he';
            App::setLocale($adminLocale);

            $starsStr = str_repeat('★', $review->rating);
            $title = __('ui.admin_new_review_title', ['agency' => $tenant->name, 'stars' => $starsStr]);
            $body = "{$review->author_name}: {$review->review_text}";

            Notification::make()
                ->title($title)
                ->body($body)
                ->icon('heroicon-o-star')
                ->success()
                ->actions([
                    NotificationAction::make('review_approve')
                        ->label(__('ui.admin_open_reviews'))
                        ->url($reviewUrl)
                        ->button(),
                ])
                ->sendToDatabase($admin);

            try {
                $webPush->sendToUser(
                    user: $admin,
                    title: $title,
                    body: $body,
                    url: $reviewUrl,
                    tag: "agency-review-{$review->id}",
                    locale: $adminLocale,
                );
            } catch (\Throwable) {
            }

            try {
                app(AdminAlertMailService::class)->sendToAdmin(
                    admin: $admin,
                    subject: $title,
                    body: $body,
                    badge: __('ui.agency_reviews_nav'),
                    details: [
                        __('ui.agency_name') => $tenant->name,
                        __('ui.name') => $review->author_name,
                        __('ui.rate_us_rating_label') => "{$review->rating} / 5",
                    ],
                    actionLabel: __('ui.admin_open_reviews'),
                    actionUrl: $reviewUrl,
                    tone: 'success',
                );
            } catch (\Throwable) {
            }

            App::setLocale($origLocale);
        }

        Notification::make()
            ->success()
            ->title(__('ui.rate_us_submitted_title'))
            ->body(__('ui.rate_us_submitted_body'))
            ->send();
    }
}
