import type { AiSearchResponse, RestaurantSearchResponse } from "@/types/restaurant";
import type { LatLng } from "@/types/geo";
import type { RangeCode } from "@/lib/geo";

const BASE_URL = process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8088";

/** API を呼んで JSON を返す。T は返ってくるデータの型 */
async function getJson<T>(path: string, params: Record<string, string>): Promise<T> {
    const res = await fetch(`${BASE_URL}${path}?${new URLSearchParams(params)}`, {
        // これがないと、Laravel のバリデーションエラーが JSON で返らない
        headers: { Accept: "application/json" },
    });

    if (!res.ok) {
        // バックエンドが返すメッセージ（回数制限など）をそのまま表示する
        const body = await res.json().catch(() => null);
        throw new Error(body?.message ?? "検索に失敗しました。時間をおいてお試しください。");
    }

    return res.json() as Promise<T>;
}

export function aiSearch(query: string): Promise<AiSearchResponse> {
    return getJson<AiSearchResponse>("/api/ai-search", { q: query });
}

export function searchNearby(coords: LatLng, range: RangeCode): Promise<RestaurantSearchResponse> {
    return getJson<RestaurantSearchResponse>("/api/restaurants", {
        lat: String(coords.lat),
        lng: String(coords.lng),
        range: String(range),
        count: "20", // 検索結果の数
    });
}