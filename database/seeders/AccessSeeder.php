<?php

namespace Database\Seeders;

use App\Support\Access;
use Illuminate\Database\Seeder;

/**
 * Creates the application permissions and roles (Super Admin, System Admin, ...) from config/access.php
 * and makes the configured staff (man no 76297, 76285) Super Admin. Safe to run again.
 */
class AccessSeeder extends Seeder
{
    public function run(): void
    {
        if (! Access::ready()) {
            $this->command?->error('The roles and permissions tables do not exist yet. Run "php artisan migrate" first.');

            return;
        }

        $result = Access::install();

        $this->command?->info($result['permissions'] . ' permissions are in place.');
        $this->command?->line('Roles created: ' . ($result['roles_created'] ? implode(', ', $result['roles_created']) : 'none (already there)'));
        $this->command?->line('Made Super Admin: ' . ($result['assigned'] ? implode(', ', $result['assigned']) : 'none'));

        if ($result['missing']) {
            $this->command?->warn('No user row yet for man no ' . implode(', ', $result['missing'])
                . ' (it is created at first login). Until then they are treated as Super Admin, and the role is saved when they sign in.');
        }
    }
}
