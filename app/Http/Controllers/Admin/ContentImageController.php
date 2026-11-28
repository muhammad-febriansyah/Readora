<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreContentImageRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ContentImageController extends Controller
{
    /**
     * Store an image inserted into rich-text content and return its public URL.
     */
    public function __invoke(StoreContentImageRequest $request): JsonResponse
    {
        /** @var UploadedFile $image */
        $image = $request->file('image');
        $path = $image->store('content-images', 'public');

        abort_if($path === false, 500, 'Gambar gagal disimpan.');

        return response()->json(['url' => Storage::disk('public')->url($path)], 201);
    }
}
