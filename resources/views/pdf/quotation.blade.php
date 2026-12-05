<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>{{ $quotation_number }} - {{ $title }}</title>
    <style>
        @page {
            margin: 35px 30px 40px 30px;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5px;
            color: #1e293b;
            margin: 0;
            padding: 0;
            line-height: 1.35;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #2563eb;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }

        .tienda-logo {
            max-height: 52px;
            max-width: 170px;
        }

        .tienda-nombre {
            font-size: 17px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 2px;
        }

        .tienda-info {
            font-size: 8.5px;
            color: #64748b;
            line-height: 1.35;
        }

        .doc-badge {
            background-color: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 6px;
            padding: 8px 12px;
            text-align: right;
            vertical-align: top;
        }

        .doc-title {
            font-size: 11px;
            font-weight: 800;
            color: #1d4ed8;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 4px 0;
        }

        .doc-number {
            font-size: 15px;
            font-weight: 900;
            color: #0f172a;
        }

        .dates-table {
            width: 100%;
            margin-top: 5px;
            font-size: 8.5px;
            border-collapse: collapse;
        }

        .dates-table td {
            padding: 1px 0;
        }

        .info-grid {
            width: 100%;
            margin-bottom: 14px;
            border-collapse: collapse;
        }

        .info-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 8px 10px;
            font-size: 8.5px;
        }

        .info-card h4 {
            margin: 0 0 5px 0;
            font-size: 9.5px;
            font-weight: bold;
            text-transform: uppercase;
            color: #334155;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 3px;
        }

        .validity-alert {
            background-color: #fefce8;
            border: 1px solid #fef08a;
            border-radius: 4px;
            padding: 5px 8px;
            margin-bottom: 12px;
            font-size: 8.5px;
            color: #854d0e;
        }

        .validity-alert strong {
            color: #713f12;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .items-table th {
            background-color: #1e293b;
            color: #ffffff;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 6px 8px;
            text-align: left;
        }

        .items-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 8.5px;
            vertical-align: top;
        }

        .items-table tr:nth-child(even) td {
            background-color: #f8fafc;
        }

        .text-right { text-align: right; }
        .text-center { text-align: center; }

        .item-code {
            font-family: monospace;
            font-size: 8px;
            color: #475569;
        }

        .item-name {
            font-weight: bold;
            color: #0f172a;
        }

        .item-warranty {
            display: inline-block;
            font-size: 7.5px;
            background-color: #dbeafe;
            color: #1e40af;
            border-radius: 3px;
            padding: 1px 4px;
            margin-top: 2px;
            font-weight: bold;
        }

        .summary-container {
            width: 100%;
            margin-bottom: 16px;
        }

        .summary-table {
            width: 250px;
            margin-left: auto;
            border-collapse: collapse;
        }

        .summary-table td {
            padding: 4px 6px;
            font-size: 9px;
        }

        .summary-table .total-row td {
            border-top: 2px solid #0f172a;
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            background-color: #f1f5f9;
        }

        .terms-box {
            background-color: #fafaf9;
            border: 1px dashed #cbd5e1;
            border-radius: 5px;
            padding: 8px 10px;
            margin-top: 10px;
            font-size: 8px;
            color: #475569;
            line-height: 1.4;
        }

        .terms-box h5 {
            margin: 0 0 4px 0;
            font-size: 8.5px;
            text-transform: uppercase;
            color: #1e293b;
            font-weight: bold;
        }

        .terms-box ul {
            margin: 0;
            padding-left: 14px;
        }

        .terms-box li {
            margin-bottom: 2px;
        }

        .signatures-table {
            width: 100%;
            margin-top: 35px;
            border-collapse: collapse;
        }

        .signatures-table td {
            width: 50%;
            text-align: center;
            vertical-align: bottom;
            padding: 0 25px;
        }

        .sign-line {
            border-top: 1px solid #94a3b8;
            margin-bottom: 4px;
        }

        .sign-title {
            font-size: 8.5px;
            font-weight: bold;
            color: #334155;
        }

        .sign-sub {
            font-size: 7.5px;
            color: #64748b;
        }
    </style>
