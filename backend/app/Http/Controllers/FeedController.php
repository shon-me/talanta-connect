<?php

namespace App\Http\Controllers;

use App\Services\FeedQuery;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FeedController extends Controller
{
    public function index(Request $request, FeedQuery $feedQuery): LengthAwarePaginator
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:200'],
            'brand_category_id' => ['sometimes', 'integer', Rule::exists('brand_categories', 'id')],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $perPage = $filters['per_page'] ?? 15;
        unset($filters['per_page']);

        return $feedQuery->query($filters)->paginate($perPage);
    }
}
