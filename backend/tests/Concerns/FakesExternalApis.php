<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Http;

/**
 * 外部API（Claude・ホットペッパー）の偽のレスポンスを用意する
 */
trait FakesExternalApis
{
    /** Claude が Tool Use で $input を返したことにする */
    protected function fakeClaude(array $input): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'type' => 'message',
                'role' => 'assistant',
                'content' => [[
                    'type' => 'tool_use',
                    'id' => 'toolu_test',
                    'name' => 'search_restaurants',
                    'input' => $input,
                ]],
                'stop_reason' => 'tool_use',
            ]),
        ]);
    }

    /** ホットペッパーの予算マスタ（実際の形式に合わせた一部） */
    protected function fakeHotPepperBudgets(): void
    {
        Http::fake([
            'webservice.recruit.co.jp/hotpepper/budget/*' => Http::response([
                'results' => ['budget' => [
                    ['code' => 'B009', 'name' => '～500円'],
                    ['code' => 'B010', 'name' => '501～1000円'],
                    ['code' => 'B002', 'name' => '2001～3000円'],
                    ['code' => 'B003', 'name' => '3001～4000円'],
                    ['code' => 'B008', 'name' => '4001～5000円'],
                    ['code' => 'B014', 'name' => '30001円～'],
                ]],
            ]),
        ]);
    }

    /** ホットペッパーのグルメサーチが $shops を返したことにする */
    protected function fakeHotPepperShops(array $shops): void
    {
        Http::fake([
            'webservice.recruit.co.jp/hotpepper/gourmet/*' => Http::response([
                'results' => [
                    'results_available' => count($shops),
                    'shop' => $shops,
                ],
            ]),
        ]);
    }

    /** テスト用の店舗データ（必要な項目だけ上書きできる） */
    protected function shop(array $overrides = []): array
    {
        return array_replace_recursive([
            'id' => 'J000000001',
            'name' => 'テスト居酒屋 渋谷店',
            'address' => '東京都渋谷区道玄坂1-1-1',
            'station_name' => '渋谷',
            'lat' => 35.6580339,
            'lng' => 139.7016358,
            'genre' => ['name' => '居酒屋'],
            'budget' => ['name' => '3001～4000円'],
            'catch' => '完全個室あり',
            'photo' => ['pc' => ['l' => 'https://imgfp.hotp.jp/test.jpg']],
            'urls' => ['pc' => 'https://www.hotpepper.jp/strJ000000001/'],
            'ktai_coupon' => 0,
            'coupon_urls' => ['sp' => 'https://www.hotpepper.jp/strJ000000001/scoupon/'],
        ], $overrides);
    }
}