import type { AiSearchResponse } from "@/types/restaurant";

const BASE_URL = process.env.NEXT_PUBLIC_API_BASE_URL ?? "http://localhost:8088";

export async function aiSearch(query: string): Promise<AiSearchResponse> {
    const res = await fetch(`${BASE_URL}/api/ai-search?q=${encodeURIComponent(query)}`, {
        // これがないと、Laravel のバリデーションエラーが JSON で返らない
        headers: { Accept: "application/json" },
    });

    if (!res.ok) {
        // バックエンドが返すメッセージ（回数制限など）をそのまま表示する
        const body = await res.json().catch(() => null);
        throw new Error(body?.message ?? "検索に失敗しました。時間をおいてお試しください。");
    }

    return res.json();
}