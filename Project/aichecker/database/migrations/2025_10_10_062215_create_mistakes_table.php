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
      Schema::create('mistakes', function (Blueprint $table) {
    $table->id();
    $table->string('title', 255);
    $table->foreignId('reports_id')->nullable()->constrained('reports')->cascadeOnDelete();
    $table->foreignId('criterias_id')->nullable()->constrained('criterias')->nullOnDelete();
    $table->timestamps();});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mistakes');
    }
};
