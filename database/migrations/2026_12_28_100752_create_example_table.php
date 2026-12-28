<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates example table with status tracking and JSON detail_info.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('example', function (Blueprint $table) {
            $table->id();
            $table->string('name', 255);
            $table->smallInteger('status')->default(1);
            $table->json('contact')->nullable()->comment('Daftar nomor telepon (JSON array, divalidasi Contact VO)');
            $table->json('detail_info');
            $table->smallInteger('sync_mdb')->nullable()->comment('null: sync to MDB, 1: not sync to MDB');
            $table->integer('lock_version')->default(1)->comment('Optimistic locking version');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('example');
    }
};
