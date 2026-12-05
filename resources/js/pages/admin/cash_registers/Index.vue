<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    ArrowRight,
    Banknote,
    Eye,
    MinusCircle,
    Plus,
    PlusCircle,
    Receipt,
    Wallet,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import Pagination from '@/components/Pagination.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatPrice } from '@/lib/catalog';
import type { StoreSettings } from '@/lib/catalog';

defineOptions({
    layout: () => ({
        breadcrumbs: [
            { title: 'Panel', href: '/admin' },
            { title: 'Caja Diaria', href: '/admin/caja' },
        ],
    }),
});

type SessionSummary = {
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

type CurrentSession = {
    id: number;
    opening_amount: number;
    opened_at: string;
    user_name: string;
    summary: SessionSummary;
};

type CashSessionItem = {
    id: number;
    estado: 'abierta' | 'cerrada';
    monto_apertura: string;
    monto_cierre_efectivo: string | null;
    total_esperado_efectivo: string | null;
    diferencia_efectivo: string | null;
    abierto_en: string;
    cerrado_en: string | null;
    user?: { id: number; name: string } | null;
    closer?: { id: number; name: string } | null;
    sales_count: number;
    movements_count: number;
};

const props = defineProps<{
    sessions: {
        data: CashSessionItem[];
        links: { url: string | null; label: string; active: boolean }[];
        from: number | null;
        to: number | null;
        total: number;
    };
    currentSession: CurrentSession | null;
}>();

const page = usePage();
const store = computed(() => page.props.store as StoreSettings);
const cur = (n: number | string | null | undefined) =>
    formatPrice(Number(n || 0), store.value.currency_symbol);

// ── Modal Apertura de Caja ─────────────────────────────────────────
const openModalOpen = ref(false);
const openForm = useForm({
    opening_amount: '' as number | string,
    opening_notes: '',
});

const submitOpen = () => {
    openForm.post('/admin/caja/apertura', {
        preserveScroll: true,
        onSuccess: () => {
            openModalOpen.value = false;
            openForm.reset();
        },
    });
};

// ── Modal Movimiento de Caja Menor (Ingreso / Egreso) ──────────────
const movementModalOpen = ref(false);
const movementForm = useForm({
    type: 'egreso' as 'ingreso' | 'egreso',
    amount: '' as number | string,
    payment_method: 'efectivo',
    concept: '',
    receipt_number: '',
});

const openMovementModal = (type: 'ingreso' | 'egreso') => {
    movementForm.type = type;
    movementModalOpen.value = true;
};

const submitMovement = () => {
    movementForm.post('/admin/caja/movimiento', {
        preserveScroll: true,
        onSuccess: () => {
            movementModalOpen.value = false;
            movementForm.reset('amount', 'concept', 'receipt_number');
        },
    });
};

// ── Modal Arqueo y Cierre de Caja ─────────────────────────────────
const closeDialogVisible = ref(false);
const closeForm = useForm({
    closing_cash_amount: '' as number | string,
    closing_qr_amount: '' as number | string,
    closing_transfer_amount: '' as number | string,
    closing_notes: '',
});

const openCloseModal = () => {
    if (props.currentSession) {
        closeForm.closing_cash_amount = '';
        closeForm.closing_qr_amount = props.currentSession.summary.expected_qr;
        closeForm.closing_transfer_amount =
            props.currentSession.summary.expected_transfer;
    }

    closeDialogVisible.value = true;
};

const cashDiffPreview = computed(() => {
    if (!props.currentSession || closeForm.closing_cash_amount === '') {
        return null;
    }

    return (
        Number(closeForm.closing_cash_amount) -
        props.currentSession.summary.expected_cash
    );
});

const submitClose = () => {
    if (!props.currentSession) {
        return;
    }

    closeForm.post(`/admin/caja/${props.currentSession.id}/cierre`, {
        preserveScroll: true,
        onSuccess: () => {
            closeDialogVisible.value = false;
            closeForm.reset();
        },
    });
};
</script>

<template>
    <Head title="Caja Diaria y Arqueo POS" />

    <div class="space-y-6">
        <!-- Encabezado y acciones principales -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1
                    class="font-display text-2xl font-bold tracking-tight text-foreground"
                >
                    Caja Diaria y Cierre de Turno POS
                </h1>
                <p class="text-sm text-muted-foreground">
                    Control financiero de apertura, ingresos, gastos menores y
                    arqueo diario de mostrador.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <template v-if="currentSession">
                    <Button
                        variant="outline"
                        class="gap-1.5 rounded-full"
                        @click="openMovementModal('ingreso')"
                    >
                        <PlusCircle class="size-4 text-emerald-600" />
                        Ingreso
                    </Button>
                    <Button
                        variant="outline"
                        class="gap-1.5 rounded-full"
                        @click="openMovementModal('egreso')"
                    >
                        <MinusCircle class="size-4 text-amber-600" />
                        Gasto menor
                    </Button>
                    <Button
                        class="gap-1.5 rounded-full bg-destructive text-destructive-foreground hover:bg-destructive/90"
                        @click="openCloseModal"
                    >
                        <Receipt class="size-4" />
                        Arqueo y Cierre
                    </Button>
                </template>
                <template v-else>
                    <Button
                        class="gap-2 rounded-full font-semibold shadow-sm"
                        @click="openModalOpen = true"
                    >
                        <Plus class="size-4" />
                        Abrir Nueva Caja
                    </Button>
                </template>
            </div>
        </div>

        <!-- Tarjeta de Caja Activa (si hay sesión abierta) -->
        <div
            v-if="currentSession"
            class="rounded-3xl border border-emerald-500/30 bg-emerald-500/5 p-6 shadow-xs"
        >
            <div
                class="flex flex-wrap items-center justify-between gap-4 border-b border-emerald-500/20 pb-4"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="grid size-11 place-items-center rounded-2xl bg-emerald-500/10 text-emerald-600"
                    >
                        <Wallet class="size-6" />
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h2
                                class="font-display text-lg font-bold text-foreground"
                            >
                                Caja Abierta (Turno Activo)
                            </h2>
                            <Badge
                                class="bg-emerald-600 font-semibold text-white hover:bg-emerald-700"
                            >
                                En Curso
                            </Badge>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Abierta por
                            <strong class="text-foreground">{{
                                currentSession.user_name
                            }}</strong>
                            el {{ currentSession.opened_at }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-2">
                    <Button size="sm" as-child class="rounded-full">
                        <Link href="/admin/sales/create">
                            Ir al POS <ArrowRight class="ml-1 size-3.5" />
                        </Link>
                    </Button>
                </div>
            </div>

            <!-- Métricas en vivo de la caja abierta -->
            <div
                class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6"
            >
                <div class="rounded-2xl border border-border/60 bg-card p-3">
                    <span
                        class="text-[11px] font-medium text-muted-foreground uppercase"
                        >Fondo Inicial</span
                    >
                    <p class="font-display text-lg font-bold text-foreground">
                        {{ cur(currentSession.opening_amount) }}
                    </p>
                </div>

                <div class="rounded-2xl border border-border/60 bg-card p-3">
                    <span
                        class="text-[11px] font-medium text-muted-foreground uppercase"
                        >Ventas Efectivo</span
                    >
                    <p class="font-display text-lg font-bold text-emerald-600">
                        {{ cur(currentSession.summary.sales_cash) }}
                    </p>
                    <span class="text-[10px] text-muted-foreground"
                        >{{ currentSession.summary.sales_count }} ventas</span
                    >
                </div>

                <div class="rounded-2xl border border-border/60 bg-card p-3">
                    <span
                        class="text-[11px] font-medium text-muted-foreground uppercase"
                        >Ventas QR / Transf.</span
                    >
                    <p class="font-display text-lg font-bold text-blue-600">
                        {{
                            cur(
                                currentSession.summary.sales_qr +
                                    currentSession.summary.sales_transfer,
                            )
                        }}
                    </p>
                </div>

                <div class="rounded-2xl border border-border/60 bg-card p-3">
                    <span
                        class="text-[11px] font-medium text-muted-foreground uppercase"
                        >Ingresos Varios</span
                    >
                    <p class="font-display text-lg font-bold text-emerald-600">
                        +{{ cur(currentSession.summary.incomes_cash) }}
                    </p>
                </div>

                <div class="rounded-2xl border border-border/60 bg-card p-3">
                    <span
                        class="text-[11px] font-medium text-muted-foreground uppercase"
                        >Gastos Menores</span
                    >
                    <p class="font-display text-lg font-bold text-amber-600">
                        -{{ cur(currentSession.summary.expenses_cash) }}
                    </p>
                </div>

                <div
                    class="rounded-2xl border border-emerald-500/40 bg-emerald-500/10 p-3"
                >
                    <span
                        class="text-[11px] font-bold text-emerald-700 uppercase dark:text-emerald-300"
                        >Efectivo Esperado</span
                    >
                    <p
                        class="font-display text-lg font-black text-emerald-700 dark:text-emerald-300"
                    >
                        {{ cur(currentSession.summary.expected_cash) }}
                    </p>
                </div>
            </div>
        </div>

        <div
            v-else
            class="flex items-center justify-between rounded-2xl border border-amber-500/30 bg-amber-500/5 p-4 text-amber-900 dark:text-amber-200"
        >
            <div class="flex items-center gap-3">
                <AlertCircle
                    class="size-5 shrink-0 text-amber-600 dark:text-amber-400"
                />
                <span class="text-xs font-medium sm:text-sm">
                    No hay ninguna caja abierta en este momento. Abre un turno
                    para registrar fondo inicial y cobrar ventas físicas.
                </span>
            </div>
            <Button
                size="sm"
                class="shrink-0 rounded-full text-xs font-semibold"
                @click="openModalOpen = true"
            >
                Abrir Caja
            </Button>
        </div>

        <!-- Historial de sesiones / arqueos anteriores -->
        <Card class="overflow-hidden rounded-2xl">
            <CardHeader class="pb-3">
                <CardTitle class="text-base font-semibold"
                    >Historial de Turnos y Arqueos de Caja</CardTitle
                >
            </CardHeader>
            <CardContent class="p-0">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead
                            class="border-y bg-muted/50 text-xs font-semibold text-muted-foreground uppercase"
                        >
                            <tr>
                                <th class="px-4 py-3">ID / Estado</th>
                                <th class="px-4 py-3">Cajero</th>
                                <th class="px-4 py-3">Apertura</th>
                                <th class="px-4 py-3">Cierre</th>
                                <th class="px-4 py-3 text-right">
                                    Fondo Inicial
                                </th>
                                <th class="px-4 py-3 text-right">
                                    Efectivo Cierre
                                </th>
                                <th class="px-4 py-3 text-right">Diferencia</th>
                                <th class="px-4 py-3 text-center">Ventas</th>
                                <th class="px-4 py-3 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y text-xs">
                            <tr
                                v-for="s in sessions.data"
                                :key="s.id"
                                class="transition hover:bg-muted/40"
                            >
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-foreground"
                                            >#{{ s.id }}</span
                                        >
                                        <Badge
                                            :variant="
                                                s.estado === 'abierta'
                                                    ? 'default'
                                                    : 'secondary'
                                            "
                                            class="text-[10px]"
                                            :class="
                                                s.estado === 'abierta'
                                                    ? 'bg-emerald-600 text-white'
                                                    : ''
                                            "
                                        >
                                            {{
                                                s.estado === 'abierta'
                                                    ? 'Abierta'
                                                    : 'Cerrada'
                                            }}
                                        </Badge>
                                    </div>
                                </td>
                                <td
                                    class="px-4 py-3 font-medium text-foreground"
                                >
                                    {{ s.user?.name ?? 'Desconocido' }}
                                </td>
                                <td
                                    class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                                >
                                    {{ s.abierto_en }}
                                </td>
                                <td
                                    class="px-4 py-3 whitespace-nowrap text-muted-foreground"
                                >
                                    {{ s.cerrado_en ?? 'En curso' }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-medium text-foreground"
                                >
                                    {{ cur(s.monto_apertura) }}
                                </td>
                                <td
                                    class="px-4 py-3 text-right font-bold text-foreground"
                                >
                                    {{
                                        s.monto_cierre_efectivo !== null
                                            ? cur(s.monto_cierre_efectivo)
                                            : '—'
                                    }}
                                </td>
                                <td class="px-4 py-3 text-right font-bold">
                                    <template
                                        v-if="s.diferencia_efectivo !== null"
                                    >
                                        <span
                                            v-if="
                                                Number(
                                                    s.diferencia_efectivo,
                                                ) === 0
                                            "
                                            class="font-semibold text-emerald-600 dark:text-emerald-400"
                                        >
                                            Cuadrado (0.00)
                                        </span>
                                        <span
                                            v-else-if="
                                                Number(s.diferencia_efectivo) >
                                                0
                                            "
                                            class="text-blue-600 dark:text-blue-400"
                                        >
                                            +{{ cur(s.diferencia_efectivo) }}
                                            (Sobrante)
                                        </span>
                                        <span
                                            v-else
                                            class="font-bold text-destructive"
                                        >
                                            {{ cur(s.diferencia_efectivo) }}
                                            (Faltante)
                                        </span>
                                    </template>
                                    <span v-else class="text-muted-foreground"
                                        >—</span
                                    >
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <Badge
                                        variant="outline"
                                        class="text-[10px]"
                                    >
                                        {{ s.sales_count }}
                                    </Badge>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <Button
                                        as-child
                                        size="sm"
                                        variant="outline"
                                        class="h-7 gap-1 rounded-full text-xs"
                                    >
                                        <Link :href="`/admin/caja/${s.id}`">
                                            <Eye class="size-3.5" />
                                            Ver Arqueo
                                        </Link>
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="!sessions.data.length">
                                <td
                                    colspan="9"
                                    class="px-4 py-12 text-center text-muted-foreground"
                                >
                                    No hay registros de sesiones de caja.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="sessions.links.length > 3" class="border-t p-4">
                    <Pagination
                        :links="sessions.links"
                        :from="sessions.from"
                        :to="sessions.to"
                        :total="sessions.total"
                    />
                </div>
            </CardContent>
        </Card>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- MODAL APERTURA DE CAJA                                           -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <Dialog :open="openModalOpen" @update:open="openModalOpen = $event">
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <Banknote class="size-5 text-primary" />
                        Apertura de Caja Diaria
                    </DialogTitle>
                    <DialogDescription>
                        Ingresa el monto de efectivo con el que se inicia el
                        turno en el cajón de mostrador.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitOpen" class="space-y-4">
                    <div>
                        <Label class="text-xs font-semibold"
                            >Fondo Inicial de Efectivo (Bs) *</Label
                        >
                        <Input
                            v-model="openForm.opening_amount"
                            type="number"
                            step="0.01"
                            min="0"
                            placeholder="Ej. 100.00"
                            required
                            class="mt-1.5"
                            autofocus
                        />
                        <p
                            v-if="openForm.errors.opening_amount"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ openForm.errors.opening_amount }}
                        </p>
                    </div>

                    <div>
                        <Label class="text-xs font-semibold"
                            >Notas / Observaciones (opcional)</Label
                        >
                        <textarea
                            v-model="openForm.opening_notes"
                            rows="2"
                            placeholder="Ej. Billetes de corte menor y monedas para cambio."
                            class="mt-1.5 w-full rounded-md border bg-card px-3 py-2 text-xs"
                        ></textarea>
                    </div>

                    <DialogFooter class="gap-2 sm:gap-0">
                        <Button
                            type="button"
                            variant="ghost"
                            @click="openModalOpen = false"
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" :disabled="openForm.processing">
                            Confirmar Apertura
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- MODAL MOVIMIENTO DE CAJA MENOR                                   -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <Dialog
            :open="movementModalOpen"
            @update:open="movementModalOpen = $event"
        >
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <component
                            :is="
                                movementForm.type === 'ingreso'
                                    ? PlusCircle
                                    : MinusCircle
                            "
                            class="size-5"
                            :class="
                                movementForm.type === 'ingreso'
                                    ? 'text-emerald-600'
                                    : 'text-amber-600'
                            "
                        />
                        Registrar
                        {{
                            movementForm.type === 'ingreso'
                                ? 'Ingreso'
                                : 'Egreso / Gasto Menor'
                        }}
                    </DialogTitle>
                    <DialogDescription>
                        Movimientos de caja chica ajenos a ventas (ej. compra de
                        papel térmico, taxi, cambio adicional).
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitMovement" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <Label class="text-xs font-semibold">Tipo</Label>
                            <select
                                v-model="movementForm.type"
                                class="mt-1.5 w-full rounded-md border bg-card px-3 py-2 text-xs"
                            >
                                <option value="ingreso">Ingreso (+)</option>
                                <option value="egreso">Egreso (-)</option>
                            </select>
                        </div>
                        <div>
                            <Label class="text-xs font-semibold">Método</Label>
                            <select
                                v-model="movementForm.payment_method"
                                class="mt-1.5 w-full rounded-md border bg-card px-3 py-2 text-xs"
                            >
                                <option value="efectivo">Efectivo</option>
                                <option value="qr">Pago QR</option>
                                <option value="transferencia">
                                    Transferencia
                                </option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <Label class="text-xs font-semibold"
                            >Monto (Bs) *</Label
                        >
                        <Input
                            v-model="movementForm.amount"
                            type="number"
                            step="0.01"
                            min="0.01"
                            placeholder="0.00"
                            required
                            class="mt-1.5"
                        />
                        <p
                            v-if="movementForm.errors.amount"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ movementForm.errors.amount }}
                        </p>
                    </div>

                    <div>
                        <Label class="text-xs font-semibold"
                            >Concepto / Motivo *</Label
                        >
                        <Input
                            v-model="movementForm.concept"
                            placeholder="Ej. Compra de rollos térmicos para impresora"
                            required
                            class="mt-1.5 text-xs"
                        />
                        <p
                            v-if="movementForm.errors.concept"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ movementForm.errors.concept }}
                        </p>
                    </div>

                    <div>
                        <Label class="text-xs font-semibold"
                            >N° Recibo / Comprobante (opcional)</Label
                        >
                        <Input
                            v-model="movementForm.receipt_number"
                            placeholder="Ej. Factura 10294"
                            class="mt-1.5 text-xs"
                        />
                    </div>

                    <DialogFooter class="gap-2 sm:gap-0">
                        <Button
                            type="button"
                            variant="ghost"
                            @click="movementModalOpen = false"
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            :disabled="movementForm.processing"
                        >
                            Guardar Movimiento
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- MODAL ARQUEO Y CIERRE DE CAJA                                    -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <Dialog
            :open="closeDialogVisible"
            @update:open="closeDialogVisible = $event"
        >
            <DialogContent class="max-w-lg">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <Receipt class="size-5 text-destructive" />
                        Arqueo y Cierre de Turno
                    </DialogTitle>
                    <DialogDescription>
                        Ingresa el dinero físico contado en caja para contrastar
                        contra el esperado por el sistema.
                    </DialogDescription>
                </DialogHeader>

                <div v-if="currentSession" class="space-y-4">
                    <!-- Resumen del sistema -->
                    <div
                        class="space-y-1.5 rounded-xl border bg-muted/40 p-3 text-xs"
                    >
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Fondo inicial de apertura:</span
                            >
                            <span class="font-semibold">{{
                                cur(currentSession.opening_amount)
                            }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Ventas en efectivo (+):</span
                            >
                            <span class="font-semibold text-emerald-600"
                                >+{{
                                    cur(currentSession.summary.sales_cash)
                                }}</span
                            >
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Ingresos de caja chica (+):</span
                            >
                            <span class="font-semibold text-emerald-600"
                                >+{{
                                    cur(currentSession.summary.incomes_cash)
                                }}</span
                            >
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Gastos de caja chica (-):</span
                            >
                            <span class="font-semibold text-amber-600"
                                >-{{
                                    cur(currentSession.summary.expenses_cash)
                                }}</span
                            >
                        </div>
                        <div
                            class="flex justify-between border-t pt-1.5 text-sm font-bold"
                        >
                            <span>Efectivo Esperado en Caja:</span>
                            <span
                                class="text-emerald-700 dark:text-emerald-300"
                            >
                                {{ cur(currentSession.summary.expected_cash) }}
                            </span>
                        </div>
                    </div>

                    <form @submit.prevent="submitClose" class="space-y-4">
                        <div>
                            <Label class="text-xs font-bold text-foreground">
                                Conteo Real de Efectivo en Caja (Bs) *
                            </Label>
                            <Input
                                v-model="closeForm.closing_cash_amount"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="Total de billetes y monedas contados"
                                required
                                class="mt-1.5 text-base font-bold"
                                autofocus
                            />
                            <p
                                v-if="closeForm.errors.closing_cash_amount"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ closeForm.errors.closing_cash_amount }}
                            </p>
                        </div>

                        <!-- Indicador en vivo de diferencia -->
                        <div
                            v-if="cashDiffPreview !== null"
                            class="rounded-xl p-3 text-center text-xs font-bold"
                            :class="
                                cashDiffPreview === 0
                                    ? 'border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300'
                                    : cashDiffPreview > 0
                                      ? 'border border-blue-500/30 bg-blue-500/10 text-blue-700 dark:text-blue-300'
                                      : 'border border-destructive/30 bg-destructive/10 text-destructive'
                            "
                        >
                            <template v-if="cashDiffPreview === 0">
                                ✨ Caja Cuadrada Perfecta (Diferencia: 0.00 Bs)
                            </template>
                            <template v-else-if="cashDiffPreview > 0">
                                📈 Sobrante en caja: +{{ cur(cashDiffPreview) }}
                            </template>
                            <template v-else>
                                ⚠️ Faltante en caja: {{ cur(cashDiffPreview) }}
                            </template>
                        </div>

                        <div>
                            <Label class="text-xs font-semibold"
                                >Notas de Cierre / Observaciones</Label
                            >
                            <textarea
                                v-model="closeForm.closing_notes"
                                rows="2"
                                placeholder="Indica detalles del turno o motivo de descuadre si existiera..."
                                class="mt-1.5 w-full rounded-md border bg-card px-3 py-2 text-xs"
                            ></textarea>
                        </div>

                        <DialogFooter class="gap-2 sm:gap-0">
                            <Button
                                type="button"
                                variant="ghost"
                                @click="closeDialogVisible = false"
                            >
                                Cancelar
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="closeForm.processing"
                            >
                                Confirmar y Cerrar Caja
                            </Button>
                        </DialogFooter>
                    </form>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
