<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Individual terms of one person; no row = the standard terms from config/partners.php
        Schema::create('payout_terms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('one_time_fee', 10, 2)->nullable();
            $table->decimal('monthly_fee', 10, 2)->nullable();
            $table->string('currency', 3)->default('EUR');
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'valid_from']);
        });

        // Bookkeeping lines: what a person is owed. Never edited afterwards: corrections are separate lines.
        Schema::create('accruals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 24); // website_one_time, website_monthly, curator_monthly, adjustment
            $table->foreignId('website_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->date('period'); // first day of the month the line belongs to
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('EUR');
            $table->string('status', 12)->default('accrued'); // accrued, paid, cancelled
            $table->string('dedupe_key')->nullable()->unique(); // makes the monthly run safe to repeat
            $table->string('note')->nullable();
            $table->json('meta')->nullable(); // how the amount was calculated
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['user_id', 'period']);
            $table->index(['status', 'period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accruals');
        Schema::dropIfExists('payout_terms');
    }
};
