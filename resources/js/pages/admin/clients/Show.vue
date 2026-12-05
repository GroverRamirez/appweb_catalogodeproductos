<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CreditCard,
    MessageSquare,
    Pencil,
    PlusCircle,
    Receipt,
    Trash2,
    Wallet,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import StatCard from '@/components/admin/StatCard.vue';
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
import { usePermissions } from '@/composables/usePermissions';
import { formatPrice } from '@/lib/catalog';
import type { StoreSettings } from '@/lib/catalog';
import { PAYMENT_METHOD_LABELS, receiptNumber } from '@/lib/sales';

defineOptions({
    layout: () => ({
        breadcrumbs: [
            { title: 'Panel', href: '/admin' },
            { title: 'Clientes', href: '/admin/clients' },
            { title: 'Ficha', href: '' },
        ],
    }),
});

type Sale = {
    id: number;
    receipt_number: number;
    status: string;
    total: string;
    payment_method: string;
    condicion_pago?: string;
    estado_pago?: string;
    monto_pagado?: string | number;
    saldo_pendiente?: string | number;
    fecha_limite_pago?: string | null;
    created_at: string;
};

type SalePayment = {
    id: number;
    numero_recibo_pago: number;
    venta_id: number;
    sale?: { id: number; numero_recibo: number };
    user?: { id: number; name: string };
    monto: string | number;
    metodo_pago: string;
    comprobante_numero: string | null;
    notas: string | null;
    created_at: string;
};

type Inquiry = {
    id: number;
    status: string;
    total_estimated: string | null;
    created_at: string;
};

type Client = {
    id: number;
    name: string;
    phone: string | null;
    id_card: string | null;
    email: string | null;
    address: string | null;
    notes: string | null;
    credit_limit?: string | number;
    credit_days?: number;
    is_active: boolean;
    created_at: string;
    user: { id: number; name: string; email: string } | null;
    sales: Sale[];
    payments?: SalePayment[];
    inquiries: Inquiry[];
};

type PendingSaleOption = {
    id: number;
    receipt_number: number;
    total: number;
    paid_amount: number;
    pending_balance: number;
    created_at: string;
};

const props = defineProps<{
    client: Client;
    pendingSales: PendingSaleOption[];
    summary: {
        purchases: number;
        total_spent: number;
        pending_balance: number;
        last_purchase: string | null;
    };
}>();

const page = usePage();
const store = computed(() => page.props.store as StoreSettings);
const cur = (n: string | number | null | undefined) =>
    formatPrice(n ?? 0, store.value.currency_symbol);
const { can } = usePermissions();

const fmtDate = (value: string | null) =>
    value ? new Date(value).toLocaleDateString() : '—';

const creditSales = computed(() =>
    props.client.sales.filter(
        (s) =>
            s.condicion_pago === 'credito' ||
            Number(s.saldo_pendiente || 0) > 0,
    ),
);

// ==========================================
// REGISTRO DE ABONOS A CUENTA CORRIENTE
// ==========================================
const showPaymentModal = ref(false);
const paymentForm = useForm({
    sale_id: null as number | null,
    amount: '' as number | string,
    payment_method: 'efectivo',
    receipt_number: '',
    notes: '',
});

const selectedPendingSale = computed(() =>
    props.pendingSales.find((s) => s.id === paymentForm.sale_id),
);

const openPaymentModalFor = (saleId?: number) => {
    paymentForm.reset('amount', 'receipt_number', 'notes');
    paymentForm.clearErrors();

    if (saleId) {
        paymentForm.sale_id = saleId;
        const target = props.pendingSales.find((s) => s.id === saleId);

        if (target) {
            paymentForm.amount = target.pending_balance;
        }
    } else if (props.pendingSales.length > 0) {
        paymentForm.sale_id = props.pendingSales[0].id;
        paymentForm.amount = props.pendingSales[0].pending_balance;
    }

    showPaymentModal.value = true;
};

const submitPayment = () => {
    paymentForm.post(`/admin/clients/${props.client.id}/payments`, {
        onSuccess: () => {
            showPaymentModal.value = false;
            paymentForm.reset();
        },
    });
};

const destroy = () => {
    if (
        !confirm(
            `¿Dar de baja a "${props.client.name}"? Su historial de compras se conserva.`,
        )
    ) {
        return;
    }

    router.delete(`/admin/clients/${props.client.id}`);
};
</script>

