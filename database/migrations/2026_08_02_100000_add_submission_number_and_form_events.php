<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('voodbuilder_form_submissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('voodbuilder_form_submissions', 'submission_number')) {
                $table->unsignedBigInteger('submission_number')->nullable()->after('form_id');
                $table->unique(['form_id', 'submission_number']);
            }
        });

        if (! Schema::hasTable('voodbuilder_form_events')) {
            Schema::create('voodbuilder_form_events', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('form_id')
                    ->constrained('voodbuilder_forms')
                    ->cascadeOnDelete();
                $table->uuid('submission_id')->nullable()->index();
                $table->string('event', 64);
                $table->json('payload')->nullable();
                $table->string('channel', 16)->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamps();

                $table->index(['form_id', 'event', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('voodbuilder_form_events');

        Schema::table('voodbuilder_form_submissions', function (Blueprint $table): void {
            if (Schema::hasColumn('voodbuilder_form_submissions', 'submission_number')) {
                $table->dropUnique(['form_id', 'submission_number']);
                $table->dropColumn('submission_number');
            }
        });
    }
};
