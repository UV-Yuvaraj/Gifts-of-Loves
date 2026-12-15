<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/** Creates WebP copies of a product image in 300 / 800 / 1600 px (ARCHITECTURE.md §7.2). */
class ResizeProductImage implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const WIDTHS = [300, 800, 1600];

    public function __construct(public string $path) {}

    public static function pathFor(string $path, int $width): string
    {
        $info = pathinfo($path);
        $dir = ($info['dirname'] ?? '.') !== '.' ? $info['dirname'].'/' : '';

        return "{$dir}resized/{$info['filename']}-{$width}.webp";
    }

    public function handle(): void
    {
        $disk = Storage::disk('public');
        $extension = strtolower(pathinfo($this->path, PATHINFO_EXTENSION));

        if (! $disk->exists($this->path)
            || ! in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)
            || ! function_exists('imagewebp')) {
            return;
        }

        $manager = new ImageManager(new Driver);

        foreach (self::WIDTHS as $width) {
            $image = $manager->read($disk->path($this->path));
            $image->scaleDown(width: $width);
            $disk->put(self::pathFor($this->path, $width), (string) $image->toWebp(quality: 82));
        }
    }
}
