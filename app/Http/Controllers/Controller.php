<?php

namespace App\Http\Controllers;

use App\Services\ImageService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;

    /** Default rows per page for every admin index listing. */
    protected const PAGINATION = 10;

    /**
     * Store an uploaded image on the public disk (downscaled + recompressed by
     * ImageService) and return its relative path.
     */
    protected function uploadImage(UploadedFile $image, string $folder, ?string $name = null): string
    {
        return app(ImageService::class)->store($image, $folder, $name);
    }

    /** Delete stored files, ignoring nulls/empties. */
    protected function deleteFiles(array $paths): void
    {
        Storage::disk('public')->delete(array_filter($paths));
    }
}
