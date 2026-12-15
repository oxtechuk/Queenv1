<?php

namespace App\Http\Controllers\Api\Me;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WishlistController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $products = $request->user()
            ->wishlistProducts()
            ->where('status', 'active')
            ->with(['fabric', 'categories', 'variants.color', 'variants.size', 'images.color'])
            ->get();

        return ProductResource::collection($products);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'productId' => ['required', 'integer', 'exists:products,id'],
        ]);

        $request->user()->wishlistProducts()->syncWithoutDetaching([$data['productId']]);

        return response()->json([
            'ids' => $request->user()->wishlistProducts()->pluck('products.id'),
        ]);
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        $request->user()->wishlistProducts()->detach($product->id);

        return response()->json([
            'ids' => $request->user()->wishlistProducts()->pluck('products.id'),
        ]);
    }
}
