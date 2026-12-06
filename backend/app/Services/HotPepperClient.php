<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class HotPepperClient
{
    /**
     * グルメサーチAPIを呼び出す（同じ条件は30分キャッシュ）
     */
    public function searchGourmet(array $params): array
    {
        $cacheKey = 'hotpepper:gourmet:' . md5(json_encode($params));

        return Cache::remember($cacheKey, now()->addMinutes(30),
            fn () => $this->get('/gourmet/v1/', $params));
    }

    /**
     * 検索用ディナー予算マスタ（1日キャッシュ）
     *
     * @return array<int, array{code: string, name: string}>
     */
    public function budgets(): array
    {
        return Cache::remember('hotpepper:budgets', now()->addDay(),
            fn () => $this->get('/budget/v1/', [])['budget'] ?? []);
    }

    private function get(string $path, array $params): array
    {
        $response = Http::baseUrl(config('services.hotpepper.base_url'))
            ->timeout(10)
            ->retry(2, 500)
            ->get($path, [
                ...$params,
                'key' => config('services.hotpepper.key'),
                'format' => 'json',
            ])
            ->throw()
            ->json();

        if (isset($response['results']['error'])) {
            throw new RuntimeException(
                $response['results']['error'][0]['message'] ?? 'HotPepper API error'
            );
        }

        return $response['results'];
    }
}