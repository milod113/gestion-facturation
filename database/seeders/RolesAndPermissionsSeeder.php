<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Rôle => permissions. L'administrateur reçoit toutes les permissions.
     * Le bureau de la facturation ne fait que noter les retours des finances (engagement, visa, mandat, paiement).
     */
    public const ROLES = [
        'Agent de saisie' => [
            'dashboard.view',
            'factures.view', 'factures.create', 'factures.update', 'factures.attester', 'factures.suivi_finances',
            'fournisseurs.view', 'fournisseurs.create', 'fournisseurs.update',
            'marches.view', 'bordereaux.view',
        ],
        'Contrôleur' => [
            'dashboard.view',
            'factures.view', 'factures.update', 'factures.attester', 'factures.verifier',
            'fournisseurs.view', 'fournisseurs.update',
            'marches.view', 'bordereaux.view',
        ],
        'Chef de bureau' => [
            'dashboard.view',
            'factures.view', 'factures.create', 'factures.update', 'factures.attester', 'factures.verifier', 'factures.suivi_finances',
            'fournisseurs.view', 'fournisseurs.create', 'fournisseurs.update',
            'marches.view', 'marches.create', 'marches.update',
            'bordereaux.view', 'bordereaux.create',
        ],
        'Consultation' => [
            'dashboard.view', 'factures.view', 'fournisseurs.view', 'marches.view', 'bordereaux.view',
        ],
    ];

    public const PERMISSIONS = [
        'dashboard.view',
        'factures.view', 'factures.create', 'factures.update', 'factures.delete',
        'factures.attester', 'factures.verifier', 'factures.suivi_finances',
        'fournisseurs.view', 'fournisseurs.create', 'fournisseurs.update', 'fournisseurs.delete',
        'marches.view', 'marches.create', 'marches.update', 'marches.delete',
        'exercices.manage',
        'bordereaux.view', 'bordereaux.create',
        'referentiels.manage',
        'backups.run',
        'users.manage',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $administrator = Role::findOrCreate('Administrateur', 'web');
        $administrator->syncPermissions(Permission::all());

        foreach (self::ROLES as $role => $permissions) {
            Role::findOrCreate($role, 'web')->syncPermissions($permissions);
        }

        User::query()->doesntHave('roles')->each(fn (User $user) => $user->assignRole($administrator));
    }
}
