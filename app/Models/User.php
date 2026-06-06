<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password', 'role', 'company_id'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * Cached permission slugs for the current request.
     *
     * @var array<int, string>|null
     */
    protected ?array $permissionCache = null;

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
            'role' => UserRole::class,
        ];
    }

    /**
     * The company the user belongs to.
     *
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Branches the user is assigned to (admins administer them, staff are
     * assigned to them). A user may belong to one or many branches.
     *
     * @return BelongsToMany<Sucursal, $this>
     */
    public function sucursales(): BelongsToMany
    {
        return $this->belongsToMany(Sucursal::class, 'sucursal_user')->withTimestamps();
    }

    /**
     * Spaces the user is assigned to, with their dedication (total/parcial).
     *
     * @return BelongsToMany<Espacio, $this>
     */
    public function espacios(): BelongsToMany
    {
        return $this->belongsToMany(Espacio::class, 'espacio_user')
            ->withPivot('dedication')
            ->withTimestamps();
    }

    /**
     * Determine if the user is a super user (unrestricted, all companies).
     */
    public function isSuper(): bool
    {
        return $this->role === UserRole::Super;
    }

    /**
     * Determine if the user is an administrator.
     */
    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Determine if the user is a client.
     */
    public function isClient(): bool
    {
        return $this->role === UserRole::Client;
    }

    /**
     * Determine if the user is a customer.
     */
    public function isCustomer(): bool
    {
        return $this->role === UserRole::Customer;
    }

    /**
     * Get the permission slugs granted to the user's role.
     *
     * @return array<int, string>
     */
    public function permissionSlugs(): array
    {
        if ($this->permissionCache !== null) {
            return $this->permissionCache;
        }

        return $this->permissionCache = DB::table('role_permission')
            ->join('permissions', 'permissions.id', '=', 'role_permission.permission_id')
            ->where('role_permission.role', $this->role->value)
            ->pluck('permissions.slug')
            ->all();
    }

    /**
     * Determine if the user's role grants the given permission slug.
     */
    public function hasPermission(string $slug): bool
    {
        return in_array($slug, $this->permissionSlugs(), true);
    }

    /**
     * Determine if the user can manage the given target user, considering
     * company scoping. Super users manage everyone; company-scoped roles
     * (admin) only manage users within their own company.
     */
    public function sharesCompanyWith(User $target): bool
    {
        if ($this->isSuper()) {
            return true;
        }

        return $this->company_id !== null
            && $this->company_id === $target->company_id;
    }

    /**
     * Determine if the user is allowed to access the platform.
     *
     * Access is revoked when the user's company has been deactivated
     * (logically deleted / soft-deleted) or marked as inactive. Users
     * without a company (e.g. super users) always have access.
     */
    public function hasActiveAccess(): bool
    {
        if ($this->company_id === null) {
            return true;
        }

        $company = $this->company()->withTrashed()->first();

        // No company row (shouldn't happen) -> allow; otherwise it must be
        // present (not soft-deleted) and active.
        if ($company === null) {
            return true;
        }

        return ! $company->trashed() && $company->active;
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}
