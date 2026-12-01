<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    /**
     * Tải lên hình ảnh (jpg, png, webp, tối đa 2MB) và trả về URL công khai.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'folder' => ['nullable', 'string', 'in:avatars,courts,licenses,reviews,tournaments,general'],
        ]);

        $folder = $validated['folder'] ?? 'general';
        $path = $request->file('file')->store("uploads/{$folder}", 'public');

        return response()->json([
            'url' => asset("storage/{$path}"),
            'path' => $path,
        ], 201);
    }
}

