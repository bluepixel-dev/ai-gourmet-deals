"use client";

import { useState } from "react";
import { ConditionChips } from "@/components/ConditionChips";
import { ShopCard } from "@/components/ShopCard";
import { aiSearch, searchNearby } from "@/lib/api";
import { isRangeCode, RANGE_METERS, sortByDistance, type RangeCode } from "@/lib/geo";
import { GeoError, geoErrorMessage, getCurrentPosition } from "@/lib/location";
import type { LatLng } from "@/types/geo";
import type { AiSearchResponse, RestaurantSearchResponse } from "@/types/restaurant";

const EXAMPLES = [
    "渋谷で4人、個室、飲み放題、予算4000円、クーポンある店",
    "新宿でランチ、禁煙",
    "池袋で焼肉食べ放題、予算5000円以内",
];

type SearchKind = "ai" | "nearby";

/** 検索結果（どちらの検索かで持っている情報が違う） */
type SearchResult =
    | { kind: "ai"; data: AiSearchResponse }
    | { kind: "nearby"; data: RestaurantSearchResponse; origin: LatLng; range: RangeCode };

const LOADING_MESSAGES: Record<SearchKind, string> = {
    ai: "AIが条件を読み取っています…",
    nearby: "現在地の近くのお店を探しています…",
};

/** 範囲の表示用（1000 → "1km"、300 → "300m"） */
function rangeLabel(meters: number): string {
    return meters >= 1000 ? `${meters / 1000}km` : `${meters}m`;
}

export default function Home() {
    const [query, setQuery] = useState("");
    const [range, setRange] = useState<RangeCode>(3);
    const [result, setResult] = useState<SearchResult | null>(null);
    const [error, setError] = useState<string | null>(null);
    const [loading, setLoading] = useState<SearchKind | null>(null);

    /** 検索の共通処理（読み込み中とエラーの扱いをまとめる） */
    async function run(kind: SearchKind, task: () => Promise<SearchResult>) {
        if (loading) return;

        setLoading(kind);
        setError(null);

        try {
            setResult(await task());
        } catch (e) {
            setResult(null);
            if (e instanceof GeoError) {
                setError(geoErrorMessage(e.reason));
            } else {
                setError(e instanceof Error ? e.message : "検索に失敗しました");
            }
        } finally {
            setLoading(null);
        }
    }

    function search(text: string) {
        const q = text.trim();
        if (!q) return;

        setQuery(q);
        run("ai", async () => ({ kind: "ai", data: await aiSearch(q) }));
    }

    function searchHere() {
        run("nearby", async () => {
            const origin = await getCurrentPosition();
            const data = await searchNearby(origin, range);
            return { kind: "nearby", origin, range, data: { ...data, shops: sortByDistance(origin, data.shops) } };
        });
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
              disabled={loading !== null || !query.trim()}
              className="rounded-lg bg-orange-600 px-6 py-3 font-bold text-white hover:bg-orange-700 disabled:cursor-not-allowed disabled:opacity-50"
          >
              {loading === "ai" ? "検索中…" : "検索"}
          </button>
        </form>
          <div className="mt-3 flex flex-wrap items-center gap-2">
              <button
                  type="button"
                  onClick={searchHere}
                  disabled={loading !== null}
                  className="rounded-lg border border-orange-600 px-4 py-2 font-bold text-orange-700 hover:bg-orange-50 disabled:cursor-not-allowed disabled:opacity-50"
              >
                  {loading === "nearby" ? "取得中…" : "📍 現在地から探す"}
              </button>
              <label htmlFor="range" className="text-sm text-gray-600">範囲</label>
              <select
                  id="range"
                  value={range}
                  disabled={loading !== null}
                  onChange={(e) => {
                      const value = Number(e.target.value);
                      if (isRangeCode(value)) setRange(value);
                  }}
                  className="rounded-lg border border-gray-300 px-2 py-2 text-gray-900"
              >
                  {Object.entries(RANGE_METERS).map(([code, meters]) => (
                      <option key={code} value={code}>{rangeLabel(meters)}以内</option>
                  ))}
              </select>
          </div>
        <div className="mt-3 flex flex-wrap items-center gap-2 text-sm">
          <span className="text-gray-500">例：</span>
          {EXAMPLES.map((ex) => (
              <button
                  key={ex}
                  type="button"
                  onClick={() => search(ex)}
                  disabled={loading !== null}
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

        {loading && <p className="mt-8 text-gray-500">{LOADING_MESSAGES[loading]}</p>}

          {result && !loading && (
              <section className="mt-8">
                  {result.kind === "ai" ? (
                      <>
                          <h2 className="mb-2 text-sm font-medium text-gray-500">AIが読み取った条件</h2>
                          <ConditionChips conditions={result.data.conditions} budgetLabel={result.data.budget_label} />
                      </>
                  ) : (
                      <h2 className="text-sm font-medium text-gray-500">
                          現在地から{rangeLabel(RANGE_METERS[result.range])}以内のお店（近い順）
                      </h2>
                  )}

                  <p className="mt-4 text-gray-700">
                      <span className="text-2xl font-bold text-gray-900">{result.data.total.toLocaleString()}</span>
                      件見つかりました
                      {result.data.total > result.data.shops.length && `（上位${result.data.shops.length}件を表示）`}
                  </p>

                  {result.data.shops.length === 0 ? (
                      <p className="mt-6 text-gray-600">条件に合うお店が見つかりませんでした。条件を減らしてお試しください。</p>
                  ) : (
                      <div className="mt-4 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                          {result.data.shops.map((shop) => (
                              <ShopCard
                                  key={shop.id}
                                  shop={shop}
                                  origin={result.kind === "nearby" ? result.origin : undefined}
                              />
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