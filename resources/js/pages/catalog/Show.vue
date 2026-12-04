<script setup lang="ts">
import { Deferred, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    Check,
    ChevronDown,
    ChevronRight,
    Flame,
    Heart,
    MessageCircle,
    Minus,
    Phone,
    Plus,
    Send,
    ShoppingCart,
    Sparkles,
    Star,
} from 'lucide-vue-next';
import { computed, onMounted, ref, watchEffect } from 'vue';
import ProductCard from '@/components/catalog/ProductCard.vue';
import SeoHead from '@/components/catalog/SeoHead.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCart } from '@/composables/useCart';
import { useWishlist } from '@/composables/useWishlist';
import PublicLayout from '@/layouts/PublicLayout.vue';
import {
    buildWhatsAppLink,
    formatPrice,
    imageUrl,
    productMainImage,
} from '@/lib/catalog';
import type { CatalogProduct, StoreSettings } from '@/lib/catalog';
import { login } from '@/routes';

defineOptions({ layout: PublicLayout });

type Image = { id: number; path: string; alt: string; is_main: boolean };
type Attr = { id: number; key: string; value: string };
type Product = {
    id: number;
    code: string;
    name: string;
    slug: string;
    short_description: string | null;
    description: string | null;
    price: string;
    sale_price: string | null;
    stock: number;
    unit: string;
    is_featured: boolean;
    rating_avg?: number;
    reviews_count?: number;
    images: Image[];
    attributes: Attr[];
    category?: { id: number; name: string; slug: string } | null;
    brand?: { id: number; name: string; slug: string } | null;
};

type ReviewItem = {
    id: number;
    rating: number;
    comment: string | null;
    user_name: string;
    created_at: string;
};

type ReviewsData = {
    average: number;
    count: number;
    breakdown: Record<number, number>;
    user_review: {
        id: number;
        rating: number;
        comment: string | null;
        created_at: string;
    } | null;
    list: ReviewItem[];
};

const props = defineProps<{
    product: Product;
    related?: CatalogProduct[];
    alsoViewed?: CatalogProduct[];
    crossSelling?: CatalogProduct[];
    reviewsData?: ReviewsData;
    seo: {
        title: string;
        description: string | null;
        canonical: string;
        og_image: string | null;
        og_type?: string;
        json_ld?: Record<string, unknown> | null;
    };
}>();

const page = usePage();
const store = computed(() => page.props.store as StoreSettings);

const mainImageIdx = ref(
    props.product.images.findIndex((i) => i.is_main) >= 0
        ? props.product.images.findIndex((i) => i.is_main)
        : 0,
);

const currentPrice = computed(() =>
    Number(props.product.sale_price ?? props.product.price),
);
const showSale = computed(
    () =>
        !!props.product.sale_price &&
        Number(props.product.sale_price) < Number(props.product.price),
);
const inStock = computed(() => props.product.stock > 0);
const lowStock = computed(
    () => props.product.stock > 0 && props.product.stock <= 5,
);

const quantity = ref(1);
const incQ = () => (quantity.value = Math.min(999, quantity.value + 1));
const decQ = () => (quantity.value = Math.max(1, quantity.value - 1));

const waLink = computed(() =>
    buildWhatsAppLink(store.value.whatsapp, store.value.whatsapp_template, {
        name: props.product.name,
        code: props.product.code,
    }),
);

// Mini-form alterno
const form = useForm({
    customer_name: '',
    customer_phone: '',
    customer_email: '',
    message: '',
    product_id: props.product.id,
    quantity: 1,
    source: 'web',
});

const submitForm = () => {
    form.quantity = quantity.value;
    form.post('/consultas', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset(
                'customer_name',
                'customer_phone',
                'customer_email',
                'message',
            );
            quantity.value = 1;
        },
    });
};

// El estado del corazón depende de localStorage: renderizarlo solo tras el
// montaje para no romper la hidratación SSR.
const mounted = ref(false);
onMounted(() => (mounted.value = true));

// El formulario de "déjanos tus datos" arranca colapsado para que el recuadro
// de compra entre en pantalla; se despliega bajo demanda.
const showLeadForm = ref(false);

