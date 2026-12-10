<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Partner model: null = inherit (site -> company -> client); nothing set anywhere = no accruals
        Schema::table('clients', function (Blueprint $table) {
            $table->string('partner_model', 16)->nullable()->after('hash');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->string('partner_model', 16)->nullable();
            $table->string('billing_mode', 20)->nullable();

            // Director Curator as a real person (the old free-text `ubo` stays as history)
            $table->foreignId('curator_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('curator_monthly_fee', 10, 2)->nullable();
            $table->string('curator_fee_currency', 3)->default('EUR');
            $table->date('curator_fee_start')->nullable();
        });

        Schema::table('websites', function (Blueprint $table) {
            $table->string('partner_model', 16)->nullable();
            $table->string('billing_mode', 20)->nullable();
            $table->date('delivered_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn(['partner_model', 'billing_mode', 'delivered_at']);
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('curator_user_id');
            $table->dropColumn(['partner_model', 'billing_mode', 'curator_monthly_fee', 'curator_fee_currency', 'curator_fee_start']);
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('partner_model');
        });
    }
};
