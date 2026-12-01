<?php

namespace App\Services;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Builder;

class BrandSearchQuery
{
    /** @param array{search?: string, category_id?: int} $filters */
    public function query(array $filters = []): Builder
    {
        $query = Brand::query()
            ->with(['user:id,name', 'brandCategories:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $brandQuery) use ($search): void {
                $brandQuery
                    ->where('bio', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('brandCategories', fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['category_id'])) {
            $query->whereHas('brandCategories', fn (Builder $categoryQuery) => $categoryQuery->whereKey($filters['category_id']));
        }

        return $query;
    }
}
