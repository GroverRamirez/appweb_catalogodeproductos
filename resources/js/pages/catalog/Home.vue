<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    ArrowRight,
    MessageCircle,
    Package,
    ShieldCheck,
    Truck,
} from 'lucide-vue-next';
import { computed } from 'vue';
import HeroCarousel from '@/components/catalog/HeroCarousel.vue';
import ProductCard from '@/components/catalog/ProductCard.vue';
import SeoHead from '@/components/catalog/SeoHead.vue';
import { Button } from '@/components/ui/button';
import { useTranslations } from '@/composables/useTranslations';
import PublicLayout from '@/layouts/PublicLayout.vue';
import { imageUrl } from '@/lib/catalog';
import type { CatalogProduct, StoreSettings } from '@/lib/catalog';
import { categoryIcon } from '@/lib/categoryIcons';

defineOptions({ layout: PublicLayout });

type Product = CatalogProduct;
type Category = {
    id: number;
    name: string;
    slug: string;
    image: string | null;
    /** Foto de uno de sus productos, cuando la categoría no tiene imagen propia. */
    product_image: string | null;
    products_count: number;
};
type Banner = {
    id: number;
    title: string | null;
    subtitle: string | null;
    image_url: string;
    link: string | null;
    cta_text: string | null;
};

type Seo = {
    title: string;
    description: string | null;
    canonical: string;
    og_image: string | null;
};

defineProps<{
    banners: Banner[];
    featured: Product[];
    newest: Product[];
    categories: Category[];
    seo: Seo;
}>();

const page = usePage();
const store = computed(() => page.props.store as StoreSettings);
const { t } = useTranslations();

/**
 * Foto de la tarjeta: manda la imagen de la categoría y, si no hay, se usa la
 * de uno de sus productos. Si tampoco hay, la tarjeta cae en el ícono.
 */
const categoryImage = (category: Category): string | null =>
    imageUrl(category.image) ?? imageUrl(category.product_image);

const perks = [
    {
        icon: Truck,
        title: 'Despacho rápido',
        text: 'Coordinamos entrega ese mismo día en zona local.',
    },
    {
        icon: ShieldCheck,
        title: 'Garantía real',
        text: 'Productos respaldados. Si algo falla, lo cambiamos.',
    },
    {
        icon: MessageCircle,
        title: 'Atención humana',
        text: 'Te escribimos por WhatsApp y resolvemos al toque.',
    },
    {
        icon: Package,
        title: 'Stock siempre fresco',
        text: 'Renovamos catálogo cada semana con lo nuevo.',
    },
];
</script>

