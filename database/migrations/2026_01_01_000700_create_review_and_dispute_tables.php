<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewee_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 2000);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->unique(['contract_id', 'reviewer_id']);
            $table->index(['reviewee_id', 'published_at']);
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained()->restrictOnDelete();
            $table->foreignId('milestone_id')->constrained()->restrictOnDelete();
            $table->foreignId('opened_by')->constrained('users')->restrictOnDelete();
            $table->string('reason', 3000);
            $table->string('status', 20)->default('open');
            $table->string('outcome', 20)->nullable();
            $table->unsignedBigInteger('freelancer_amount_minor')->nullable();
            $table->string('resolution_note', 3000)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'id']);
        });

        Schema::create('dispute_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dispute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('body', 3000);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['dispute_comments', 'disputes', 'reviews'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
