<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Format;
use Intervention\Image\ImageManager;

class ImageOptimizationService
{
    private ImageManager $manager;

    public function __construct()
    {
        $this->manager = ImageManager::usingDriver(Driver::class);
    }

    /**
     * Konversi upload foto villa menjadi 2 berkas WebP (large & thumb) di disk public.
     *
     * @return array{path:string, thumb_path:string}
     */
    public function storeVillaPhoto(UploadedFile $file, int $villaId): array
    {
        $uuid = (string) Str::uuid();
        $largePath = "villas/{$villaId}/{$uuid}.webp";
        $thumbPath = "villas/{$villaId}/{$uuid}-thumb.webp";

        $largeImage = $this->manager
            ->decodePath($file->getRealPath())
            ->orient()
            ->scaleDown(width: 1600);

        $largeBytes = (string) $largeImage->encodeUsingFormat(Format::WEBP, quality: 82);

        $thumbImage = $this->manager
            ->decodePath($file->getRealPath())
            ->orient()
            ->scaleDown(width: 640);

        $thumbBytes = (string) $thumbImage->encodeUsingFormat(Format::WEBP, quality: 80);

        Storage::disk('public')->put($largePath, $largeBytes);
        Storage::disk('public')->put($thumbPath, $thumbBytes);

        return [
            'path' => $largePath,
            'thumb_path' => $thumbPath,
        ];
    }

    public function deleteVillaFiles(?string $path, ?string $thumbPath): void
    {
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        if ($thumbPath && Storage::disk('public')->exists($thumbPath)) {
            Storage::disk('public')->delete($thumbPath);
        }
    }
}
