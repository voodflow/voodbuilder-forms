<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vforms_embed_tokens')) {
            Schema::create('vforms_embed_tokens', function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->foreignUuid('form_id')
                    ->constrained('vforms')
                    ->cascadeOnDelete();
                $table->string('name');
                $table->string('token', 64)->unique();
                $table->string('allowed_origin');
                $table->boolean('enabled')->default(true);
                $table->timestamp('last_used_at')->nullable();
                $table->timestamps();

                $table->index(['form_id', 'enabled']);
                $table->index(['form_id', 'allowed_origin']);
            });
        }

        Schema::table('vforms_submissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('vforms_submissions', 'source')) {
                $table->string('source', 32)->nullable()->after('status');
            }

            if (! Schema::hasColumn('vforms_submissions', 'embed_token_id')) {
                $table->foreignUuid('embed_token_id')
                    ->nullable()
                    ->after('source')
                    ->constrained('vforms_embed_tokens')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('vforms_submissions', 'embed_origin')) {
                $table->string('embed_origin')->nullable()->after('embed_token_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('vforms_submissions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('embed_token_id');
            $table->dropIndex(['form_id', 'source']);
            $table->dropColumn(['source', 'embed_origin']);
        });

        Schema::dropIfExists('vforms_embed_tokens');
    }
};
