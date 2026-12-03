<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance', function (Blueprint $table) {
            $table->id('attendance_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('assignment_id');
            $table->dateTime('clock_in');
            $table->dateTime('clock_out')->nullable();
            $table->unsignedInteger('break_minutes')->default(0);
            $table->unsignedInteger('break_seconds')->default(0);
            $table->dateTime('break_started_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance');
    }
};
