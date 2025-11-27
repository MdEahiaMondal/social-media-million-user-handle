<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadService
{
    /**
     * Upload a file to the specified disk and directory.
     *
     * @param UploadedFile $file
     * @param string $directory
     * @param string $disk
     * @return string The path to the uploaded file
     */
    public function upload(UploadedFile $file, string $directory = 'uploads', string $disk = 'public'): string
    {
        // Generate unique filename
        $filename = $this->generateUniqueFilename($file);

        // Store the file
        $path = $file->storeAs($directory, $filename, $disk);

        return $path;
    }

    /**
     * Upload an image with validation.
     *
     * @param UploadedFile $file
     * @param string $directory
     * @param int $maxSizeMB
     * @return string
     * @throws \Exception
     */
    public function uploadImage(UploadedFile $file, string $directory = 'images', int $maxSizeMB = 5): string
    {
        // Validate image
        $this->validateImage($file, $maxSizeMB);

        return $this->upload($file, $directory);
    }

    /**
     * Delete a file from storage.
     *
     * @param string $path
     * @param string $disk
     * @return bool
     */
    public function delete(string $path, string $disk = 'public'): bool
    {
        if (Storage::disk($disk)->exists($path)) {
            return Storage::disk($disk)->delete($path);
        }

        return false;
    }

    /**
     * Get the public URL for a file.
     *
     * @param string $path
     * @param string $disk
     * @return string
     */
    public function getUrl(string $path, string $disk = 'public'): string
    {
        return Storage::disk($disk)->url($path);
    }

    /**
     * Validate an image file.
     *
     * @param UploadedFile $file
     * @param int $maxSizeMB
     * @return void
     * @throws \Exception
     */
    protected function validateImage(UploadedFile $file, int $maxSizeMB): void
    {
        $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSizeBytes = $maxSizeMB * 1024 * 1024;

        if (!in_array($file->getMimeType(), $allowedMimes)) {
            throw new \Exception('Invalid image type. Only JPEG, PNG, GIF, and WebP are allowed.');
        }

        if ($file->getSize() > $maxSizeBytes) {
            throw new \Exception("Image size must not exceed {$maxSizeMB}MB.");
        }
    }

    /**
     * Generate a unique filename for the uploaded file.
     *
     * @param UploadedFile $file
     * @return string
     */
    protected function generateUniqueFilename(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension();
        $filename = Str::uuid() . '.' . $extension;

        return $filename;
    }

    /**
     * Check if a file exists in storage.
     *
     * @param string $path
     * @param string $disk
     * @return bool
     */
    public function exists(string $path, string $disk = 'public'): bool
    {
        return Storage::disk($disk)->exists($path);
    }

    /**
     * Get file size in bytes.
     *
     * @param string $path
     * @param string $disk
     * @return int
     */
    public function getSize(string $path, string $disk = 'public'): int
    {
        return Storage::disk($disk)->size($path);
    }
}
