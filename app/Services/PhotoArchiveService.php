<?php

namespace App\Services;

use App\Enums\FieldType;
use App\Models\Order;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/** "Download all photos (ZIP)" on the admin order page (ARCHITECTURE.md §7.3). */
class PhotoArchiveService
{
    /** Builds the ZIP and returns its absolute path (delete it after sending). */
    public function build(Order $order): string
    {
        $order->loadMissing('items.personalizations');

        $dir = storage_path('app/tmp');
        File::ensureDirectoryExists($dir);
        $zipPath = $dir.'/'.$order->order_number.'-photos-'.Str::random(6).'.zip';

        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create the ZIP file.');
        }

        $disk = Storage::disk('local'); // private storage
        $added = 0;

        foreach ($order->items as $i => $item) {
            $itemFolder = sprintf('%02d-%s', $i + 1, Str::slug($item->product_name).($item->variant_label ? '-'.Str::slug($item->variant_label) : ''));

            foreach ($item->personalizations as $p) {
                if ($p->type !== FieldType::Photo) {
                    continue;
                }

                foreach (array_values($p->file_paths ?? []) as $n => $path) {
                    if (! $disk->exists($path)) {
                        continue;
                    }

                    $ext = pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg';
                    $zip->addFromString("{$itemFolder}/".Str::slug($p->field_label).'/'.sprintf('%02d', $n + 1).".{$ext}", $disk->get($path));
                    $added++;
                }
            }

            // Texts (names, messages) alongside the photos, so the maker has everything in one place.
            $texts = $item->personalizations->filter(fn ($p) => $p->type !== FieldType::Photo && filled($p->value_text));

            if ($texts->isNotEmpty()) {
                $zip->addFromString("{$itemFolder}/personalization.txt", $texts
                    ->map(fn ($p) => "{$p->field_label}: {$p->value_text}")
                    ->prepend("{$item->product_name} × {$item->qty}".($item->variant_label ? " ({$item->variant_label})" : ''))
                    ->implode(PHP_EOL));
            }
        }

        $zip->close();

        if ($added === 0) {
            @unlink($zipPath);

            throw new RuntimeException('No photo files were found for this order.');
        }

        return $zipPath;
    }
}
