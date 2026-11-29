<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('freelancer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('client_read_id')->default(0);
            $table->unsignedBigInteger('freelancer_read_id')->default(0);
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
            // One thread per job and freelancer; it carries on into the contract.
            $table->unique(['job_post_id', 'freelancer_id']);
            $table->index(['client_id', 'last_message_at']);
            $table->index(['freelancer_id', 'last_message_at']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
            $table->index(['conversation_id', 'id']);
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('event', 60);
            $table->boolean('in_app')->default(true);
            $table->boolean('email')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'event']);
        });
    }

    public function down(): void
    {
        foreach (['notification_preferences', 'messages', 'conversations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
