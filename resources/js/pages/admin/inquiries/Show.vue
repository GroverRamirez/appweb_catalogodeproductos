<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    Eye,
    FileText,
    Phone,
    QrCode,
    ShoppingCart,
    Store,
    Truck,
    XCircle,
} from 'lucide-vue-next';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Label } from '@/components/ui/label';

defineOptions({
    layout: () => ({
        breadcrumbs: [
            { title: 'Panel', href: '/admin' },
            { title: 'Consultas', href: '/admin/inquiries' },
        ],
    }),
});

type Item = {
    id: number;
    product_name_snapshot: string;
    product_code_snapshot: string | null;
    quantity: number;
    unit_price: string;
    product?: { id: number; name: string; code: string } | null;
};

type Note = {
    id: number;
    body: string;
    created_at: string;
    author?: { id: number; name: string } | null;
};

type LinkedSale = {
    id: number;
    receipt_number: number;
    status: string;
    total: string;
};

type Inquiry = {
    id: number;
    customer_name: string;
    customer_phone: string;
    customer_email: string | null;
    message: string | null;
    source: string;
    status: string;
    delivery_type?: 'pickup' | 'shipping' | string;
    shipping_cost?: string | number | null;
    shipping_city?: string | null;
    shipping_address?: string | null;
    shipping_reference?: string | null;
    payment_status?: string;
    payment_receipt_url?: string | null;
    payment_verified_at?: string | null;
    payment_notes?: string | null;
    total_estimated: string | null;
    contacted_at: string | null;
    created_at: string;
    items: Item[];
    handler?: { id: number; name: string } | null;
    paymentVerifier?: { id: number; name: string } | null;
    notes: Note[];
    sales: LinkedSale[];
};

const props = defineProps<{
    inquiry: Inquiry;
    statuses: string[];
    paymentStatuses?: string[];
}>();

const form = useForm({
    status: props.inquiry.status,
});

const paymentForm = useForm({
    payment_status: props.inquiry.payment_status || 'sin_pago',
    notes_pago: props.inquiry.payment_notes || '',
});

const submitPaymentStatus = () => {
    paymentForm.patch(`/admin/inquiries/${props.inquiry.id}/payment-status`, {
        preserveScroll: true,
    });
};

const verifyPaymentQuick = () => {
    paymentForm.payment_status = 'verificado';
    submitPaymentStatus();
};

const rejectPaymentQuick = () => {
    paymentForm.payment_status = 'rechazado';
    submitPaymentStatus();
};

const submit = () => form.patch(`/admin/inquiries/${props.inquiry.id}`);

const noteForm = useForm({ body: '' });

const submitNote = () =>
    noteForm.post(`/admin/inquiries/${props.inquiry.id}/notas`, {
        preserveScroll: true,
        onSuccess: () => noteForm.reset(),
    });

const formatDate = (iso: string) =>
    new Date(iso).toLocaleString('es', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });

const whatsappLink = (phone: string) =>
    `https://wa.me/${phone.replace(/[^0-9]/g, '')}`;
</script>

