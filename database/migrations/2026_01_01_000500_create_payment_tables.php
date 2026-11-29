<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('gateway', 20);
            $table->string('gateway_reference')->nullable()->unique();
            $table->string('gateway_intent')->nullable()->index();
            $table->string('idempotency_key', 160)->unique();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('status', 20)->default('pending');
            $table->foreignId('saga_id')->nullable()->constrained()->nullOnDelete();
            $table->text('checkout_url')->nullable();
            $table->timestamps();
            $table->index(['status', 'currency']);
            $table->index(['user_id', 'id']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('gateway_reference')->nullable()->unique();
            $table->string('idempotency_key', 160)->unique();
            $table->string('status', 20)->default('pending');
            $table->timestamps();
        });

        Schema::create('gateway_events', function (Blueprint $table) {
            $table->id();
            $table->string('gateway', 20);
            $table->string('event_id', 160);
            $table->string('type', 80);
            $table->longText('payload');
            $table->json('normalized');
            $table->string('status', 20)->default('received')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['gateway', 'event_id']);
        });

        Schema::create('gateway_dead_letters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gateway_event_id')->constrained()->cascadeOnDelete();
            $table->text('error');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['gateway_dead_letters', 'gateway_events', 'refunds', 'payments'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
