<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vforms')) {
            return;
        }

        Schema::create('vforms', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('description')->nullable();
            $table->boolean('enabled')->default(true);
            /**
             * Canonical form definition:
             * fields[], steps[], checks[], settings{} — see FormSchemaDefaults.
             */
            $table->json('schema');
            /** Optional Voodflow workflow id triggered after a successful submit. */
            $table->uuid('workflow_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vforms');
    }
};
