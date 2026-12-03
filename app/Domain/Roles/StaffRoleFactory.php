<?php

namespace App\Domain\Roles;

/**
 * Factory resolving role keys into their concrete polymorphic StaffRoleInterface classes.
 */
final class StaffRoleFactory
{
    /**
     * Resolve a database role key to its concrete role object (least-privilege Editor fallback).
     */
    public static function make(?string $role): StaffRoleInterface
    {
        return match ($role) {
            'super_admin' => new SuperAdminRole(),
            'marketer' => new MarketerRole(),
            'merchant' => new MerchantRole(),
            'fulfillment' => new DirectFulfillmentRole(),
            default => new EditorRole(),
        };
    }

    /**
     * Return all previewable/non-super roles suitable for Super Admin role preview mode.
     *
     * @return list<StaffRoleInterface>
     */
    public static function previewableRoles(): array
    {
        return [
            new MarketerRole(),
            new EditorRole(),
            new DirectFulfillmentRole(),
            new MerchantRole(),
        ];
    }
}
