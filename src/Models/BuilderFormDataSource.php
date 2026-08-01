<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Voodflow\VoodbuilderForms\Enums\DataSourceDriver;

class BuilderFormDataSource extends Model
{
    use HasUuids;

    protected $table = 'voodbuilder_form_data_sources';

    protected $fillable = [
        'name',
        'slug',
        'driver',
        'enabled',
        'config',
        'description',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'config' => 'array',
            'driver' => DataSourceDriver::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function driverConfig(): array
    {
        return is_array($this->config) ? $this->config : [];
    }
}
