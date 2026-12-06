<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * 自然文をホットペッパーの検索条件に変換する（Claude Tool Use）
 *
 * 役割分担：
 * - AI：文章の意味を理解して、条件を「値」として取り出す
 * - コード：値をホットペッパーのコードに正確に変換する
 */
class AiQueryParser
{
    private const TOOL_NAME = 'search_restaurants';

    /** ホットペッパーの「1=絞り込む」フラグ */
    private const FLAGS = [
        'private_room' => '個室あり',
        'free_drink'   => '飲み放題あり',
        'free_food'    => '食べ放題あり',
        'non_smoking'  => '禁煙席あり',
        'lunch'        => 'ランチあり',
        'midnight'     => '23時以降も営業',
    ];

    public function __construct(private HotPepperClient $hotPepper) {}

    public function parse(string $text): array
    {
        // 同じ文章は1日キャッシュ（AIの呼び出し回数＝費用を削減）
        return Cache::remember('ai:query:' . md5($text), now()->addDay(), function () use ($text) {
            $response = Http::withHeaders([
                'x-api-key'         => config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])
                ->timeout(20)
                ->retry(2, 1000)
                ->post('https://api.anthropic.com/v1/messages', [
                    'model'       => config('services.anthropic.model'),
                    'max_tokens'  => 500,
                    'system'      => 'あなたは飲食店検索アシスタントです。ユーザーの文章からホットペッパーグルメの検索条件を抽出してください。文章に書かれていない条件は推測で追加しないでください。',
                    'tools'       => [$this->tool()],
                    'tool_choice' => ['type' => 'tool', 'name' => self::TOOL_NAME],
                    'messages'    => [['role' => 'user', 'content' => $text]],
                ])
                ->throw()
                ->json();

            $toolUse = collect($response['content'] ?? [])->firstWhere('type', 'tool_use');

            if (! $toolUse) {
                throw new RuntimeException('AIから検索条件を取得できませんでした');
            }

            return $this->toApiParams($toolUse['input']);
        });
    }

    /**
     * Claude に渡す「道具」の定義
     */
    private function tool(): array
    {
        $properties = [
            'keyword' => [
                'type' => 'string',
                'description' => 'エリア名・駅名・料理ジャンルなど。複数の語は半角スペース区切り（AND検索）。例: "渋谷 焼肉"',
            ],
            'party_capacity' => ['type' => 'integer', 'minimum' => 1, 'description' => '利用人数'],
            'budget_max' => [
                'type' => 'integer',
                'minimum' => 1,
                'description' => '1人あたりの予算の上限（円）。例: 「予算4000円」→ 4000、「5千円以内」→ 5000',
            ],
            'coupon' => ['type' => 'boolean', 'description' => 'クーポンありの店舗のみ'],
        ];

        foreach (self::FLAGS as $key => $label) {
            $properties[$key] = ['type' => 'boolean', 'description' => "{$label}の店舗のみ"];
        }

        return [
            'name' => self::TOOL_NAME,
            'description' => 'ホットペッパーグルメで飲食店を検索する',
            'input_schema' => [
                'type' => 'object',
                'properties' => $properties,
                'required' => ['keyword'],
            ],
        ];
    }

    /**
     * AIの出力をそのまま信用せず、検証してからAPIパラメータに変換する
     */
    private function toApiParams(array $input): array
    {
        $params = ['keyword' => mb_substr(trim((string) ($input['keyword'] ?? '')), 0, 100)];

        if (! empty($input['party_capacity'])) {
            $params['party_capacity'] = max(1, (int) $input['party_capacity']);
        }

        if (! empty($input['budget_max']) && ($code = $this->budgetCode((int) $input['budget_max']))) {
            $params['budget'] = $code;
        }

        if (! empty($input['coupon'])) {
            $params['ktai_coupon'] = 0; // ホットペッパーは 0=あり
        }

        foreach (array_keys(self::FLAGS) as $key) {
            if (! empty($input[$key])) {
                $params[$key] = 1;
            }
        }

        return $params;
    }

    /**
     * 金額（円）を予算マスタのコードに変換する
     * 例: 4000 →「3001～4000円」のコード
     */
    private function budgetCode(int $yen): ?string
    {
        foreach ($this->hotPepper->budgets() as $budget) {
            // 全角数字・カンマを正規化して、金額の数字だけを取り出す
            $name = str_replace(',', '', mb_convert_kana($budget['name'], 'n'));
            preg_match_all('/\d+/', $name, $m);
            $numbers = array_map('intval', $m[0]);

            if ($numbers === []) {
                continue;
            }

            [$min, $max] = match (true) {
                str_starts_with($name, '～') => [0, $numbers[0]],           // 「～500円」
                str_ends_with($name, '～')   => [$numbers[0], PHP_INT_MAX], // 「30001円～」
                default                      => [$numbers[0], $numbers[1] ?? $numbers[0]],
            };

            if ($yen >= $min && $yen <= $max) {
                return $budget['code'];
            }
        }

        return null;
    }
}