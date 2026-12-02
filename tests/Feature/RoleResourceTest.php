<?php

namespace Tests\Feature;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_roles_and_assign_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        $this->get(RoleResource::getUrl('index'))->assertOk()->assertSee(__('Roles'));
        $permission = Permission::findByName('ViewAny:Product', 'web');
        Livewire::test(CreateRole::class)->fillForm(['name' => 'catalog-manager', 'guard_name' => 'web', 'permissions' => [$permission->id]])->call('create')->assertHasNoFormErrors();
        $role = Role::findByName('catalog-manager', 'web');
        $this->assertTrue($role->hasPermissionTo($permission));
        Livewire::test(EditRole::class, ['record' => $role->id])->fillForm(['name' => 'catalog-reader', 'permissions' => []])->call('save')->assertHasNoFormErrors();
        $this->assertSame('catalog-reader', $role->fresh()->name);
        $this->assertSame(0, $role->fresh()->permissions()->count());
        $this->assertFalse(RoleResource::canDelete(Role::findByName('admin', 'web')));
    }

    public function test_users_without_role_management_permission_cannot_open_roles(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->actingAs(User::factory()->create());
        $this->get(RoleResource::getUrl('index'))->assertForbidden();
        $this->get(RoleResource::getUrl('create'))->assertForbidden();
    }

    public function test_admin_can_assign_roles_from_user_editor(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->actingAs(User::where('email', 'admin@gmail.com')->firstOrFail());
        $user = User::factory()->create();
        $role = Role::create(['name' => 'staff', 'guard_name' => 'web']);
        Livewire::test(EditUser::class, ['record' => $user->id])->fillForm(['roles' => [$role->id]])->call('save')->assertHasNoFormErrors();
        $this->assertTrue($user->fresh()->hasRole('staff'));
    }
}
