<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('message_id')->constrained('notification_messages')->cascadeOnDelete();
            $table->foreignId('subscriber_id')->nullable()->constrained('notification_subscribers')->nullOnDelete();
            $table->string('channel', 20);
            $table->string('status', 20);
            $table->text('error')->nullable();
            $table->timestamp('queued_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            // Nobody gets the same message two times on one channel.
            $table->unique(['message_id', 'subscriber_id', 'channel']);
            $table->index(['channel', 'status']);
            $table->index(['channel', 'queued_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