const { has: inWishlist, toggle: toggleWishlist } = useWishlist();
const isFavorite = computed(
    () => mounted.value && inWishlist(props.product.id),
);
const toggleCurrentFavorite = () => {
    const mainImg =
        props.product.images.find((i) => i.is_main) ?? props.product.images[0];
    toggleWishlist({
        product_id: props.product.id,
        slug: props.product.slug,
        name: props.product.name,
        code: props.product.code,
        price: currentPrice.value,
        image: mainImg ? imageUrl(mainImg.path) : null,
    });
};

const { add: addToCart } = useCart();
const addCurrentToCart = () => {
    const mainImg =
        props.product.images.find((i) => i.is_main) ?? props.product.images[0];
    addToCart(
        {
            product_id: props.product.id,
            slug: props.product.slug,
            name: props.product.name,
            code: props.product.code,
            price: currentPrice.value,
            image: mainImg ? imageUrl(mainImg.path) : null,
        },
        quantity.value,
    );
};

const sendWhatsApp = () => {
    // También dejamos registro de la consulta antes de redirigir
    form.quantity = quantity.value;
    form.transform((data) => ({
        ...data,
        source: 'whatsapp',
        customer_name: data.customer_name || 'Cliente WhatsApp',
        customer_phone: data.customer_phone || 'no provisto',
    })).post('/consultas', {
        preserveScroll: true,
        onFinish: () => window.open(waLink.value, '_blank'),
    });
};

// Autenticación de usuario para reseñas
const user = computed(
    () =>
        page.props.auth?.user as {
            id: number;
            name: string;
            email: string;
        } | null,
);

// Agregar producto complementario directamente al carrito
const addCrossSellToCart = (item: CatalogProduct) => {
    addToCart(
        {
            product_id: item.id,
            slug: item.slug,
            name: item.name,
            code: item.code,
            price: Number(item.sale_price ?? item.price),
            image: productMainImage(item),
        },
        1,
    );
};

// Formulario de reseña de producto
const reviewForm = useForm({
    rating: 5,
    comment: '',
});

const reviewSuccessMsg = ref('');

watchEffect(() => {
    if (props.reviewsData?.user_review) {
        reviewForm.rating = props.reviewsData.user_review.rating;
        reviewForm.comment = props.reviewsData.user_review.comment || '';
    }
});

const submitReview = () => {
    reviewForm.post(`/catalogo/${props.product.slug}/resenas`, {
        preserveScroll: true,
        onSuccess: () => {
            reviewSuccessMsg.value = '¡Gracias por compartir tu opinión!';
            setTimeout(() => {
                reviewSuccessMsg.value = '';
            }, 4000);
        },
    });
};
</script>

