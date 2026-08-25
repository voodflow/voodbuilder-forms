<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vforms_data_sources')) {
            return;
        }

        Schema::create('vforms_data_sources', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('driver'); // http | eloquent | callback
            $table->boolean('enabled')->default(true);
            /**
             * Driver-specific config (URL, headers, model, columns, callback key…).
             * Never store secrets in plaintext long-term without app-level encryption.
             */
            $table->json('config');
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vforms_data_sources');
    }
};
