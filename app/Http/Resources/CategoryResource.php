<?php

namespace App\Http\Resources;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name_ar,
            'desc' => $this->description,
            'color' => $this->color_key,
            'image' => Banner::resolveUrl($this->image),
            'heroImage' => Banner::resolveUrl($this->hero_image),
        ];
    }
}
