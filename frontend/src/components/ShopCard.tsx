import Image from "next/image";
import { distanceToShop, formatDistance, walkMinutes } from "@/lib/geo";
import type { LatLng } from "@/types/geo";
import type { Shop } from "@/types/restaurant";

type Props = {
    shop: Shop;
    /** 現在地検索のときだけ渡す（距離を表示する） */
    origin?: LatLng;
};
export function ShopCard({ shop, origin }: Props) {
    const distance = origin ? distanceToShop(origin, shop) : null;

    return (
        <article className="flex flex-col overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div className="relative h-48 w-full bg-gray-100">
                {shop.photo && (
                    <Image
                        src={shop.photo}
                        alt={shop.name}
                        fill
                        sizes="(max-width: 640px) 100vw, 33vw"
                        className="object-cover"
                    />
                )}
                {shop.has_coupon && (
                    <span className="absolute left-2 top-2 rounded-md bg-red-600 px-2 py-1 text-xs font-bold text-white">
            クーポンあり
          </span>
                )}
            </div>

            <div className="flex flex-1 flex-col gap-2 p-4">
                <p className="text-xs text-gray-500">
                    {[shop.genre, shop.station && `${shop.station}駅`].filter(Boolean).join(" ・ ")}
                </p>
                {distance !== null && (
                    <p className="text-sm font-bold text-orange-700">
                        📍 {formatDistance(distance)}（徒歩{walkMinutes(distance)}分）
                    </p>
                )}
                <h2 className="text-lg font-bold leading-snug text-gray-900">{shop.name}</h2>
                {shop.catch && <p className="text-sm text-gray-600">{shop.catch}</p>}
                {shop.budget && <p className="text-sm font-medium text-gray-800">予算：{shop.budget}</p>}

                <div className="mt-auto flex gap-2 pt-2">
                    {shop.url && (
                        <a
                            href={shop.url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="flex-1 rounded-lg border border-gray-300 px-3 py-2 text-center text-sm hover:bg-gray-50"
                        >
                            お店の詳細
                        </a>
                    )}
                    {shop.has_coupon && shop.coupon_url && (
                        <a
                            href={shop.coupon_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="flex-1 rounded-lg bg-red-600 px-3 py-2 text-center text-sm font-bold text-white hover:bg-red-700"
                        >
                            クーポンを見る
                        </a>
                    )}
                </div>
            </div>
        </article>
    );
}