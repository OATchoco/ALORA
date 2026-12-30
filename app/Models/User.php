<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_STAFF = 'staff';

    public const ROLE_MANAGER = 'manager';

    public const ROLE_HR_ADMIN = 'hr_admin';

    protected $fillable = [
        'name',
        'email',
        'role',
        'job_title',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'telegram_chat_id',
        'telegram_link_hash',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'telegram_link_expires_at' => 'datetime',
        ];
    }

    public function isStaff(): bool
    {
        return $this->role === self::ROLE_STAFF;
    }

    public function isManager(): bool
    {
        return $this->role === self::ROLE_MANAGER;
    }

    public function isHrAdmin(): bool
    {
        return $this->role === self::ROLE_HR_ADMIN;
    }

    /**
     * Pre-retrieval RBAC scopes allowed for this user's role.
     *
     * @return list<string>
     */
    public function allowedPolicyScopes(): array
    {
        return match ($this->role) {
            self::ROLE_HR_ADMIN => ['public', 'manager', 'hr_admin'],
            self::ROLE_MANAGER => ['public', 'manager'],
            default => ['public'],
        };
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_HR_ADMIN => 'HR Admin',
            self::ROLE_MANAGER => 'Manager',
            default => 'Staff',
        };
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function managedDepartments(): HasMany
    {
        return $this->hasMany(Department::class, 'manager_user_id');
    }

    public function actionRequests(): HasMany
    {
        return $this->hasMany(ActionRequest::class, 'requested_by_user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }
}
