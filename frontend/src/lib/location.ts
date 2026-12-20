import type { LatLng } from "@/types/geo";

/** 現在地を取れなかった理由 */
export type GeoErrorReason = "denied" | "unavailable" | "timeout" | "unsupported";

/** 現在地の取得に失敗したときのエラー（理由を持つ） */
export class GeoError extends Error {
    readonly reason: GeoErrorReason;

    constructor(reason: GeoErrorReason) {
        super(reason);
        this.name = "GeoError";
        this.reason = reason;
    }
}

/**
 * ブラウザの GeolocationPositionError.code を理由に変換する。
 * 1 = 許可されていない、3 = タイムアウト、それ以外 = 取得できない
 */
export function reasonFromCode(code: number): GeoErrorReason {
    switch (code) {
        case 1:
            return "denied";
        case 3:
            return "timeout";
        default:
            return "unavailable";
    }
}

/** 画面に表示するメッセージ */
export function geoErrorMessage(reason: GeoErrorReason): string {
    switch (reason) {
        case "denied":
            return "位置情報が許可されていません。ブラウザの設定から許可してください。";
        case "unavailable":
            return "現在地を取得できませんでした。電波の良い場所でもう一度お試しください。";
        case "timeout":
            return "現在地の取得に時間がかかっています。もう一度お試しください。";
        case "unsupported":
            return "お使いのブラウザは位置情報に対応していません。キーワードで検索してください。";
        default: {
            const unreachable: never = reason;
            return unreachable;
        }
    }
}

/** 現在地を取得する（ブラウザのコールバック API を Promise にしたもの） */
export function getCurrentPosition(): Promise<LatLng> {
    return new Promise((resolve, reject) => {
        if (!("geolocation" in navigator)) {
            reject(new GeoError("unsupported"));
            return;
        }
        navigator.geolocation.getCurrentPosition(
            (position) => {
                resolve({
                    lat: position.coords.latitude,
                    lng: position.coords.longitude,
                });
            },
            (error) => {
                reject(new GeoError(reasonFromCode(error.code)))
            },
            {
                timeout: 10_000,
                maximumAge: 60_000,
            }
        );
    });
}