<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vforms_embed_tokens') || Schema::hasColumn('vforms_embed_tokens', 'uses_count')) {
            return;
        }

        Schema::table('vforms_embed_tokens', function (Blueprint $table): void {
            $table->unsignedInteger('uses_count')->default(0)->after('last_used_at');
        });

        // Backfill from submissions already linked to each token.
        if (Schema::hasTable('vforms_submissions')) {
            $driver = Schema::getConnection()->getDriverName();
            if ($driver === 'sqlite') {
                DB::statement(
                    'UPDATE vforms_embed_tokens SET uses_count = (
                        SELECT COUNT(*) FROM vforms_submissions
                        WHERE vforms_submissions.embed_token_id = vforms_embed_tokens.id
                    )'
                );
            } else {
                DB::table('vforms_embed_tokens')->orderBy('id')->chunkById(100, function ($tokens): void {
                    foreach ($tokens as $token) {
                        $count = DB::table('vforms_submissions')
                            ->where('embed_token_id', $token->id)
                            ->count();
                        if ($count > 0) {
                            DB::table('vforms_embed_tokens')
                                ->where('id', $token->id)
                                ->update(['uses_count' => $count]);
                        }
                    }
                });
            }
        }
    }

    public function down(): void
    {
        Schema::table('vforms_embed_tokens', function (Blueprint $table): void {
            $table->dropColumn('uses_count');
        });
    }
};
