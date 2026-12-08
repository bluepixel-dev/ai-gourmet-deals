<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\FakesExternalApis;
use Tests\TestCase;

class AiSearchApiTest extends TestCase
{
    use FakesExternalApis;

    private const URL = '/api/ai-search?q=渋谷で予算4000円、クーポンある店';

    private function fakeAllApis(): void
    {
        $this->fakeClaude(['keyword' => '渋谷', 'budget_max' => 4000, 'coupon' => true]);
        $this->fakeHotPepperBudgets();
        $this->fakeHotPepperShops([
            $this->shop(['id' => 'J001', 'ktai_coupon' => 0]),
            $this->shop(['id' => 'J002', 'ktai_coupon' => 1]),
        ]);
    }

    #[Test]
    public function 自然文で検索すると条件と店舗一覧を返す(): void
    {
        $this->fakeAllApis();

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonPath('conditions.keyword', '渋谷')
            ->assertJsonPath('conditions.budget', 'B003')
            ->assertJsonPath('budget_label', '3001～4000円')
            ->assertJsonPath('total', 2)
            ->assertJsonCount(2, 'shops')
            ->assertJsonPath('shops.0.has_coupon', true)
            ->assertJsonPath('shops.1.has_coupon', false);

        // ホットペッパーには「クーポンあり（0）」で問い合わせている
        Http::assertSent(fn ($request) =>
            str_contains($request->url(), '/gourmet/')
            && isset($request['ktai_coupon'])
            && (string) $request['ktai_coupon'] === '0'
        );
    }

    #[Test]
    public function 検索文がないと422を返す(): void
    {
        $this->getJson('/api/ai-search')
            ->assertStatus(422)
            ->assertJsonValidationErrors('q');
    }

    #[Test]
    public function AIのAPIが失敗したら502を返す(): void
    {
        Sleep::fake(); // リトライの待ち時間をスキップ
        Http::fake(['api.anthropic.com/*' => Http::response([], 500)]);

        $this->getJson(self::URL)
            ->assertStatus(502)
            ->assertJsonPath('message', '検索条件の解析に失敗しました');
    }

    #[Test]
    public function リクエストが1分間に10回を超えると429を返す(): void
    {
        $this->fakeAllApis();

        for ($i = 0; $i < 10; $i++) {
            $this->getJson(self::URL)->assertOk();
        }

        $this->getJson(self::URL)->assertStatus(429);
    }

    #[Test]
    public function サイト全体で1日の上限を超えると429とメッセージを返す(): void
    {
        config(['services.anthropic.daily_limit' => 2]);
        $this->fakeAllApis();

        $this->getJson(self::URL)->assertOk();
        $this->getJson(self::URL)->assertOk();

        $this->getJson(self::URL)
            ->assertStatus(429)
            ->assertJsonPath('message', '本日の検索回数の上限に達しました。明日またお試しください。');
    }

    #[Test]
    public function 許可していないオリジンにはCORSで許可を与えない(): void
    {
        $this->fakeAllApis();

        $this->withHeaders(['Origin' => 'http://localhost:3000'])
            ->getJson(self::URL)
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

        // 許可していないオリジンには、そのオリジンを許可するヘッダーを返さない
        // （ブラウザはヘッダーの値と自分のオリジンを比べ、一致しなければブロックする）
        $response = $this->withHeaders(['Origin' => 'https://evil.example.com'])
            ->getJson(self::URL);

        $this->assertNotSame(
            'https://evil.example.com',
            $response->headers->get('Access-Control-Allow-Origin')
        );
    }
}