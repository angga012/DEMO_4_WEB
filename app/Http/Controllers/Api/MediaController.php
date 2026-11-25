<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Media::query();

        $keyword = $request->query('search') ?? $request->query('title');
        if (!empty($keyword)) {
            $query->where('title', 'like', '%' . $keyword . '%');
        }

        $media = $query->latest()->get();

        return response()->json([
            'message' => 'Daftar katalog media FlipPlay.',
            'data' => MediaResource::collection($media),
        ]);
    }

    public function store(StoreMediaRequest $request): JsonResponse
    {
        $media = Media::create($request->validated());

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke katalog.',
            'data' => new MediaResource($media),
        ], 201);
    }

    public function show(Media $medium): JsonResponse
    {
        $medium->load('users');

        return response()->json([
            'message' => 'Detail media FlipPlay.',
            'data' => new MediaResource($medium),
        ]);
    }

    public function update(UpdateMediaRequest $request, Media $medium): JsonResponse
    {
        $medium->update($request->validated());

        return response()->json([
            'message' => 'Data media berhasil diperbarui.',
            'data' => new MediaResource($medium),
        ]);
    }

    public function destroy(Media $medium): JsonResponse
    {
        $medium->delete();

        return response()->json([
            'message' => 'Media berhasil dihapus dari katalog.',
        ]);
    }
}