<template>
    <SeoHead
        :title="seo.title"
        :description="seo.description ?? undefined"
        :canonical="seo.canonical"
        :og-image="seo.og_image ?? undefined"
        og-type="product"
        :json-ld="seo.json_ld ?? undefined"
    />

    <div class="mx-auto max-w-[1400px] px-4 py-5 sm:px-6 lg:px-8">
        <!-- Breadcrumb -->
        <nav
            class="mb-5 flex flex-wrap items-center gap-1.5 text-sm text-muted-foreground"
        >
            <Link href="/" class="transition hover:text-foreground"
                >Inicio</Link
            >
            <ChevronRight class="size-3.5 opacity-60" />
            <Link href="/catalogo" class="transition hover:text-foreground"
                >Catálogo</Link
            >
            <template v-if="product.category">
                <ChevronRight class="size-3.5 opacity-60" />
                <Link
                    :href="`/catalogo?category=${product.category.slug}`"
                    class="transition hover:text-foreground"
                >
                    {{ product.category.name }}
                </Link>
            </template>
            <ChevronRight class="size-3.5 opacity-60" />
            <span class="line-clamp-1 font-medium text-foreground">{{
                product.name
            }}</span>
        </nav>

        <div
            class="grid gap-8 md:grid-cols-[minmax(0,340px)_1fr] lg:grid-cols-[minmax(0,460px)_1fr] lg:gap-10"
        >
            <!-- Galería -->
            <div
                class="mx-auto w-full max-w-xs space-y-3 sm:max-w-sm md:max-w-none lg:sticky lg:top-24 lg:self-start"
            >
                <div
                    class="relative aspect-square overflow-hidden rounded-2xl bg-card ring-1 ring-border/70"
                >
                    <img
                        v-if="product.images[mainImageIdx]"
                        :src="imageUrl(product.images[mainImageIdx].path)!"
                        :alt="product.images[mainImageIdx].alt"
                        class="h-full w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-full w-full items-center justify-center text-muted-foreground"
                    >
                        Sin imagen
                    </div>
                </div>
                <div
                    v-if="product.images.length > 1"
                    class="grid grid-cols-5 gap-2"
                >
                    <button
                        v-for="(img, i) in product.images"
                        :key="img.id"
                        type="button"
                        @click="mainImageIdx = i"
                        class="aspect-square overflow-hidden rounded-xl ring-2 ring-offset-2 ring-offset-background transition"
                        :class="
                            i === mainImageIdx
                                ? 'ring-primary'
                                : 'opacity-80 ring-transparent hover:opacity-100 hover:ring-border'
                        "
                    >
                        <img
                            :src="imageUrl(img.path)!"
                            :alt="img.alt"
                            class="h-full w-full object-cover"
                        />
                    </button>
                </div>
            </div>

            <!-- Info -->
            <div class="max-w-2xl space-y-3">
                <div>
                    <p
                        v-if="product.brand"
                        class="mb-2 inline-flex rounded-full bg-accent px-2.5 py-0.5 text-xs font-semibold text-accent-foreground"
                    >
                        {{ product.brand.name }}
                    </p>
                    <h1
                        class="font-display text-xl leading-snug font-bold tracking-tight md:text-2xl"
                    >
                        {{ product.name }}
                    </h1>
                    <div
                        class="mt-1 flex flex-wrap items-center gap-3 text-sm text-muted-foreground"
                    >
                        <span>Código: {{ product.code }}</span>
                        <template
                            v-if="
                                product.reviews_count &&
                                product.reviews_count > 0
                            "
                        >
                            <span>·</span>
                            <a
                                href="#opiniones"
                                class="inline-flex items-center gap-1 font-semibold text-foreground transition hover:text-primary"
                            >
                                <Star
                                    class="size-3.5 fill-amber-400 text-amber-400"
                                />
                                <span>{{ product.rating_avg }}</span>
                                <span class="text-xs text-muted-foreground"
                                    >({{
                                        product.reviews_count
                                    }}
                                    opiniones)</span
                                >
                            </a>
                        </template>
                    </div>
                </div>

                <div v-if="store.show_prices" class="flex items-baseline gap-3">
                    <span
                        class="tabular font-display text-2xl font-extrabold tracking-tight md:text-[1.75rem]"
                        :class="showSale ? 'text-destructive' : ''"
                    >
                        {{
                            formatPrice(
                                product.sale_price ?? product.price,
                                store.currency_symbol,
                            )
                        }}
                    </span>
                    <span
                        v-if="showSale"
                        class="text-lg text-muted-foreground line-through"
                    >
                        {{ formatPrice(product.price, store.currency_symbol) }}
                    </span>
                    <Badge v-if="showSale" variant="destructive">Oferta</Badge>
                </div>

                <div v-if="store.show_stock">
                    <Badge
                        v-if="!inStock"
                        variant="secondary"
                        class="gap-1 rounded-full px-2.5 py-1 text-muted-foreground"
                    >
                        Sin stock
                    </Badge>
                    <Badge
                        v-else-if="lowStock"
                        variant="outline"
                        class="gap-1.5 rounded-full border-amber-300 bg-amber-50 px-3 py-1 font-semibold text-amber-800 shadow-xs dark:border-amber-700/60 dark:bg-amber-950/40 dark:text-amber-300"
                    >
                        <Flame
                            class="size-3.5 animate-pulse fill-amber-500 text-amber-500"
                        />
                        ¡Pocas unidades! Solo quedan {{ product.stock }}
                        {{ product.unit }}
                    </Badge>
                    <Badge
                        v-else
                        variant="outline"
                        class="gap-1 rounded-full border-emerald-200 bg-emerald-50 px-2.5 py-1 text-emerald-700 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-400"
                    >
                        <Check class="size-3" /> En stock ({{ product.stock }}
                        {{ product.unit }})
                    </Badge>
                </div>

                <p
                    v-if="product.short_description"
                    class="text-sm text-muted-foreground"
                >
                    {{ product.short_description }}
                </p>

                <!-- Selector cantidad + acciones -->
                <Card
                    class="rounded-2xl py-5 shadow-none ring-1 ring-border/50"
                >
                    <CardContent class="space-y-3">
                        <div class="flex items-center gap-3">
                            <Label>Cantidad</Label>
                            <div
                                class="flex items-center rounded-full border bg-card p-0.5"
                            >
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    class="rounded-full"
                                    @click="decQ"
                                >
                                    <Minus class="size-3" />
                                </Button>
                                <span
                                    class="w-10 text-center text-sm font-medium"
                                    >{{ quantity }}</span
                                >
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="icon-sm"
                                    class="rounded-full"
                                    @click="incQ"
                                >
                                    <Plus class="size-3" />
                                </Button>
                            </div>
                            <span
                                v-if="store.show_prices"
                                class="ml-auto text-sm text-muted-foreground"
                            >
                                Subtotal:
                                <span class="font-semibold text-foreground">
                                    {{
                                        formatPrice(
                                            currentPrice * quantity,
                                            store.currency_symbol,
                                        )
                                    }}
                                </span>
                            </span>
                        </div>

                        <div class="flex gap-2">
                            <Button
                                v-if="inStock"
                                type="button"
                                size="lg"
                                class="h-11 flex-1 rounded-full"
                                @click="addCurrentToCart"
                            >
                                <ShoppingCart class="size-4" />
                                Agregar al carrito
                            </Button>
                            <Button
                                type="button"
                                size="lg"
                                variant="outline"
                                :class="[
                                    'h-11 rounded-full',
                                    inStock ? 'w-11 px-0' : 'w-full',
                                ]"
                                :aria-label="
                                    isFavorite
                                        ? 'Quitar de favoritos'
                                        : 'Agregar a favoritos'
                                "
                                :aria-pressed="isFavorite"
                                @click="toggleCurrentFavorite"
                            >
                                <Heart
                                    class="size-4"
                                    :class="
                                        isFavorite
                                            ? 'fill-destructive text-destructive'
                                            : ''
                                    "
                                />
                                <span v-if="!inStock"
                                    >Guardar en favoritos</span
                                >
                            </Button>
                        </div>

                        <p
                            v-if="store.show_stock && lowStock"
                            class="text-xs font-medium text-amber-600 dark:text-amber-400"
                        >
                            ⚡ Alta demanda: quedan pocas unidades disponibles
                            en almacén.
                        </p>

                        <Button
                            v-if="store.whatsapp"
                            type="button"
                            size="lg"
                            variant="outline"
                            class="h-11 w-full rounded-full border-emerald-600/60 text-emerald-700 hover:border-emerald-600 hover:bg-emerald-50 hover:text-emerald-800"
                            @click="sendWhatsApp"
                        >
                            <MessageCircle class="size-4" />
                            Consultar por WhatsApp
                        </Button>

                        <button
                            type="button"
                            class="flex w-full items-center justify-center gap-1 text-center text-xs text-muted-foreground transition hover:text-foreground"
                            :aria-expanded="showLeadForm"
                            @click="showLeadForm = !showLeadForm"
                        >
                            o déjanos tus datos y te contactamos
                            <ChevronDown
                                class="size-3.5 transition-transform"
                                :class="{ 'rotate-180': showLeadForm }"
                            />
                        </button>

                        <form
                            v-show="showLeadForm"
                            @submit.prevent="submitForm"
                            class="space-y-2"
                        >
                            <div class="grid gap-2 sm:grid-cols-2">
                                <Input
                                    v-model="form.customer_name"
                                    placeholder="Tu nombre"
                                    required
                                />
                                <Input
                                    v-model="form.customer_phone"
                                    placeholder="Teléfono"
                                    required
                                />
                            </div>
                            <Input
                                v-model="form.customer_email"
                                type="email"
                                placeholder="Email (opcional)"
                            />
                            <textarea
                                v-model="form.message"
                                rows="2"
                                placeholder="Mensaje (opcional)"
                                class="w-full rounded-md border bg-card px-3 py-2 text-sm"
                            ></textarea>
                            <Button
                                type="submit"
                                variant="outline"
                                class="w-full"
                                :disabled="form.processing"
                            >
                                <Send class="size-4" /> Enviar consulta
                            </Button>
                            <p
                                v-if="form.errors.customer_name"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.customer_name }}
                            </p>
                            <p
                                v-if="form.errors.customer_phone"
                                class="text-xs text-destructive"
                            >
                                {{ form.errors.customer_phone }}
                            </p>
                        </form>

                        <div
                            v-if="store.whatsapp"
                            class="border-t pt-3 text-center text-xs text-muted-foreground"
                        >
                            <Phone class="mr-1 inline size-3" />
                            {{ store.whatsapp }}
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Descripción y características -->
        <div class="mt-10 grid gap-8 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <h2 class="mb-3 font-display text-lg font-bold">Descripción</h2>
                <p
                    v-if="product.description"
                    class="text-sm leading-relaxed whitespace-pre-line text-muted-foreground"
                >
                    {{ product.description }}
                </p>
                <p v-else class="text-sm text-muted-foreground">
                    Sin descripción.
                </p>
            </div>

            <div v-if="product.attributes.length">
                <h2 class="mb-3 font-display text-lg font-bold">
                    Características
                </h2>
                <dl
                    class="divide-y overflow-hidden rounded-2xl bg-card text-sm ring-1 ring-border/70"
                >
                    <div
                        v-for="a in product.attributes"
                        :key="a.id"
                        class="flex justify-between gap-3 px-4 py-2.5"
                    >
                        <dt class="text-muted-foreground">{{ a.key }}</dt>
                        <dd class="font-medium">{{ a.value }}</dd>
                    </div>
                </dl>
            </div>
        </div>

        <!-- Frecuentemente comprados juntos (Cross-selling) -->
        <Deferred data="crossSelling">
            <template #fallback>
                <div
                    class="mt-12 rounded-3xl border border-border/60 bg-card p-6"
                >
                    <div
                        class="mb-4 h-6 w-64 animate-pulse rounded bg-muted"
                    ></div>
                    <div
                        class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <div
                            v-for="i in 4"
                            :key="i"
                            class="h-28 animate-pulse rounded-2xl bg-muted/60"
                        ></div>
                    </div>
                </div>
            </template>
            <div
                v-if="crossSelling && crossSelling.length"
                class="mt-12 rounded-3xl border border-border/70 bg-card p-6 elev-1"
            >
                <div class="mb-1 flex items-center gap-2">
                    <Sparkles class="size-5 text-primary" />
                    <h2
                        class="font-display text-xl font-extrabold tracking-tight"
                    >
                        Frecuentemente comprados juntos
                    </h2>
                </div>
                <p class="mb-5 text-sm text-muted-foreground">
                    Accesorios y complementos recomendados para este producto.
                </p>

                <div
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <div
                        v-for="item in crossSelling"
                        :key="item.id"
                        class="flex flex-col justify-between rounded-2xl border border-border/60 bg-muted/20 p-3.5 transition hover:border-primary/40 hover:bg-card"
                    >
                        <div class="flex items-start gap-3">
                            <img
                                v-if="productMainImage(item)"
                                :src="productMainImage(item)!"
                                :alt="item.name"
                                class="size-16 shrink-0 rounded-xl object-cover ring-1 ring-border/60"
                                loading="lazy"
                            />
                            <div class="min-w-0 flex-1">
                                <Link
                                    :href="`/catalogo/${item.slug}`"
                                    class="line-clamp-2 text-xs font-semibold hover:text-primary"
                                >
                                    {{ item.name }}
                                </Link>
                                <p
                                    class="mt-1 text-xs font-bold text-foreground"
                                >
                                    {{
                                        formatPrice(
                                            item.sale_price ?? item.price,
                                            store.currency_symbol,
                                        )
                                    }}
                                </p>
                            </div>
                        </div>

                        <div class="mt-3 border-t border-border/50 pt-2">
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                class="h-8 w-full gap-1 rounded-full text-xs font-semibold transition hover:bg-primary hover:text-primary-foreground"
                                @click="addCrossSellToCart(item)"
                            >
                                <Plus class="size-3.5" />
                                Agregar al pedido
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </Deferred>

        <!-- Opiniones y Calificaciones de Clientes -->
        <Deferred data="reviewsData">
            <template #fallback>
                <div class="mt-14">
                    <div
                        class="mb-4 h-7 w-60 animate-pulse rounded bg-muted"
                    ></div>
                    <div class="grid gap-6 lg:grid-cols-12">
                        <div
                            class="h-64 animate-pulse rounded-2xl bg-muted/60 lg:col-span-5"
                        ></div>
                        <div
                            class="h-64 animate-pulse rounded-2xl bg-muted/60 lg:col-span-7"
                        ></div>
                    </div>
                </div>
            </template>
            <div id="opiniones" class="mt-14 scroll-mt-24">
                <div
                    class="mb-6 flex flex-wrap items-baseline justify-between gap-3 border-b border-border/70 pb-4"
                >
                    <div>
                        <h2
                            class="font-display text-xl font-extrabold tracking-tight sm:text-2xl"
                        >
                            Opiniones y Calificaciones
                        </h2>
                        <p class="text-sm text-muted-foreground">
                            Experiencias de clientes sobre este producto.
                        </p>
                    </div>
                    <div
                        v-if="reviewsData && reviewsData.count > 0"
                        class="flex items-center gap-2"
                    >
                        <div class="flex items-center text-amber-400">
                            <Star
                                v-for="s in 5"
                                :key="s"
                                class="size-5"
                                :class="
                                    s <= Math.round(reviewsData.average)
                                        ? 'fill-amber-400 text-amber-400'
                                        : 'text-muted-foreground/30'
                                "
                            />
                        </div>
                        <span
                            class="font-display text-lg font-extrabold text-foreground"
                            >{{ reviewsData.average }}</span
                        >
                        <span class="text-sm text-muted-foreground"
                            >({{ reviewsData.count }} opiniones)</span
                        >
                    </div>
                </div>

                <div class="grid gap-8 lg:grid-cols-12">
                    <!-- Resumen de puntuación y formulario (5 columnas) -->
                    <div class="space-y-6 lg:col-span-5">
                        <!-- Desglose de estrellas -->
                        <div
                            class="rounded-2xl border border-border/60 bg-card p-5"
                        >
                            <div class="flex items-center gap-4">
                                <div class="text-center">
                                    <span
                                        class="font-display text-4xl font-extrabold text-foreground"
                                    >
                                        {{ reviewsData?.average ?? '0.0' }}
                                    </span>
                                    <div
                                        class="mt-1 flex items-center justify-center gap-0.5 text-amber-400"
                                    >
                                        <Star
                                            v-for="s in 5"
                                            :key="s"
                                            class="size-3.5"
                                            :class="
                                                s <=
                                                Math.round(
                                                    reviewsData?.average ?? 0,
                                                )
                                                    ? 'fill-amber-400 text-amber-400'
                                                    : 'text-muted-foreground/30'
                                            "
                                        />
                                    </div>
                                    <span
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{ reviewsData?.count ?? 0 }}
                                        valoraciones
                                    </span>
                                </div>
                                <div
                                    class="flex-1 space-y-1.5 border-l border-border/60 pl-4"
                                >
                                    <div
                                        v-for="star in [5, 4, 3, 2, 1]"
                                        :key="star"
                                        class="flex items-center gap-2 text-xs"
                                    >
                                        <span
                                            class="w-4 font-semibold text-muted-foreground"
                                            >{{ star }}★</span
                                        >
                                        <div
                                            class="h-2 flex-1 overflow-hidden rounded-full bg-muted"
                                        >
                                            <div
                                                class="h-full rounded-full bg-amber-400 transition-all duration-300"
                                                :style="{
                                                    width: reviewsData?.count
                                                        ? `${((reviewsData.breakdown[star] || 0) / reviewsData.count) * 100}%`
                                                        : '0%',
                                                }"
                                            ></div>
                                        </div>
                                        <span
                                            class="tabular w-6 text-right text-[11px] text-muted-foreground"
                                        >
                                            {{
                                                reviewsData?.breakdown[star] ||
                                                0
                                            }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Formulario de opinión -->
                        <div
                            class="rounded-2xl border border-border/60 bg-card p-5"
                        >
                            <h3 class="mb-1 text-sm font-bold text-foreground">
                                {{
                                    reviewsData?.user_review
                                        ? 'Tu opinión sobre este producto'
                                        : 'Deja tu opinión'
                                }}
                            </h3>
                            <p class="mb-4 text-xs text-muted-foreground">
                                Comparte tu experiencia con otros compradores.
                            </p>

                            <div
                                v-if="!user"
                                class="rounded-xl border border-dashed border-border p-4 text-center"
                            >
                                <p class="text-xs text-muted-foreground">
                                    Para calificar este producto debes iniciar
                                    sesión con tu cuenta.
                                </p>
                                <Button
                                    as-child
                                    size="sm"
                                    class="mt-3 rounded-full text-xs font-semibold"
                                >
                                    <Link :href="login()">
                                        Iniciar sesión
                                    </Link>
                                </Button>
                            </div>

                            <form
                                v-else
                                @submit.prevent="submitReview"
                                class="space-y-4"
                            >
                                <div>
                                    <Label class="text-xs text-muted-foreground"
                                        >Calificación</Label
                                    >
                                    <div
                                        class="mt-1.5 flex items-center gap-1.5"
                                    >
                                        <button
                                            v-for="star in 5"
                                            :key="star"
                                            type="button"
                                            class="p-0.5 transition hover:scale-110"
                                            @click="reviewForm.rating = star"
                                        >
                                            <Star
                                                class="size-6 cursor-pointer"
                                                :class="
                                                    star <= reviewForm.rating
                                                        ? 'fill-amber-400 text-amber-400'
                                                        : 'text-muted-foreground/30'
                                                "
                                            />
                                        </button>
                                        <span
                                            class="ml-2 text-xs font-semibold text-foreground"
                                        >
                                            {{
                                                [
                                                    'Muy malo',
                                                    'Malo',
                                                    'Regular',
                                                    'Bueno',
                                                    'Excelente',
                                                ][reviewForm.rating - 1]
                                            }}
                                        </span>
                                    </div>
                                    <p
                                        v-if="reviewForm.errors.rating"
                                        class="mt-1 text-xs text-destructive"
                                    >
                                        {{ reviewForm.errors.rating }}
                                    </p>
                                </div>

                                <div>
                                    <Label class="text-xs text-muted-foreground"
                                        >Comentario (opcional)</Label
                                    >
                                    <textarea
                                        v-model="reviewForm.comment"
                                        rows="3"
                                        placeholder="Cuéntanos qué tal te pareció la calidad, funcionamiento..."
                                        class="mt-1.5 w-full rounded-xl border border-input bg-background p-3 text-xs text-foreground placeholder:text-muted-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                                    ></textarea>
                                    <p
                                        v-if="reviewForm.errors.comment"
                                        class="mt-1 text-xs text-destructive"
                                    >
                                        {{ reviewForm.errors.comment }}
                                    </p>
                                </div>

                                <div
                                    v-if="reviewSuccessMsg"
                                    class="rounded-lg bg-emerald-500/10 p-2.5 text-center text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                                >
                                    {{ reviewSuccessMsg }}
                                </div>

                                <Button
                                    type="submit"
                                    size="sm"
                                    class="w-full rounded-full text-xs font-semibold"
                                    :disabled="reviewForm.processing"
                                >
                                    {{
                                        reviewsData?.user_review
                                            ? 'Actualizar mi opinión'
                                            : 'Publicar opinión'
                                    }}
                                </Button>
                            </form>
                        </div>
                    </div>

                    <!-- Lista de opiniones (7 columnas) -->
                    <div class="lg:col-span-7">
                        <div
                            v-if="reviewsData && reviewsData.list.length"
                            class="space-y-3.5"
                        >
                            <div
                                v-for="rev in reviewsData.list"
                                :key="rev.id"
                                class="rounded-2xl border border-border/60 bg-card p-4 transition"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="grid size-8 place-items-center rounded-full bg-primary/10 text-xs font-bold text-primary"
                                        >
                                            {{
                                                (rev.user_name || 'U')
                                                    .charAt(0)
                                                    .toUpperCase()
                                            }}
                                        </div>
                                        <div>
                                            <p
                                                class="text-xs font-semibold text-foreground"
                                            >
                                                {{ rev.user_name }}
                                            </p>
                                            <span
                                                class="text-[10px] text-muted-foreground"
                                            >
                                                {{ rev.created_at }}
                                            </span>
                                        </div>
                                    </div>
                                    <div
                                        class="flex items-center text-amber-400"
                                    >
                                        <Star
                                            v-for="s in 5"
                                            :key="s"
                                            class="size-3.5"
                                            :class="
                                                s <= rev.rating
                                                    ? 'fill-amber-400 text-amber-400'
                                                    : 'text-muted-foreground/30'
                                            "
                                        />
                                    </div>
                                </div>

                                <p
                                    v-if="rev.comment"
                                    class="mt-2.5 text-xs leading-relaxed text-muted-foreground"
                                >
                                    {{ rev.comment }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-else
                            class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-border/80 p-12 text-center"
                        >
                            <Star
                                class="size-10 stroke-1 text-muted-foreground/40"
                            />
                            <h4
                                class="mt-3 text-sm font-semibold text-foreground"
                            >
                                Sin opiniones todavía
                            </h4>
                            <p
                                class="mt-1 max-w-sm text-xs text-muted-foreground"
                            >
                                Sé el primero en calificar este producto y
                                contarle a otros clientes qué tal te pareció.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </Deferred>

        <!-- Relacionados -->
        <Deferred data="related">
            <template #fallback>
                <div class="mt-12">
                    <div
                        class="mb-4 h-7 w-56 animate-pulse rounded bg-muted"
                    ></div>
                    <div
                        class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5"
                    >
                        <div
                            v-for="i in 5"
                            :key="i"
                            class="overflow-hidden rounded-2xl border border-border/60 bg-card p-3 shadow-xs"
                        >
                            <div
                                class="aspect-square w-full animate-pulse rounded-xl bg-muted"
                            ></div>
                            <div class="mt-3 space-y-2">
                                <div
                                    class="h-3 w-1/3 animate-pulse rounded bg-muted"
                                ></div>
                                <div
                                    class="h-4 w-4/5 animate-pulse rounded bg-muted"
                                ></div>
                                <div
                                    class="h-5 w-1/2 animate-pulse rounded bg-muted"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            <div v-if="related && related.length" class="mt-12">
                <h2
                    class="mb-4 font-display text-xl font-extrabold tracking-tight"
                >
                    Productos relacionados
                </h2>
                <div
                    class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5"
                >
                    <ProductCard
                        v-for="p in related"
                        :key="p.id"
                        :product="p"
                    />
                </div>
            </div>
        </Deferred>

        <!-- También te puede interesar -->
        <Deferred data="alsoViewed">
            <template #fallback>
                <div class="mt-12">
                    <div
                        class="mb-2 h-7 w-64 animate-pulse rounded bg-muted"
                    ></div>
                    <div
                        class="mb-4 h-4 w-80 animate-pulse rounded bg-muted"
                    ></div>
                    <div
                        class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5"
                    >
                        <div
                            v-for="i in 4"
                            :key="i"
                            class="overflow-hidden rounded-2xl border border-border/60 bg-card p-3 shadow-xs"
                        >
                            <div
                                class="aspect-square w-full animate-pulse rounded-xl bg-muted"
                            ></div>
                            <div class="mt-3 space-y-2">
                                <div
                                    class="h-3 w-1/3 animate-pulse rounded bg-muted"
                                ></div>
                                <div
                                    class="h-4 w-4/5 animate-pulse rounded bg-muted"
                                ></div>
                                <div
                                    class="h-5 w-1/2 animate-pulse rounded bg-muted"
                                ></div>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
            <div v-if="alsoViewed && alsoViewed.length" class="mt-12">
                <h2
                    class="mb-4 font-display text-xl font-extrabold tracking-tight"
                >
                    También te puede interesar
                </h2>
                <p class="mb-3 text-sm text-muted-foreground">
                    Lo más visto en esta categoría últimamente.
                </p>
                <div
                    class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 xl:grid-cols-5"
                >
                    <ProductCard
                        v-for="p in alsoViewed"
                        :key="p.id"
                        :product="p"
                    />
                </div>
            </div>
        </Deferred>
    </div>
</template>
