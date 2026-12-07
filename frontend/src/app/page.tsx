"use client";

import { useState } from "react";
import { ConditionChips } from "@/components/ConditionChips";
import { ShopCard } from "@/components/ShopCard";
import { aiSearch } from "@/lib/api";
import type { AiSearchResponse } from "@/types/restaurant";

const EXAMPLES = [
  "渋谷で4人、個室、飲み放題、予算4000円、クーポンある店",
  "新宿でランチ、禁煙",
  "池袋で焼肉食べ放題、予算5000円以内",
];

export default function Home() {
  const [query, setQuery] = useState("");
  const [result, setResult] = useState<AiSearchResponse | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(false);

  async function search(text: string) {
    const q = text.trim();
    if (!q || loading) return;

    setQuery(q);
    setLoading(true);
    setError(null);

    try {
      setResult(await aiSearch(q));
    } catch (e) {
      setResult(null);
      setError(e instanceof Error ? e.message : "検索に失敗しました");
    } finally {
      setLoading(false);
    }
  }

  return (
      <main className="mx-auto min-h-screen max-w-5xl px-4 py-10">
        <h1 className="text-3xl font-bold text-gray-900">AI グルメ検索</h1>
        <p className="mt-2 text-gray-600">
          探しているお店を、ふだんの言葉で入力してください。AIが条件に変換して検索します。
        </p>

        <form
            className="mt-6 flex flex-col gap-2 sm:flex-row"
            onSubmit={(e) => {
              e.preventDefault();
              search(query);
            }}
        >
          <label htmlFor="q" className="sr-only">検索したいお店</label>
          <input
              id="q"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              maxLength={200}
              placeholder="例：渋谷で4人、個室、飲み放題、予算4000円"
              className="flex-1 rounded-lg border border-gray-300 px-4 py-3 text-base text-gray-900 focus:border-orange-500 focus:outline-none focus:ring-2 focus:ring-orange-200"
          />
          <button
              type="submit"
              disabled={loading || !query.trim()}
              className="rounded-lg bg-orange-600 px-6 py-3 font-bold text-white hover:bg-orange-700 disabled:cursor-not-allowed disabled:opacity-50"
          >
            {loading ? "検索中…" : "検索"}
          </button>
        </form>

        <div className="mt-3 flex flex-wrap items-center gap-2 text-sm">
          <span className="text-gray-500">例：</span>
          {EXAMPLES.map((ex) => (
              <button
                  key={ex}
                  type="button"
                  onClick={() => search(ex)}
                  disabled={loading}
                  className="rounded-full border border-gray-300 px-3 py-1 text-gray-700 hover:bg-gray-50 disabled:opacity-50"
              >
                {ex}
              </button>
          ))}
        </div>

        {error && (
            <p role="alert" className="mt-6 rounded-lg bg-red-50 px-4 py-3 text-red-700">
              {error}
            </p>
        )}

        {loading && <p className="mt-8 text-gray-500">AIが条件を読み取っています…</p>}

        {result && !loading && (
            <section className="mt-8">
              <h2 className="mb-2 text-sm font-medium text-gray-500">AIが読み取った条件</h2>
              <ConditionChips conditions={result.conditions} budgetLabel={result.budget_label} />

              <p className="mt-4 text-gray-700">
                <span className="text-2xl font-bold text-gray-900">{result.total.toLocaleString()}</span>
                件見つかりました
                {result.total > result.shops.length && `（上位${result.shops.length}件を表示）`}
              </p>

              {result.shops.length === 0 ? (
                  <p className="mt-6 text-gray-600">条件に合うお店が見つかりませんでした。条件を減らしてお試しください。</p>
              ) : (
                  <div className="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    {result.shops.map((shop) => (
                        <ShopCard key={shop.id} shop={shop} />
                    ))}
                  </div>
              )}
            </section>
        )}

        <footer className="mt-16 border-t border-gray-200 pt-4 text-xs text-gray-500">
          Powered by{" "}
          <a
              href="http://webservice.recruit.co.jp/"
              target="_blank"
              rel="noopener noreferrer"
              className="underline"
          >
            ホットペッパーグルメ Webサービス
          </a>
        </footer>
      </main>
  );
}