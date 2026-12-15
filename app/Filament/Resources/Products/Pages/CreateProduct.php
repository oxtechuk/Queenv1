<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\Schemas\ProductForm;
use App\Models\Product;
use App\Services\ProductVariantGenerator;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Arr;

/**
 * @property Product $record
 */
class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    /**
     * @var list<string>
     */
    protected array $pendingImages = [];

    /**
     * @var array{colors: list<int>, sizes: list<int>, stock: int}
     */
    protected array $pendingVariants = ['colors' => [], 'sizes' => [], 'stock' => 0];

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->pendingImages = array_values(Arr::wrap(Arr::pull($data, 'new_images')));
        $this->pendingVariants = [
            'colors' => array_map('intval', Arr::wrap(Arr::pull($data, 'generator_colors'))),
            'sizes' => array_map('intval', Arr::wrap(Arr::pull($data, 'generator_sizes'))),
            'stock' => (int) Arr::pull($data, 'generator_stock', 0),
        ];

        $data['slug'] = ProductForm::ensureSlug($data);

        return $data;
    }

    protected function afterCreate(): void
    {
        foreach ($this->pendingImages as $index => $path) {
            $this->record->images()->create([
                'path' => $path,
                'type' => $index === 0 ? 'front' : 'other',
                'sort_order' => $index,
            ]);
        }

        if ($this->pendingVariants['colors'] !== [] && $this->pendingVariants['sizes'] !== []) {
            app(ProductVariantGenerator::class)->generate(
                $this->record,
                $this->pendingVariants['colors'],
                $this->pendingVariants['sizes'],
                $this->pendingVariants['stock'],
            );
        }
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('edit', ['record' => $this->record]);
    }
}
