<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Barcode,
    Minus,
    Plus,
    Printer,
    Search,
    Trash2,
} from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { generateBarcodeBars } from '@/lib/barcode';
import { formatPrice } from '@/lib/catalog';
import type { StoreSettings } from '@/lib/catalog';

defineOptions({
    layout: () => ({
        breadcrumbs: [
            { title: 'Panel', href: '/admin' },
            { title: 'Productos', href: '/admin/products' },
            { title: 'Imprimir etiquetas', href: '/admin/products/labels' },
        ],
    }),
});

type LabelProduct = {
    id: number;
    code: string;
    name: string;
    price: number;
    sale_price: number | null;
};

type QueueItem = {
    product: LabelProduct;
    quantity: number;
};

const props = defineProps<{
    products: LabelProduct[];
    selectedProductId?: number | null;
}>();

const page = usePage();
const store = computed(() => page.props.store as StoreSettings);

// Configuración de formato
type LabelFormat = 'thermal_50x30' | 'thermal_58' | 'a4_sheet';
const selectedFormat = ref<LabelFormat>('thermal_50x30');

// Opciones de visualización
const showStoreName = ref(true);
const showBarcode = ref(true);
const showCode = ref(true);
const showPrice = ref(true);

// Cola de productos a imprimir
const queue = ref<QueueItem[]>([]);

// Buscador de productos
const searchQuery = ref('');
const searchResults = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    if (!q) {
        return [];
    }

    return props.products
        .filter(
            (p) =>
                p.name.toLowerCase().includes(q) ||
                p.code.toLowerCase().includes(q),
        )
        .slice(0, 8);
});

const addToQueue = (product: LabelProduct, quantity: number = 1) => {
    const existing = queue.value.find((item) => item.product.id === product.id);

    if (existing) {
        existing.quantity += quantity;
    } else {
        queue.value.push({ product, quantity });
    }
};

const removeFromQueue = (productId: number) => {
    queue.value = queue.value.filter((item) => item.product.id !== productId);
};

const updateQuantity = (productId: number, delta: number) => {
    const item = queue.value.find((i) => i.product.id === productId);

    if (!item) {
        return;
    }

    item.quantity = Math.max(1, item.quantity + delta);
};

const clearQueue = () => {
    queue.value = [];
};

const addAllProducts = () => {
    props.products.forEach((p) => {
        if (!queue.value.some((item) => item.product.id === p.id)) {
            queue.value.push({ product: p, quantity: 1 });
        }
    });
};

// Generar lista plana de todas las etiquetas a imprimir
const flattenedLabels = computed(() => {
    const list: LabelProduct[] = [];
    queue.value.forEach((item) => {
        for (let i = 0; i < item.quantity; i++) {
            list.push(item.product);
        }
    });

    return list;
});

const totalLabelsCount = computed(() => flattenedLabels.value.length);

onMounted(() => {
    if (props.selectedProductId) {
        const preselected = props.products.find(
            (p) => p.id === props.selectedProductId,
        );

        if (preselected) {
            addToQueue(preselected, 5);
        }
    } else if (props.products.length > 0 && queue.value.length === 0) {
        // Cargar los primeros 2 productos de muestra
        addToQueue(props.products[0], 2);

        if (props.products[1]) {
            addToQueue(props.products[1], 1);
        }
    }
});

const printLabels = () => {
    window.print();
};
</script>