<template>
    <Head :title="client.name" />

    <div class="mx-auto max-w-4xl space-y-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <Button variant="ghost" size="icon-sm" as-child>
                    <Link href="/admin/clients">
                        <ArrowLeft class="size-4" />
                    </Link>
                </Button>
                <h1 class="text-xl font-semibold">{{ client.name }}</h1>
                <Badge :variant="client.is_active ? 'success' : 'secondary'">
                    {{ client.is_active ? 'Activo' : 'Inactivo' }}
                </Badge>
            </div>
            <div class="flex items-center gap-2">
                <Button v-if="can('clients.update')" variant="outline" as-child>
                    <Link :href="`/admin/clients/${client.id}/edit`">
                        <Pencil class="size-4" /> Editar
                    </Link>
                </Button>
                <Button
                    v-if="can('clients.delete')"
                    variant="outline"
                    class="text-destructive hover:text-destructive"
                    @click="destroy"
                >
                    <Trash2 class="size-4" /> Dar de baja
                </Button>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
                label="Compras"
                :value="summary.purchases"
                :icon="Receipt"
            />
            <StatCard
                label="Total gastado"
                :value="cur(summary.total_spent)"
                tone="success"
                :icon="Wallet"
            />
            <StatCard
                label="Saldo Pendiente"
                :value="cur(summary.pending_balance)"
                :tone="summary.pending_balance > 0 ? 'danger' : 'success'"
                :icon="CreditCard"
            />
            <StatCard
                label="Última compra"
                :value="fmtDate(summary.last_purchase)"
                :icon="MessageSquare"
            />
        </div>

        <Card class="gap-3 py-4">
            <CardHeader class="pb-0">
                <CardTitle>Datos</CardTitle>
            </CardHeader>
            <CardContent class="grid gap-3 sm:grid-cols-3">
                <div>
                    <p class="text-xs text-muted-foreground uppercase">
                        Teléfono
                    </p>
                    <p class="font-mono font-medium">
                        {{ client.phone ?? '—' }}
                    </p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground uppercase">CI</p>
                    <p class="font-medium">{{ client.id_card ?? '—' }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground uppercase">Email</p>
                    <p class="font-medium">{{ client.email ?? '—' }}</p>
                </div>
                <div v-if="client.address" class="sm:col-span-2">
                    <p class="text-xs text-muted-foreground uppercase">
                        Dirección
                    </p>
                    <p>{{ client.address }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground uppercase">
                        Cuenta web
                    </p>
                    <p class="font-medium">
                        {{ client.user ? client.user.email : 'Sin cuenta' }}
                    </p>
                </div>
                <div v-if="client.notes" class="sm:col-span-3">
                    <p class="text-xs text-muted-foreground uppercase">Notas</p>
                    <p class="whitespace-pre-line">{{ client.notes }}</p>
                </div>
            </CardContent>
        </Card>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- CUENTA CORRIENTE Y VENTAS A CRÉDITO                              -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <Card class="gap-3 overflow-hidden py-4">
            <CardHeader
                class="flex flex-row items-center justify-between space-y-0 pb-0"
            >
                <div class="flex items-center gap-2">
                    <CreditCard class="size-5 text-primary" />
                    <div>
                        <CardTitle class="text-base"
                            >Cuenta Corriente y Ventas a Crédito</CardTitle
                        >
                        <p class="text-xs text-muted-foreground">
                            Control de saldos adeudados y cobranzas por cuotas o
                            abonos parciales.
                        </p>
                    </div>
                </div>
                <Button
                    v-if="pendingSales.length > 0"
                    size="sm"
                    class="h-8 gap-1.5 rounded-full text-xs"
                    @click="openPaymentModalFor()"
                >
                    <PlusCircle class="size-3.5" />
                    Registrar Abono
                </Button>
            </CardHeader>
            <CardContent class="p-0 pt-3">
                <table v-if="creditSales.length" class="w-full text-sm">
                    <thead
                        class="admin-table-header text-left text-[11px] tracking-wider uppercase"
                    >
                        <tr>
                            <th class="px-4 py-2">Recibo</th>
                            <th class="px-4 py-2">Fecha</th>
                            <th class="px-4 py-2">Vencimiento</th>
                            <th class="px-4 py-2 text-right">Total Venta</th>
                            <th class="px-4 py-2 text-right">Pagado</th>
                            <th class="px-4 py-2 text-right">Saldo Deudor</th>
                            <th class="px-4 py-2">Estado Pago</th>
                            <th class="px-4 py-2 text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80">
                        <tr
                            v-for="s in creditSales"
                            :key="s.id"
                            class="transition hover:bg-muted/40"
                        >
                            <td class="px-4 py-2.5">
                                <Link
                                    :href="`/admin/sales/${s.id}`"
                                    class="font-mono font-medium hover:text-primary hover:underline"
                                >
                                    {{ receiptNumber(s.receipt_number) }}
                                </Link>
                            </td>
                            <td
                                class="px-4 py-2.5 whitespace-nowrap text-muted-foreground"
                            >
                                {{ fmtDate(s.created_at) }}
                            </td>
                            <td
                                class="px-4 py-2.5 text-xs whitespace-nowrap text-muted-foreground"
                            >
                                {{
                                    s.fecha_limite_pago
                                        ? new Date(
                                              s.fecha_limite_pago,
                                          ).toLocaleDateString()
                                        : 'Sin fecha'
                                }}
                            </td>
                            <td class="px-4 py-2.5 text-right font-mono">
                                {{ cur(s.total) }}
                            </td>
                            <td
                                class="px-4 py-2.5 text-right font-mono text-emerald-600"
                            >
                                {{ cur(s.monto_pagado) }}
                            </td>
                            <td
                                class="px-4 py-2.5 text-right font-mono font-bold"
                                :class="
                                    Number(s.saldo_pendiente) > 0
                                        ? 'text-destructive'
                                        : 'text-emerald-700'
                                "
                            >
                                {{ cur(s.saldo_pendiente) }}
                            </td>
                            <td class="px-4 py-2.5">
                                <Badge
                                    :variant="
                                        s.estado_pago === 'pagado'
                                            ? 'success'
                                            : s.estado_pago === 'parcial'
                                              ? 'warn'
                                              : 'destructive'
                                    "
                                    class="text-[10px]"
                                >
                                    {{
                                        s.estado_pago === 'pagado'
                                            ? 'Saldado'
                                            : s.estado_pago === 'parcial'
                                              ? 'Abono Parcial'
                                              : 'Pendiente'
                                    }}
                                </Badge>
                            </td>
                            <td class="px-4 py-2.5 text-right">
                                <Button
                                    v-if="Number(s.saldo_pendiente) > 0"
                                    size="sm"
                                    variant="outline"
                                    class="h-7 rounded-full text-xs"
                                    @click="openPaymentModalFor(s.id)"
                                >
                                    Abonar
                                </Button>
                                <span
                                    v-else
                                    class="text-xs font-medium text-emerald-600"
                                    >✓ Pagado</span
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p
                    v-else
                    class="px-4 py-6 text-center text-sm text-muted-foreground"
                >
                    Este cliente no tiene ventas registradas a crédito.
                </p>
            </CardContent>
        </Card>

        <!-- HISTORIAL DE ABONOS REGISTRADOS -->
        <Card
            v-if="client.payments && client.payments.length > 0"
            class="gap-3 overflow-hidden py-4"
        >
            <CardHeader class="pb-0">
                <CardTitle class="flex items-center gap-2 text-base">
                    <Receipt class="size-4 text-emerald-600" />
                    Historial de Abonos Recibidos
                </CardTitle>
            </CardHeader>
            <CardContent class="p-0 pt-3">
                <table class="w-full text-sm">
                    <thead
                        class="admin-table-header text-left text-[11px] tracking-wider uppercase"
                    >
                        <tr>
                            <th class="px-4 py-2">Recibo Abono</th>
                            <th class="px-4 py-2">Fecha</th>
                            <th class="px-4 py-2">Venta N°</th>
                            <th class="px-4 py-2">Método</th>
                            <th class="px-4 py-2">Comprobante / Ref</th>
                            <th class="px-4 py-2 text-right">Monto</th>
                            <th class="px-4 py-2">Cobrado por</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80 text-xs">
                        <tr
                            v-for="p in client.payments"
                            :key="p.id"
                            class="transition hover:bg-muted/40"
                        >
                            <td
                                class="px-4 py-2 font-mono font-bold text-foreground"
                            >
                                #{{ receiptNumber(p.numero_recibo_pago) }}
                            </td>
                            <td
                                class="px-4 py-2 whitespace-nowrap text-muted-foreground"
                            >
                                {{ fmtDate(p.created_at) }}
                            </td>
                            <td class="px-4 py-2">
                                <Link
                                    :href="`/admin/sales/${p.venta_id}`"
                                    class="font-mono text-primary hover:underline"
                                >
                                    #{{
                                        receiptNumber(
                                            p.sale?.numero_recibo ?? p.venta_id,
                                        )
                                    }}
                                </Link>
                            </td>
                            <td
                                class="px-4 py-2 text-muted-foreground uppercase"
                            >
                                {{ p.metodo_pago }}
                            </td>
                            <td
                                class="px-4 py-2 font-mono text-muted-foreground"
                            >
                                {{ p.comprobante_numero || '—' }}
                            </td>
                            <td
                                class="px-4 py-2 text-right font-mono font-bold text-emerald-600"
                            >
                                +{{ cur(p.monto) }}
                            </td>
                            <td class="px-4 py-2 text-muted-foreground">
                                {{ p.user?.name || 'Sistema' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </CardContent>
        </Card>

        <Card class="gap-3 overflow-hidden py-4">
            <CardHeader class="pb-0">
                <CardTitle>Compras</CardTitle>
            </CardHeader>
            <CardContent class="p-0 pt-3">
                <table v-if="client.sales.length" class="w-full text-sm">
                    <thead
                        class="admin-table-header text-left text-[11px] tracking-wider uppercase"
                    >
                        <tr>
                            <th class="px-4 py-2">Recibo</th>
                            <th class="px-4 py-2">Fecha</th>
                            <th class="px-4 py-2">Pago</th>
                            <th class="px-4 py-2 text-right">Total</th>
                            <th class="w-28 px-4 py-2">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80">
                        <tr v-for="s in client.sales" :key="s.id">
                            <td class="px-4 py-2">
                                <Link
                                    :href="`/admin/sales/${s.id}`"
                                    class="font-mono font-medium hover:text-primary hover:underline"
                                >
                                    {{ receiptNumber(s.receipt_number) }}
                                </Link>
                            </td>
                            <td class="px-4 py-2 text-muted-foreground">
                                {{ fmtDate(s.created_at) }}
                            </td>
                            <td class="px-4 py-2 text-muted-foreground">
                                {{
                                    PAYMENT_METHOD_LABELS[s.payment_method] ??
                                    s.payment_method
                                }}
                            </td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{ cur(s.total) }}
                            </td>
                            <td class="px-4 py-2">
                                <Badge
                                    :variant="
                                        s.status === 'confirmada'
                                            ? 'success'
                                            : 'secondary'
                                    "
                                >
                                    {{
                                        s.status === 'confirmada'
                                            ? 'Confirmada'
                                            : 'Anulada'
                                    }}
                                </Badge>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="px-4 py-6 text-sm text-muted-foreground">
                    Todavía no registró compras.
                </p>
            </CardContent>
        </Card>

        <Card class="gap-3 overflow-hidden py-4">
            <CardHeader class="pb-0">
                <CardTitle>Consultas del catálogo</CardTitle>
            </CardHeader>
            <CardContent class="p-0 pt-3">
                <table v-if="client.inquiries.length" class="w-full text-sm">
                    <thead
                        class="admin-table-header text-left text-[11px] tracking-wider uppercase"
                    >
                        <tr>
                            <th class="px-4 py-2">#</th>
                            <th class="px-4 py-2">Fecha</th>
                            <th class="px-4 py-2 text-right">Total estimado</th>
                            <th class="w-28 px-4 py-2">Estado</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/80">
                        <tr v-for="i in client.inquiries" :key="i.id">
                            <td class="px-4 py-2">
                                <Link
                                    :href="`/admin/inquiries/${i.id}`"
                                    class="font-medium hover:text-primary hover:underline"
                                >
                                    #{{ i.id }}
                                </Link>
                            </td>
                            <td class="px-4 py-2 text-muted-foreground">
                                {{ fmtDate(i.created_at) }}
                            </td>
                            <td class="px-4 py-2 text-right font-mono">
                                {{ cur(i.total_estimated) }}
                            </td>
                            <td class="px-4 py-2">
                                <Badge variant="secondary">
                                    {{ i.status }}
                                </Badge>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="px-4 py-6 text-sm text-muted-foreground">
                    Sin consultas desde el catálogo.
                </p>
            </CardContent>
        </Card>

        <!-- ═════════════════════════════════════════════════════════════════ -->
        <!-- MODAL REGISTRO DE ABONO A CUENTA CORRIENTE                        -->
        <!-- ═════════════════════════════════════════════════════════════════ -->
        <Dialog
            :open="showPaymentModal"
            @update:open="showPaymentModal = $event"
        >
            <DialogContent class="max-w-md">
                <DialogHeader>
                    <DialogTitle class="flex items-center gap-2">
                        <CreditCard class="size-5 text-primary" />
                        Registrar Abono / Pago a Crédito
                    </DialogTitle>
                    <DialogDescription>
                        Ingresa el pago del cliente para amortizar o cancelar el
                        saldo adeudado.
                    </DialogDescription>
                </DialogHeader>

                <form @submit.prevent="submitPayment" class="space-y-4">
                    <div>
                        <Label class="text-xs font-semibold"
                            >Venta a la que se abona *</Label
                        >
                        <select
                            v-model="paymentForm.sale_id"
                            class="mt-1.5 w-full rounded-md border bg-card px-3 py-2 text-xs"
                            required
                        >
                            <option
                                v-for="s in pendingSales"
                                :key="s.id"
                                :value="s.id"
                            >
                                Venta #{{ receiptNumber(s.receipt_number) }} ({{
                                    s.created_at
                                }}) · Saldo pendiente:
                                {{ cur(s.pending_balance) }}
                            </option>
                        </select>
                        <p
                            v-if="paymentForm.errors.sale_id"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ paymentForm.errors.sale_id }}
                        </p>
                    </div>

                    <div
                        v-if="selectedPendingSale"
                        class="space-y-1 rounded-lg border bg-muted/40 p-2.5 text-xs"
                    >
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Total de la venta:</span
                            >
                            <span class="font-mono font-medium">{{
                                cur(selectedPendingSale.total)
                            }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-muted-foreground"
                                >Total ya pagado:</span
                            >
                            <span
                                class="font-mono font-medium text-emerald-600"
                                >{{
                                    cur(selectedPendingSale.paid_amount)
                                }}</span
                            >
                        </div>
                        <div
                            class="flex justify-between border-t pt-1 font-bold"
                        >
                            <span>Saldo pendiente actual:</span>
                            <span class="font-mono text-destructive">{{
                                cur(selectedPendingSale.pending_balance)
                            }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <Label class="text-xs font-semibold"
                                >Monto del Abono (Bs) *</Label
                            >
                            <Input
                                v-model.number="paymentForm.amount"
                                type="number"
                                step="0.01"
                                min="0.01"
                                :max="selectedPendingSale?.pending_balance"
                                placeholder="0.00"
                                required
                                class="mt-1.5 font-bold"
                                autofocus
                            />
                            <p
                                v-if="paymentForm.errors.amount"
                                class="mt-1 text-xs text-destructive"
                            >
                                {{ paymentForm.errors.amount }}
                            </p>
                        </div>
                        <div>
                            <Label class="text-xs font-semibold"
                                >Forma de Pago *</Label
                            >
                            <select
                                v-model="paymentForm.payment_method"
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
                            >N° Comprobante / Referencia bancaria</Label
                        >
                        <Input
                            v-model="paymentForm.receipt_number"
                            placeholder="Ej. Transf 849202"
                            class="mt-1.5 text-xs"
                        />
                    </div>

                    <div>
                        <Label class="text-xs font-semibold"
                            >Notas / Observaciones (opcional)</Label
                        >
                        <textarea
                            v-model="paymentForm.notes"
                            rows="2"
                            placeholder="Detalle o acuerdo de pago..."
                            class="mt-1.5 w-full rounded-md border bg-card px-3 py-1.5 text-xs"
                        ></textarea>
                    </div>

                    <DialogFooter class="gap-2 sm:gap-0">
                        <Button
                            type="button"
                            variant="ghost"
                            @click="showPaymentModal = false"
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            :disabled="paymentForm.processing"
                        >
                            Confirmar Cobranza y Abono
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