<template>
    <div class="catalog-home">
        <SeoHead
            :title="seo.title"
            :description="seo.description ?? undefined"
            :canonical="seo.canonical"
            :og-image="seo.og_image ?? undefined"
        />

        <!-- Carrusel de banners (si existen) -->
        <HeroCarousel v-if="banners.length" :banners="banners" />

        <!-- Hero fallback cuando no hay banners -->
        <section
            v-else
            class="mx-auto max-w-[1400px] px-4 pt-4 sm:px-6 md:pt-6 lg:px-8"
        >
            <div
                class="flex flex-col items-start gap-5 rounded-2xl bg-[hsl(224_36%_10%)] px-6 py-16 text-white sm:px-10 md:rounded-3xl md:px-14 md:py-24"
            >
                <h1
                    class="max-w-3xl font-display text-4xl leading-[1.05] font-extrabold tracking-tight md:text-6xl"
                >
                    {{ store.name }}
                </h1>
                <p class="max-w-2xl text-base text-white/70 md:text-lg">
                    {{ store.tagline }}
                </p>
                <div class="mt-1 flex flex-wrap gap-3">
                    <Button
                        as-child
                        size="lg"
                        class="h-11 rounded-full bg-white px-6 text-[hsl(224_36%_10%)] shadow-none hover:bg-white/90"
                    >
                        <Link href="/catalogo">
                            {{ t('view_catalog') }}
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <Button
                        v-if="store.whatsapp"
                        as-child
                        size="lg"
                        class="h-11 rounded-full bg-[#25D366] px-6 text-white shadow-none hover:bg-[#128C7E] hover:text-white"
                    >
                        <a
                            :href="`https://wa.me/${store.whatsapp.replace(/[^0-9]/g, '')}`"
                            target="_blank"
                        >
                            <MessageCircle class="size-4" />
                            {{ t('contact_whatsapp') }}
                        </a>
                    </Button>
                </div>
            </div>
        </section>

        <!-- Perks / value props -->
        <section class="mx-auto max-w-[1400px] px-4 pt-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 gap-2 sm:gap-3 lg:grid-cols-4">
                <div
                    v-for="p in perks"
                    :key="p.title"
                    class="flex items-center gap-3 rounded-2xl bg-card p-3 ring-1 ring-border/70 sm:items-start sm:p-4"
                >
                    <span
                        class="grid size-10 shrink-0 place-items-center rounded-xl bg-accent text-primary"
                    >
                        <component :is="p.icon" class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-sm font-semibold text-foreground">
                            {{ p.title }}
                        </h3>
                        <p
                            class="mt-0.5 hidden text-xs leading-relaxed text-muted-foreground sm:block"
                        >
                            {{ p.text }}
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Categorías (compacto: miniatura + nombre en una fila) -->
        <section v-if="categories.length">
            <div
                class="mx-auto max-w-[1400px] px-4 py-6 sm:px-6 lg:px-8 lg:py-8"
            >
                <div class="mb-4 flex items-end justify-between gap-3">
                    <h2
                        class="font-display text-xl font-extrabold tracking-tight text-foreground md:text-2xl"
                    >
                        Compra por categoría
                    </h2>
                    <Link
                        href="/catalogo"
                        class="group inline-flex shrink-0 items-center gap-1 rounded-full px-3 py-1.5 text-sm font-semibold whitespace-nowrap text-primary transition hover:bg-accent"
                    >
                        {{ t('see_all') }}
                        <ArrowRight class="size-3.5" />
                    </Link>
                </div>

                <div
                    class="grid grid-cols-1 gap-2 min-[420px]:grid-cols-2 sm:grid-cols-3 sm:gap-3 xl:grid-cols-6"
                >
                    <Link
                        v-for="c in categories"
                        :key="c.id"
                        :href="`/catalogo?category=${c.slug}`"
                        class="group flex items-center gap-3 rounded-xl bg-card p-2 ring-1 ring-border/70 transition hover:ring-primary/40"
                    >
                        <div
                            class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-lg bg-muted/70"
                        >
                            <img
                                v-if="categoryImage(c)"
                                :src="categoryImage(c)!"
                                :alt="c.name"
                                loading="lazy"
                                class="size-10 object-contain transition-transform duration-300 group-hover:scale-110"
                            />
                            <component
                                v-else
                                :is="categoryIcon(c.slug)"
                                class="size-6 text-primary/60"
                            />
                        </div>
                        <div class="min-w-0">
                            <h3
                                class="truncate text-sm leading-tight font-semibold text-foreground group-hover:text-primary"
                            >
                                {{ c.name }}
                            </h3>
                            <p class="mt-0.5 text-xs text-muted-foreground">
                                {{ c.products_count }}
                                {{
                                    c.products_count === 1
                                        ? 'producto'
                                        : 'productos'
                                }}
                            </p>
                        </div>
                    </Link>
                </div>
            </div>
        </section>

        <!-- Destacados -->
        <section v-if="featured.length">
            <div
                class="mx-auto max-w-[1400px] px-4 pb-10 sm:px-6 lg:px-8 lg:pb-14"
            >
                <div class="mb-5 flex items-end justify-between gap-3">
                    <h2
                        class="font-display text-2xl font-extrabold tracking-tight text-foreground md:text-3xl"
                    >
                        {{ t('featured_products') }}
                    </h2>
                    <Link
                        href="/catalogo?sort=newest"
                        class="group inline-flex shrink-0 items-center gap-1 rounded-full px-3 py-1.5 text-sm font-semibold whitespace-nowrap text-primary transition hover:bg-accent"
                    >
                        {{ t('see_more') }}
                        <ArrowRight class="size-3.5" />
                    </Link>
                </div>
                <div
                    class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
                >
                    <ProductCard
                        v-for="p in featured"
                        :key="p.id"
                        :product="p"
                    />
                </div>
            </div>
        </section>

        <!-- Nuevos -->
        <section
            v-if="newest.length"
            class="mx-auto max-w-[1400px] px-4 pb-12 sm:px-6 lg:px-8 lg:pb-16"
        >
            <div class="mb-5 flex items-end justify-between gap-3">
                <h2
                    class="font-display text-2xl font-extrabold tracking-tight text-foreground md:text-3xl"
                >
                    {{ t('newest') }}
                </h2>
                <Link
                    href="/catalogo?sort=newest"
                    class="group inline-flex shrink-0 items-center gap-1 rounded-full px-3 py-1.5 text-sm font-semibold whitespace-nowrap text-primary transition hover:bg-accent"
                >
                    {{ t('see_more') }}
                    <ArrowRight class="size-3.5" />
                </Link>
            </div>
            <div
                class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5"
            >
                <ProductCard v-for="p in newest" :key="p.id" :product="p" />
            </div>
        </section>

        <!-- CTA final -->
        <section class="mx-auto max-w-[1400px] px-4 pb-14 sm:px-6 lg:px-8">
            <div
                class="flex flex-col items-center gap-3 rounded-2xl bg-primary px-6 py-12 text-center text-primary-foreground md:rounded-3xl md:py-16"
            >
                <h2
                    class="max-w-2xl font-display text-2xl leading-tight font-extrabold tracking-tight md:text-4xl"
                >
                    ¿Listo para encontrar lo que buscas?
                </h2>
                <p class="max-w-xl text-primary-foreground/80">
                    Explora nuestro catálogo o escríbenos por WhatsApp.
                </p>
                <div class="mt-2 flex flex-wrap justify-center gap-3">
                    <Button
                        as-child
                        size="lg"
                        class="h-11 rounded-full bg-white px-6 text-primary shadow-none hover:bg-white/90"
                    >
                        <Link href="/catalogo">
                            {{ t('view_catalog') }}
                            <ArrowRight class="size-4" />
                        </Link>
                    </Button>
                    <Button
                        v-if="store.whatsapp"
                        as-child
                        size="lg"
                        class="h-11 rounded-full bg-[#25D366] px-6 text-white shadow-none hover:bg-[#128C7E] hover:text-white"
                    >
                        <a
                            :href="`https://wa.me/${store.whatsapp.replace(/[^0-9]/g, '')}`"
                            target="_blank"
                        >
                            <MessageCircle class="size-4" />
                            WhatsApp
                        </a>
                    </Button>
                </div>
            </div>
        </section>
    </div>
</template>
