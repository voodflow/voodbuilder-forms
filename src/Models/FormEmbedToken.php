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
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'last_used_at' => 'datetime',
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

        return str_repeat('•', max(0, strlen($token) - $visible)).substr($token, -$visible);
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

    public function markUsed(): void
    {
        $this->forceFill(['last_used_at' => now()])->saveQuietly();
    }
}
