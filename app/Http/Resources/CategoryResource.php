<?php

namespace App\Http\Resources;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $image = Banner::resolveUrl($this->image);
        if (! $image && $this->relationLoaded('products')) {
            $image = $this->products->first()?->images?->first()?->url;
        }

        return [
            'slug' => $this->slug,
            'name' => $this->name_ar,
            'nameEn' => $this->name_en ?: $this->name_ar,
            'desc' => $this->description,
            'color' => $this->color_key,
            'image' => $image,
            'heroImage' => Banner::resolveUrl($this->hero_image),
        ];
    }
}
