<?php

namespace Database\Seeders;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();
        try {
            DB::transaction(function (): void {
                $actions = ['ViewAny', 'View', 'Create', 'Update', 'Delete', 'DeleteAny', 'ForceDelete', 'ForceDeleteAny', 'Restore', 'RestoreAny', 'Replicate', 'Reorder'];
                $names = ['View:Settings', 'Update:Settings', 'View:Dashboard', 'View:StoreOverview', 'RecordPayment:Order', 'ChangeStatus:Order'];
                foreach (Filament::getPanel('admin')->getResources() as $resource) {
                    foreach ($actions as $action) {
                        $names[] = $action.':'.class_basename($resource::getModel());
                    }
                }
                foreach (array_unique($names) as $name) {
                    Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
                }
                $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
                $role->syncPermissions(Permission::where('guard_name', 'web')->get());
                $user = User::firstOrNew(['email' => 'admin@gmail.com']);
                $user->fill(['name' => $user->name ?: 'Admin', 'type' => 'admin', 'is_active' => true]);
                if (! $user->exists || ! Hash::check('123456', (string) $user->password)) {
                    $user->password = '123456';
                }
                $user->save();
                $user->assignRole($role);
            });
        } finally {
            $registrar->forgetCachedPermissions();
        }
    }
}
