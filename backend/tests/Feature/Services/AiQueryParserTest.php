<?php

namespace Tests\Feature\Services;

use App\Services\AiQueryParser;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\FakesExternalApis;
use Tests\TestCase;

class AiQueryParserTest extends TestCase
{
    use FakesExternalApis;

    public static function budgetProvider(): array
    {
        return [
            '500円 →「～500円」'              => [500, 'B009'],
            '4000円 →「3001～4000円」（上限）' => [4000, 'B003'],
            '4001円 →「4001～5000円」（下限）' => [4001, 'B008'],
            '5万円 →「30001円～」'            => [50000, 'B014'],
        ];
    }

    #[Test]
    #[DataProvider('budgetProvider')]
    public function 予算の上限金額を予算コードに変換する(int $yen, string $expectedCode): void
    {
        $this->fakeClaude(['keyword' => '渋谷', 'budget_max' => $yen]);
        $this->fakeHotPepperBudgets();

        $params = app(AiQueryParser::class)->parse("渋谷 予算{$yen}円");

        $this->assertSame($expectedCode, $params['budget']);
    }

    #[Test]
    public function クーポンと設備の条件をホットペッパーの形式に変換する(): void
    {
        $this->fakeClaude([
            'keyword' => '渋谷',
            'party_capacity' => 4,
            'coupon' => true,
            'private_room' => true,
            'free_drink' => true,
            'lunch' => false,
        ]);

        $params = app(AiQueryParser::class)->parse('渋谷で4人、個室、飲み放題、クーポンある店');

        $this->assertEquals([
            'keyword' => '渋谷',
            'party_capacity' => 4,
            'ktai_coupon' => 0,   // ホットペッパーは 0=あり
            'private_room' => 1,
            'free_drink' => 1,
        ], $params);              // lunch=false は含めない
    }

    #[Test]
    public function AIがおかしな値を返しても安全な値に直す(): void
    {
        $this->fakeClaude([
            'keyword' => '  ' . str_repeat('あ', 150) . '  ',
            'party_capacity' => -3,
            'budget_max' => 0,
        ]);

        $params = app(AiQueryParser::class)->parse('テスト');

        $this->assertSame(100, mb_strlen($params['keyword']));
        $this->assertSame(1, $params['party_capacity']);
        $this->assertArrayNotHasKey('budget', $params);
    }

    #[Test]
    public function ClaudeにはTool_Useを強制するリクエストを送る(): void
    {
        $this->fakeClaude(['keyword' => '渋谷']);

        app(AiQueryParser::class)->parse('渋谷');

        Http::assertSent(fn ($request) =>
            str_contains($request->url(), 'api.anthropic.com')
            && $request['tool_choice'] === ['type' => 'tool', 'name' => 'search_restaurants']
            && $request->hasHeader('x-api-key', 'test-anthropic-key')
        );
    }

    #[Test]
    public function 同じ文章はキャッシュしてAIを2回呼ばない(): void
    {
        $this->fakeClaude(['keyword' => '渋谷']);
        $parser = app(AiQueryParser::class);

        $parser->parse('渋谷');
        $parser->parse('渋谷');

        Http::assertSentCount(1);
    }
}