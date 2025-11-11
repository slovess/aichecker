<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
Schema::create('criterias', function (Blueprint $table) { 
    $table->id(); 
    $table->foreignId('subsection_id')->constrained('subsections', 'id'); 
    $table->mediumText('criteria_name');
    $table->tinyInteger('order'); });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('criterias');
    }
};