<template>
    <Head title="Imprimir Etiquetas de Código de Barras" />

    <div class="space-y-6">
        <!-- Encabezado no imprimible -->
        <div class="no-print flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <Button
                    variant="outline"
                    size="icon"
                    as-child
                    class="size-9 rounded-full"
                >
                    <Link href="/admin/products">
                        <ArrowLeft class="size-4" />
                    </Link>
                </Button>
                <div>
                    <h1
                        class="font-display text-2xl font-bold tracking-tight text-foreground"
                    >
                        Impresión de Etiquetas y Códigos de Barras
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Genera etiquetas adhesivas térmicas o en planchas A4 con
                        código de barras, SKU y precio.
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    size="lg"
                    class="gap-2 rounded-full font-semibold shadow-sm"
                    :disabled="totalLabelsCount === 0"
                    @click="printLabels"
                >
                    <Printer class="size-4" />
                    Imprimir {{ totalLabelsCount }}
                    {{ totalLabelsCount === 1 ? 'etiqueta' : 'etiquetas' }}
                </Button>
            </div>
        </div>

        <!-- Panel de Configuración y Cola (no imprimible) -->
        <div class="no-print grid gap-6 lg:grid-cols-12">
            <!-- Columna Izquierda: Configuración del formato y selector de productos -->
            <div class="space-y-6 lg:col-span-5">
                <!-- Formato de papel -->
                <Card class="rounded-2xl">
                    <CardHeader class="pb-3">
                        <CardTitle class="text-base font-semibold"
                            >Formato de Impresión</CardTitle
                        >
                    </CardHeader>
                    <CardContent class="space-y-4">
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                            <button
                                type="button"
                                class="flex cursor-pointer flex-col items-center justify-center rounded-xl border p-3 text-center transition"
                                :class="
                                    selectedFormat === 'thermal_50x30'
                                        ? 'border-primary bg-primary/10 font-bold text-primary ring-2 ring-primary/20'
                                        : 'border-border bg-card text-muted-foreground hover:bg-muted'
                                "
                                @click="selectedFormat = 'thermal_50x30'"
                            >
                                <span class="text-xs font-bold"
                                    >Térmica 50×30</span
                                >
                                <span class="text-[10px] opacity-75"
                                    >Rollo Adhesivo</span
                                >
                            </button>

                            <button
                                type="button"
                                class="flex cursor-pointer flex-col items-center justify-center rounded-xl border p-3 text-center transition"
                                :class="
                                    selectedFormat === 'thermal_58'
                                        ? 'border-primary bg-primary/10 font-bold text-primary ring-2 ring-primary/20'
                                        : 'border-border bg-card text-muted-foreground hover:bg-muted'
                                "
                                @click="selectedFormat = 'thermal_58'"
                            >
                                <span class="text-xs font-bold"
                                    >Térmica 58mm</span
                                >
                                <span class="text-[10px] opacity-75"
                                    >Rollo Continuo</span
                                >
                            </button>

                            <button
                                type="button"
                                class="flex cursor-pointer flex-col items-center justify-center rounded-xl border p-3 text-center transition"
                                :class="
                                    selectedFormat === 'a4_sheet'
                                        ? 'border-primary bg-primary/10 font-bold text-primary ring-2 ring-primary/20'
                                        : 'border-border bg-card text-muted-foreground hover:bg-muted'
                                "
                                @click="selectedFormat = 'a4_sheet'"
                            >
                                <span class="text-xs font-bold"
                                    >Plancha A4</span
                                >
                                <span class="text-[10px] opacity-75"
                                    >30 por hoja (3×10)</span
                                >
                            </button>
                        </div>

                        <!-- Checkboxes de contenido -->
                        <div class="border-t border-border/70 pt-2">
                            <Label
                                class="text-xs font-semibold text-muted-foreground uppercase"
                            >
                                Contenido de la etiqueta
                            </Label>
                            <div class="mt-2.5 grid grid-cols-2 gap-2 text-xs">
                                <label
                                    class="flex cursor-pointer items-center gap-2"
                                >
                                    <input
                                        type="checkbox"
                                        v-model="showStoreName"
                                        class="rounded border-input text-primary focus:ring-primary"
                                    />
                                    <span>Nombre de tienda</span>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center gap-2"
                                >
                                    <input
                                        type="checkbox"
                                        v-model="showBarcode"
                                        class="rounded border-input text-primary focus:ring-primary"
                                    />
                                    <span>Código de barras</span>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center gap-2"
                                >
                                    <input
                                        type="checkbox"
                                        v-model="showCode"
                                        class="rounded border-input text-primary focus:ring-primary"
                                    />
                                    <span>Código SKU</span>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center gap-2"
                                >
                                    <input
                                        type="checkbox"
                                        v-model="showPrice"
                                        class="rounded border-input text-primary focus:ring-primary"
                                    />
                                    <span>Precio de venta</span>
                                </label>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Selector de productos -->
                <Card class="rounded-2xl">
                    <CardHeader class="pb-3">
                        <div class="flex items-center justify-between">
                            <CardTitle class="text-base font-semibold"
                                >Agregar Productos</CardTitle
                            >
                            <Button
                                variant="ghost"
                                size="sm"
                                class="h-7 text-xs text-primary"
                                @click="addAllProducts"
                            >
                                + Todo el catálogo
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="relative">
                            <Search
                                class="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                            />
                            <Input
                                v-model="searchQuery"
                                placeholder="Buscar producto por nombre o código..."
                                class="rounded-xl pl-9 text-xs"
                            />
                        </div>

                        <!-- Resultados de búsqueda -->
                        <div
                            v-if="searchResults.length"
                            class="max-h-48 divide-y overflow-y-auto rounded-xl border bg-card"
                        >
                            <div
                                v-for="prod in searchResults"
                                :key="prod.id"
                                class="flex cursor-pointer items-center justify-between p-2.5 transition hover:bg-muted/50"
                                @click="addToQueue(prod, 1)"
                            >
                                <div class="min-w-0 pr-2">
                                    <p
                                        class="truncate text-xs font-semibold text-foreground"
                                    >
                                        {{ prod.name }}
                                    </p>
                                    <p
                                        class="text-[10px] text-muted-foreground"
                                    >
                                        {{ prod.code }} ·
                                        {{
                                            formatPrice(
                                                prod.sale_price ?? prod.price,
                                                store.currency_symbol,
                                            )
                                        }}
                                    </p>
                                </div>
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    class="size-7 shrink-0 rounded-full"
                                >
                                    <Plus class="size-3.5" />
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Columna Derecha: Cola de impresión seleccionada -->
            <div class="space-y-6 lg:col-span-7">
                <Card class="rounded-2xl">
                    <CardHeader class="pb-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <CardTitle class="text-base font-semibold">
                                    Cola de Impresión ({{ queue.length }}
                                    productos ·
                                    {{ totalLabelsCount }} etiquetas)
                                </CardTitle>
                            </div>
                            <Button
                                v-if="queue.length"
                                variant="ghost"
                                size="sm"
                                class="h-7 text-xs text-destructive hover:bg-destructive/10"
                                @click="clearQueue"
                            >
                                <Trash2 class="mr-1 size-3.5" /> Vaciar cola
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div
                            v-if="queue.length === 0"
                            class="flex flex-col items-center justify-center rounded-xl border border-dashed p-8 text-center text-muted-foreground"
                        >
                            <Barcode
                                class="size-10 stroke-1 text-muted-foreground/40"
                            />
                            <p class="mt-2 text-xs font-medium">
                                No hay productos en la cola de impresión
                            </p>
                            <p class="text-[11px] text-muted-foreground">
                                Busca y añade productos desde el panel
                                izquierdo.
                            </p>
                        </div>

                        <div
                            v-else
                            class="max-h-96 divide-y overflow-y-auto rounded-xl border bg-card"
                        >
                            <div
                                v-for="item in queue"
                                :key="item.product.id"
                                class="flex items-center justify-between gap-3 p-3 transition"
                            >
                                <div class="min-w-0 flex-1">
                                    <p
                                        class="truncate text-xs font-bold text-foreground"
                                    >
                                        {{ item.product.name }}
                                    </p>
                                    <p
                                        class="text-[11px] text-muted-foreground"
                                    >
                                        {{ item.product.code }} ·
                                        <span
                                            class="font-semibold text-foreground"
                                        >
                                            {{
                                                formatPrice(
                                                    item.product.sale_price ??
                                                        item.product.price,
                                                    store.currency_symbol,
                                                )
                                            }}
                                        </span>
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <div
                                        class="flex items-center rounded-lg border bg-muted/40 p-0.5"
                                    >
                                        <button
                                            type="button"
                                            class="grid size-6 place-items-center rounded hover:bg-card"
                                            @click="
                                                updateQuantity(
                                                    item.product.id,
                                                    -1,
                                                )
                                            "
                                        >
                                            <Minus class="size-3" />
                                        </button>
                                        <span
                                            class="tabular w-8 text-center text-xs font-semibold"
                                        >
                                            {{ item.quantity }}
                                        </span>
                                        <button
                                            type="button"
                                            class="grid size-6 place-items-center rounded hover:bg-card"
                                            @click="
                                                updateQuantity(
                                                    item.product.id,
                                                    1,
                                                )
                                            "
                                        >
                                            <Plus class="size-3" />
                                        </button>
                                    </div>

                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        class="size-7 text-muted-foreground hover:text-destructive"
                                        @click="
                                            removeFromQueue(item.product.id)
                                        "
                                    >
                                        <Trash2 class="size-3.5" />
                                    </Button>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>

        <!-- Vista previa en pantalla (rotulada como Vista Previa) -->
        <div class="no-print space-y-3">
            <h3 class="text-sm font-bold text-foreground">
                Vista previa de etiquetas ({{
                    selectedFormat === 'thermal_50x30'
                        ? 'Térmica 50×30 mm'
                        : selectedFormat === 'thermal_58'
                          ? 'Térmica 58 mm'
                          : 'Plancha A4'
                }})
            </h3>
            <div class="rounded-2xl border bg-muted/30 p-6">
                <!-- Previsualización según formato -->
                <div
                    class="flex flex-wrap justify-start gap-4"
                    :class="{
                        'mx-auto grid max-w-[794px] grid-cols-3 gap-2 border border-neutral-300 bg-white p-4 shadow-sm':
                            selectedFormat === 'a4_sheet',
                    }"
                >
                    <div
                        v-for="(prod, idx) in selectedFormat === 'a4_sheet'
                            ? flattenedLabels.slice(0, 15)
                            : flattenedLabels.slice(0, 6)"
                        :key="idx"
                        class="label-card flex flex-col justify-between rounded border border-neutral-300 bg-white p-2 text-black shadow-xs"
                        :class="[
                            selectedFormat === 'thermal_50x30'
                                ? 'h-[115px] w-[190px]'
                                : '',
                            selectedFormat === 'thermal_58'
                                ? 'min-h-[120px] w-[220px]'
                                : '',
                            selectedFormat === 'a4_sheet'
                                ? 'h-[105px] w-full'
                                : '',
                        ]"
                    >
                        <div class="text-center">
                            <p
                                v-if="showStoreName"
                                class="truncate text-[9px] font-bold tracking-tight text-neutral-600 uppercase"
                            >
                                {{ store.name }}
                            </p>
                            <p
                                class="line-clamp-2 text-[11px] leading-tight font-extrabold text-neutral-900"
                            >
                                {{ prod.name }}
                            </p>
                        </div>

                        <!-- Barcode SVG -->
                        <div
                            v-if="showBarcode"
                            class="my-1 flex flex-col items-center justify-center"
                        >
                            <svg
                                class="h-8 w-full"
                                :viewBox="`0 0 ${generateBarcodeBars(prod.code).width} 40`"
                                preserveAspectRatio="none"
                            >
                                <rect
                                    v-for="(b, bIdx) in generateBarcodeBars(
                                        prod.code,
                                    ).bars"
                                    :key="bIdx"
                                    :x="b.x"
                                    y="0"
                                    :width="b.w"
                                    height="40"
                                    fill="#000"
                                />
                            </svg>
                            <span
                                v-if="showCode"
                                class="font-mono text-[9px] tracking-wider text-neutral-800"
                            >
                                {{ prod.code }}
                            </span>
                        </div>

                        <!-- Precio -->
                        <div v-if="showPrice" class="text-center font-bold">
                            <span
                                class="text-[12px] font-extrabold text-neutral-950"
                            >
                                {{
                                    formatPrice(
                                        prod.sale_price ?? prod.price,
                                        store.currency_symbol,
                                    )
                                }}
                            </span>
                        </div>
                    </div>
                </div>

                <p
                    v-if="
                        flattenedLabels.length >
                        (selectedFormat === 'a4_sheet' ? 15 : 6)
                    "
                    class="mt-4 text-center text-xs text-muted-foreground"
                >
                    Mostrando las primeras
                    {{ selectedFormat === 'a4_sheet' ? 15 : 6 }} de
                    {{ flattenedLabels.length }} etiquetas. Al imprimir saldrán
                    todas.
                </p>
            </div>
        </div>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- CONTENEDOR EXCLUSIVO PARA IMPRESIÓN REAL (WINDOW.PRINT)          -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <div id="print-labels-container" class="print-only">
            <!-- Formato Térmico 50x30 mm -->
            <template v-if="selectedFormat === 'thermal_50x30'">
                <div
                    v-for="(prod, idx) in flattenedLabels"
                    :key="`term50-${idx}`"
                    class="print-label-50x30"
                >
                    <div class="label-header">
                        <span v-if="showStoreName" class="label-store">{{
                            store.name
                        }}</span>
                        <div class="label-title">{{ prod.name }}</div>
                    </div>

                    <div v-if="showBarcode" class="label-barcode-box">
                        <svg
                            class="barcode-svg"
                            :viewBox="`0 0 ${generateBarcodeBars(prod.code).width} 35`"
                            preserveAspectRatio="none"
                        >
                            <rect
                                v-for="(b, bIdx) in generateBarcodeBars(
                                    prod.code,
                                ).bars"
                                :key="bIdx"
                                :x="b.x"
                                y="0"
                                :width="b.w"
                                height="35"
                                fill="#000"
                            />
                        </svg>
                        <div v-if="showCode" class="label-code">
                            {{ prod.code }}
                        </div>
                    </div>

                    <div v-if="showPrice" class="label-price">
                        {{
                            formatPrice(
                                prod.sale_price ?? prod.price,
                                store.currency_symbol,
                            )
                        }}
                    </div>
                </div>
            </template>

            <!-- Formato Térmico Continuo 58 mm -->
            <template v-else-if="selectedFormat === 'thermal_58'">
                <div
                    v-for="(prod, idx) in flattenedLabels"
                    :key="`term58-${idx}`"
                    class="print-label-58mm"
                >
                    <div v-if="showStoreName" class="label-store">
                        {{ store.name }}
                    </div>
                    <div class="label-title">{{ prod.name }}</div>

                    <div v-if="showBarcode" class="label-barcode-box">
                        <svg
                            class="barcode-svg"
                            :viewBox="`0 0 ${generateBarcodeBars(prod.code).width} 38`"
                            preserveAspectRatio="none"
                        >
                            <rect
                                v-for="(b, bIdx) in generateBarcodeBars(
                                    prod.code,
                                ).bars"
                                :key="bIdx"
                                :x="b.x"
                                y="0"
                                :width="b.w"
                                height="38"
                                fill="#000"
                            />
                        </svg>
                        <div v-if="showCode" class="label-code">
                            {{ prod.code }}
                        </div>
                    </div>

                    <div v-if="showPrice" class="label-price">
                        {{
                            formatPrice(
                                prod.sale_price ?? prod.price,
                                store.currency_symbol,
                            )
                        }}
                    </div>
                </div>
            </template>

            <!-- Formato Plancha A4 (3x10 cuadrícula) -->
            <template v-else>
                <div class="print-a4-page">
                    <div
                        v-for="(prod, idx) in flattenedLabels"
                        :key="`a4-${idx}`"
                        class="print-a4-cell"
                    >
                        <div v-if="showStoreName" class="label-store">
                            {{ store.name }}
                        </div>
                        <div class="label-title">{{ prod.name }}</div>

                        <div v-if="showBarcode" class="label-barcode-box">
                            <svg
                                class="barcode-svg"
                                :viewBox="`0 0 ${generateBarcodeBars(prod.code).width} 35`"
                                preserveAspectRatio="none"
                            >
                                <rect
                                    v-for="(b, bIdx) in generateBarcodeBars(
                                        prod.code,
                                    ).bars"
                                    :key="bIdx"
                                    :x="b.x"
                                    y="0"
                                    :width="b.w"
                                    height="35"
                                    fill="#000"
                                />
                            </svg>
                            <div v-if="showCode" class="label-code">
                                {{ prod.code }}
                            </div>
                        </div>

                        <div v-if="showPrice" class="label-price">
                            {{
                                formatPrice(
                                    prod.sale_price ?? prod.price,
                                    store.currency_symbol,
                                )
                            }}
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>

