<?php

namespace App\Observers;

use App\Models\Category;
use App\Services\Catalog\CategoryTreeCache;
use Illuminate\Validation\ValidationException;

class CategoryObserver
{
    public function saving(Category $category): void
    {
        if ($category->wouldCreateCycle($category->parent_id)) {
            throw ValidationException::withMessages([
                'parent_id' => 'A category cannot be moved under itself or one of its descendants.',
            ]);
        }

        if ($category->parent_id !== null) {
            $parent = Category::query()->find($category->parent_id);
            $category->depth = $parent !== null ? $parent->depth + 1 : 0;
        } else {
            $category->depth = 0;
        }
    }

    public function created(Category $category): void
    {
        $path = $this->computePath($category);
        $depth = substr_count($path, '/');

        $category->forceFill([
            'path' => $path,
            'depth' => $depth,
        ])->saveQuietly();

        app(CategoryTreeCache::class)->forget();
    }

    public function updated(Category $category): void
    {
        if ($category->wasChanged('parent_id')) {
            $oldPath = (string) $category->getOriginal('path');
            $newPath = $this->computePath($category);
            $newDepth = substr_count($newPath, '/');

            $category->forceFill([
                'path' => $newPath,
                'depth' => $newDepth,
            ])->saveQuietly();

            if ($oldPath !== '' && $oldPath !== $newPath) {
                $descendants = Category::withTrashed()
                    ->where('path', 'like', $oldPath.'/%')
                    ->get();

                foreach ($descendants as $descendant) {
                    $updatedPath = $newPath.substr((string) $descendant->path, strlen($oldPath));
                    $descendant->forceFill([
                        'path' => $updatedPath,
                        'depth' => substr_count($updatedPath, '/'),
                    ])->saveQuietly();
                }
            }
        }

        app(CategoryTreeCache::class)->forget();
    }

    public function deleted(Category $category): void
    {
        app(CategoryTreeCache::class)->forget();
    }

    public function restored(Category $category): void
    {
        app(CategoryTreeCache::class)->forget();
    }

    protected function computePath(Category $category): string
    {
        if ($category->parent_id === null) {
            return (string) $category->id;
        }

        $parent = Category::query()->find($category->parent_id);

        if ($parent === null || $parent->path === '') {
            return (string) $category->id;
        }

        return "{$parent->path}/{$category->id}";
    }
}
