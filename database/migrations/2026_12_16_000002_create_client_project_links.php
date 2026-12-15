<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One company can sit under several clients; partner terms are set per (company, client).
        Schema::create('client_project', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('partner_model', 16)->nullable(); // null = inherit from the client
            $table->decimal('percent_rate', 5, 3)->nullable(); // only a record of the agreement (e.g. 0.400 = 0.4% of turnover)
            $table->timestamps();

            $table->unique(['project_id', 'client_id']);
        });

        // Every company that already has a client gets its link; the company-wide model moves onto that link.
        $now = now();
        DB::table('projects')->whereNotNull('client_id')->orderBy('id')->each(function ($p) use ($now) {
            DB::table('client_project')->insert([
                'project_id' => $p->id,
                'client_id' => $p->client_id,
                'partner_model' => $p->partner_model,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        });
        DB::table('projects')->whereNotNull('partner_model')->update(['partner_model' => null]);

        // Our site (we build it, the client pays, the web manager earns) or the client's own site (nothing is charged).
        Schema::table('websites', function (Blueprint $table) {
            $table->string('kind', 10)->default('ours');
        });
    }

    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn('kind');
        });

        Schema::dropIfExists('client_project');
    }
};
