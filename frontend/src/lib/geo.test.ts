import { describe, expect, it } from "vitest";
import { distanceMeters, formatDistance, walkMinutes } from "@/lib/geo";
import type { LatLng } from "@/types/geo";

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