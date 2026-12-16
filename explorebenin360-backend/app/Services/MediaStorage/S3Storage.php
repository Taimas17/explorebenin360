<?php

namespace App\Services\MediaStorage;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class S3Storage implements MediaStorage
{
    protected string $disk;
    protected ?string $cdnBaseUrl;

    public function __construct(string $disk = 's3')
    {
        $this->disk = $disk;
        $this->cdnBaseUrl = config('media.s3.cdn_base_url');
    }

    public function upload(UploadedFile $file, array $options = []): array
    {
        $path = Storage::disk($this->disk)->putFile($options['path'] ?? 'media', $file, 'public');
        if (!$path) {
            throw new \RuntimeException('Media storage failed');
        }
        $dimensions = str_starts_with((string) $file->getMimeType(), 'image/')
            ? @getimagesize($file->getRealPath()) : null;

        $url = $this->url($path);

        return [
            'url' => $url,
            'width' => $dimensions[0] ?? null,
            'height' => $dimensions[1] ?? null,
            'mime' => $file->getMimeType(),
            'size_bytes' => $file->getSize(),
            'provider' => $this->disk === 'public' ? 'local' : 's3',
            'metadata' => ['path' => $path],
        ];
    }

    public function url(string $pathOrId, array $options = []): string
    {
        if ($this->disk === 'public' && !$this->cdnBaseUrl) return config('app.frontend_url') . '/storage/' . ltrim($pathOrId, '/');
        $url = Storage::disk($this->disk)->url($pathOrId);
        if ($this->cdnBaseUrl) {
            $parsed = parse_url($url);
            $replaced = rtrim($this->cdnBaseUrl, '/') . ($parsed['path'] ?? '');
            return $replaced;
        }
        return $url;
    }
}
