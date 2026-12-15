<?php

namespace App\Filament\Resources\Staff\Pages;

use App\Filament\Resources\Staff\StaffResource;
use App\Models\User;
use App\Services\AdminPermissions;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Spatie\Permission\Models\Role;

/**
 * @property User $record
 */
class EditStaff extends EditRecord
{
    protected static string $resource = StaffResource::class;

    /**
     * Stops the last super admin from losing the role.
     */
    protected function beforeSave(): void
    {
        if (! StaffResource::isLastSuperAdmin($this->record)) {
            return;
        }

        $superAdminId = Role::findByName(AdminPermissions::SUPER_ADMIN, config('auth.defaults.guard', 'web'))->getKey();
        $selectedRoles = array_map('intval', $this->data['roles'] ?? []);

        if (! in_array($superAdminId, $selectedRoles, true)) {
            Notification::make()
                ->title(__('admin.access.errors.last_super_admin'))
                ->danger()
                ->send();

            throw new Halt;
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
