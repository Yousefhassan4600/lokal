<?php

namespace App\Providers;

use App\Http\Middleware\SetAdminLocale;
use App\Models\User;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Tables\Columns\Column;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Translatable\Facades\Translatable;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->loadJsonTranslationsFrom(lang_path('admin'));
    }

    public function boot(): void
    {
        Gate::before(fn (User $user): ?bool => $user->is_active && $user->hasRole('admin') ? true : null);

        Translatable::fallback(fallbackLocale: config('app.fallback_locale'), fallbackAny: true);
        Field::configureUsing(fn (Field $field) => $field->translateLabel());
        Column::configureUsing(fn (Column $column) => $column->label(fn (): string => __(str($column->getName())->beforeLast('.')->afterLast('.')->kebab()->replace(['-', '_'], ' ')->ucfirst()->toString())));
        Action::configureUsing(fn (Action $action) => $action->translateLabel());
        Livewire::addPersistentMiddleware([SetAdminLocale::class]);
        LanguageSwitch::configureUsing(function (LanguageSwitch $switch): void {
            $switch->locales(['ar', 'en'])->flags([
                'ar' => asset('flags/saudi-arabia.svg'),
                'en' => asset('flags/usa.svg'),
            ]);
        });
    }
}
