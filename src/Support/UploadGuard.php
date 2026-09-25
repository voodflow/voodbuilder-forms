<?php

declare(strict_types=1);

namespace Voodflow\Vforms\Support;

/**
 * Pure upload validation helpers shared by file + signature storage.
 */
final class UploadGuard
{
    /**
     * @param  list<string>|array<int, mixed>  $allowed
     */
    public static function isAllowedExtension(string $extension, array $allowed): bool
    {
        $ext = strtolower(ltrim($extension, '.'));

        if ($ext === '' || $allowed === []) {
            return false;
        }

        foreach ($allowed as $candidate) {
            if (! is_string($candidate)) {
                continue;
            }
            if ($ext === strtolower(ltrim($candidate, '.'))) {
                return true;
            }
        }

        return false;
    }

    public static function isWithinSizeLimit(int $bytes, int $maxKb): bool
    {
        if ($bytes < 0 || $maxKb <= 0) {
            return false;
        }

        return $bytes <= ($maxKb * 1024);
    }

    /**
     * Parse a signature data-URL. Returns null when the payload is not a PNG/JPEG image.
     *
     * @return array{ext: string, mime: string, binary: string}|null
     */
    public static function parseSignatureDataUrl(string $dataUrl): ?array
    {
        if ($dataUrl === '' || str_contains($dataUrl, "\0")) {
            return null;
        }

        if (! preg_match('#^data:image/(png|jpeg);base64,([A-Za-z0-9+/=\r\n]+)$#', $dataUrl, $m)) {
            return null;
        }

        $binary = base64_decode($m[2], true);
        if ($binary === false || $binary === '') {
            return null;
        }

        return [
            'ext' => $m[1] === 'jpeg' ? 'jpg' : 'png',
            'mime' => 'image/' . $m[1],
            'binary' => $binary,
        ];
    }

    /**
     * Reject path traversal / absolute paths in field names used for storage metadata.
     */
    public static function isSafeFieldName(string $fieldName): bool
    {
        return (bool) preg_match('/^[a-zA-Z0-9_.-]{1,64}$/', $fieldName);
    }
}
