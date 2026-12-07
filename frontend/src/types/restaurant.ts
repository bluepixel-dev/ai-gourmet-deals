export type Shop = {
    id: string;
    name: string;
    address: string;
    station: string | null;
    genre: string | null;
    budget: string | null;
    catch: string | null;
    photo: string | null;
    url: string | null;
    has_coupon: boolean;
    coupon_url: string | null;
};

export type SearchConditions = {
    keyword: string;
    party_capacity?: number;
    budget?: string;
    ktai_coupon?: number;
    private_room?: number;
    free_drink?: number;
    free_food?: number;
    non_smoking?: number;
    lunch?: number;
    midnight?: number;
};

export type AiSearchResponse = {
    conditions: SearchConditions;
    budget_label: string | null;
    total: number;
    shops: Shop[];
};