<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_subscribers', function (Blueprint $table): void {
            $table->id();
            // Null for a browser that allowed notifications without an email address.
            $table->string('email')->nullable()->unique();
            $table->string('name')->nullable();
            $table->string('locale', 8);
            $table->string('source', 20);
            $table->timestamp('confirmation_sent_at')->nullable();
            $table->timestamp('email_confirmed_at')->nullable();
            $table->timestamp('unsubscribed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_subscribers');
    }
};
