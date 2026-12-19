<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    const ROLE_MASTER_ADMIN = 'master_admin';
    const ROLE_ADMIN = 'admin';
    const ROLE_MANAGER = 'manager';
    const ROLE_RECEPTIONIST = 'receptionist';
    const ROLE_CUTTING_MASTER = 'cutting_master';
    const ROLE_TAILOR = 'tailor';
    const ROLE_ACCOUNTANT = 'accountant';
    const ROLE_CASHIER = 'cashier';
    const ROLE_CUSTOMER = 'customer';

    use HasFactory, Notifiable;

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'current_branch_id',
        'name',
        'email',
        'password',
        'phone',
        'address',
        'profile_image',
        'role',
        'specialty',
        'salary',
        'commission_rate',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected static function booted(): void
    {
        static::addGlobalScope('tenant_users', function ($query) {
            // Re-entrancy guard: resolving auth()->user() itself queries the
            // users table (session provider), which would recurse forever.
            static $resolving = false;
            if ($resolving) {
                return;
            }
            $resolving = true;
            try {
                $user = auth()->user();
            } finally {
                $resolving = false;
            }
            if ($user && !$user->isMasterAdmin() && $user->tenant_id) {
                $query->where('users.tenant_id', $user->tenant_id)
                      ->where('users.role', '!=', self::ROLE_MASTER_ADMIN);
            }
        });
    }

    /** Roles a tenant admin may assign (never master_admin). */
    public static function assignableRolesFor(User $actor): array
    {
        $roles = self::getRoles();
        if ($actor->isMasterAdmin()) {
            return [self::ROLE_MASTER_ADMIN => 'Master Admin'] + $roles;
        }
        return $roles;
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }


    public function isMasterAdmin()
    {
        return $this->role === self::ROLE_MASTER_ADMIN;
    }

    public function isAdmin()
    {
        return $this->role === 'admin' || $this->role === self::ROLE_MASTER_ADMIN;
    }

    public function isManager()
    {
        return $this->role === 'manager';
    }

    public function isTailor()
    {
        return $this->role === 'tailor';
    }

    public function isCashier()
    {
        return $this->role === 'cashier';
    }

    public function isCustomer()
    {
        return $this->role === self::ROLE_CUSTOMER;
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'created_by');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'created_by');
    }

    public function statusLogs()
    {
        return $this->hasMany(OrderStatusLog::class, 'changed_by');
    }

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function isReceptionist()
    {
        return $this->role === self::ROLE_RECEPTIONIST;
    }

    public function isCuttingMaster()
    {
        return $this->role === self::ROLE_CUTTING_MASTER;
    }

    public function isAccountant()
    {
        return $this->role === self::ROLE_ACCOUNTANT;
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = is_array($roles) ? $roles : [$roles];

        return in_array($this->role, $roles, true);
    }

    public function canAccessModule(string $module): bool
    {
        if ($this->isMasterAdmin()) {
            return true;
        }

        if ($this->role === self::ROLE_ADMIN) {
            // Regular shop admin has full shop access except Master Admin's global Branches & Home Settings
            return !in_array($module, ['branches', 'settings'], true);
        }

        $permissions = [
            self::ROLE_MANAGER => ['dashboard', 'orders', 'tracking', 'customers', 'measurements', 'designs', 'payments', 'invoices', 'reports', 'staff', 'inventory', 'expenses', 'bookings'],
            self::ROLE_RECEPTIONIST => ['dashboard', 'orders', 'tracking', 'customers', 'measurements', 'designs', 'payments', 'invoices', 'bookings'],
            self::ROLE_CUTTING_MASTER => ['dashboard', 'tracking', 'orders', 'measurements'],
            self::ROLE_TAILOR => ['dashboard', 'tracking', 'orders', 'measurements'],
            self::ROLE_ACCOUNTANT => ['dashboard', 'payments', 'invoices', 'reports', 'expenses', 'customers'],
            self::ROLE_CASHIER => ['dashboard', 'orders', 'payments', 'invoices', 'customers'],
        ];

        return in_array($module, $permissions[$this->role] ?? [], true);
    }

    public static function getRoles()
    {
        return [
            self::ROLE_ADMIN => 'Administrator',
            self::ROLE_MANAGER => 'Manager',
            self::ROLE_RECEPTIONIST => 'Receptionist',
            self::ROLE_CUTTING_MASTER => 'Cutting Master',
            self::ROLE_TAILOR => 'Tailor',
            self::ROLE_ACCOUNTANT => 'Accountant',
            self::ROLE_CASHIER => 'Cashier',
        ];
    }


    public function getRoleBadgeAttribute()
    {
        $colors = [
            self::ROLE_ADMIN => 'bg-red-100 text-red-800',
            self::ROLE_MANAGER => 'bg-blue-100 text-blue-800',
            self::ROLE_TAILOR => 'bg-purple-100 text-purple-800',
            self::ROLE_CASHIER => 'bg-green-100 text-green-800',
        ];

        return $colors[$this->role] ?? 'bg-gray-100 text-gray-800';
    }
}
