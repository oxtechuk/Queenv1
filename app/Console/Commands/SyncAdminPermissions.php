<?php

namespace App\Console\Commands;

use App\Services\AdminPermissions;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('permissions:sync')]
#[Description('Create any missing admin permissions and built-in roles')]
class SyncAdminPermissions extends Command
{
    public function handle(): int
    {
        AdminPermissions::sync();

        $this->components->info('Admin permissions and roles are up to date.');

        return self::SUCCESS;
    }
}
