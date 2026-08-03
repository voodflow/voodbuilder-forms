<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Voodflow\Vforms\Enums\SubmissionSource;
use Voodflow\Vforms\Enums\SubmissionStatus;

class FormSubmission extends Model
{
    use HasUuids;

    protected $table = 'vforms_submissions';

    protected $fillable = [
        'form_id',
        'user_id',
        'submission_number',
        'status',
        'source',
        'embed_token_id',
        'embed_origin',
        'payload',
        'resolved',
        'check_log',
        'locale',
        'page_path',
        'ip_hash',
        'user_agent',
        'workflow_run_id',
        'processed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'resolved' => 'array',
            'check_log' => 'array',
            'status' => SubmissionStatus::class,
            'source' => SubmissionSource::class,
            'processed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class, 'form_id');
    }

    /**
     * Authenticated submitter when the request had a logged-in user.
     *
     * @return BelongsTo<\Illuminate\Foundation\Auth\User, $this>
     */
    public function user(): BelongsTo
    {
        $userModel = config('auth.providers.users.model', \Illuminate\Foundation\Auth\User::class);

        return $this->belongsTo($userModel, 'user_id');
    }

    /**
     * @return BelongsTo<FormEmbedToken, $this>
     */
    public function embedToken(): BelongsTo
    {
        return $this->belongsTo(FormEmbedToken::class, 'embed_token_id');
    }
}
