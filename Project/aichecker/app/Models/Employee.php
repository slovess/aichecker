<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Employee extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'role',
        'surname',
        'patronymic',
        'name',
        'login',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

      public function getFullNameAttribute(): string
    {
        return trim("{$this->surname} {$this->name} {$this->patronymic}");
    }

    /**
     * Get the name of the unique identifier for the user.
     */
    public function getAuthIdentifierName()
    {
        return 'login';
    }

    /**
     * Get the email address for password reset.
     */
    public function getEmailForPasswordReset()
    {
        return $this->login;
    }

    public function isStudent(): bool
    {
        return false;
    }

    public function isEmployee(): bool
    {
        return true;
    }

    public function getRole(): string
    {
        return $this->role ?? 'employee';
    }

    public function hasRole(string $role): bool
    {
        $userRoles = is_array($this->role) ? $this->role : explode(',', $this->role ?? '');
        return in_array($role, $userRoles);
    }


    public function isTeacher(): bool
    {
        return $this->hasRole('teacher') || $this->hasRole('преподаватель');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin') || $this->hasRole('администратор');
    }

    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class, 'employees_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'employees_id');
    }
}