<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Minus,
    Plus,
    ShoppingCart,
    Sparkles,
    Trash2,
    X,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';
import { useCart } from '@/composables/useCart';
import { formatPrice, productMainImage } from '@/lib/catalog';
import type { CatalogProduct, StoreSettings } from '@/lib/catalog';

const {
    items,
    count,
    subtotal,
    drawerOpen,
    setQuantity,
    add,
    remove,
    clear,
    validate,
    removedByValidation,
} = useCart();

const page = usePage();
const store = computed(() => page.props.store as StoreSettings);

// Sugerencias de venta cruzada (cross-selling)
const suggestions = ref<CatalogProduct[]>([]);
const loadingSuggestions = ref(false);

const loadSuggestions = async () => {
    if (!items.value.length) {
        suggestions.value = [];

        return;
    }

    loadingSuggestions.value = true;

    try {
        const exclude = items.value.map((i) => i.product_id).join(',');
        const res = await fetch(
            `/catalogo/sugerencias-carrito?exclude_ids=${exclude}`,
        );

        if (res.ok) {
            const data = await res.json();
            suggestions.value = data.products ?? [];
        }
    } catch {
        // Ignorar fallas de red silenciosas
    } finally {
        loadingSuggestions.value = false;
    }
};

const addSuggestion = (product: CatalogProduct) => {
    add({
        product_id: product.id,
        slug: product.slug,
        name: product.name,
        code: product.code,
        price: Number(product.sale_price ?? product.price),
        image: productMainImage(product),
    });
    // Remover de la lista visible para feedback instantáneo
    suggestions.value = suggestions.value.filter((p) => p.id !== product.id);
};

// Validar al abrir el drawer (respeta el cooldown de 5 min del composable)
watch(
    () => [drawerOpen.value, items.value.length],
    ([open, len]) => {
        if (open && len) {
            validate();
            loadSuggestions();
        }
    },
);
</script>

