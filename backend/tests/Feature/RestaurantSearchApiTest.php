<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\FakesExternalApis;
use Tests\TestCase;

class RestaurantSearchApiTest extends TestCase
{
    use FakesExternalApis;

    /** ホットペッパーに送られた検索リクエストを1件取り出す */
    private function sentGourmetRequest(): Request
    {
        $recorded = Http::recorded(
            fn (Request $request) => str_contains($request->url(), '/gourmet/v1/')
        );

        $this->assertCount(1, $recorded);

        return $recorded[0][0];
    }

    #[Test]
    public function 現在地で検索すると丸めた座標と範囲をホットペッパーに渡す(): void
    {
        $this->fakeHotPepperShops([$this->shop()]);

        $this->getJson('/api/restaurants?lat=35.6580339&lng=139.7016358&range=2')
            ->assertOk();

        $request = $this->sentGourmetRequest();
        $this->assertSame('35.658', (string) $request['lat']);
        $this->assertSame('139.702', (string) $request['lng']);
        $this->assertSame('2', (string) $request['range']);
    }

    #[Test]
    public function 範囲を指定しないときは1000mで検索する(): void
    {
        $this->fakeHotPepperShops([$this->shop()]);

        $this->getJson('/api/restaurants?lat=35.658&lng=139.701')->assertOk();

        $this->assertSame('3', (string) $this->sentGourmetRequest()['range']);
    }

    #[Test]
    public function 座標を指定しないときは位置のパラメータを送らない(): void
    {
        $this->fakeHotPepperShops([$this->shop()]);

        $this->getJson('/api/restaurants?keyword=渋谷')->assertOk();

        $request = $this->sentGourmetRequest();
        $this->assertFalse(isset($request['lat']));
        $this->assertFalse(isset($request['lng']));
        $this->assertFalse(isset($request['range']));
    }

    #[Test]
    public function 店舗の緯度と経度を返す(): void
    {
        $this->fakeHotPepperShops([$this->shop()]);

        $this->getJson('/api/restaurants?lat=35.658&lng=139.701')
            ->assertOk()
            ->assertJsonPath('shops.0.lat', 35.6580339)
            ->assertJsonPath('shops.0.lng', 139.7016358);
    }

    public static function invalidLocations(): array
    {
        return [
            '緯度が範囲外'     => ['lat=91&lng=139.7', 'lat'],
            '経度が範囲外'     => ['lat=35.6&lng=181', 'lng'],
            '緯度が数値でない' => ['lat=abc&lng=139.7', 'lat'],
            '経度だけ指定'     => ['lng=139.7', 'lat'],
            '緯度だけ指定'     => ['lat=35.6', 'lng'],
            '範囲が6'          => ['lat=35.6&lng=139.7&range=6', 'range'],
            '範囲が0'          => ['lat=35.6&lng=139.7&range=0', 'range'],
        ];
    }

    #[Test]
    #[DataProvider('invalidLocations')]
    public function 不正な位置の指定は422を返し外部APIを呼ばない(string $query, string $field): void
    {
        Http::fake();

        $this->getJson("/api/restaurants?{$query}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        Http::assertNothingSent();
    }
}