<template>
    <Head :title="`Consulta #${inquiry.id}`" />

    <div class="mx-auto max-w-4xl space-y-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <Button variant="ghost" size="icon-sm" as-child>
                    <Link href="/admin/inquiries"
                        ><ArrowLeft class="size-4"
                    /></Link>
                </Button>
                <h1 class="text-2xl font-semibold">
                    Consulta #{{ inquiry.id }}
                </h1>
                <Badge class="ml-2">{{ inquiry.status }}</Badge>
            </div>
            <Button variant="outline" as-child class="h-8 gap-1.5 text-xs">
                <a
                    :href="`/admin/inquiries/${inquiry.id}/proforma`"
                    target="_blank"
                >
                    <FileText class="size-3.5" /> Cotización / Proforma PDF
                </a>
            </Button>
        </div>

        <!-- Marcar la consulta como vendida genera la venta: es la que
             descuenta el stock y la que leen los reportes. -->
        <div
            v-if="inquiry.sales.length"
            class="flex flex-wrap items-center gap-2 rounded-md border border-border bg-muted/40 px-3 py-2 text-sm"
        >
            <ShoppingCart class="size-4 text-muted-foreground" />
            <span class="text-muted-foreground">Ventas generadas:</span>
            <Link
                v-for="sale in inquiry.sales"
                :key="sale.id"
                :href="`/admin/sales/${sale.id}`"
                class="font-mono font-medium hover:text-primary hover:underline"
                :class="
                    sale.status === 'anulada'
                        ? 'text-muted-foreground line-through'
                        : ''
                "
            >
                {{ String(sale.receipt_number).padStart(6, '0') }}
            </Link>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            <Card class="md:col-span-2">
                <CardHeader><CardTitle>Cliente</CardTitle></CardHeader>
                <CardContent class="space-y-2 text-sm">
                    <p>
                        <span class="text-muted-foreground">Nombre: </span>
                        <span class="font-medium">{{
                            inquiry.customer_name
                        }}</span>
                    </p>
                    <p class="flex items-center gap-2">
                        <span class="text-muted-foreground">Teléfono: </span>
                        <span class="font-medium">{{
                            inquiry.customer_phone
                        }}</span>
                        <Button size="sm" variant="outline" as-child>
                            <a
                                :href="whatsappLink(inquiry.customer_phone)"
                                target="_blank"
                            >
                                <Phone class="size-3" /> WhatsApp
                            </a>
                        </Button>
                    </p>
                    <p v-if="inquiry.customer_email">
                        <span class="text-muted-foreground">Email: </span>
                        <span>{{ inquiry.customer_email }}</span>
                    </p>
                    <p>
                        <span class="text-muted-foreground">Origen: </span>
                        <span>{{ inquiry.source }}</span>
                    </p>
                    <div v-if="inquiry.message" class="mt-3">
                        <p class="text-xs text-muted-foreground">Mensaje:</p>
                        <p
                            class="mt-1 rounded-md bg-muted p-3 whitespace-pre-line"
                        >
                            {{ inquiry.message }}
                        </p>
                    </div>

                    <!-- Entrega y Despacho -->
                    <div
                        v-if="inquiry.delivery_type"
                        class="mt-3 space-y-1.5 rounded-lg border border-border/80 bg-muted/40 p-3"
                    >
                        <div
                            class="flex items-center justify-between text-sm font-semibold"
                        >
                            <span
                                class="flex items-center gap-1.5 text-foreground"
                            >
                                <component
                                    :is="
                                        inquiry.delivery_type === 'pickup'
                                            ? Store
                                            : Truck
                                    "
                                    class="size-4 text-primary"
                                />
                                <span>{{
                                    inquiry.delivery_type === 'pickup'
                                        ? 'Retiro en tienda física'
                                        : 'Envío a domicilio'
                                }}</span>
                            </span>
                            <span
                                class="text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                            >
                                {{
                                    inquiry.delivery_type === 'pickup' ||
                                    !inquiry.shipping_cost ||
                                    Number(inquiry.shipping_cost) === 0
                                        ? 'Envío gratis'
                                        : `Costo envío: Bs ${inquiry.shipping_cost}`
                                }}
                            </span>
                        </div>
                        <div
                            v-if="inquiry.delivery_type === 'shipping'"
                            class="space-y-0.5 border-t border-border/60 pt-1 text-xs text-muted-foreground"
                        >
                            <p
                                v-if="inquiry.shipping_city"
                                class="font-medium text-foreground"
                            >
                                Ciudad / Depto: {{ inquiry.shipping_city }}
                            </p>
                            <p v-if="inquiry.shipping_address">
                                Dirección de entrega:
                                {{ inquiry.shipping_address }}
                            </p>
                            <p v-if="inquiry.shipping_reference" class="italic">
                                Referencia: {{ inquiry.shipping_reference }}
                            </p>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader><CardTitle>Actualizar</CardTitle></CardHeader>
                <CardContent>
                    <form class="space-y-3" @submit.prevent="submit">
                        <div>
                            <Label for="status">Estado</Label>
                            <select
                                id="status"
                                v-model="form.status"
                                class="h-9 w-full rounded-md border bg-card px-3 text-sm"
                            >
                                <option
                                    v-for="s in statuses"
                                    :key="s"
                                    :value="s"
                                >
                                    {{ s }}
                                </option>
                            </select>
                        </div>
                        <Button
                            type="submit"
                            :disabled="form.processing"
                            class="w-full"
                        >
                            Guardar
                        </Button>
                    </form>
                </CardContent>
            </Card>
        </div>

        <!-- Gestión y Validación del Pago con QR / Transferencia -->
        <Card class="border-border">
            <CardHeader class="flex flex-row items-center justify-between pb-3">
                <div class="flex items-center gap-2">
                    <QrCode class="size-5 text-primary" />
                    <CardTitle class="text-base"
                        >Comprobante y Estado del Pago</CardTitle
                    >
                </div>
                <span
                    class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                    :class="{
                        'bg-emerald-500/15 text-emerald-700 dark:text-emerald-400':
                            inquiry.payment_status === 'verificado',
                        'bg-blue-500/15 text-blue-700 dark:text-blue-400':
                            inquiry.payment_status === 'comprobante_subido',
                        'bg-destructive/15 text-destructive':
                            inquiry.payment_status === 'rechazado',
                        'bg-amber-500/15 text-amber-700 dark:text-amber-400':
                            !inquiry.payment_status ||
                            inquiry.payment_status === 'sin_pago',
                    }"
                >
                    {{
                        inquiry.payment_status === 'verificado'
                            ? 'Pago verificado'
                            : inquiry.payment_status === 'comprobante_subido'
                              ? 'Comprobante recibido (en revisión)'
                              : inquiry.payment_status === 'rechazado'
                                ? 'Comprobante rechazado'
                                : 'Sin comprobante'
                    }}
                </span>
            </CardHeader>
            <CardContent class="grid gap-6 md:grid-cols-2">
                <!-- Visualización del Comprobante -->
                <div
                    class="flex flex-col items-center justify-center rounded-lg border bg-muted/20 p-4 text-center"
                >
                    <div
                        v-if="inquiry.payment_receipt_url"
                        class="w-full space-y-3"
                    >
                        <div
                            v-if="inquiry.payment_receipt_url.endsWith('.pdf')"
                            class="flex flex-col items-center p-4"
                        >
                            <FileText class="size-16 text-primary" />
                            <p class="mt-2 text-xs font-medium">
                                Documento PDF adjunto
                            </p>
                            <Button
                                size="sm"
                                variant="outline"
                                as-child
                                class="mt-3"
                            >
                                <a
                                    :href="inquiry.payment_receipt_url"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <Eye class="mr-1.5 size-3.5" /> Abrir PDF en
                                    pestaña nueva
                                </a>
                            </Button>
                        </div>
                        <div v-else class="flex flex-col items-center">
                            <a
                                :href="inquiry.payment_receipt_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="group relative block max-h-56 overflow-hidden rounded-md border bg-white shadow-xs"
                            >
                                <img
                                    :src="inquiry.payment_receipt_url"
                                    alt="Comprobante de pago"
                                    class="max-h-56 w-auto object-contain transition group-hover:scale-105"
                                />
                            </a>
                            <a
                                :href="inquiry.payment_receipt_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="mt-2 inline-flex items-center gap-1 text-xs text-primary hover:underline"
                            >
                                <Eye class="size-3" /> Ver comprobante a tamaño
                                completo
                            </a>
                        </div>
                    </div>
                    <div
                        v-else
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        <FileText class="mx-auto mb-2 size-10 opacity-40" />
                        <p>El cliente aún no ha subido comprobante.</p>
                    </div>

                    <div
                        v-if="inquiry.payment_verified_at"
                        class="mt-3 w-full rounded border bg-emerald-500/10 p-2 text-left text-xs text-emerald-800 dark:text-emerald-300"
                    >
                        <p class="font-medium">
                            Verificado el
                            {{ formatDate(inquiry.payment_verified_at) }}
                            <span v-if="inquiry.paymentVerifier">
                                por {{ inquiry.paymentVerifier.name }}</span
                            >
                        </p>
                    </div>
                </div>

                <!-- Formulario de Validación para el Staff -->
                <form @submit.prevent="submitPaymentStatus" class="space-y-3">
                    <div>
                        <Label for="payment_status"
                            >Cambiar Estado del Pago</Label
                        >
                        <select
                            id="payment_status"
                            v-model="paymentForm.payment_status"
                            class="mt-1 h-9 w-full rounded-md border bg-card px-3 text-sm"
                        >
                            <option value="sin_pago">
                                Sin comprobante / Pendiente
                            </option>
                            <option value="comprobante_subido">
                                Comprobante subido (en revisión)
                            </option>
                            <option value="verificado">
                                Pago verificado (confirmado)
                            </option>
                            <option value="rechazado">
                                Comprobante rechazado / observado
                            </option>
                        </select>
                    </div>

                    <div>
                        <Label for="notes_pago"
                            >Motivo u observaciones (visible para el cliente si
                            se rechaza)</Label
                        >
                        <textarea
                            id="notes_pago"
                            v-model="paymentForm.notes_pago"
                            rows="2"
                            placeholder="Ej: Monto incompleto, número de cuenta incorrecto o imagen borrosa..."
                            class="mt-1 w-full rounded-md border bg-card px-3 py-2 text-sm"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap gap-2 pt-1">
                        <Button
                            type="button"
                            variant="default"
                            size="sm"
                            class="bg-emerald-600 text-white hover:bg-emerald-700"
                            :disabled="
                                paymentForm.processing ||
                                inquiry.payment_status === 'verificado'
                            "
                            @click="verifyPaymentQuick"
                        >
                            <CheckCircle2 class="mr-1.5 size-3.5" />
                            Verificar Pago
                        </Button>

                        <Button
                            type="button"
                            variant="destructive"
                            size="sm"
                            :disabled="paymentForm.processing"
                            @click="rejectPaymentQuick"
                        >
                            <XCircle class="mr-1.5 size-3.5" />
                            Rechazar Comprobante
                        </Button>

                        <Button
                            type="submit"
                            variant="outline"
                            size="sm"
                            :disabled="paymentForm.processing"
                        >
                            Guardar Estado
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>

        <Card>
            <CardHeader
                ><CardTitle>Productos solicitados</CardTitle></CardHeader
            >
            <CardContent>
                <table v-if="inquiry.items.length" class="w-full text-sm">
                    <thead
                        class="text-left text-xs text-muted-foreground uppercase"
                    >
                        <tr>
                            <th class="py-2">Producto</th>
                            <th class="py-2 text-right">Cantidad</th>
                            <th class="py-2 text-right">Precio</th>
                            <th class="py-2 text-right">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <tr v-for="it in inquiry.items" :key="it.id">
                            <td class="py-2">
                                <div class="font-medium">
                                    {{ it.product_name_snapshot }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ it.product_code_snapshot }}
                                </div>
                            </td>
                            <td class="py-2 text-right">{{ it.quantity }}</td>
                            <td class="py-2 text-right">{{ it.unit_price }}</td>
                            <td class="py-2 text-right">
                                {{
                                    (
                                        Number(it.unit_price) * it.quantity
                                    ).toFixed(2)
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
                <p v-else class="text-sm text-muted-foreground">
                    Esta consulta no tiene items asociados.
                </p>
            </CardContent>
        </Card>

        <Card>
            <CardHeader
                ><CardTitle>Historial de seguimiento</CardTitle></CardHeader
            >
            <CardContent class="space-y-4">
                <form
                    class="flex items-start gap-2"
                    @submit.prevent="submitNote"
                >
                    <div class="flex-1">
                        <textarea
                            v-model="noteForm.body"
                            rows="2"
                            placeholder="Registrar contacto, acuerdo o nota interna..."
                            class="w-full rounded-md border bg-card px-3 py-2 text-sm"
                        ></textarea>
                        <p
                            v-if="noteForm.errors.body"
                            class="mt-1 text-xs text-destructive"
                        >
                            {{ noteForm.errors.body }}
                        </p>
                    </div>
                    <Button
                        type="submit"
                        :disabled="noteForm.processing || !noteForm.body.trim()"
                    >
                        Agregar nota
                    </Button>
                </form>

                <ul v-if="inquiry.notes.length" class="space-y-3">
                    <li
                        v-for="note in inquiry.notes"
                        :key="note.id"
                        class="rounded-md border bg-muted/40 p-3 text-sm"
                    >
                        <p class="whitespace-pre-line">{{ note.body }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ note.author?.name ?? 'Sistema' }} ·
                            {{ formatDate(note.created_at) }}
                        </p>
                    </li>
                </ul>
                <p v-else class="text-sm text-muted-foreground">
                    Aún no hay notas. Registra aquí cada contacto con el
                    cliente.
                </p>
            </CardContent>
        </Card>
    </div>
</template>
