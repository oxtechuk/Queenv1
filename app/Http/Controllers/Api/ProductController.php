<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Resources\ProductCollection;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ReviewResource;
use App\Models\Product;
use App\Services\ProductQuery;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProductController extends Controller
{
    public function index(ProductIndexRequest $request, ProductQuery $query): ProductCollection
    {
        return new ProductCollection($query->paginate($request->validated()));
    }

    public function show(string $slug): ProductResource
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->with(['fabric', 'categories', 'variants.color', 'variants.size', 'images.color'])
            ->firstOrFail();

        return new ProductResource($product);
    }

    public function reviews(string $slug): AnonymousResourceCollection
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->firstOrFail();

        $reviews = $product->reviews()
            ->with('product')
            ->where('is_approved', true)
            ->latest('created_at')
            ->get();

        return ReviewResource::collection($reviews);
    }
}
