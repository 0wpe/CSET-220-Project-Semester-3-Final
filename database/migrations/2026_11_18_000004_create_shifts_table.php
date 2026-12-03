<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Shifts', function (Blueprint $table) {
            $table->id('shift_id');
            $table->unsignedBigInteger('schedule_id');
            $table->date('shift_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedInteger('break_minutes')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Shifts');
    }
};
