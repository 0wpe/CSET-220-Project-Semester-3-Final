<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Schedules', function (Blueprint $table) {
            $table->id('schedule_id');
            $table->unsignedBigInteger('admin_id');
            $table->date('schedule_month');
            $table->string('status')->default('pending');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Schedules');
    }
};
