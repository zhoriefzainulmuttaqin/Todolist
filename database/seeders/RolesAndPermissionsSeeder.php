<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /** Permission name => human label. */
    public const PERMISSIONS = [
        'tasks.view' => 'Melihat tugas sendiri',
        'tasks.create' => 'Membuat tugas',
        'tasks.update' => 'Mengubah / menyelesaikan tugas',
        'tasks.delete' => 'Menghapus tugas',
        'tasks.view-all' => 'Melihat & mengelola tugas semua pengguna',
        'mcp.use' => 'Memakai konektor AI (MCP)',
        'users.manage' => 'Mengelola pengguna',
        'roles.manage' => 'Mengelola peran & hak akses',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(self::PERMISSIONS) as $name) {
            Permission::findOrCreate($name, 'web');
        }

        Role::findOrCreate('superadmin', 'web')->syncPermissions(array_keys(self::PERMISSIONS));

        // admin & user get defaults only when first created, so later edits in the UI persist.
        $admin = Role::findOrCreate('admin', 'web');
        if ($admin->wasRecentlyCreated) {
            $admin->syncPermissions(array_values(array_diff(array_keys(self::PERMISSIONS), ['roles.manage'])));
        }

        $user = Role::findOrCreate('user', 'web');
        if ($user->wasRecentlyCreated) {
            $user->syncPermissions(['tasks.view', 'tasks.create', 'tasks.update', 'tasks.delete', 'mcp.use']);
        }
    }
}
