<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductCollection extends JsonResource
{
    public function __construct(LengthAwarePaginator $paginator)
    {
        parent::__construct($paginator);
    }

    public function toArray(Request $request): array
    {
        /** @var LengthAwarePaginator $paginator */
        $paginator = $this->resource;

        return [
            'items' => ProductResource::collection($paginator->getCollection())->resolve($request),
            'total' => $paginator->total(),
            'page' => $paginator->currentPage(),
            'perPage' => $paginator->perPage(),
            'pages' => max(1, $paginator->lastPage()),
        ];
    }
}