<template>
    <Sheet :open="drawerOpen" @update:open="(v) => (drawerOpen = v)">
        <SheetContent class="flex w-full flex-col p-0 sm:max-w-md">
            <SheetHeader class="border-b p-4">
                <SheetTitle class="flex items-center gap-2">
                    <ShoppingCart class="size-5" /> Tu carrito
                    <span class="text-sm text-muted-foreground">
                        ({{ count }} item<span v-if="count !== 1">s</span>)
                    </span>
                </SheetTitle>
                <SheetDescription class="sr-only">
                    Productos agregados a tu carrito de consulta
                </SheetDescription>
            </SheetHeader>

            <!-- Aviso de productos removidos por validación -->
            <Transition
                enter-active-class="transition ease-out duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
            >
                <div
                    v-if="removedByValidation.length > 0"
                    class="flex items-start gap-2 border-b bg-amber-50 px-4 py-2 text-xs text-amber-800 dark:bg-amber-950/40 dark:text-amber-200"
                >
                    <AlertTriangle
                        class="mt-0.5 size-3.5 shrink-0 text-amber-500"
                    />
                    <p>
                        <strong
                            >{{
                                removedByValidation.length
                            }}
                            producto(s)</strong
                        >
                        eliminados del carrito por no estar disponibles.
                    </p>
                </div>
            </Transition>

            <div class="flex-1 overflow-y-auto p-4">
                <div
                    v-if="!items.length"
                    class="flex h-full flex-col items-center justify-center gap-2 text-center text-muted-foreground"
                >
                    <ShoppingCart class="size-12 opacity-30" />
                    <p>Tu carrito está vacío</p>
                </div>

                <ul v-else class="space-y-3">
                    <li
                        v-for="item in items"
                        :key="item.product_id"
                        class="flex gap-3 rounded-xl border p-2"
                    >
                        <Link
                            :href="`/catalogo/${item.slug}`"
                            class="shrink-0"
                            @click="drawerOpen = false"
                        >
                            <img
                                v-if="item.image"
                                :src="item.image"
                                :alt="item.name"
                                class="size-16 rounded-lg object-cover"
                            />
                            <div
                                v-else
                                class="size-16 rounded-lg bg-muted"
                            ></div>
                        </Link>
                        <div class="flex flex-1 flex-col">
                            <Link
                                :href="`/catalogo/${item.slug}`"
                                class="line-clamp-2 text-sm font-medium hover:underline"
                                @click="drawerOpen = false"
                            >
                                {{ item.name }}
                            </Link>
                            <p class="text-xs text-muted-foreground">
                                {{ item.code }}
                            </p>
                            <div
                                class="mt-auto flex items-center justify-between gap-2"
                            >
                                <div
                                    class="inline-flex items-center rounded-full border"
                                >
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        @click="
                                            setQuantity(
                                                item.product_id,
                                                item.quantity - 1,
                                            )
                                        "
                                    >
                                        <Minus class="size-3" />
                                    </Button>
                                    <span class="min-w-8 text-center text-sm">
                                        {{ item.quantity }}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon-sm"
                                        @click="
                                            setQuantity(
                                                item.product_id,
                                                item.quantity + 1,
                                            )
                                        "
                                    >
                                        <Plus class="size-3" />
                                    </Button>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-semibold">
                                        {{
                                            formatPrice(
                                                item.price * item.quantity,
                                                store.currency_symbol,
                                            )
                                        }}
                                    </p>
                                    <button
                                        type="button"
                                        class="text-xs text-destructive hover:underline"
                                        @click="remove(item.product_id)"
                                    >
                                        <Trash2 class="inline size-3" /> Quitar
                                    </button>
                                </div>
                            </div>
                        </div>
                    </li>
                </ul>

                <!-- Venta cruzada / Complementos sugeridos -->
                <div
                    v-if="items.length > 0 && suggestions.length > 0"
                    class="mt-4 border-t pt-3"
                >
                    <p
                        class="mb-2 flex items-center gap-1.5 text-xs font-semibold tracking-wide text-foreground"
                    >
                        <Sparkles class="size-3.5 text-amber-500" />
                        <span>Complementa tu pedido</span>
                    </p>
                    <div class="space-y-2">
                        <div
                            v-for="s in suggestions"
                            :key="s.id"
                            class="flex items-center gap-2.5 rounded-lg border border-border/70 bg-card p-2 text-xs transition hover:border-primary/40"
                        >
                            <img
                                v-if="productMainImage(s)"
                                :src="productMainImage(s)!"
                                :alt="s.name"
                                class="size-11 shrink-0 rounded-md object-cover"
                            />
                            <div
                                v-else
                                class="size-11 shrink-0 rounded-md bg-muted"
                            ></div>
                            <div class="min-w-0 flex-1">
                                <Link
                                    :href="`/catalogo/${s.slug}`"
                                    class="line-clamp-1 font-medium hover:underline"
                                    @click="drawerOpen = false"
                                >
                                    {{ s.name }}
                                </Link>
                                <p class="font-semibold text-primary">
                                    {{
                                        formatPrice(
                                            s.sale_price ?? s.price,
                                            store.currency_symbol,
                                        )
                                    }}
                                </p>
                            </div>
                            <Button
                                size="sm"
                                variant="outline"
                                class="h-7 shrink-0 gap-1 rounded-full px-2.5 text-[11px] font-semibold hover:bg-primary hover:text-primary-foreground"
                                @click="addSuggestion(s)"
                            >
                                <Plus class="size-3" />
                                <span>Agregar</span>
                            </Button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="items.length" class="space-y-3 border-t bg-muted/30 p-4">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-muted-foreground">Subtotal</span>
                    <span class="tabular font-display text-xl font-extrabold">
                        {{ formatPrice(subtotal, store.currency_symbol) }}
                    </span>
                </div>
                <Button
                    as-child
                    class="h-12 w-full rounded-full text-base"
                    size="lg"
                >
                    <Link href="/carrito" @click="drawerOpen = false">
                        Continuar al envío
                    </Link>
                </Button>
                <button
                    type="button"
                    class="w-full text-xs text-muted-foreground hover:underline"
                    @click="clear"
                >
                    <X class="inline size-3" /> Vaciar carrito
                </button>
            </div>
        </SheetContent>
    </Sheet>
</template>
