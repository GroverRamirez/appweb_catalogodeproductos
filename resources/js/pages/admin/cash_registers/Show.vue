<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Printer } from 'lucide-vue-next';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { formatPrice } from '@/lib/catalog';
import type { StoreSettings } from '@/lib/catalog';
import { useThermalPrint } from '@/lib/thermalPrint';
import type { PaperWidth } from '@/lib/thermalPrint';

defineOptions({
    layout: () => ({
        breadcrumbs: [
            { title: 'Panel', href: '/admin' },
            { title: 'Caja Diaria', href: '/admin/caja' },
            { title: 'Detalle de Arqueo', href: '#' },
        ],
    }),
});

type SaleItem = {
    id: number;
    numero_recibo: number;
    cliente_nombre: string | null;
    metodo_pago: string;
    total: string;
    estado: string;
    created_at: string;
};

type MovementItem = {
    id: number;
    tipo: 'ingreso' | 'egreso';
    monto: string;
    metodo_pago: string;
    concepto: string;
    comprobante_numero: string | null;
    created_at: string;
    user?: { id: number; name: string } | null;
};

type SessionDetail = {
    id: number;
    status: 'abierta' | 'cerrada';
    opening_amount: number;
    opened_at: string;
    closed_at: string | null;
    user_name: string;
    closer_name: string | null;
    closing_cash_amount: number;
    closing_qr_amount: number;
    closing_transfer_amount: number;
    expected_cash_total: number;
    expected_qr_total: number;
    expected_transfer_total: number;
    cash_difference: number;
    total_difference: number;
    opening_notes: string | null;
    closing_notes: string | null;
    summary: {
        opening_amount: number;
        sales_cash: number;
        sales_qr: number;
        sales_transfer: number;
        sales_total: number;
        sales_count: number;
        incomes_cash: number;
        expenses_cash: number;
        expected_cash: number;
        expected_qr: number;
        expected_transfer: number;
        expected_total: number;
    };
    sales: SaleItem[];
    movements: MovementItem[];
};

const props = defineProps<{
    session: SessionDetail;
}>();

const page = usePage();
const store = computed(() => page.props.store as StoreSettings);
const cur = (n: number | string | null | undefined) =>
    formatPrice(Number(n || 0), store.value.currency_symbol);

// Impresión térmica
const paperWidth = ref<PaperWidth>('80mm');
const triggerThermalPrint = useThermalPrint(
    'cash-register-receipt-style',
    () => paperWidth.value,
);

const isClosed = computed(() => props.session.status === 'cerrada');
</script>

