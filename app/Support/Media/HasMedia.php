<?php

namespace App\Support\Media;

use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Support\Facades\DB;

trait HasMedia
{
    /**
     * All attached media records via the mediables pivot table.
     */
    public function media(): MorphToMany
    {
        $mediaClass = 'Modules\\MediaManager\\Models\\Media';

        return $this->morphToMany($mediaClass, 'mediable', 'mediables')
            ->withPivot(['collection', 'sort_order'])
            ->withTimestamps()
            ->orderBy('mediables.sort_order');
    }

    /**
     * Attached media filtered to a specific collection.
     */
    public function mediaIn(string $collection = 'default'): MorphToMany
    {
        return $this->media()->wherePivot('collection', $collection);
    }

    /**
     * Attach one or more media IDs to the given collection.
     *
     * @param  int|array<int, int>  $mediaIds
     */
    public function attachMedia(int|array $mediaIds, string $collection = 'default'): void
    {
        $ids = array_values(array_unique((array) $mediaIds));
        $now = now();

        foreach ($ids as $index => $mediaId) {
            DB::table('mediables')->updateOrInsert(
                [
                    'media_id' => $mediaId,
                    'mediable_type' => $this->getMorphClass(),
                    'mediable_id' => $this->getKey(),
                    'collection' => $collection,
                ],
                [
                    'sort_order' => $index,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }

    /**
     * Replace all media in the given collection with the provided ordered IDs.
     *
     * @param  array<int, int>  $mediaIds
     */
    public function syncMedia(array $mediaIds, string $collection = 'default'): void
    {
        DB::table('mediables')
            ->where('mediable_type', $this->getMorphClass())
            ->where('mediable_id', $this->getKey())
            ->where('collection', $collection)
            ->delete();

        $this->attachMedia($mediaIds, $collection);
    }
}
