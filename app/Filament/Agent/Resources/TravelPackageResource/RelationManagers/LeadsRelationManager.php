<?php

namespace App\Filament\Agent\Resources\TravelPackageResource\RelationManagers;

use App\Filament\Agent\Resources\TripResource;
use App\Models\Customer;
use App\Models\PackageLead;
use App\Services\TripMessageService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LeadsRelationManager extends RelationManager
{
    protected static string $relationship = 'leads';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('ui.package_leads_heading');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label(__('ui.name'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('phone')
                    ->label(__('ui.phone'))
                    ->tel()
                    ->required()
                    ->maxLength(64),
                Forms\Components\TextInput::make('email')
                    ->label(__('ui.email'))
                    ->email()
                    ->maxLength(255),
                Forms\Components\TextInput::make('passengers_count')
                    ->label(__('ui.package_passengers_count'))
                    ->numeric()
                    ->minValue(1)
                    ->default(2),
                Forms\Components\Select::make('status')
                    ->label(__('ui.status'))
                    ->options([
                        PackageLead::STATUS_NEW => __('ui.lead_status_new'),
                        PackageLead::STATUS_CONTACTED => __('ui.lead_status_contacted'),
                        PackageLead::STATUS_CONVERTED => __('ui.lead_status_converted'),
                        PackageLead::STATUS_CLOSED => __('ui.lead_status_closed'),
                    ])
                    ->default(PackageLead::STATUS_NEW)
                    ->required(),
                Forms\Components\Textarea::make('notes')
                    ->label(__('ui.notes'))
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('ui.name'))
                    ->weight('bold')
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label(__('ui.phone'))
                    ->copyable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label(__('ui.email'))
                    ->placeholder('–')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('passengers_count')
                    ->label(__('ui.package_passengers_count'))
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('notes')
                    ->label(__('ui.notes'))
                    ->limit(40)
                    ->placeholder('–'),
                Tables\Columns\SelectColumn::make('status')
                    ->label(__('ui.status'))
                    ->options([
                        PackageLead::STATUS_NEW => __('ui.lead_status_new'),
                        PackageLead::STATUS_CONTACTED => __('ui.lead_status_contacted'),
                        PackageLead::STATUS_CONVERTED => __('ui.lead_status_converted'),
                        PackageLead::STATUS_CLOSED => __('ui.lead_status_closed'),
                    ]),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('ui.created_at'))
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('whatsapp_lead')
                    ->label('WhatsApp')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('success')
                    ->url(function (PackageLead $record): ?string {
                        $phone = app(TripMessageService::class)->normalizePhoneForWhatsApp($record->phone);
                        if (! $phone) {
                            return null;
                        }
                        $packageTitle = $this->ownerRecord->title;
                        $text = __('ui.package_lead_whatsapp_reply', [
                            'name' => $record->name,
                            'package' => $packageTitle,
                        ]);

                        return "https://api.whatsapp.com/send?phone={$phone}&text=" . rawurlencode($text);
                    }, shouldOpenInNewTab: true),

                Tables\Actions\Action::make('convert_to_trip')
                    ->label(__('ui.package_convert_lead_to_trip'))
                    ->icon('heroicon-o-paper-airplane')
                    ->color('primary')
                    ->action(function (PackageLead $record) {
                        $tenantId = auth()->user()->getActiveTenantId();

                        $customer = $record->customer;
                        if (! $customer) {
                            $customer = Customer::query()
                                ->where('tenant_id', $tenantId)
                                ->where(function ($q) use ($record) {
                                    $q->where('phone', $record->phone);
                                    if (filled($record->email)) {
                                        $q->orWhere('email', $record->email);
                                    }
                                })
                                ->first();
                        }

                        if (! $customer) {
                            $customer = Customer::create([
                                'tenant_id' => $tenantId,
                                'name' => $record->name,
                                'phone' => $record->phone,
                                'email' => $record->email,
                                'notes' => $record->notes,
                            ]);
                        }

                        $record->forceFill([
                            'customer_id' => $customer->id,
                            'status' => PackageLead::STATUS_CONVERTED,
                        ])->save();

                        return redirect()->to(TripResource::getUrl('create', [
                            'package_id' => $this->ownerRecord->id,
                            'customer_id' => $customer->id,
                            'lead_id' => $record->id,
                        ]));
                    }),

                Tables\Actions\DeleteAction::make(),
            ])
            ->defaultSort('id', 'desc');
    }
}
