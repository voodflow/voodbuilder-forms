<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vforms_submissions')) {
            return;
        }

        Schema::create('vforms_submissions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignUuid('form_id')
                ->constrained('vforms')
                ->cascadeOnDelete();
            $table->string('status')->default('received'); // received | passed | blocked | processed | failed
            /** Raw posted values keyed by field name. */
            $table->json('payload');
            /**
             * Lookup enrichment: field => { value, label, meta }.
             * Used by CheckEngine and Voodflow FormGateNode.
             */
            $table->json('resolved')->nullable();
            /** Ordered list of check results for audit / analytics. */
            $table->json('check_log')->nullable();
            $table->string('locale', 16)->nullable();
            $table->string('page_path')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->uuid('workflow_run_id')->nullable()->index();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['form_id', 'created_at']);
            $table->index(['form_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vforms_submissions');
    }
};
