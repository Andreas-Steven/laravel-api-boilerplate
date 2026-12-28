<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates employee table with master-data references, JSON contact/image,
 * status tracking, JSON detail_info, sync flag dan optimistic locking.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('username', 255);
            $table->string('nik', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->json('contact')->nullable();
            $table->date('birth_date')->nullable();
            $table->date('date_start')->nullable();
            $table->date('contract_end_date')->nullable();
            $table->date('date_resign')->nullable();
            $table->integer('sso_id');
            $table->integer('branch_id')->nullable()->default(1);
            $table->integer('division_id')->default(1);
            $table->integer('position_id')->default(1);
            $table->integer('employee_type_id')->default(1);
            $table->integer('grade_id')->nullable();
            $table->json('image')->nullable();
            $table->smallInteger('status')->default(1)->comment('Employee status');
            $table->json('detail_info');
            $table->smallInteger('sync_mdb')->nullable()->comment('null: sync to MDB, 1: not sync to MDB');
            $table->integer('lock_version')->default(1)->comment('Optimistic locking version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee');
    }
};
