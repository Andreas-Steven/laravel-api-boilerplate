<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates branch table with status tracking and JSON detail_info.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_branches', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255)->nullable();
            $table->string('code', 255)->nullable();
            $table->text('address')->nullable();
            $table->smallInteger('branch_type')->nullable()->default(1);
            $table->integer('attendance_policies_id')->nullable();
            $table->integer('work_pattern_id')->nullable();
            $table->smallInteger('status')->default(1);
            $table->json('detail_info');
            $table->smallInteger('sync_mdb')->nullable()->comment('null: sync to MDB, 1: not sync to MDB');
            $table->integer('lock_version')->default(1)->comment('Optimistic locking version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_branches');
    }
};
