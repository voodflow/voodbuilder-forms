<?php

declare(strict_types=1);

namespace Voodflow\VoodbuilderForms\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Voodflow\VoodbuilderForms\Models\BuilderForm;

/**
 * Secure storage for file / signature field values.
 */
final class FormUploadService
{
    /**
     * @return array{path: string, disk: string, original: string, mime: string, size: int}|null
     */
    public function store(BuilderForm $form, string $fieldName, UploadedFile $file): ?array
    {
        if (! $file->isValid()) {
            return null;
        }

        $maxKb = (int) config('voodbuilder-forms.uploads.max_kb', 5120);
        if ($file->getSize() > $maxKb * 1024) {
            return null;
        }

        $allowed = config('voodbuilder-forms.uploads.mimes', []);
        if (! is_array($allowed) || $allowed === []) {
            return null;
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === '' || ! in_array($ext, $allowed, true)) {
            return null;
        }

        $disk = (string) config('voodbuilder-forms.uploads.disk', 'local');
        $dir = trim((string) config('voodbuilder-forms.uploads.directory', 'voodbuilder-forms/uploads'), '/');
        $path = $dir.'/'.$form->getKey().'/'.Str::ulid().'.'.$ext;

        Storage::disk($disk)->put($path, file_get_contents($file->getRealPath()) ?: '');

        return [
            'path' => $path,
            'disk' => $disk,
            'original' => mb_substr($file->getClientOriginalName(), 0, 255),
            'mime' => (string) $file->getMimeType(),
            'size' => (int) $file->getSize(),
        ];
    }

    /**
     * Store a data-URL signature (png/jpeg only).
     *
     * @return array{path: string, disk: string, original: string, mime: string, size: int}|null
     */
    public function storeDataUrl(BuilderForm $form, string $fieldName, string $dataUrl): ?array
    {
        if (! preg_match('#^data:image/(png|jpeg);base64,(.+)$#', $dataUrl, $m)) {
            return null;
        }

        $binary = base64_decode($m[2], true);
        if ($binary === false || $binary === '') {
            return null;
        }

        $maxKb = (int) config('voodbuilder-forms.uploads.max_kb', 5120);
        if (strlen($binary) > $maxKb * 1024) {
            return null;
        }

        $ext = $m[1] === 'jpeg' ? 'jpg' : 'png';
        $disk = (string) config('voodbuilder-forms.uploads.disk', 'local');
        $dir = trim((string) config('voodbuilder-forms.uploads.directory', 'voodbuilder-forms/uploads'), '/');
        $path = $dir.'/'.$form->getKey().'/'.Str::ulid().'.'.$ext;

        Storage::disk($disk)->put($path, $binary);

        return [
            'path' => $path,
            'disk' => $disk,
            'original' => $fieldName.'.'.$ext,
            'mime' => 'image/'.$m[1],
            'size' => strlen($binary),
        ];
    }
}
