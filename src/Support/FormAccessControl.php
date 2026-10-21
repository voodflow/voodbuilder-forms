<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Contracts\Auth\Authenticatable;
use Spatie\Permission\Models\Role;
use Voodflow\Vforms\Models\Form;

/**
 * Per-form ACL settings (fill / view submissions / delete behaviour).
 *
 * Stored under schema.settings.access. Panel create/update use
 * VformsAuthorization (Shield abilities when present, else panel access).
 */
final class FormAccessControl
{
    public const FILL_PUBLIC = 'public';

    public const FILL_AUTHENTICATED = 'authenticated';

    public const FILL_ROLES = 'roles';

    public const ON_DELETE_BLOCK = 'block_if_submissions';

    public const ON_DELETE_SOFT_KEEP = 'soft_delete_keep';

    public const ON_DELETE_CASCADE = 'cascade';

    /**
     * @return array{
     *     fill: string,
     *     fill_roles: list<string>,
     *     view_submissions_roles: list<string>,
     *     on_delete: string
     * }
     */
    public static function defaults(): array
    {
        return [
            'fill' => self::FILL_PUBLIC,
            'fill_roles' => [],
            'view_submissions_roles' => [],
            'on_delete' => self::ON_DELETE_BLOCK,
        ];
    }

    /**
     * @return array{
     *     fill: string,
     *     fill_roles: list<string>,
     *     view_submissions_roles: list<string>,
     *     on_delete: string
     * }
     */
    public static function for(Form $form): array
    {
        $raw = $form->settings()['access'] ?? [];
        if (! is_array($raw)) {
            $raw = [];
        }

        $fill = (string) ($raw['fill'] ?? self::FILL_PUBLIC);
        if (! in_array($fill, [self::FILL_PUBLIC, self::FILL_AUTHENTICATED, self::FILL_ROLES], true)) {
            $fill = self::FILL_PUBLIC;
        }

        $onDelete = (string) ($raw['on_delete'] ?? self::ON_DELETE_BLOCK);
        if (! in_array($onDelete, [self::ON_DELETE_BLOCK, self::ON_DELETE_SOFT_KEEP, self::ON_DELETE_CASCADE], true)) {
            $onDelete = self::ON_DELETE_BLOCK;
        }

        return [
            'fill' => $fill,
            'fill_roles' => self::sanitizeRoleList($raw['fill_roles'] ?? []),
            'view_submissions_roles' => self::sanitizeRoleList($raw['view_submissions_roles'] ?? []),
            'on_delete' => $onDelete,
        ];
    }

    /**
     * Who may fill this form on the public runtime (view / embed / front).
     */
    public static function allowsFill(Form $form, ?Authenticatable $user = null): bool
    {
        if (! FormAccess::allowsPublicRuntime($form)) {
            return false;
        }

        $access = self::for($form);

        return match ($access['fill']) {
            self::FILL_PUBLIC => true,
            self::FILL_AUTHENTICATED => $user !== null,
            self::FILL_ROLES => $user !== null && self::userHasAnyRole($user, $access['fill_roles']),
            default => false,
        };
    }

    /**
     * Extra gate for viewing submissions of a specific form (beyond Shield).
     * Empty view_submissions_roles = no extra restriction.
     */
    public static function allowsViewSubmissions(Form $form, ?Authenticatable $user): bool
    {
        if ($user === null) {
            return false;
        }

        $roles = self::for($form)['view_submissions_roles'];
        if ($roles === []) {
            return true;
        }

        return self::userHasAnyRole($user, $roles);
    }

    public static function onDeletePolicy(Form $form): string
    {
        return self::for($form)['on_delete'];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public static function assertCanDeleteForm(Form $form): array
    {
        $policy = self::onDeletePolicy($form);
        $count = $form->submissions()->count();

        if ($policy === self::ON_DELETE_BLOCK && $count > 0) {
            return [
                'ok' => false,
                'message' => FormsLang::get(
                    'access.delete_blocked_has_submissions',
                    'This form has submissions. Change the delete policy or remove submissions first.',
                ),
            ];
        }

        return ['ok' => true, 'message' => ''];
    }

    /**
     * @param  list<mixed>|mixed  $roles
     * @return list<string>
     */
    public static function sanitizeRoleList(mixed $roles): array
    {
        if (! is_array($roles)) {
            return [];
        }

        $out = [];
        foreach ($roles as $role) {
            if (! is_string($role)) {
                continue;
            }
            $role = trim($role);
            if ($role === '' || mb_strlen($role) > 64) {
                continue;
            }
            if (preg_match('/^[a-zA-Z0-9_.\-]+$/', $role) !== 1) {
                continue;
            }
            $out[] = $role;
            if (count($out) >= 50) {
                break;
            }
        }

        return array_values(array_unique($out));
    }

    /**
     * @param  list<string>  $roles
     */
    public static function userHasAnyRole(Authenticatable $user, array $roles): bool
    {
        if ($roles === []) {
            return false;
        }

        if (method_exists($user, 'hasAnyRole')) {
            return (bool) $user->hasAnyRole($roles);
        }

        if (method_exists($user, 'hasRole')) {
            foreach ($roles as $role) {
                if ($user->hasRole($role)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    public static function fillOptions(): array
    {
        return [
            self::FILL_PUBLIC => FormsLang::get('access.fill_public', 'Public (anyone with the link)'),
            self::FILL_AUTHENTICATED => FormsLang::get('access.fill_authenticated', 'Authenticated users only'),
            self::FILL_ROLES => FormsLang::get('access.fill_roles', 'Specific roles only'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function onDeleteOptions(): array
    {
        return [
            self::ON_DELETE_BLOCK => FormsLang::get('access.on_delete_block', 'Block delete if submissions exist (safest)'),
            self::ON_DELETE_SOFT_KEEP => FormsLang::get('access.on_delete_soft', 'Soft-delete form and keep submissions'),
            self::ON_DELETE_CASCADE => FormsLang::get('access.on_delete_cascade', 'Cascade delete submissions'),
        ];
    }

    /**
     * Spatie role names for Access selects (name => name). Empty if package/table missing.
     *
     * @return array<string, string>
     */
    public static function roleSelectOptions(): array
    {
        if (! class_exists(Role::class)) {
            return [];
        }

        try {
            /** @var list<string> $names */
            $names = Role::query()->orderBy('name')->pluck('name')->all();
        } catch (\Throwable) {
            return [];
        }

        $out = [];
        foreach ($names as $name) {
            if (! is_string($name) || $name === '') {
                continue;
            }
            $out[$name] = $name;
        }

        return $out;
    }
}
