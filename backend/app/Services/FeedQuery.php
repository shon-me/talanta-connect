<?php

namespace App\Services;

use App\Models\Campaing;
use Illuminate\Database\Eloquent\Builder;

class FeedQuery
{
    /** @param array{search?: string, brand_category_id?: int} $filters */
    public function query(array $filters = []): Builder
    {
        $query = Campaing::query()
            ->where('status', 'active')
            ->with([
                'brand:id,public_id,user_id,bio',
                'brand.user:id,name,user_image',
                'brand.brandCategories:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function (Builder $campaignQuery) use ($search): void {
                $campaignQuery
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('brand.user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['brand_category_id'])) {
            $categoryId = $filters['brand_category_id'];
            $query->whereHas('brand.brandCategories', fn (Builder $categoryQuery) => $categoryQuery->whereKey($categoryId));
        }

        return $query;
    }
}
