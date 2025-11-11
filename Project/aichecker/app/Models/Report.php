<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'students_id',
        'employees_id',
        'files_id',
        'status',
        'comment',
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'students_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employees_id');
    }

    public function file()
    {
        return $this->belongsTo(File::class, 'files_id');
    }

    public function mistakes()
    {
        return $this->hasMany(Mistake::class, 'reports_id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'reports_id');
    }

    public function orderDetails()
    {
        return $this->hasManyThrough(OrderDetail::class, Order::class, 'reports_id', 'orders_id');
    }
}