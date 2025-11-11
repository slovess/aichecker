<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'type',
        'students_id',
        'reports_id'
    ];

    // Связи
    public function orderDetails()
    {
        return $this->hasMany(OrderDetail::class, 'orders_id');
    }

    public function sections()
    {
        return $this->hasMany(Section::class, 'order_id');
    }

    public function report()
    {
        return $this->belongsTo(Report::class, 'reports_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'students_id');
    }
}
