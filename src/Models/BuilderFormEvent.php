<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BuilderFormEvent extends Model
{
    use HasUuids;

    protected $table = 'voodbuilder_form_events';

    protected $fillable = [
        'form_id',
        'submission_id',
        'event',
        'payload',
        'channel',
        'ip_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    /**
     * @return BelongsTo<BuilderForm, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(BuilderForm::class, 'form_id');
    }
}
