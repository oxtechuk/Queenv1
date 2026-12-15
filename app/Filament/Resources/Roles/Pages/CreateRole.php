<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;
use Spatie\Permission\Models\Role;

/**
 * @property Role $record
 */
class CreateRole extends CreateRecord
{
    protected static string $resource = RoleResource::class;

    /**
     * @var list<string>
     */
    protected array $selectedPermissions = [];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->selectedPermissions = RoleResource::permissionsFromGroups(Arr::pull($data, 'permission_groups', []));
        $data['guard_name'] = config('auth.defaults.guard', 'web');

        return $data;
    }

    protected function afterCreate(): void
    {
        $this->record->syncPermissions($this->selectedPermissions);
    }
}
