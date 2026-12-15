<?php

namespace App\Filament\Concerns;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

/**
 * Authorizes a Filament resource with "{area}.{ability}" permissions.
 *
 * Filament pages and built-in actions ask the resource's
 * `get*AuthorizationResponse()` methods, so those are overridden here.
 * Resources add rules of their own (e.g. orders cannot be created from the
 * panel) by overriding `allows()`, never the `can*()` methods.
 */
trait ChecksPanelPermissions
{
    abstract public static function permissionArea(): string;

    public static function userCan(string $ability): bool
    {
        return (bool) auth()->user()?->can(static::permissionArea().'.'.$ability);
    }

    /**
     * Resource-specific rules applied on top of the permission check.
     *
     * @param  'view'|'create'|'update'|'delete'  $ability
     */
    protected static function allows(string $ability, ?Model $record = null): bool
    {
        return true;
    }

    protected static function permissionResponse(string $ability, ?Model $record = null): Response
    {
        return static::userCan($ability) && static::allows($ability, $record)
            ? Response::allow()
            : Response::deny();
    }

    public static function getViewAnyAuthorizationResponse(): Response
    {
        return static::permissionResponse('view');
    }

    public static function getViewAuthorizationResponse(Model $record): Response
    {
        return static::permissionResponse('view', $record);
    }

    public static function getCreateAuthorizationResponse(): Response
    {
        return static::permissionResponse('create');
    }

    public static function getReplicateAuthorizationResponse(Model $record): Response
    {
        return static::permissionResponse('create', $record);
    }

    public static function getEditAuthorizationResponse(Model $record): Response
    {
        return static::permissionResponse('update', $record);
    }

    public static function getReorderAuthorizationResponse(): Response
    {
        return static::permissionResponse('update');
    }

    public static function getDeleteAuthorizationResponse(Model $record): Response
    {
        return static::permissionResponse('delete', $record);
    }

    public static function getDeleteAnyAuthorizationResponse(): Response
    {
        return static::permissionResponse('delete');
    }

    public static function getForceDeleteAuthorizationResponse(Model $record): Response
    {
        return static::permissionResponse('delete', $record);
    }

    public static function getForceDeleteAnyAuthorizationResponse(): Response
    {
        return static::permissionResponse('delete');
    }

    public static function getRestoreAuthorizationResponse(Model $record): Response
    {
        return static::permissionResponse('delete', $record);
    }

    public static function getRestoreAnyAuthorizationResponse(): Response
    {
        return static::permissionResponse('delete');
    }
}
