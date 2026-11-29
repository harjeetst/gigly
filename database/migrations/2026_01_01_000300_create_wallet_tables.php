<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const IMMUTABLE = ['ledger_transactions', 'ledger_entries'];

    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->restrictOnDelete();
            $table->char('currency', 3)->default('USD');
            $table->timestamps();
        });

        Schema::create('ledger_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wallet_id')->nullable()->constrained()->restrictOnDelete();
            // "user:{id}" or "system"; a nullable wallet_id could not enforce uniqueness.
            $table->string('owner_key', 40);
            $table->string('type', 30);
            $table->char('currency', 3);
            $table->bigInteger('balance')->default(0);
            $table->boolean('allow_negative')->default(false);
            $table->timestamps();
            $table->unique(['owner_key', 'type', 'currency']);
        });

        Schema::create('ledger_transactions', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('type', 30)->index();
            $table->string('idempotency_key', 160)->unique();
            $table->char('fingerprint', 64);
            $table->nullableMorphs('reference');
            $table->string('description')->nullable();
            $table->timestamp('created_at')->index();
        });

        Schema::create('ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ledger_transaction_id')->constrained()->restrictOnDelete();
            $table->foreignId('ledger_account_id')->constrained()->restrictOnDelete();
            $table->bigInteger('amount');
            $table->bigInteger('balance_after');
            $table->char('currency', 3);
            $table->timestamp('created_at');
            // Statement queries: one account, newest first.
            $table->index(['ledger_account_id', 'id']);
        });

        Schema::create('payout_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('status', 20)->default('requested');
            $table->text('destination');
            $table->string('idempotency_key', 160)->unique();
            $table->string('gateway_reference')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index(['status', 'id']);
        });

        // Defence in depth: the database itself refuses to rewrite history.
        foreach (self::IMMUTABLE as $table) {
            foreach (['update', 'delete'] as $event) {
                DB::unprepared("CREATE TRIGGER {$table}_no_{$event} BEFORE ".strtoupper($event)." ON {$table} FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '{$table} is append-only'");
            }
        }
    }

    public function down(): void
    {
        foreach (['payout_requests', 'ledger_entries', 'ledger_transactions', 'ledger_accounts', 'wallets'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