</head>
<body>

    <!-- Membrete de Tienda y Encabezado de Documento -->
    <table class="header-table">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                @if($logo)
                    <img src="{{ $logo }}" class="tienda-logo" alt="{{ $tienda['nombre'] }}"><br>
                @endif
                <div class="tienda-nombre">{{ $tienda['nombre'] }}</div>
                <div class="tienda-info">
                    @if($tienda['direccion']) {{ $tienda['direccion'] }}<br> @endif
                    @if($tienda['telefono']) Teléfono / WhatsApp: {{ $tienda['telefono'] }}<br> @endif
                    @if($tienda['email']) Correo: {{ $tienda['email'] }} @endif
                </div>
            </td>
            <td style="width: 45%; vertical-align: top;">
                <div class="doc-badge">
                    <div class="doc-title">{{ $title }}</div>
                    <div class="doc-number">{{ $quotation_number }}</div>

                    <table class="dates-table">
                        <tr>
                            <td class="text-right" style="color: #64748b;">Fecha de Emisión:</td>
                            <td class="text-right" style="font-weight: bold; color: #1e293b; width: 85px;">{{ $emitted_at }}</td>
                        </tr>
                        <tr>
                            <td class="text-right" style="color: #b45309; font-weight: bold;">Válida hasta:</td>
                            <td class="text-right" style="font-weight: bold; color: #b45309;">{{ $valid_until }}</td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <!-- Alerta de Validez de Oferta -->
    <div class="validity-alert">
        📅 <strong>Oferta comercial válida por {{ $validity_days }} días calendario</strong> (hasta el {{ $valid_until }}). Precios y disponibilidad de stock sujetos a confirmación a la fecha de pago o emisión de orden de compra.
    </div>

    <!-- Información del Cliente -->
    <table class="info-grid">
        <tr>
            <td style="width: 100%;">
                <div class="info-card">
                    <h4>Datos del Cliente / Razón Social</h4>
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 60%;">
                                <strong>Nombre / Cliente:</strong> {{ $customer['name'] }}<br>
                                @if(!empty($customer['id_card']) && $customer['id_card'] !== '—')
                                    <strong>CI / NIT:</strong> {{ $customer['id_card'] }}<br>
                                @endif
                                <strong>Ciudad / Destino:</strong> {{ $customer['city'] }}
                            </td>
                            <td style="width: 40%; vertical-align: top;">
                                <strong>Teléfono / Celular:</strong> {{ $customer['phone'] }}<br>
                                <strong>Correo:</strong> {{ $customer['email'] }}<br>
                                @if(!empty($customer['address']) && $customer['address'] !== '—')
                                    <strong>Dirección:</strong> {{ $customer['address'] }}
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <!-- Tabla de Ítems Cotizados -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 18%;">Código / SKU</th>
                <th style="width: 45%;">Descripción del Producto</th>
                <th style="width: 10%;" class="text-center">Cant.</th>
                <th style="width: 11%;" class="text-right">P. Unitario</th>
                <th style="width: 11%;" class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $it)
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td class="item-code">{{ $it['code'] }}</td>
                    <td>
                        <div class="item-name">{{ $it['name'] }}</div>
                        @if(!empty($it['warranty_months']) && $it['warranty_months'] > 0)
                            <span class="item-warranty">🛡️ {{ $it['warranty_months'] }} meses de garantía técnica</span>
                        @endif
                    </td>
                    <td class="text-center" style="font-weight: bold;">{{ $it['quantity'] }}</td>
                    <td class="text-right">{{ $moneda($it['unit_price']) }}</td>
                    <td class="text-right" style="font-weight: bold;">{{ $moneda($it['subtotal']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Resumen Financiero -->
    <div class="summary-container">
        <table class="summary-table">
            <tr>
                <td class="text-right" style="color: #64748b;">Subtotal:</td>
                <td class="text-right" style="font-weight: bold;">{{ $moneda($subtotal) }}</td>
            </tr>
            @if($discount > 0)
                <tr>
                    <td class="text-right" style="color: #16a34a;">Descuento aplicado:</td>
                    <td class="text-right" style="font-weight: bold; color: #16a34a;">-{{ $moneda($discount) }}</td>
                </tr>
            @endif
            @if($shipping > 0)
                <tr>
                    <td class="text-right" style="color: #2563eb;">Costo de envío / flete:</td>
                    <td class="text-right" style="font-weight: bold;">+{{ $moneda($shipping) }}</td>
                </tr>
            @endif
            <tr class="total-row">
                <td class="text-right">TOTAL GENERAL:</td>
                <td class="text-right">{{ $moneda($total) }}</td>
            </tr>
        </table>
    </div>

    <!-- Observaciones o Notas del Pedido -->
    @if(!empty($notes))
        <div style="margin-bottom: 10px; font-size: 8.5px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 4px; padding: 6px 10px;">
            <strong>Observaciones del requerimiento:</strong> {{ $notes }}
        </div>
    @endif

    <!-- Términos y Condiciones Comerciales -->
    <div class="terms-box">
        <h5>Términos y Condiciones Comerciales</h5>
        <ul>
            <li><strong>Moneda y Precios:</strong> Todos los precios están expresados en Bolivianos (Bs).</li>
            <li><strong>Garantía:</strong> Los productos cuentan con garantía técnica de fábrica sobre defectos de fabricación. No cubre daños por sobretensión, humedad o manipulación indebida.</li>
            <li><strong>Formas de Pago:</strong> Transferencia bancaria, depósito o cobro por código QR.</li>
            <li><strong>Entrega:</strong> Entrega inmediata en tienda o despacho coordinado a nivel nacional previa confirmación del pago.</li>
        </ul>
    </div>

    <!-- Firmas / Sellos -->
    <table class="signatures-table">
        <tr>
            <td>
                <div class="sign-line"></div>
                <div class="sign-title">{{ $tienda['nombre'] }}</div>
                <div class="sign-sub">Firma y Sello Comercial</div>
            </td>
            <td>
                <div class="sign-line"></div>
                <div class="sign-title">{{ $customer['name'] }}</div>
                <div class="sign-sub">Aceptación y Conformidad de Cotización</div>
            </td>
        </tr>
    </table>

</body>
</html>
