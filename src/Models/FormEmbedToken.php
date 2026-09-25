<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class FormEmbedToken extends Model
{
    use HasUuids;

    protected $table = 'vforms_embed_tokens';

    protected $fillable = [
        'form_id',
        'name',
        'token',
        'allowed_origin',
        'enabled',
        'last_used_at',
        'uses_count',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'last_used_at' => 'datetime',
            'uses_count' => 'integer',
        ];
    }

    public static function generateToken(): string
    {
        return Str::lower(Str::random(48));
    }

    /**
     * Masked secret for admin lists (never show the full token in tables).
     */
    public function maskedToken(): string
    {
        $token = (string) ($this->token ?? '');
        if ($token === '') {
            return '';
        }

        $visible = min(4, strlen($token));

        return str_repeat('•', max(0, strlen($token) - $visible)) . substr($token, -$visible);
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    /**
     * @return HasMany<FormSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class, 'embed_token_id');
    }

    /**
     * Record token activity. Embed page loads increment uses_count; submits only refresh last_used_at.
     */
    public function markUsed(bool $incrementUses = true): void
    {
        if ($incrementUses) {
            $this->newQuery()->whereKey($this->getKey())->increment('uses_count', 1, [
                'last_used_at' => now(),
            ]);
        } else {
            $this->newQuery()->whereKey($this->getKey())->update([
                'last_used_at' => now(),
            ]);
        }

        $this->refresh();
    }
}
