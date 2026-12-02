<?php

namespace Tests\Feature;

use App\Filament\Base\BaseResource;
use App\Filament\Base\BaseTable;
use App\Filament\Base\Pages\BaseCreateRecord;
use App\Filament\Base\Pages\BaseEditRecord;
use App\Filament\Base\Pages\BaseListRecords;
use App\Filament\Base\RelationManagers\BaseRelationManager;
use App\Models\User;
use BezhanSalleh\LanguageSwitch\Http\Livewire\LanguageSwitchComponent;
use BezhanSalleh\LanguageSwitch\LanguageSwitch;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_is_default_even_for_english_browser_and_renders_rtl(): void
    {
        $this->assertSame('ar', config('app.locale'));
        $this->withHeader('Accept-Language', 'en-US,en;q=0.9')->get('/admin/login')->assertOk()->assertSee('lang="ar"', false)->assertSee('dir="rtl"', false);
        $this->actingAs(User::factory()->create());
        $this->get('/admin/products')->assertOk()->assertSee('المنتجات')->assertSee('الكتالوج');
        $this->assertSame(['ar', 'en'], LanguageSwitch::make()->getLocales());
    }

    public function test_language_switch_persists_english_and_switches_back_to_arabic(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test(LanguageSwitchComponent::class)->call('changeLocale', 'en')->assertRedirect();
        $this->assertSame('en', session('locale'));
        $this->get('/admin/products')->assertOk()->assertSee('lang="en"', false)->assertSee('dir="ltr"', false)->assertSee('Products');
        Livewire::test(LanguageSwitchComponent::class)->call('changeLocale', 'ar')->assertRedirect();
        $this->get('/admin/products')->assertOk()->assertSee('lang="ar"', false)->assertSee('المنتجات');
    }

    public function test_cookie_preference_and_invalid_locale_are_handled(): void
    {
        $this->withCookie('filament_language_switch_locale', 'en')->get('/admin/login')->assertOk()->assertSee('lang="en"', false);
        $this->get('/admin/login?locale=unsupported')->assertOk()->assertSee('lang="en"', false);
    }

    public function test_catalogs_and_base_structure_cover_all_admin_resources(): void
    {
        foreach (['ar', 'en'] as $locale) {
            foreach ([lang_path("$locale.json"), lang_path("admin/$locale.json")] as $file) {
                $this->assertIsArray(json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR));
            }
        }
        foreach (Filament::getPanel('admin')->getResources() as $resource) {
            $this->assertTrue(is_subclass_of($resource, BaseResource::class), $resource);
            foreach (['ar', 'en'] as $locale) {
                app()->setLocale($locale);
                $this->assertNotEmpty($resource::getModelLabel());
                $this->assertNotEmpty($resource::getPluralModelLabel());
            }
            foreach ($resource::getRelations() as $relation) {
                $this->assertTrue(is_subclass_of($relation, BaseRelationManager::class), $relation);
            }
        }
        foreach (File::allFiles(app_path('Filament/Resources')) as $file) {
            $relative = str_replace([app_path().DIRECTORY_SEPARATOR, '.php', DIRECTORY_SEPARATOR], ['', '', '\\'], $file->getPathname());
            $class = 'App\\'.$relative;
            if (! class_exists($class)) { continue; }
            if (str_contains($file->getPathname(), '/Tables/')) {
                $this->assertTrue(is_subclass_of($class, BaseTable::class), $class);
            }
            if (str_contains($file->getPathname(), '/Pages/')) {
                $this->assertTrue(is_subclass_of($class, BaseCreateRecord::class) || is_subclass_of($class, BaseEditRecord::class) || is_subclass_of($class,BaseListRecords::class) || is_subclass_of($class, \App\Filament\Base\Pages\BaseViewRecord::class), $class);
            }
        }
    }
}
