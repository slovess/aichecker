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
      Schema::create('subsections', function (Blueprint $table) {
         $table->id(); 
         $table->foreignId('section_id')->constrained('sections', 'id'); 
         $table->mediumText('subsection_name'); $table->tinyInteger('order'); 
         $table->boolean('type_subsection');
          $table->mediumText('notes')->nullable(); });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subsections');
    }
};
