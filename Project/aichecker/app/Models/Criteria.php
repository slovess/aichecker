<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Criteria extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'order',
        'subsection_id',
    ];

    // Связи
    public function subsection()
    {
        // Миграция создаёт колонку `subsection_id` в таблице criterias
        return $this->belongsTo(Subsection::class, 'subsection_id');
    }

    public function mistakes()
    {
        return $this->hasMany(Mistake::class, 'criterias_id');
    }
}