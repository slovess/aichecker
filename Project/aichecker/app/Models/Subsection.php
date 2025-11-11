<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subsection extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'order',
        'type',
        'notes',
        'section_id',
    ];

    // Связи
    public function section()
    {
        // Миграция создаёт колонку `section_id` в таблице subsections
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function criterias()
    {
        // В таблице criterias используется колонка subsection_id согласно миграциям
        return $this->hasMany(Criteria::class, 'subsection_id');
    }
}