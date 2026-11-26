<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCollectionRequest;
use App\Http\Requests\UpdateCollectionRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;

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

    public function store(StoreCollectionRequest $request, User $user): JsonResponse
    {
        $validated = $request->validated();

        $mediaId = $validated['media_id'];

        if ($user->media()->where('media.id', $mediaId)->exists()) {
            return response()->json([
                'message' => 'Media sudah ada di dalam koleksi pengguna.',
                'errors' => [
                    'media_id' => ['Media yang sama tidak dapat ditambahkan dua kali ke koleksi yang sama.'],
                ],
            ], 409);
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

    public function update(UpdateCollectionRequest $request, User $user, Media $media): JsonResponse
    {
        if (! $user->media()->where('media.id', $media->id)->exists()) {
            return response()->json([
                'message' => 'Media tidak ditemukan di dalam koleksi pengguna.',
            ], 404);
        }

        $validated = $request->validated();

        $user->media()->updateExistingPivot($media->id, $validated);
        $updatedMedia = $user->media()->where('media.id', $media->id)->first();

        return response()->json([
            'message' => 'Koleksi media berhasil diperbarui.',
            'data' => new MediaResource($updatedMedia),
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
