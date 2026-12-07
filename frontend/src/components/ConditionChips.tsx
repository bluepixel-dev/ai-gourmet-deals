import type { SearchConditions } from "@/types/restaurant";

const FLAG_LABELS: Record<string, string> = {
    private_room: "個室",
    free_drink: "飲み放題",
    free_food: "食べ放題",
    non_smoking: "禁煙席",
    lunch: "ランチ",
    midnight: "23時以降も営業",
};

type Props = {
    conditions: SearchConditions;
    budgetLabel: string | null;
};

export function ConditionChips({ conditions, budgetLabel }: Props) {
    const chips: string[] = [];

    if (conditions.keyword) chips.push(conditions.keyword);
    if (conditions.party_capacity) chips.push(`${conditions.party_capacity}人`);
    if (budgetLabel) chips.push(`予算 ${budgetLabel}`);
    if (conditions.ktai_coupon === 0) chips.push("クーポンあり");

    for (const [key, label] of Object.entries(FLAG_LABELS)) {
        if (conditions[key as keyof SearchConditions] === 1) chips.push(label);
    }

    return (
        <ul className="flex flex-wrap gap-2" aria-label="AIが読み取った検索条件">
            {chips.map((chip) => (
                <li
                    key={chip}
                    className="rounded-full bg-orange-100 px-3 py-1 text-sm font-medium text-orange-800"
                >
                    {chip}
                </li>
            ))}
        </ul>
    );
}