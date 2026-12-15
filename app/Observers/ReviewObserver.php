<?php

namespace App\Observers;

use App\Models\Review;

class ReviewObserver
{
    public function saved(Review $review): void
    {
        $this->syncProductStats($review);
    }

    public function deleted(Review $review): void
    {
        $this->syncProductStats($review);
    }

    protected function syncProductStats(Review $review): void
    {
        $product = $review->product;
        if (! $product) {
            return;
        }

        $stats = $product->reviews()
            ->where('is_approved', true)
            ->selectRaw('COUNT(*) as cnt, COALESCE(AVG(rating), 0) as avg_rating')
            ->first();

        $product->update([
            'reviews_count' => (int) ($stats->cnt ?? 0),
            'rating_avg' => round((float) ($stats->avg_rating ?? 0), 1),
        ]);
    }
}
