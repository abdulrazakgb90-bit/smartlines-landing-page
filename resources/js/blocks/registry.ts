import type { Component } from 'vue';
import About from '@/components/blocks/About.vue';
import Clients from '@/components/blocks/Clients.vue';
import ContactForm from '@/components/blocks/ContactForm.vue';
import Features from '@/components/blocks/Features.vue';
import Hero from '@/components/blocks/Hero.vue';
import LegalText from '@/components/blocks/LegalText.vue';
import PageHeader from '@/components/blocks/PageHeader.vue';
import ProductCarousel from '@/components/blocks/ProductCarousel.vue';
import ProductFeatures from '@/components/blocks/ProductFeatures.vue';
import ProductHero from '@/components/blocks/ProductHero.vue';
import ProductReasons from '@/components/blocks/ProductReasons.vue';
import ProductsList from '@/components/blocks/ProductsList.vue';
import ProductStrip from '@/components/blocks/ProductStrip.vue';
import ServicesList from '@/components/blocks/ServicesList.vue';
import Stats from '@/components/blocks/Stats.vue';
import Values from '@/components/blocks/Values.vue';
import WorksGrid from '@/components/blocks/WorksGrid.vue';

/**
 * Block type (as stored in pages.published_blocks) -> its Vue component.
 * The field schema of each type lives on the server (App\Blocks\BlockRegistry);
 * BlockRegistryTest checks both lists have the same types.
 */
export const blockComponents = {
    hero: Hero,
    products_strip: ProductStrip,
    stats: Stats,
    advantages: Features,
    featured_products: ProductCarousel,
    values: Values,
    clients: Clients,
    page_header: PageHeader,
    products_list: ProductsList,
    services_list: ServicesList,
    works_grid: WorksGrid,
    about: About,
    contact_form: ContactForm,
    legal_text: LegalText,
    product_hero: ProductHero,
    product_reasons: ProductReasons,
    product_features: ProductFeatures,
} satisfies Record<string, Component>;

export type BlockType = keyof typeof blockComponents;
