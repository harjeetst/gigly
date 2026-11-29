<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
        });

        Schema::create('job_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->text('description');
            $table->string('budget_type', 10);
            $table->unsignedBigInteger('budget_min_minor');
            $table->unsignedBigInteger('budget_max_minor');
            $table->char('currency', 3)->default('USD');
            $table->string('experience_level', 20);
            $table->date('deadline')->nullable();
            $table->string('status', 20)->default('draft');
            $table->unsignedInteger('lock_version')->default(0);
            $table->unsignedInteger('bids_count')->default(0);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Browse: newest published first, optionally by category or budget.
            $table->index(['status', 'published_at', 'id']);
            $table->index(['status', 'category_id', 'published_at']);
            $table->index(['status', 'budget_max_minor', 'id']);
            $table->index(['client_id', 'status']);
        });

        Schema::create('job_post_skill', function (Blueprint $table) {
            $table->foreignId('job_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained()->cascadeOnDelete();
            $table->primary(['job_post_id', 'skill_id']);
            $table->index(['skill_id', 'job_post_id']);
        });

        Schema::create('saved_jobs', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('job_post_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->primary(['user_id', 'job_post_id']);
        });

        Schema::create('job_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('freelancer_id')->constrained('users')->cascadeOnDelete();
            $table->string('message', 1000)->nullable();
            $table->timestamps();
            $table->unique(['job_post_id', 'freelancer_id']);
            $table->index('freelancer_id');
        });
    }

    public function down(): void
    {
        foreach (['job_invitations', 'saved_jobs', 'job_post_skill', 'job_posts', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
