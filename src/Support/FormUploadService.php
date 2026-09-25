<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Voodflow\Vforms\Models\Form;

/**
 * Secure storage for file / signature field values.
 */
final class FormUploadService
{
    /**
     * @return array{path: string, disk: string, original: string, mime: string, size: int}|null
     */
    public function store(Form $form, string $fieldName, UploadedFile $file): ?array
    {
        if (! UploadGuard::isSafeFieldName($fieldName) || ! $file->isValid()) {
            return null;
        }

        $maxKb = (int) config('vforms.uploads.max_kb', 5120);
        if (! UploadGuard::isWithinSizeLimit((int) $file->getSize(), $maxKb)) {
            return null;
        }

        $allowed = config('vforms.uploads.mimes', []);
        if (! is_array($allowed)) {
            return null;
        }

        $ext = strtolower((string) $file->getClientOriginalExtension());
        if (! UploadGuard::isAllowedExtension($ext, $allowed)) {
            return null;
        }

        $disk = (string) config('vforms.uploads.disk', 'local');
        $dir = trim((string) config('vforms.uploads.directory', 'vforms/uploads'), '/');
        $path = $dir . '/' . $form->getKey() . '/' . Str::ulid() . '.' . $ext;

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
    public function storeDataUrl(Form $form, string $fieldName, string $dataUrl): ?array
    {
        if (! UploadGuard::isSafeFieldName($fieldName)) {
            return null;
        }

        $parsed = UploadGuard::parseSignatureDataUrl($dataUrl);
        if ($parsed === null) {
            return null;
        }

        $maxKb = (int) config('vforms.uploads.max_kb', 5120);
        if (! UploadGuard::isWithinSizeLimit(strlen($parsed['binary']), $maxKb)) {
            return null;
        }

        $disk = (string) config('vforms.uploads.disk', 'local');
        $dir = trim((string) config('vforms.uploads.directory', 'vforms/uploads'), '/');
        $path = $dir . '/' . $form->getKey() . '/' . Str::ulid() . '.' . $parsed['ext'];

        Storage::disk($disk)->put($path, $parsed['binary']);

        return [
            'path' => $path,
            'disk' => $disk,
            'original' => $fieldName . '.' . $parsed['ext'],
            'mime' => $parsed['mime'],
            'size' => strlen($parsed['binary']),
        ];
    }
}
