<?php

namespace App\Models\Concerns;

use App\Exceptions\UnauthorizedTableActionException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait HasRoleTablePermissions
{
    protected static function bootHasRoleTablePermissions(): void
    {
        static::creating(fn (Model $model) => $model->enforceTablePermission('create'));
        static::updating(fn (Model $model) => $model->enforceTablePermission('update'));
        static::deleting(fn (Model $model) => $model->enforceTablePermission('delete'));
    }

    public static function authorizeTableAction(string $action, ?object $user = null): void
    {
        (new static)->enforceTablePermission($action, $user);
    }

    public static function authorizeTable(string $table, string $action, ?object $user = null): void
    {
        (new static)->enforceTablePermission($action, $user, $table);
    }

    protected function enforceTablePermission(string $action, ?object $user = null, ?string $table = null): void
    {
        $table ??= $this->getTable();
        $user ??= Auth::user();

        if (! $user) {
            if ($this->shouldBypassPermissionCheck()) {
                return;
            }

            $this->denyTableAction($action, $table);
        }

        if (! $this->userCanPerform($action, $user, $table)) {
            $this->denyTableAction($action, $table);
        }
    }

    protected function shouldBypassPermissionCheck(): bool
    {
        return app()->runningUnitTests()
            || app()->runningConsoleCommand([
                'db:seed',
                'migrate',
                'migrate:fresh',
                'migrate:refresh',
                'migrate:reset',
                'db:wipe',
            ]);
    }

    protected function userCanPerform(string $action, object $user, string $table): bool
    {
        $allowed = (array) config("role_permissions.tables.{$table}.{$action}", []);

        if ($allowed === []) {
            return false;
        }

        return in_array($user->ID_Rol, $allowed, true)
            || in_array($user->rol?->Nume, $allowed, true);
    }

    protected function denyTableAction(string $action, string $table): never
    {
        throw UnauthorizedTableActionException::forAction($action, $table);
    }
}
