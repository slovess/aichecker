<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    use HasFactory;

    protected $fillable = [
        'status',
        'reference',
        'date',
        'students_id'
    ];

    public function student()
    {
        return $this->belongsTo(Student::class, 'students_id', 'id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'files_id');
    }
}