<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vforms_submissions', function (Blueprint $table): void {
            if (! Schema::hasColumn('vforms_submissions', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('form_id')->index();
            }
        });

        Schema::table('vforms', function (Blueprint $table): void {
            if (! Schema::hasColumn('vforms', 'deleted_at')) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void
    {
        Schema::table('vforms_submissions', function (Blueprint $table): void {
            if (Schema::hasColumn('vforms_submissions', 'user_id')) {
                $table->dropColumn('user_id');
            }
        });

        Schema::table('vforms', function (Blueprint $table): void {
            if (Schema::hasColumn('vforms', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });
    }
};
