<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('vforms_model_integrations')) {
            return;
        }

        Schema::create('vforms_model_integrations', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('model_class')->unique();
            $table->string('model_alias')->nullable();
            /**
             * Shape:
             * {
             *   "essential": ["id", "name", …],
             *   "relations": [{ "name", "alias", "fields", "nested_relations": […] }]
             * }
             */
            $table->json('fields')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vforms_model_integrations');
    }
};
