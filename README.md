# AI グルメ検索（ai-gourmet-deals）

[![CI](https://github.com/bluepixel-dev/ai-gourmet-deals/actions/workflows/ci.yml/badge.svg)](https://github.com/bluepixel-dev/ai-gourmet-deals/actions/workflows/ci.yml)

## デモ

🔗 **https://gourmet.mytorchlight.net**

例：「渋谷で4000円以内、個室のある居酒屋」と入力してみてください。

- AI 検索は1日200回までの制限があります（コスト対策）
- API: https://api.mytorchlight.net（Laravel / AWS EC2）

ふだんの言葉で飲食店を探せる、AIを使ったグルメ検索アプリです。

「渋谷で4人、個室、飲み放題、予算4000円、クーポンある店」のように入力すると、
AI（Claude）が文章を検索条件に変換し、ホットペッパーグルメから条件に合うお店を表示します。

![画面イメージ](docs/screenshot.png)

## 主な機能

- 自然文での飲食店検索（エリア・人数・予算・個室・飲み放題・食べ放題・禁煙・ランチ・深夜営業・クーポン）
- AIが読み取った条件をタグで表示し、検索内容をユーザーが確認できる
- クーポンがあるお店はバッジとクーポンボタンで分かりやすく表示

## 技術スタック

| 分類 | 技術 |
|---|---|
| バックエンド | PHP 8 / Laravel 12（API） |
| フロントエンド | Next.js 16（App Router）/ TypeScript / Tailwind CSS |
| AI | Claude API（Haiku 5.5、Tool Use） |
| 外部API | ホットペッパーグルメ Webサービス |
| データベース・キャッシュ | MySQL / Redis |
| 開発環境 | Docker（Laravel Sail） |

## 構成

```mermaid
sequenceDiagram
    participant U as ユーザー
    participant F as Next.js
    participant B as Laravel API
    participant C as Claude API
    participant H as ホットペッパーAPI

    U->>F: 「渋谷で4人、個室、予算4000円」
    F->>B: GET /api/ai-search?q=...
    B->>C: 文章から検索条件を抽出（Tool Use）
    C-->>B: {keyword: "渋谷", party_capacity: 4, budget_max: 4000, ...}
    B->>B: 値を検証し、予算コードなどに変換
    B->>H: グルメサーチAPI
    H-->>B: 店舗一覧
    B-->>F: 条件 + 整形済みの店舗一覧
    F-->>U: 条件タグと店舗カードを表示
```

## 技術的な工夫

### 1. AIとプログラムの役割分担
AIには「文章の意味を理解して値を取り出す」ことだけを任せ、
外部APIのコードへの変換はプログラムで確定的に行っています。

当初はAIに予算コードを直接選ばせていましたが、「予算4000円」に対して
「4001〜5000円」のコードを選ぶ誤りがありました。
そこでAIには上限金額（4000）だけを返させ、予算マスタの区分と照らし合わせて
コードに変換する方式に変更しました。

### 2. AIの出力をそのまま信用しない
Tool Use と `tool_choice` で、AIが必ず決まった形式（JSON）で答えるようにしたうえで、
返ってきた値も型・範囲・文字数をチェックしてから使っています。

### 3. 外部APIのコストと負荷への配慮
- 同じ文章の解析結果は1日、同じ検索条件の結果は30分キャッシュ
- 予算マスタはAPIから取得し1日キャッシュ（コードを直接書かず、仕様変更に追従）
- AI検索APIは1分あたり10回までに制限
- タイムアウトとリトライを設定し、外部APIが不安定な場合にも備える

### 4. 外部APIの仕様を画面側に持ち込まない
ホットペッパーAPIはクーポンの有無を `0=あり / 1=なし` で返すため、
API層で `has_coupon: true / false` に変換し、フロントでは意味の分かる値だけを扱っています。

## ローカルでの起動方法

### 必要なもの
- Docker Desktop
- Node.js 20 以上
- ホットペッパーグルメ Webサービスの APIキー
- Claude API の APIキー

### バックエンド
```bash
cd backend
cp .env.example .env
# .env に HOTPEPPER_API_KEY と ANTHROPIC_API_KEY を設定
# ポート80が使用中の場合は APP_PORT=8088 など空いているポートを指定
composer install
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate
```

### フロントエンド
```bash
cd frontend
# バックエンドの URL を設定（ポートは backend/.env の APP_PORT に合わせてください。未設定の場合は 80）
echo "NEXT_PUBLIC_API_BASE_URL=http://localhost:8088" > .env.local
npm install
npm run dev
```

http://localhost:3000 を開いてください。

## クレジット

Powered by [ホットペッパーグルメ Webサービス](http://webservice.recruit.co.jp/)