<style>
/* Ocultar contenedor de impresión en pantalla */
.print-only {
    display: none !important;
}

/* ═══════════════════════════════════════════════════════════════════ */
/* REGLAS PARA IMPRESIÓN (MEDIA PRINT)                                */
/* ═══════════════════════════════════════════════════════════════════ */
@media print {
    body {
        margin: 0 !important;
        padding: 0 !important;
        background: #fff !important;
        color: #000 !important;
    }

    /* Ocultar UI de Antigravity/Inertia/Sidebar */
    .no-print,
    [data-slot='sidebar'],
    [data-slot='sidebar-gap'],
    [data-slot='sidebar-wrapper'],
    header,
    nav {
        display: none !important;
    }

    .print-only {
        display: block !important;
    }

    /* Estilos Formato Térmico 50x30 mm */
    .print-label-50x30 {
        width: 48mm;
        height: 28mm;
        margin: 0 auto;
        padding: 1.5mm 1mm;
        box-sizing: border-box;
        page-break-after: always;
        break-after: page;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        align-items: center;
        text-align: center;
        overflow: hidden;
    }

    /* Estilos Formato Térmico Continuo 58mm */
    .print-label-58mm {
        width: 54mm;
        margin: 0 auto 4mm auto;
        padding: 2mm 1mm;
        box-sizing: border-box;
        page-break-after: always;
        break-after: page;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        align-items: center;
        text-align: center;
    }

    /* Estilos Formato Plancha A4 */
    .print-a4-page {
        width: 210mm;
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 2mm;
        padding: 8mm 6mm;
        box-sizing: border-box;
    }

    .print-a4-cell {
        height: 27mm;
        padding: 1.5mm;
        box-sizing: border-box;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        align-items: center;
        text-align: center;
        overflow: hidden;
        border: 1px dashed #ccc;
    }

    /* Elementos internos */
    .label-store {
        font-size: 7pt;
        font-weight: 700;
        text-transform: uppercase;
        line-height: 1;
        display: block;
        margin-bottom: 1mm;
    }

    .label-title {
        font-size: 8pt;
        font-weight: 800;
        line-height: 1.1;
        max-height: 6mm;
        overflow: hidden;
        text-overflow: ellipsis;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
    }

    .label-barcode-box {
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        margin: 0.5mm 0;
    }

    .barcode-svg {
        width: 90%;
        height: 8mm;
    }

    .label-code {
        font-family: monospace;
        font-size: 6.5pt;
        letter-spacing: 0.5px;
        line-height: 1;
        margin-top: 0.5mm;
    }

    .label-price {
        font-size: 10pt;
        font-weight: 900;
        line-height: 1;
    }
}
</style>
