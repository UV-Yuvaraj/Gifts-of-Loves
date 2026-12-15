<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItemPersonalization;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a customer's private photo to a signed-in admin.
 * Photos never get a public URL (ARCHITECTURE.md §12).
 */
class OrderPhotoController extends Controller
{
    public function __invoke(OrderItemPersonalization $personalization, int $index): StreamedResponse
    {
        abort_unless(auth('admin')->user()?->canManage('orders'), 403);

        $path = ($personalization->file_paths ?? [])[$index] ?? null;

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
