<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ShiftAssignments', function (Blueprint $table) {
            $table->id('assignment_id');
            $table->unsignedBigInteger('shift_id');
            $table->unsignedBigInteger('employee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ShiftAssignments');
    }
};
