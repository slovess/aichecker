<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'status',
        'remarks',
        'orders_id',
        'employees_id',
    ];

    // Связи
    public function order()
    {
        return $this->belongsTo(Order::class, 'orders_id');
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employees_id');
    }
}
