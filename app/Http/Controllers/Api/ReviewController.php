<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReviewResource;
use App\Models\Review;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ReviewController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $reviews = Review::query()
            ->with('product')
            ->where('is_approved', true)
            ->latest('created_at')
            ->limit(12)
            ->get();

        return ReviewResource::collection($reviews);
    }
}
