export type ArtName =
    | 'team'
    | 'chart'
    | 'idea'
    | 'dashboard'
    | 'shield'
    | 'phone';

export type MediaImage = { url: string; alt: string };
export type LinkValue = { label: string; href: string };

/** A block as the server sends it to a public page (media ids already resolved). */
export type Block<TData = Record<string, unknown>, TItems = null> = {
    id: string;
    type: string;
    options: {
        background: string | null;
        spacing: 'none' | 'sm' | 'md' | 'lg' | null;
        floating: boolean;
    };
    data: TData;
    items: TItems;
};

export type ProductItem = {
    slug: string;
    name: string;
    name_latin: string;
    icon: string | null;
    glow: string | null;
    card_summary: string | null;
    list_summary: string | null;
    /** The product's external site when set, otherwise its internal page. */
    href: string;
    external: boolean;
    image: MediaImage | null;
};

export type ServiceItem = {
    slug: string;
    name: string;
    summary: string | null;
    bullets: string[];
    art: ArtName | null;
};

export type WorkItem = {
    title: string;
    type: string | null;
    description: string | null;
    url: string | null;
    image: MediaImage | null;
};

export type ClientItem = {
    name: string;
    url: string | null;
    logo: MediaImage | null;
};

export type HeroData = { title_lines: string[]; tagline: string };
export type ProductsStripData = { label: string };
export type StatsData = {
    tag: string;
    lead: string;
    clients: { value: string; label: string; image: MediaImage | null };
    projects: { value: string; label: string };
    words: string[];
    products: { value: string; label: string };
    hint: string | null;
    show_hint: boolean;
};
export type AdvantagesData = {
    tag: string;
    heading: string;
    text: string;
    cards: {
        title: string;
        text: string;
        art: ArtName;
        image: MediaImage | null;
    }[];
    highlights: { title: string; text: string; art: ArtName | null }[];
};
export type FeaturedProductsData = {
    heading: string;
    all_link: LinkValue;
    more_label: string;
    prev_label: string;
    next_label: string;
};
export type ValuesData = {
    heading: string;
    text: string;
    items: { icon: string; title: string; text: string }[];
};
export type ClientsData = { heading: string; more_link?: LinkValue | null };
export type PageHeaderData = { title: string; text: string | null };
export type ProductsListData = { more_label: string };
export type ServicesListData = { tag: string; cta_label: string };
export type AboutData = {
    tag: string;
    title_lines: string[];
    paragraphs: string[];
    art: ArtName;
    image: MediaImage | null;
};
export type ContactField = {
    key: string;
    label: string;
    type: 'text' | 'tel' | 'email' | 'select' | 'textarea';
    required: boolean;
    full: boolean;
    options?: { value: string; label: string }[];
    options_from?: 'products_and_services';
};
export type ContactFormData = {
    title: string;
    text: string;
    consent_text: string;
    consent_link: LinkValue;
    submit_label: string;
    success_message: string;
    error_message: string;
    fields: ContactField[];
};
export type ContactFormItems = {
    products_and_services: { value: string; label: string }[];
};
export type LegalTextData = {
    title: string;
    draft_note: string | null;
    show_draft_note: boolean;
    sections: { heading: string; text: string }[];
};
export type ProductHeroData = {
    logo_text: string;
    title: string;
    text: string;
};
export type ProductReasonsData = {
    tag: string;
    heading: string;
    items: {
        tag: string;
        title: string;
        text: string;
        art: ArtName;
        cta: { label: string; about: string };
    }[];
};
export type ProductFeaturesData = {
    tag: string;
    heading: string;
    items: { icon: string; title: string }[];
};

export type PageSeo = {
    title: string;
    description: string | null;
    canonical: string | null;
    no_index: boolean;
    og: Record<string, string | number>;
    twitter: Record<string, string>;
    json_ld: Record<string, unknown>[];
};

export type ArticleSummary = {
    slug: string;
    title: string;
    excerpt: string | null;
    category: string | null;
    published_at: string | null;
    cover: MediaImage | null;
};

export type ArticleLabels = {
    title: string;
    empty: string;
    read_more: string;
    back: string;
    all: string;
    related: string;
    previous: string;
    next: string;
    categories_label: string;
    pages_label: string;
};
