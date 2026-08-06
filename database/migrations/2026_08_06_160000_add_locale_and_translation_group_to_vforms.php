<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('vforms')) {
            return;
        }

        Schema::table('vforms', function (Blueprint $table): void {
            if (! Schema::hasColumn('vforms', 'locale')) {
                $table->string('locale', 12)->default('en')->after('slug')->index();
            }

            if (! Schema::hasColumn('vforms', 'translation_group_id')) {
                $table->uuid('translation_group_id')->nullable()->after('locale')->index();
            }
        });

        // DummyJSON / existing English samples: one group per row, default locale en.
        DB::table('vforms')
            ->where(function ($query): void {
                $query->whereNull('locale')->orWhere('locale', '');
            })
            ->update(['locale' => 'en']);

        DB::table('vforms')
            ->whereNull('translation_group_id')
            ->orderBy('id')
            ->lazyById()
            ->each(function (object $row): void {
                DB::table('vforms')
                    ->where('id', $row->id)
                    ->update(['translation_group_id' => (string) Str::uuid()]);
            });

        Schema::table('vforms', function (Blueprint $table): void {
            $indexes = collect(Schema::getIndexes('vforms'))
                ->pluck('name')
                ->all();

            if (in_array('vforms_slug_locale_unique', $indexes, true)) {
                return;
            }

            if (in_array('vforms_slug_unique', $indexes, true)) {
                $table->dropUnique('vforms_slug_unique');
            } else {
                foreach ($indexes as $indexName) {
                    if (! is_string($indexName) || ! str_contains($indexName, 'slug') || str_contains($indexName, 'locale')) {
                        continue;
                    }

                    $table->dropUnique($indexName);

                    break;
                }
            }

            $table->unique(['slug', 'locale'], 'vforms_slug_locale_unique');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('vforms')) {
            return;
        }

        Schema::table('vforms', function (Blueprint $table): void {
            $indexes = collect(Schema::getIndexes('vforms'))
                ->pluck('name')
                ->all();

            if (in_array('vforms_slug_locale_unique', $indexes, true)) {
                $table->dropUnique('vforms_slug_locale_unique');
            }

            if (! in_array('vforms_slug_unique', $indexes, true)) {
                $table->unique('slug', 'vforms_slug_unique');
            }

            if (Schema::hasColumn('vforms', 'translation_group_id')) {
                $table->dropColumn('translation_group_id');
            }

            if (Schema::hasColumn('vforms', 'locale')) {
                $table->dropColumn('locale');
            }
        });
    }
};
