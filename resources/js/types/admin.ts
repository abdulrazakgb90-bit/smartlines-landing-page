export type Paginated<T> = {
    data: T[];
    meta: {
        current_page: number;
        last_page: number;
        total: number;
        from: number | null;
        to: number | null;
        prev: string | null;
        next: string | null;
    };
};

export type MediaSummary = { id: number; url: string; alt: string | null };

export type MediaItem = {
    id: number;
    url: string;
    full_url: string;
    alt: string | null;
    filename: string;
    width: number | null;
    height: number | null;
    size: number;
    used: number;
    created_at: string | null;
};

export type LeadStatus = 'new' | 'in_progress' | 'closed';

export type LeadRow = {
    id: number;
    name: string;
    company: string;
    phone: string;
    email: string;
    interest: string | null;
    status: LeadStatus;
    created_at: string | null;
};

export type LeadNote = {
    id: number;
    body: string;
    author: string | null;
    created_at: string | null;
};

export type LeadDetail = Omit<LeadRow, never> & {
    contact_method: string | null;
    message: string;
    ip_address: string | null;
    notes: LeadNote[];
};

export type LeadFilters = {
    q: string;
    status: string;
    interest: string;
    from: string;
    to: string;
};

export type AdminCan = {
    admin: boolean;
    leads: boolean;
    products: boolean;
    services: boolean;
    users: boolean;
    settings: boolean;
};

export type PostStatus = 'draft' | 'published' | 'scheduled';

export type PostRow = {
    id: number;
    title: string;
    slug: string;
    status: PostStatus;
    published_at: string | null;
    category: string | null;
    author: string | null;
};
