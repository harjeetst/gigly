<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('event_id')->unique();
            $table->string('event_class');
            $table->json('payload');
            $table->timestamp('published_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['published_at', 'id']);
        });

        Schema::create('processed_events', function (Blueprint $table) {
            $table->uuid('event_id');
            $table->string('consumer', 120);
            $table->timestamp('processed_at');
            $table->primary(['event_id', 'consumer']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_events');
        Schema::dropIfExists('outbox_messages');
    }
};
