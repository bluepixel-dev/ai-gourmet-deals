<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AiQueryParser;
use App\Services\HotPepperClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class RestaurantController extends Controller
{
    /** 現在地検索で範囲を指定しなかったときの値（3 = 1000m） */
    private const DEFAULT_RANGE = 3;

    public function search(Request $request, HotPepperClient $client): JsonResponse
    {
        $validated = $request->validate([
            'keyword' => ['nullable', 'string', 'max:100'],
            'count'   => ['nullable', 'integer', 'min:1', 'max:100'],
            'lat'     => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng'     => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
            // ホットペッパーの検索範囲：1=300m, 2=500m, 3=1000m, 4=2000m, 5=3000m
            'range'   => ['nullable', 'integer', 'between:1,5'],
        ]);

        $results = $client->searchGourmet([
            ...array_filter([
                'keyword' => $validated['keyword'] ?? null,
                'count'   => $validated['count'] ?? 10,
            ]),
            // array_filter に入れると緯度・経度の 0 が消えるので、外で合わせる
            ...$this->locationParams($validated),
        ]);

        return response()->json($this->formatResults($results));
    }

    /**
     * 現在地検索のパラメータを作る（緯度・経度がなければ空）
     *
     * 座標は小数第3位（約100m）に丸める。近くにいる人同士でキャッシュを共有でき、
     * 利用者の正確な位置を外部APIやキャッシュキーに残さずに済む。
     */
    private function locationParams(array $validated): array
    {
        if (! isset($validated['lat'], $validated['lng'])) {
            return [];
        }

        return [
            'lat'   => round((float) $validated['lat'], 3),
            'lng'   => round((float) $validated['lng'], 3),
            'range' => (int) ($validated['range'] ?? self::DEFAULT_RANGE),
        ];
    }

    public function aiSearch(Request $request, AiQueryParser $parser, HotPepperClient $client): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'max:200'],
        ]);

        try {
            $conditions = $parser->parse($validated['q']);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => '検索条件の解析に失敗しました'], 502);
        }

        $results = $client->searchGourmet([...$conditions, 'count' => 10]);

        $budgetLabel = collect($client->budgets())
            ->firstWhere('code', $conditions['budget'] ?? null)['name'] ?? null;

        return response()->json([
            'conditions'   => $conditions,
            'budget_label' => $budgetLabel,
            ...$this->formatResults($results),
        ]);
    }

    private function formatResults(array $results): array
    {
        return [
            'total' => (int) ($results['results_available'] ?? 0),
            'shops' => collect($results['shop'] ?? [])->map(fn (array $shop) => [
                'id'         => $shop['id'],
                'name'       => $shop['name'],
                'address'    => $shop['address'],
                'station'    => $shop['station_name'] ?? null,
                'genre'      => $shop['genre']['name'] ?? null,
                'budget'     => $shop['budget']['name'] ?? null,
                'catch'      => $shop['catch'] ?? null,
                'photo'      => $shop['photo']['pc']['l'] ?? null,
                'url'        => $shop['urls']['pc'] ?? null,
                'lat'        => isset($shop['lat']) ? (float) $shop['lat'] : null,
                'lng'        => isset($shop['lng']) ? (float) $shop['lng'] : null,
                // ホットペッパーAPIは 0=あり / 1=なし（直感と逆なので bool に変換）
                'has_coupon' => (int) ($shop['ktai_coupon'] ?? 1) === 0,
                'coupon_url' => $shop['coupon_urls']['sp'] ?? null,
            ])->values(),
        ];
    }
}