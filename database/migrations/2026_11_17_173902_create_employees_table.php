\<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
   {
       Schema::create('Employee', function (Blueprint $table) {
           $table->id('employee_id');

           $table->unsignedBigInteger('user_id')->unique();
           // References id column on users table
           $table->unsignedBigInteger('department_id')->nullable();
           $table->string('designation')->nullable();
           $table->decimal('base_salary', 10, 2)->default(0);
           $table->decimal('hourly_rate', 10, 2)->default(0);
           $table->enum('pay_type', ['Hourly', 'Salary'])->default('Hourly');
           $table->decimal('annual_leave_allowance', 10, 2)->nullable();

           $table->timestamps();
       });
   }

   public function down(): void
   {
       Schema::dropIfExists('Employee');
   }
};



