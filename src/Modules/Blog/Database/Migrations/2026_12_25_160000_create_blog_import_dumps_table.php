<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The dumps that are loaded in the import server, one for each old system.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blog_import_dumps', function (Blueprint $table): void {
            $table->id();
            $table->string('source')->unique();
            $table->string('file_name');
            $table->string('database');
            $table->string('username');
            $table->text('password');
            $table->string('prefix');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_import_dumps');
    }
};
