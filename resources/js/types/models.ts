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

export type Establishment = {
    name: string;
    thank_you_message: string | null;
};
