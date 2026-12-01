<?php

namespace App\Services;

use App\Models\Creator;
use Illuminate\Database\Eloquent\Builder;

class CreatorSearchQuery
{
    /** @param array{search?: string, category_id?: int} $filters */
    public function query(array $filters = []): Builder
    {
        $query = Creator::query()
            ->with(['user:id,name', 'creatorCategories:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $creatorQuery) use ($search): void {
                $creatorQuery
                    ->where('bio', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('creatorCategories', fn (Builder $categoryQuery) => $categoryQuery->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['category_id'])) {
            $query->whereHas('creatorCategories', fn (Builder $categoryQuery) => $categoryQuery->whereKey($filters['category_id']));
        }

        return $query;
    }
}
