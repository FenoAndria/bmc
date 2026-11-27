export type Employee = {
    id: number;
    name: string;
    is_active: boolean;
    tips_count: number;
};

export type QrCode = {
    id: number;
    label: string;
    is_active: boolean;
    url: string;
    preview: string;
};

export type TipStatus = 'pending' | 'paid' | 'expired' | 'failed' | 'refunded';

export type TipRow = {
    id: number;
    created_at: string;
    paid_at: string | null;
    amount: number;
    status: TipStatus;
    status_label: string;
    employee: string | null;
    qr_code: string;
    rating: number | null;
    message: string | null;
    can_refund: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export type Establishment = {
    name: string;
    thank_you_message: string | null;
};
