<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Student extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'name',
        'patronymic',
        'surname',
        'group',
        'plan',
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

    /**
     * Проверяет, является ли пользователь студентом
     */
    public function isStudent(): bool
    {
        return true;
    }

    /**
     * Проверяет, является ли пользователь преподавателем
     */
    public function isEmployee(): bool
    {
        return false;
    }

    /**
     * Получить роль пользователя
     */
    public function getRole(): string
    {
        return 'student';
    }

    // Связи
    public function orders()
    {
        return $this->hasMany(Order::class, 'students_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'students_id');
    }
    
    public function files()
    {
        return $this->hasMany(File::class, 'students_id', 'id');
    }

    public function orderDetails()
    {
        return $this->hasManyThrough(
            OrderDetail::class,
            Order::class,
            'students_id', // Foreign key on orders table
            'orders_id',   // Foreign key on order_details table
            'id',          // Local key on students table
            'id'           // Local key on orders table
        );
    }
}
