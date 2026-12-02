<?php

namespace Tests\Feature;

use App\Filament\Clusters\Locations\LocationsCluster;
use App\Filament\Pages\Settings;
use App\Filament\Resources\Areas\AreaResource;
use App\Filament\Resources\Cities\CityResource;
use App\Filament\Resources\Countries\CountryResource;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsAndLocationsTest extends TestCase
{
    use RefreshDatabase;

    private function loginAdmin(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
    }

    public function test_locations_cluster_is_in_settings_with_all_three_location_resources(): void
    {
        $this->loginAdmin();
        $this->assertSame(__('Settings'), LocationsCluster::getNavigationGroup());
        foreach ([CountryResource::class, CityResource::class, AreaResource::class] as $resource) {
            $this->assertSame(LocationsCluster::class, $resource::getCluster());
            $this->assertStringContainsString('/admin/locations/', $resource::getUrl('index'));
            $this->get($resource::getUrl('index'))->assertOk()->assertSee(__('Countries'))->assertSee(__('Cities'))->assertSee(__('Areas'));
        }
        $this->get(LocationsCluster::getUrl())->assertRedirect(CountryResource::getUrl('index'));
    }

    public function test_first_submission_creates_one_setting_and_subsequent_submissions_update_same_row(): void
    {
        $this->loginAdmin();
        $this->get(Settings::getUrl())->assertOk()->assertSee(__('Save changes'));
        $this->assertSame(0, Setting::count());
        $component = Livewire::test(Settings::class)->fillForm(['name' => 'Lokal Store', 'email' => 'contact@example.test', 'phone' => '01000000000'])->call('save')->assertHasNoFormErrors()->assertNotified();
        $record = Setting::firstOrFail();
        $this->assertSame('Lokal Store', $record->data['name']);
        $component->fillForm(['name' => 'Updated Lokal', 'email' => 'updated@example.test'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(1, Setting::count());
        $this->assertSame($record->id, Setting::firstOrFail()->id);
        $this->assertSame('Updated Lokal', $record->fresh()->data['name']);
    }

    public function test_existing_settings_load_and_unrelated_data_is_preserved(): void
    {
        $this->loginAdmin();
        $record = Setting::create(['data' => ['name' => 'Existing store', 'email' => 'existing@example.test', 'custom_key' => ['enabled' => true]]]);
        Livewire::test(Settings::class)->assertFormSet(['name' => 'Existing store', 'email' => 'existing@example.test'])->fillForm(['name' => 'Edited store'])->call('save')->assertHasNoFormErrors();
        $this->assertSame(1, Setting::count());
        $this->assertTrue($record->fresh()->data['custom_key']['enabled']);
    }

    public function test_invalid_settings_do_not_create_a_record(): void
    {
        $this->loginAdmin();
        Livewire::test(Settings::class)->fillForm(['name' => '', 'email' => 'invalid-email'])->call('save')->assertHasFormErrors(['name' => 'required', 'email' => 'email']);
        $this->assertSame(0, Setting::count());
    }

    public function test_user_needs_settings_permissions_to_view_or_save(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $this->actingAs($user);
        $this->get(Settings::getUrl())->assertForbidden();
        $user->givePermissionTo('View:Settings');
        $this->get(Settings::getUrl())->assertOk();
        Livewire::test(Settings::class)->fillForm(['name' => 'Blocked edit'])->call('save')->assertForbidden();
        $this->assertSame(0, Setting::count());
    }

    public function test_database_rejects_a_second_global_settings_row(): void
    {
        Setting::create(['data' => ['name' => 'First store']]);
        $this->assertSame(1, Setting::count());
        $this->expectException(QueryException::class);
        Setting::create(['data' => ['name' => 'Second store']]);
    }
}
