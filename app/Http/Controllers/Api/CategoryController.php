<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $categories = Category::query()
            ->where('is_active', true)
            ->with([
                'products' => fn ($q) => $q
                    ->where('status', 'active')
                    ->orderBy('featured_order')
                    ->orderBy('id')
                    ->with(['images' => fn ($iq) => $iq->orderBy('sort_order')]),
            ])
            ->orderBy('sort_order')
            ->get();

        return CategoryResource::collection($categories);
    }
}
