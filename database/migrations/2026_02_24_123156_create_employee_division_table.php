<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates employee_division table with status tracking and JSON detail_info.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_division', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->string('code', 255);
            $table->smallInteger('status')->default(1);
            $table->json('detail_info');
            $table->smallInteger('sync_mdb')->nullable()->comment('null: sync to MDB, 1: not sync to MDB');
            $table->integer('lock_version')->default(1)->comment('Optimistic locking version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_division');
    }
};
