<?php

namespace App\Console\Commands;

use App\Support\Access;
use Illuminate\Console\Command;

class AccessInstall extends Command
{
    protected $signature = 'access:install';

    protected $description = 'Create the application permissions and starter roles, and make the configured staff Super Admin (safe to run again)';

    public function handle(): int
    {
        if (! Access::ready()) {
            $this->error('The roles and permissions tables do not exist yet. Run the "create_permission_tables" migration first.');

            return self::FAILURE;
        }

        $result = Access::install();

        $this->info($result['permissions'] . ' permissions are in place.');
        $this->line('Roles created: ' . ($result['roles_created'] ? implode(', ', $result['roles_created']) : 'none (already there)'));
        $this->line('Made Super Admin: ' . ($result['assigned'] ? implode(', ', $result['assigned']) : 'none'));

        if ($result['missing']) {
            $this->warn('No user row yet for man no ' . implode(', ', $result['missing']) . ' (they get one at first login). Until then they are treated as Super Admin; run this command again after they have logged in.');
        }

        return self::SUCCESS;
    }
}
