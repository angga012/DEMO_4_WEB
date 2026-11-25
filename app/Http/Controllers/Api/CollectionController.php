<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function index(User $user): JsonResponse
    {
        $collection = $user
            ->media()
            ->latest('media_user.created_at')
            ->get();

        return response()->json([
            'message' => 'Daftar koleksi media pengguna.',
            'data' => MediaResource::collection($collection),
        ]);
    }

    public function store(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'media_id' => ['required', 'integer', 'exists:media,id'],
            'collection_status' => ['nullable', 'string', 'in:planned,in_progress,completed,dropped'],
            'progress' => ['nullable', 'integer', 'min:0'],
            'user_rating' => ['nullable', 'numeric', 'min:0', 'max:10'],
        ]);

        $mediaId = $validated['media_id'];

        if ($user->media()->where('media.id', $mediaId)->exists()) {
            return response()->json([
                'message' => 'Media sudah ada di dalam koleksi pengguna.',
                'errors' => [
                    'media_id' => ['Media yang sama tidak dapat ditambahkan dua kali ke koleksi yang sama.'],
                ],
            ], 422);
        }

        $user->media()->attach($mediaId, [
            'collection_status' => $validated['collection_status'] ?? 'planned',
            'progress' => $validated['progress'] ?? 0,
            'user_rating' => $validated['user_rating'] ?? null,
        ]);

        $attachedMedia = $user->media()->where('media.id', $mediaId)->first();

        return response()->json([
            'message' => 'Media berhasil ditambahkan ke koleksi.',
            'data' => new MediaResource($attachedMedia),
        ], 201);
    }

    public function update(Request $request, User $user, Media $media): JsonResponse
    {
        if (! $user->media()->where('media.id', $media->id)->exists()) {
            return response()->json([
                'message' => 'Media tidak ditemukan di dalam koleksi pengguna.',
            ], 404);
        }

        $validated = $request->validate([
            'collection_status' => ['sometimes', 'string', 'in:planned,in_progress,completed,dropped'],
            'progress' => ['sometimes', 'integer', 'min:0'],
            'user_rating' => ['nullable', 'numeric', 'min:0', 'max:10'],
        ]);

        $user->media()->updateExistingPivot($media->id, $validated);
        $updatedMedia = $user->media()->where('media.id', $media->id)->first();

        return response()->json([
            'message' => 'Koleksi media berhasil diperbarui.',
            'data' => new MediaResource($updatedMedia),
            'user_collection' => [
                'collection_status' => $updatedMedia->pivot->collection_status,
                'progress' => $updatedMedia->pivot->progress,
                'user_rating' => $updatedMedia->pivot->user_rating,
            ],
        ]);
    }

    public function destroy(User $user, Media $media): JsonResponse
    {
        if (! $user->media()->where('media.id', $media->id)->exists()) {
            return response()->json([
                'message' => 'Media tidak ditemukan di dalam koleksi pengguna.',
            ], 404);
        }

        $user->media()->detach($media->id);

        return response()->json([
            'message' => 'Media berhasil dihapus dari koleksi.',
        ]);
    }
}
