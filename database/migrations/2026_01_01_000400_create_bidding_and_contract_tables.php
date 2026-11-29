<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bids', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('freelancer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->unsignedSmallInteger('delivery_days');
            $table->text('cover_letter');
            $table->json('milestones')->nullable();
            $table->string('status', 20)->default('submitted');
            $table->unsignedSmallInteger('connects_spent')->default(0);
            $table->timestamps();
            $table->unique(['job_post_id', 'freelancer_id']);
            $table->index(['job_post_id', 'status']);
            $table->index(['freelancer_id', 'status', 'id']);
            // "My bids" lists newest first without a status filter.
            $table->index(['freelancer_id', 'id']);
        });

        Schema::create('connect_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->integer('amount');
            $table->string('reason', 20);
            $table->string('key', 100)->unique();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['user_id', 'id']);
        });

        Schema::create('contracts', function (Blueprint $table) {
            $table->id();
            // Unique: a job can never result in two contracts, whatever the application does.
            $table->foreignId('job_post_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('bid_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('freelancer_id')->constrained('users')->restrictOnDelete();
            $table->string('title', 150);
            $table->unsignedBigInteger('total_minor');
            $table->char('currency', 3);
            // Snapshot: later fee changes do not alter agreed contracts.
            $table->unsignedSmallInteger('fee_bps');
            $table->string('status', 20)->default('pending_funding');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['client_id', 'status']);
            $table->index(['freelancer_id', 'status']);
        });

        Schema::create('milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('title', 150);
            $table->unsignedBigInteger('amount_minor');
            $table->char('currency', 3);
            $table->string('status', 20)->default('pending');
            $table->timestamp('funded_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('auto_release_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
            $table->unique(['contract_id', 'position']);
            // Scheduled auto-release scan.
            $table->index(['status', 'auto_release_at']);
        });

        Schema::create('milestone_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('milestone_id')->constrained()->cascadeOnDelete();
            $table->text('note');
            $table->text('revision_note')->nullable();
            $table->timestamps();
        });

        Schema::create('sagas', function (Blueprint $table) {
            $table->id();
            $table->string('type', 60);
            $table->string('key', 160)->unique();
            $table->morphs('reference');
            $table->string('state', 20)->default('running');
            $table->string('step', 40);
            $table->json('context')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
            $table->index(['type', 'state']);
        });
    }

    public function down(): void
    {
        foreach (['sagas', 'milestone_submissions', 'milestones', 'contracts', 'connect_transactions', 'bids'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
