<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Builder;

class BrandSearchQuery
{
    /** @param array{search?: string, category_id?: int, category_ids?: int[]} $filters */
    public function query(array $filters = []): Builder
    {
        $categoryIds = $filters['category_ids'] ?? (isset($filters['category_id']) ? [$filters['category_id']] : []);
        $query = Brand::query()
            ->with(['user:id,name,user_image', 'brandCategories:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $brandQuery) use ($search, $categoryIds): void {
                $brandQuery
                    ->where('bio', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('brandCategories', function (Builder $categoryQuery) use ($search, $categoryIds): void {
                        $categoryQuery->where('name', 'like', "%{$search}%");
                        if ($categoryIds) {
                            $categoryQuery->whereKey($categoryIds);
                        }
                    });
            });
        }

        if ($categoryIds) {
            $query->whereHas('brandCategories', fn (Builder $categoryQuery) => $categoryQuery->whereKey($categoryIds));
        }

        return $query;
    }
}
