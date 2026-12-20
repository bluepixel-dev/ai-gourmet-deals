import { describe, expect, it } from "vitest";
import { distanceMeters, distanceToShop, formatDistance, isRangeCode, sortByDistance, walkMinutes } from "@/lib/geo";
import type { LatLng } from "@/types/geo";
import type { Shop } from "@/types/restaurant";

const tokyoStation: LatLng = { lat: 35.681236, lng: 139.767125 };
const shinjukuStation: LatLng = { lat: 35.690921, lng: 139.700258 };

describe("distanceMeters", () => {
    it("同じ地点なら 0m", () => {
        expect(distanceMeters(tokyoStation, tokyoStation)).toBe(0);
    });

    it("東京駅〜新宿駅は約 6.1km", () => {
        const d = distanceMeters(tokyoStation, shinjukuStation);
        expect(d).toBeGreaterThan(6100);
        expect(d).toBeLessThan(6170);
    });

    it("A→B と B→A は同じ距離", () => {
        expect(distanceMeters(tokyoStation, shinjukuStation)).toBeCloseTo(
            distanceMeters(shinjukuStation, tokyoStation),
        );
    });

    it("赤道上で経度 1 度は約 111km", () => {
        const d = distanceMeters({ lat: 0, lng: 0 }, { lat: 0, lng: 1 });
        expect(d).toBeGreaterThan(111_000);
        expect(d).toBeLessThan(111_400);
    });
});

describe("formatDistance", () => {
    it.each([
        [0, "0m"],
        [349.6, "350m"],
        [999, "999m"],
        [999.6, "1.0km"],
        [1000, "1.0km"],
        [1234, "1.2km"],
        [6134, "6.1km"],
    ])("%d m → %s", (input, expected) => {
        expect(formatDistance(input)).toBe(expected);
    });
});

describe("walkMinutes", () => {
    it.each([
        [0, 1],
        [80, 1],
        [81, 2],
        [400, 5],
    ])("%d m → 徒歩 %d 分", (input, expected) => {
        expect(walkMinutes(input)).toBe(expected);
    });
});

const shopAt = (id: string, lat: number | null, lng: number | null): Shop => ({
    id, name: id, address: "", station: null, genre: null, budget: null, catch: null,
    photo: null, url: null, lat, lng, has_coupon: false, coupon_url: null,
});

describe("isRangeCode", () => {
    it.each([1, 3, 5])("%d は範囲コード", (v) => expect(isRangeCode(v)).toBe(true));
    it.each([0, 6, 1.5])("%d は範囲コードではない", (v) => expect(isRangeCode(v)).toBe(false));
});

describe("distanceToShop", () => {
    it("座標のない店は null", () => {
        expect(distanceToShop(tokyoStation, shopAt("a", null, null))).toBeNull();
    });

    it("座標がある店は距離を返す", () => {
        const d = distanceToShop(tokyoStation, shopAt("b", shinjukuStation.lat, shinjukuStation.lng));
        expect(d).toBeGreaterThan(6100);
    });
});

describe("sortByDistance", () => {
    const far = shopAt("far", shinjukuStation.lat, shinjukuStation.lng);
    const near = shopAt("near", 35.6815, 139.7672);
    const unknown = shopAt("unknown", null, null);
    const shops = [unknown, far, near];

    it("近い順に並び、座標のない店は最後", () => {
        expect(sortByDistance(tokyoStation, shops).map((s) => s.id)).toEqual(["near", "far", "unknown"]);
    });

    it("元の配列は変更しない", () => {
        sortByDistance(tokyoStation, shops);
        expect(shops.map((s) => s.id)).toEqual(["unknown", "far", "near"]);
    });
});