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

        return response()->json($this->formatResults($results));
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
                // ホットペッパーAPIは 0=あり / 1=なし（直感と逆なので bool に変換）
                'has_coupon' => (int) ($shop['ktai_coupon'] ?? 1) === 0,
                'coupon_url' => $shop['coupon_urls']['sp'] ?? null,
            ])->values(),
        ];
    }
}