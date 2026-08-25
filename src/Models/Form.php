<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Voodflow\Vforms\Support\FormAccess;
use Voodflow\Vforms\Support\FormPublicLocale;
use Voodflow\Vforms\Support\FormRuleAst;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\FormTranslation;

class Form extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $table = 'vforms';

    protected $fillable = [
        'name',
        'slug',
        'locale',
        'translation_group_id',
        'description',
        'enabled',
        'schema',
        'workflow_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'schema' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Form $form): void {
            if (blank($form->locale)) {
                $form->locale = FormPublicLocale::default();
            }

            if (blank($form->translation_group_id)) {
                $form->translation_group_id = (string) Str::uuid();
            }
        });

        static::saved(function (Form $form): void {
            if (! $form->wasChanged('schema')) {
                return;
            }

            FormTranslation::syncAccessSettingsToSiblings($form);
        });
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class, 'form_id');
    }

    /**
     * @return HasMany<FormEmbedToken, $this>
     */
    public function embedTokens(): HasMany
    {
        return $this->hasMany(FormEmbedToken::class, 'form_id');
    }

    /**
     * Linked locale versions (same translation group), excluding this row.
     *
     * @return HasMany<Form, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(self::class, 'translation_group_id', 'translation_group_id')
            ->whereKeyNot($this->getKey());
    }

    public function translationFor(string $locale): ?self
    {
        if ($this->locale === $locale) {
            return $this;
        }

        if (blank($this->translation_group_id)) {
            return null;
        }

        return static::query()
            ->where('translation_group_id', $this->translation_group_id)
            ->where('locale', $locale)
            ->first();
    }

    /** @return list<string> */
    public function translationLocaleCodes(): array
    {
        if (blank($this->translation_group_id)) {
            return [strtoupper((string) $this->locale)];
        }

        return static::query()
            ->where('translation_group_id', $this->translation_group_id)
            ->orderBy('locale')
            ->pluck('locale')
            ->map(fn (string $locale): string => strtoupper($locale))
            ->values()
            ->all();
    }

    /** @return list<string> */
    public function otherTranslationLocaleCodes(): array
    {
        if (blank($this->translation_group_id)) {
            return [];
        }

        return static::query()
            ->where('translation_group_id', $this->translation_group_id)
            ->where('locale', '!=', $this->locale)
            ->orderBy('locale')
            ->pluck('locale')
            ->map(fn (string $locale): string => strtoupper($locale))
            ->values()
            ->all();
    }

    /**
     * All form IDs in this translation group (for analytics / capacity).
     *
     * @return list<string>
     */
    public function translationGroupFormIds(): array
    {
        $key = $this->getKey();

        if (! $this->exists || blank($this->translation_group_id)) {
            return $key !== null && $key !== '' ? [(string) $key] : [];
        }

        return static::query()
            ->where('translation_group_id', $this->translation_group_id)
            ->pluck('id')
            ->map(fn (mixed $id): string => (string) $id)
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function normalizedSchema(): array
    {
        $schema = is_array($this->schema) ? $this->schema : [];

        return array_replace_recursive(FormSchemaDefaults::schema(), $schema);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function fields(): array
    {
        $fields = $this->normalizedSchema()['fields'] ?? [];

        return is_array($fields) ? array_values($fields) : [];
    }

    /**
     * Form rules AST (IF → THEN). Replaces legacy schema.checks.
     *
     * @return list<array<string, mixed>>
     */
    public function rules(): array
    {
        return FormRuleAst::fromSchema($this->normalizedSchema());
    }

    /**
     * @deprecated Use rules() — kept as alias during transition
     *
     * @return list<array<string, mixed>>
     */
    public function checks(): array
    {
        return $this->rules();
    }

    /**
     * @return array<string, mixed>
     */
    public function settings(): array
    {
        $settings = $this->normalizedSchema()['settings'] ?? [];

        return is_array($settings) ? $settings : [];
    }

    public function storeSubmissions(): bool
    {
        return (bool) ($this->settings()['store_submissions'] ?? true);
    }

    public function availableInEditor(): bool
    {
        return FormAccess::availableInEditor($this);
    }

    public function fillableInAdmin(): bool
    {
        return FormAccess::fillableInAdmin($this);
    }
}
