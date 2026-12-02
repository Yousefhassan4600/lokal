<?php

namespace App\Filament\Pages;

use App\Filament\Base\Pages\BasePage;
use App\Models\Setting;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;

class Settings extends BasePage
{
    protected static ?string $slug = 'settings';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.settings';

    public ?array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return __('Settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('General Settings');
    }

    public function getTitle(): string
    {
        return __('General Settings');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('View:Settings') ?? false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
        $record = Setting::query()->where('scope', 'global')->first();
        $this->form->fill(['name' => config('app.name'), ...Setting::pricingDefaults(), ...($record?->data ?? [])]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('Store information'))->schema([
                FileUpload::make('logo')->label(__('Logo'))->image()->disk('public')->visibility('public')->directory('settings'),
                FileUpload::make('transparent_logo')->label(__('Transparent Logo'))->image()->disk('public')->visibility('public')->directory('settings'),
                TextInput::make('name')->label(__('Store name'))->required()->maxLength(255),
                TextInput::make('phone')->label(__('Contact phone'))->tel()->maxLength(30),
                TextInput::make('email')->label(__('Contact email'))->email()->maxLength(255),
                TextInput::make('tax_rate')->label(__('Tax Rate'))->numeric()->minValue(0)->maxValue(100)->required()->default(14)->suffix('%')->helperText(__('Prices include tax; tax is not added to the total.')),
                TextInput::make('delivery_cost')->label(__('Delivery Cost'))->numeric()->minValue(0)->required()->default(50)->suffix(store_currency_label()),
                FileUpload::make('showroom_model')->label(__('Showroom GLB'))->disk('public')->visibility('public')->directory('showroom')->acceptedFileTypes(['model/gltf-binary', 'application/octet-stream'])->maxSize(51200),
            ])->columns(2)->columnSpanFull(),
        ])->statePath('data');
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->can('Update:Settings'), 403);
        $data = $this->form->getState();
        $record = DB::transaction(function () use ($data): Setting {
            $record = Setting::current();
            $record = Setting::query()->whereKey($record->getKey())->lockForUpdate()->firstOrFail();
            $record->update(['data' => [...($record->data ?? []), ...$data]]);

            return $record;
        });
        $this->form->fill($record->data);
        Notification::make()->title(__('Settings Saved'))->success()->send();
    }
}
