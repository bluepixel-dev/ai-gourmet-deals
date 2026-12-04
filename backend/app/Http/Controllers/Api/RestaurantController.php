<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HotPepperClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RestaurantController extends Controller
{
    public function search(Request $request, HotPepperClient $client): JsonResponse
    {
        $validated = $request->validate([
            'keyword' => ['nullable', 'string', 'max:100'],
            'count'   => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $results = $client->searchGourmet(array_filter([
            'keyword' => $validated['keyword'] ?? null,
            'count'   => $validated['count'] ?? 10,
        ]));

        $shops = collect($results['shop'] ?? [])->map(fn (array $shop) => [
            'id'          => $shop['id'],
            'name'        => $shop['name'],
            'address'     => $shop['address'],
            'station'     => $shop['station_name'] ?? null,
            'genre'       => $shop['genre']['name'] ?? null,
            'budget'      => $shop['budget']['name'] ?? null,
            'catch'       => $shop['catch'] ?? null,
            'photo'       => $shop['photo']['pc']['l'] ?? null,
            'url'         => $shop['urls']['pc'] ?? null,
            // ホットペッパーAPIは 0=あり / 1=なし（直感と逆なので bool に変換）
            'has_coupon'  => (int) ($shop['ktai_coupon'] ?? 1) === 0,
            'coupon_url'  => $shop['coupon_urls']['sp'] ?? null,
        ]);

        return response()->json([
            'total' => (int) ($results['results_available'] ?? 0),
            'shops' => $shops,
        ]);
    }
}