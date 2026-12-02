<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Support\Str;

class MediaService
{
    public function upload($file, $folder = '/')
    {
        $originalName = $file->getClientOriginalName();
        $filename = time() . '_' . Str::random(5) . '.' . $file->getClientOriginalExtension();
        $mimeType = $file->getClientMimeType() ?? $file->getMimeType();
        $fileSize = $file->getSize() ?: 0;

        $folder = '/' . trim($folder, '/');
        $folderPath = 'uploads' . ($folder === '/' ? '' : $folder);
        $destinationPath = public_path($folderPath);

        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }

        $file->move($destinationPath, $filename);

        $filepath = $folderPath . '/' . $filename;

        return Media::create([
            'filename' => $originalName,
            'filepath' => $filepath,
            'mime_type' => $mimeType,
            'size' => $fileSize,
            'folder' => $folder,
        ]);
    }

    public function delete($id)
    {
        $media = Media::findOrFail($id);
        $fullPath = public_path($media->filepath);
        if (file_exists($fullPath)) {
            @unlink($fullPath);
        }
        return $media->delete();
    }
}
