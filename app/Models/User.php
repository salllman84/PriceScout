<?php

namespace App\Models;

use App\Domain\Roles\StaffRoleFactory;
use App\Domain\Roles\StaffRoleInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Throwable;

#[Fillable(['name', 'email', 'password', 'role', 'store_id', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_MARKETER = 'marketer';

    public const ROLE_EDITOR = 'editor';

    public const ROLE_FULFILLMENT = 'fulfillment';

    public const ROLE_MERCHANT = 'merchant';

    /**
     * Supported roles and display labels (internal staff + fulfillment + store-scoped merchant branch).
     *
     * @var array<string, string>
     */
    public const ROLES = [
        self::ROLE_SUPER_ADMIN => 'Super Admin',
        self::ROLE_MARKETER => 'Marketer',
        self::ROLE_EDITOR => 'Editor',
        self::ROLE_FULFILLMENT => 'Fulfillment Ops',
        self::ROLE_MERCHANT => 'Merchant Partner',
    ];

    protected $attributes = [
        'role' => self::ROLE_EDITOR,
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'store_id' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Return the user's true persisted role object (ignoring any active preview session).
     */
    public function baseRoleProfile(): StaffRoleInterface
    {
        return StaffRoleFactory::make($this->role);
    }

    /**
     * Determine whether this Super Admin is currently previewing a lower staff or merchant role.
     */
    public function isImpersonatingRole(): bool
    {
        if (! $this->isSuperAdmin() || ! app()->bound('session')) {
            return false;
        }

        try {
            $preview = session('admin_impersonated_role');

            return is_string($preview)
                && in_array($preview, [self::ROLE_MARKETER, self::ROLE_EDITOR, self::ROLE_FULFILLMENT, self::ROLE_MERCHANT], true);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Resolve the effective tenant Store ID (honoring Super Admin merchant preview mode).
     */
    public function scopedStoreId(): ?int
    {
        if ($this->isImpersonatingRole() && session('admin_impersonated_role') === self::ROLE_MERCHANT) {
            $previewStoreId = (int) session('admin_impersonated_store_id');

            return $previewStoreId > 0 ? $previewStoreId : null;
        }

        return $this->store_id !== null ? (int) $this->store_id : null;
    }

    /**
     * Load the tenant Store model assigned to this user (or active merchant preview).
     */
    public function scopedStore(): ?Store
    {
        $storeId = $this->scopedStoreId();
        if ($storeId === null) {
            return null;
        }

        return Store::query()->find($storeId);
    }

    /**
     * Resolve the active role profile (honoring Super Admin role preview mode).
     */
    public function roleProfile(): StaffRoleInterface
    {
        if ($this->isImpersonatingRole()) {
            return StaffRoleFactory::make((string) session('admin_impersonated_role'));
        }

        return $this->baseRoleProfile();
    }

    /**
     * Evaluate permission against the active role profile.
     */
    public function hasPermission(string $permission): bool
    {
        return $this->roleProfile()->can($permission);
    }

    /**
     * Check whether the user's underlying role key matches any supplied key.
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isMerchant(): bool
    {
        return $this->role === self::ROLE_MERCHANT;
    }

    public function portalHomeRoute(): string
    {
        return $this->roleProfile()->key() === self::ROLE_MERCHANT
            ? 'partner.overview'
            : 'admin.dashboard';
    }

    public function roleLabel(): string
    {
        return $this->baseRoleProfile()->label();
    }
}
