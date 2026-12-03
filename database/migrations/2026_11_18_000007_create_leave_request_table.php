<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('LeaveRequest', function (Blueprint $table) {
            $table->id('request_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('leave_type');
            $table->text('reason')->nullable();
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status')->default('pending');
            $table->unsignedBigInteger('reviewed_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('LeaveRequest');
    }
};