<template>
    <Head :title="`Arqueo de Caja #${session.id}`" />

    <div class="space-y-6">
        <!-- Encabezado y acciones principales (no imprimible) -->
        <div class="no-print flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <Button
                    variant="outline"
                    size="icon"
                    as-child
                    class="size-9 rounded-full"
                >
                    <Link href="/admin/caja">
                        <ArrowLeft class="size-4" />
                    </Link>
                </Button>
                <div>
                    <div class="flex items-center gap-2">
                        <h1
                            class="font-display text-2xl font-bold tracking-tight text-foreground"
                        >
                            Arqueo de Caja #{{ session.id }}
                        </h1>
                        <Badge
                            :variant="
                                session.status === 'abierta'
                                    ? 'default'
                                    : 'secondary'
                            "
                            :class="
                                session.status === 'abierta'
                                    ? 'bg-emerald-600 text-white'
                                    : ''
                            "
                        >
                            {{
                                session.status === 'abierta'
                                    ? 'Turno en Curso'
                                    : 'Turno Cerrado'
                            }}
                        </Badge>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Cajero:
                        <strong class="text-foreground">{{
                            session.user_name
                        }}</strong>
                        · Apertura: {{ session.opened_at }}
                        <span v-if="session.closed_at">
                            · Cierre: {{ session.closed_at }} (por
                            {{
                                session.closer_name ?? session.user_name
                            }})</span
                        >
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2">
                <Button
                    type="button"
                    class="gap-2 rounded-full font-semibold shadow-sm"
                    @click="triggerThermalPrint"
                >
                    <Printer class="size-4" />
                    Imprimir Ticket de Arqueo
                </Button>
            </div>
        </div>

        <!-- Resumen de Métricas Financieras (no imprimible) -->
        <div
            class="no-print grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6"
        >
            <div class="rounded-2xl border bg-card p-4">
                <span
                    class="text-xs font-semibold text-muted-foreground uppercase"
                    >Fondo Inicial</span
                >
                <p class="font-display text-xl font-bold text-foreground">
                    {{ cur(session.opening_amount) }}
                </p>
            </div>

            <div class="rounded-2xl border bg-card p-4">
                <span
                    class="text-xs font-semibold text-muted-foreground uppercase"
                    >Ventas Efectivo</span
                >
                <p class="font-display text-xl font-bold text-emerald-600">
                    {{ cur(session.summary.sales_cash) }}
                </p>
                <span class="text-[11px] text-muted-foreground"
                    >{{ session.sales.length }} ventas</span
                >
            </div>

            <div class="rounded-2xl border bg-card p-4">
                <span
                    class="text-xs font-semibold text-muted-foreground uppercase"
                    >Ventas QR / Banco</span
                >
                <p class="font-display text-xl font-bold text-blue-600">
                    {{
                        cur(
                            session.summary.sales_qr +
                                session.summary.sales_transfer,
                        )
                    }}
                </p>
            </div>

            <div class="rounded-2xl border bg-card p-4">
                <span
                    class="text-xs font-semibold text-muted-foreground uppercase"
                    >Ingresos Menores</span
                >
                <p class="font-display text-xl font-bold text-emerald-600">
                    +{{ cur(session.summary.incomes_cash) }}
                </p>
            </div>

            <div class="rounded-2xl border bg-card p-4">
                <span
                    class="text-xs font-semibold text-muted-foreground uppercase"
                    >Gastos Menores</span
                >
                <p class="font-display text-xl font-bold text-amber-600">
                    -{{ cur(session.summary.expenses_cash) }}
                </p>
            </div>

            <div class="rounded-2xl border bg-card p-4">
                <span
                    class="text-xs font-semibold text-muted-foreground uppercase"
                >
                    {{
                        isClosed ? 'Efectivo Real Contado' : 'Efectivo Esperado'
                    }}
                </span>
                <p class="font-display text-xl font-black text-foreground">
                    {{
                        isClosed
                            ? cur(session.closing_cash_amount)
                            : cur(session.summary.expected_cash)
                    }}
                </p>
            </div>
        </div>

        <!-- Balance de Descuadre (si está cerrada) -->
        <div
            v-if="isClosed"
            class="no-print rounded-2xl border p-4 text-center text-sm font-bold"
            :class="
                Number(session.cash_difference) === 0
                    ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                    : Number(session.cash_difference) > 0
                      ? 'border-blue-500/40 bg-blue-500/10 text-blue-700 dark:text-blue-300'
                      : 'border-destructive/40 bg-destructive/10 text-destructive'
            "
        >
            <template v-if="Number(session.cash_difference) === 0">
                ✨ Arqueo sin descuadre: La caja cerró exactamente con el monto
                esperado de {{ cur(session.expected_cash_total) }}.
            </template>
            <template v-else-if="Number(session.cash_difference) > 0">
                📈 Sobrante en caja: Hubo +{{ cur(session.cash_difference) }}
                más de lo esperado en sistema.
            </template>
            <template v-else>
                ⚠️ Faltante en caja: Faltan
                {{ cur(session.cash_difference) }} para igualar el balance del
                sistema.
            </template>
        </div>

        <!-- Detalle de Ventas y Movimientos de Caja (no imprimible) -->
        <div class="no-print grid gap-6 lg:grid-cols-2">
            <!-- Movimientos de Caja Chica -->
            <Card class="rounded-2xl">
                <CardHeader class="pb-3">
                    <CardTitle class="text-base font-semibold">
                        Ingresos y Gastos de Caja Chica ({{
                            session.movements.length
                        }})
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead
                                class="border-y bg-muted/40 font-semibold text-muted-foreground"
                            >
                                <tr>
                                    <th class="px-4 py-2.5">Tipo</th>
                                    <th class="px-4 py-2.5">Concepto</th>
                                    <th class="px-4 py-2.5">Método</th>
                                    <th class="px-4 py-2.5 text-right">
                                        Monto
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="m in session.movements" :key="m.id">
                                    <td class="px-4 py-2.5 font-bold">
                                        <span
                                            :class="
                                                m.tipo === 'ingreso'
                                                    ? 'text-emerald-600'
                                                    : 'text-amber-600'
                                            "
                                        >
                                            {{
                                                m.tipo === 'ingreso'
                                                    ? '+ Ingreso'
                                                    : '- Egreso'
                                            }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <p
                                            class="font-semibold text-foreground"
                                        >
                                            {{ m.concepto }}
                                        </p>
                                        <span
                                            v-if="m.comprobante_numero"
                                            class="text-[10px] text-muted-foreground"
                                        >
                                            Doc: {{ m.comprobante_numero }}
                                        </span>
                                    </td>
                                    <td
                                        class="px-4 py-2.5 text-[10px] text-muted-foreground uppercase"
                                    >
                                        {{ m.metodo_pago }}
                                    </td>
                                    <td
                                        class="px-4 py-2.5 text-right font-bold text-foreground"
                                    >
                                        {{ cur(m.monto) }}
                                    </td>
                                </tr>
                                <tr v-if="!session.movements.length">
                                    <td
                                        colspan="4"
                                        class="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        Sin movimientos menores registrados en
                                        este turno.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <!-- Ventas Registradas en el Turno -->
            <Card class="rounded-2xl">
                <CardHeader class="pb-3">
                    <CardTitle class="text-base font-semibold">
                        Ventas del Turno ({{ session.sales.length }})
                    </CardTitle>
                </CardHeader>
                <CardContent class="p-0">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead
                                class="border-y bg-muted/40 font-semibold text-muted-foreground"
                            >
                                <tr>
                                    <th class="px-4 py-2.5">Recibo</th>
                                    <th class="px-4 py-2.5">Cliente</th>
                                    <th class="px-4 py-2.5">Método</th>
                                    <th class="px-4 py-2.5 text-right">
                                        Total
                                    </th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <tr v-for="s in session.sales" :key="s.id">
                                    <td class="px-4 py-2.5">
                                        <Link
                                            :href="`/admin/sales/${s.id}`"
                                            class="font-mono font-bold text-primary hover:underline"
                                        >
                                            N°
                                            {{
                                                String(
                                                    s.numero_recibo,
                                                ).padStart(6, '0')
                                            }}
                                        </Link>
                                    </td>
                                    <td
                                        class="px-4 py-2.5 font-medium text-foreground"
                                    >
                                        {{
                                            s.cliente_nombre ||
                                            'Consumidor final'
                                        }}
                                    </td>
                                    <td
                                        class="px-4 py-2.5 text-[10px] text-muted-foreground uppercase"
                                    >
                                        {{ s.metodo_pago }}
                                    </td>
                                    <td
                                        class="px-4 py-2.5 text-right font-bold text-foreground"
                                    >
                                        {{ cur(s.total) }}
                                    </td>
                                </tr>
                                <tr v-if="!session.sales.length">
                                    <td
                                        colspan="4"
                                        class="px-4 py-8 text-center text-muted-foreground"
                                    >
                                        No se registraron ventas durante este
                                        turno.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- TICKET TÉRMICO DE ARQUEO DE CAJA (58mm / 80mm)                    -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <div
            id="print-receipt"
            class="hidden font-mono text-[11px] leading-tight text-black print:block"
        >
            <div class="border-b border-dashed border-black pb-2 text-center">
                <p class="text-xs font-black tracking-wider uppercase">
                    {{ store.name }}
                </p>
                <p v-if="store.address" class="text-[9px]">
                    {{ store.address }}
                </p>
                <p v-if="store.whatsapp" class="text-[9px]">
                    Tel: {{ store.whatsapp }}
                </p>
                <div class="my-1.5 text-[12px] font-bold uppercase">
                    === TICKET DE ARQUEO DE CAJA ===
                </div>
                <p class="text-[10px]">
                    Turno #{{ session.id }} ({{ session.status.toUpperCase() }})
                </p>
            </div>

            <div
                class="space-y-0.5 border-b border-dashed border-black py-2 text-[10px]"
            >
                <p><strong>Cajero:</strong> {{ session.user_name }}</p>
                <p><strong>Apertura:</strong> {{ session.opened_at }}</p>
                <p v-if="session.closed_at">
                    <strong>Cierre:</strong> {{ session.closed_at }}
                </p>
                <p v-if="session.closer_name">
                    <strong>Cerrado por:</strong> {{ session.closer_name }}
                </p>
            </div>

            <!-- Desglose de Caja -->
            <div
                class="space-y-1 border-b border-dashed border-black py-2 text-[11px]"
            >
                <div class="flex justify-between">
                    <span>FONDO INICIAL:</span>
                    <span class="font-bold">{{
                        cur(session.opening_amount)
                    }}</span>
                </div>
                <div class="flex justify-between">
                    <span
                        >(+) Ventas Efectivo ({{ session.sales.length }}):</span
                    >
                    <span class="font-bold"
                        >+{{ cur(session.summary.sales_cash) }}</span
                    >
                </div>
                <div class="flex justify-between">
                    <span>(+) Ingresos Caja Menor:</span>
                    <span class="font-bold"
                        >+{{ cur(session.summary.incomes_cash) }}</span
                    >
                </div>
                <div class="flex justify-between">
                    <span>(-) Gastos Caja Menor:</span>
                    <span class="font-bold"
                        >-{{ cur(session.summary.expenses_cash) }}</span
                    >
                </div>
                <div
                    class="flex justify-between border-t border-dotted border-black pt-1 text-[12px] font-bold"
                >
                    <span>(=) EFECTIVO ESPERADO:</span>
                    <span>{{
                        cur(
                            isClosed
                                ? session.expected_cash_total
                                : session.summary.expected_cash,
                        )
                    }}</span>
                </div>
                <div
                    v-if="isClosed"
                    class="flex justify-between text-[12px] font-bold"
                >
                    <span>EFECTIVO REAL EN CAJA:</span>
                    <span>{{ cur(session.closing_cash_amount) }}</span>
                </div>
                <div v-if="isClosed" class="flex justify-between font-bold">
                    <span>DIFERENCIA / DESCUADRE:</span>
                    <span>
                        {{ Number(session.cash_difference) >= 0 ? '+' : ''
                        }}{{ cur(session.cash_difference) }}
                    </span>
                </div>
            </div>

            <!-- Ventas electrónicas -->
            <div
                class="space-y-0.5 border-b border-dashed border-black py-2 text-[10px]"
            >
                <p class="mb-1 font-bold">OTROS MEDIOS DE PAGO:</p>
                <div class="flex justify-between">
                    <span>Ventas QR:</span>
                    <span>{{ cur(session.summary.sales_qr) }}</span>
                </div>
                <div class="flex justify-between">
                    <span>Ventas Transferencia:</span>
                    <span>{{ cur(session.summary.sales_transfer) }}</span>
                </div>
                <div
                    class="flex justify-between border-t border-dotted border-black pt-1 font-bold"
                >
                    <span>TOTAL VENTAS DEL TURNO:</span>
                    <span>{{ cur(session.summary.sales_total) }}</span>
                </div>
            </div>

            <div
                v-if="session.closing_notes"
                class="border-b border-dashed border-black py-2 text-[10px]"
            >
                <p>
                    <strong>Observaciones:</strong> {{ session.closing_notes }}
                </p>
            </div>

            <!-- Firmas -->
            <div class="space-y-6 pt-8 pb-4 text-center text-[10px]">
                <div>
                    <div class="mx-auto w-36 border-t border-black"></div>
                    <p class="mt-1">Firma Cajero</p>
                </div>
                <div>
                    <div class="mx-auto w-36 border-t border-black"></div>
                    <p class="mt-1">Firma Supervisor</p>
                </div>
            </div>
        </div>
    </div>
</template>
