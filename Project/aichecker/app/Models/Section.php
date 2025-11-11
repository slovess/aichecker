<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Section extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'order',
        'weight',
        'order_id',
    ];

    // Связи
    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function subsections()
    {
        // Миграция создаёт колонку `section_id` в таблице subsections
        return $this->hasMany(Subsection::class, 'section_id');
    }
}