export type SiteLink = { label: string; href: string };

export type SiteSocial = {
    label: string;
    icon: 'youtube' | 'linkedin' | 'instagram' | 'x';
    url: string;
};

export type SiteSettings = {
    brand: { name: string; home_label: string };
    ui: {
        menu: string;
        theme_title: string;
        switch_to_light: string;
        switch_to_dark: string;
        footer_nav_label: string;
    };
    nav: SiteLink[];
    cta: SiteLink;
    footer: {
        tagline: string;
        links: SiteLink[];
        email: string;
        address: string[];
        social_title: string;
        socials: SiteSocial[];
        copyright: string;
        legal: SiteLink[];
    };
    whatsapp: { number: string; message: string; label: string };
};

/** A corner of a section: [0 = start/left, 1 = end/right], [0 = top, 1 = bottom] (physical). */
export type NetworkCorner = readonly [0 | 1, 0 | 1];
