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

        return Cache::remember($cacheKey, now()->addMinutes(30), function () use ($params) {
            $response = Http::baseUrl(config('services.hotpepper.base_url'))
                ->timeout(10)
                ->retry(2, 500)
                ->get('/gourmet/v1/', [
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
        });
    }
}