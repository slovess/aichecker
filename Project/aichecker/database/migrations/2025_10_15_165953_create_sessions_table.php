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
Schema::create('sessions', function (Blueprint $table) {
    $table->string('id')->primary();
    $table->string('user_id')->nullable(); // просто для совместимости
    
    $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
    $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
    
    $table->string('ip_address', 45)->nullable();
    $table->text('user_agent')->nullable();
    $table->longText('payload');
    $table->integer('last_activity')->index();
    
    $table->timestamps();
});
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sessions');
    }
};
