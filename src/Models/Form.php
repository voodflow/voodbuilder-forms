<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Voodflow\Vforms\Support\FormSchemaDefaults;
use Voodflow\Vforms\Support\FormAccess;

class Form extends Model
{
    use HasUuids;
    use SoftDeletes;

    protected $table = 'vforms';

    protected $fillable = [
        'name',
        'slug',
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
     * @return list<array<string, mixed>>
     */
    public function checks(): array
    {
        $checks = $this->normalizedSchema()['checks'] ?? [];

        return is_array($checks) ? array_values($checks) : [];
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
