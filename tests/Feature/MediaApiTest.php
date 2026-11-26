<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MediaApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_crud_endpoints_return_expected_statuses_and_data(): void
    {
        $created = $this->postJson('/api/media', [
            'title' => 'First media',
            'type' => 'anime',
            'genre' => 'Adventure',
            'status' => 'upcoming',
            'rating' => 10,
        ]);

        $created->assertCreated()
            ->assertJsonPath('data.title', 'First media');

        $mediaId = $created->json('data.id');

        $this->getJson('/api/media')
            ->assertOk()
            ->assertJsonPath('data.0.id', $mediaId);

        $this->getJson("/api/media/{$mediaId}")
            ->assertOk()
            ->assertJsonPath('data.id', $mediaId);

        $this->patchJson("/api/media/{$mediaId}", ['title' => 'Updated media'])
            ->assertOk()
            ->assertJsonPath('data.title', 'Updated media');

        $this->deleteJson("/api/media/{$mediaId}")
            ->assertOk();

        $this->getJson("/api/media/{$mediaId}")
            ->assertNotFound();
    }

    public function test_media_validation_returns_422_for_invalid_data(): void
    {
        $this->postJson('/api/media', [
            'title' => 'Invalid media',
            'type' => 'anime',
            'genre' => 'Drama',
            'status' => 'hiatus',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_collection_attach_update_detach_and_failure_paths(): void
    {
        $user = User::factory()->create();
        $media = $this->createMedia('Collection media');
        $collectionUrl = "/api/users/{$user->id}/collection";

        $this->postJson($collectionUrl, [
            'media_id' => $media->id,
            'collection_status' => 'planned',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user_collection.collection_status', 'planned');

        $this->getJson("/api/media/{$media->id}")
            ->assertOk()
            ->assertJsonPath('data.collected_by_users.0.id', $user->id);

        $this->postJson($collectionUrl, ['media_id' => $media->id])
            ->assertConflict()
            ->assertJsonValidationErrors(['media_id']);

        $this->patchJson("{$collectionUrl}/{$media->id}", [
            'collection_status' => 'completed',
            'user_rating' => 9,
        ])
            ->assertOk()
            ->assertJsonPath('data.user_collection.collection_status', 'completed')
            ->assertJsonPath('data.user_collection.user_rating', 9);

        $this->getJson($collectionUrl)
            ->assertOk()
            ->assertJsonPath('data.0.user_collection.collection_status', 'completed');

        $this->deleteJson("{$collectionUrl}/{$media->id}")
            ->assertOk();

        $this->deleteJson("{$collectionUrl}/{$media->id}")
            ->assertNotFound();
    }

    public function test_collection_validation_returns_422_for_unknown_media(): void
    {
        $user = User::factory()->create();

        $this->postJson("/api/users/{$user->id}/collection", ['media_id' => 999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['media_id']);
    }

    private function createMedia(string $title): Media
    {
        return Media::create([
            'title' => $title,
            'type' => 'anime',
            'genre' => 'Adventure',
        ]);
    }
}
