<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Voodflow\Vforms\Enums\SubmissionStatus;

class FormSubmission extends Model
{
    use HasUuids;

    protected $table = 'vforms_submissions';

    protected $fillable = [
        'form_id',
        'submission_number',
        'status',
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
}
