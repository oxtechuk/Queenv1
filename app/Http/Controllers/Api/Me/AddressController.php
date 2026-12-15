<?php

namespace App\Http\Controllers\Api\Me;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()
            ->addresses()
            ->with('city')
            ->orderByDesc('is_default')
            ->latest()
            ->get()
            ->map(fn (Address $a) => $this->formatAddress($a));

        return response()->json($addresses);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cityId' => ['required', 'integer', 'exists:shipping_cities,id'],
            'address' => ['required', 'string', 'max:500'],
            'isDefault' => ['boolean'],
        ]);

        $user = $request->user();
        if (! empty($data['isDefault'])) {
            $user->addresses()->update(['is_default' => false]);
        }

        $address = $user->addresses()->create([
            'city_id' => $data['cityId'],
            'address' => $data['address'],
            'is_default' => (bool) ($data['isDefault'] ?? false),
        ]);

        return response()->json($this->formatAddress($address->load('city')), 201);
    }

    public function update(Request $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'cityId' => ['sometimes', 'integer', 'exists:shipping_cities,id'],
            'address' => ['sometimes', 'string', 'max:500'],
            'isDefault' => ['sometimes', 'boolean'],
        ]);

        if (! empty($data['isDefault'])) {
            $request->user()->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
        }

        $address->update([
            'city_id' => $data['cityId'] ?? $address->city_id,
            'address' => $data['address'] ?? $address->address,
            'is_default' => $data['isDefault'] ?? $address->is_default,
        ]);

        return response()->json($this->formatAddress($address->load('city')));
    }

    public function destroy(Request $request, Address $address): JsonResponse
    {
        abort_unless($address->user_id === $request->user()->id, 403);
        $address->delete();

        return response()->json(['ok' => true]);
    }

    protected function formatAddress(Address $address): array
    {
        return [
            'id' => $address->id,
            'cityId' => $address->city_id,
            'city' => $address->city?->name_ar,
            'address' => $address->address,
            'isDefault' => (bool) $address->is_default,
        ];
    }
}
