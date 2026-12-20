import type { LatLng } from "@/types/geo";
import type { Shop } from "@/types/restaurant";

/** 地球の半径（メートル） */
const EARTH_RADIUS_M = 6_371_000;
/** 徒歩の速度（不動産広告の表示規約に合わせて 80m/分） */
const WALK_METERS_PER_MINUTE = 80;

/** 角度を弧度に変換 */
function toRad(degrees: number): number {
    return (degrees * Math.PI) / 180;
}

/** 2点間の距離（メートル） */
export function distanceMeters(a: LatLng, b: LatLng): number {
    const lat1 = toRad(a.lat);
    const lat2 = toRad(b.lat);
    const dLat = toRad(b.lat - a.lat); // 緯度の差
    const dLng = toRad(b.lng - a.lng); // 経度の差

    const h =
        Math.sin(dLat / 2) ** 2 +
        Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLng / 2) ** 2;

    return 2 * EARTH_RADIUS_M * Math.asin(Math.sqrt(h));
}

/** 距離をフォーマット */
export function formatDistance(meters: number): string {
    const rounded = Math.round(meters);
    if (rounded < 1000) {
        return `${rounded}m`;
    }
    return `${(meters / 1000).toFixed(1)}km`;
}

/**
 * 距離を歩行時間に変換
 * 不動産広告の表示規約と同じく、1 分未満の端数は切り上げ、最低 1 分とする
 */
export function walkMinutes(meters: number): number {
    const minutes = Math.ceil(meters / WALK_METERS_PER_MINUTE);
    return Math.max(1, minutes);
}

/** ホットペッパーの検索範囲コード → メートル */
export const RANGE_METERS = { 1: 300, 2: 500, 3: 1000, 4: 2000, 5: 3000 } as const;

/** 1 | 2 | 3 | 4 | 5 */
export type RangeCode = keyof typeof RANGE_METERS;

/** 値が検索範囲コード（1〜5）かどうか */
export function isRangeCode(value: number): value is RangeCode {
    return value in RANGE_METERS;
}

/** 現在地から店までの距離（店に座標がなければ null） */
export function distanceToShop(origin: LatLng, shop: Shop): number | null {
    if (shop.lat === null || shop.lng === null) {
        return null;
    }
    return distanceMeters(origin, { lat: shop.lat, lng: shop.lng });
}

/** 近い順に並べる（座標のない店は最後）。元の配列は変更しない */
export function sortByDistance(origin: LatLng, shops: Shop[]): Shop[] {
    return [...shops].sort((a, b) => {
        const da = distanceToShop(origin, a) ?? Infinity;
        const db = distanceToShop(origin, b) ?? Infinity;
        return da - db;
    });
}