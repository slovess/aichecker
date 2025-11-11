<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mistake extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'reports_id',
        'criterias_id',
    ];

    // Связи
    public function report()
    {
        return $this->belongsTo(Report::class, 'reports_id');
    }

    public function criteria()
    {
        return $this->belongsTo(Criteria::class, 'criterias_id');
    }
}