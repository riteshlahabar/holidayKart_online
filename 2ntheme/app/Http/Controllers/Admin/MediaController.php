<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\MediaService;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    protected $mediaService;

    public function __construct(MediaService $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    public function index(Request $request)
    {
        $currentFolder = $request->get('folder', '/');
        $mediaFiles = Media::where('folder', $currentFolder)->latest()->get();
        
        $folders = Media::distinct()->pluck('folder')->toArray();
        if (!in_array('/', $folders)) {
            array_unshift($folders, '/');
        }
        $folders = array_unique($folders);

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'files' => $mediaFiles,
                'folders' => $folders,
                'currentFolder' => $currentFolder
            ]);
        }

        return view('admin.media.index', compact('mediaFiles', 'folders', 'currentFolder'))
            ->with('files', $mediaFiles);
    }

    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240',
            'folder' => 'nullable|string',
        ]);

        $folder = $request->get('folder', '/');
        $media = $this->mediaService->upload($request->file('file'), $folder);

        if ($this->wantsJsonResponse($request)) {
            return response()->json([
                'success' => true,
                'media' => $media,
            ]);
        }

        return back()->with('success', 'File uploaded successfully.');
    }

    public function destroy($id, Request $request)
    {
        $this->mediaService->delete($id);

        if ($this->wantsJsonResponse($request)) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', 'File deleted successfully.');
    }

    private function wantsJsonResponse(Request $request): bool
    {
        return $request->ajax() || $request->wantsJson() || $request->get('ajax') == 1;
    }
}
