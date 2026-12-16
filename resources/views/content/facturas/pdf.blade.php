<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Factura FAC-{{ str_pad($factura->id, 6, "0", STR_PAD_LEFT) }} — Zana CRM</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #1e293b; background: #ffffff; margin: 0; padding: 20px; font-size: 14px; line-height: 1.5; }
        .invoice-card { max-width: 800px; margin: auto; padding: 40px; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .invoice-header { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 24px; border-bottom: 2px solid #7367f0; margin-bottom: 30px; }
        .brand-title { font-size: 26px; font-weight: 800; color: #7367f0; letter-spacing: -0.5px; margin: 0 0 4px 0; }
        .company-info { font-size: 12px; color: #64748b; }
        .invoice-title-block { text-align: right; }
        .invoice-title { font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; }
        .meta-text { font-size: 13px; color: #475569; }
        .badge-status { display: inline-block; padding: 6px 16px; border-radius: 50px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 6px; }
        .badge-paid { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        
        .client-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; margin-bottom: 30px; }
        .client-title { font-size: 11px; font-weight: 800; color: #7367f0; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        table th { background: #f1f5f9; color: #0f172a; font-weight: 700; text-transform: uppercase; font-size: 11px; padding: 12px 16px; text-align: left; border-bottom: 2px solid #cbd5e1; }
        table td { padding: 14px 16px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        
        .totals-table { width: 320px; margin-left: auto; border-collapse: collapse; }
        .totals-table td { padding: 8px 12px; border: none; }
        .row-total { font-size: 18px; font-weight: 800; color: #7367f0; border-top: 2px solid #7367f0 !important; }

        .invoice-footer { text-align: center; margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 12px; color: #94a3b8; }

        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
            .invoice-card { border: none; box-shadow: none; padding: 0; }
        }
    </style>
</head>
<body onload="window.print()">

    <!-- Control Buttons -->
    <div class="no-print" style="text-align: center; margin-bottom: 24px;">
        <button onclick="window.print()" style="padding: 12px 28px; font-size: 15px; font-weight: bold; background: #7367f0; color: #ffffff; border: none; border-radius: 50px; cursor: pointer; box-shadow: 0 4px 12px rgba(115,103,240,0.3);">
            🖨️ Imprimir / Descargar PDF
        </button>
        <a href="{{ route('facturas.index') }}" style="margin-left: 16px; color: #64748b; text-decoration: none; font-weight: 600;">← Volver al CRM</a>
    </div>

    <div class="invoice-card">
        <!-- Header -->
        <div class="invoice-header">
            <div>
                <div class="brand-title">ZANA CRM</div>
                <div class="company-info">
                    <strong>Sistema de Gestión Empresarial Multi-Empresa</strong><br>
                    Soporte y Atención Comercial<br>
                    Email: administracion@zanacrm.com | Web: zanacrm.app
                </div>
            </div>
            <div class="invoice-title-block">
                <div class="invoice-title">FACTURA</div>
                <div class="meta-text">
                    <strong>Número:</strong> FAC-{{ str_pad($factura->id, 6, "0", STR_PAD_LEFT) }}<br>
                    <strong>Fecha:</strong> {{ $factura->created_at->format('d/m/Y') }}<br>
                    @if($factura->pagado)
                    <span class="badge-status badge-paid">✔ PAGADO</span>
                    @else
                    <span class="badge-status badge-pending">⏳ PENDIENTE DE COBRO</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Cliente / Bien -->
        <div class="client-box">
            <div class="client-title">FACTURAR A:</div>
            <div style="font-size: 16px; font-weight: bold; color: #0f172a;">
                {{ $factura->encargo->vehiculo->cliente->nombre }} {{ $factura->encargo->vehiculo->cliente->apellido }}
            </div>
            <div style="margin-top: 4px; color: #475569;">
                Teléfono: {{ $factura->encargo->vehiculo->telefono ?? $factura->encargo->vehiculo->cliente->telefono }} |
                Email: {{ $factura->encargo->vehiculo->cliente->correo ?? 'No especificado' }}<br>
                <strong>Bien / Equipo de Referencia:</strong> {{ $factura->encargo->vehiculo->marca }} {{ $factura->encargo->vehiculo->modelo }} ({{ $factura->encargo->vehiculo->matricula }})
            </div>
        </div>

        <!-- Tabla de Detalle -->
        <table>
            <thead>
                <tr>
                    <th style="width: 70%;">Concepto / Descripción del Trabajo</th>
                    <th style="text-align: right; style="width: 30%;">Importe</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong style="color: #0f172a;">Trabajo nº #{{ $factura->encargo->id }}</strong><br>
                        <span>{{ $factura->encargo->descripcion }}</span>
                        
                        @if($factura->encargo->usos_materiales && $factura->encargo->usos_materiales->count() > 0)
                        <div style="margin-top: 10px; font-size: 12px; color: #64748b;">
                            <strong>Insumos / Materiales asociados:</strong>
                            <ul style="margin: 4px 0 0 0; padding-left: 18px;">
                                @foreach($factura->encargo->usos_materiales as $uso)
                                <li>{{ $uso->material->nombre ?? 'Material' }} (x{{ $uso->cantidad }})</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </td>
                    <td style="text-align: right; font-weight: bold; color: #0f172a;">
                        {{ number_format($factura->importe_total, 2) }} €
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Totales e Impuestos -->
        @php
            $baseImponible = $factura->importe_total / 1.21;
            $iva = $factura->importe_total - $baseImponible;
        @endphp
        <table class="totals-table">
            <tr>
                <td style="text-align: right; color: #64748b;">Base Imponible:</td>
                <td style="text-align: right; font-weight: bold;">{{ number_format($baseImponible, 2) }} €</td>
            </tr>
            <tr>
                <td style="text-align: right; color: #64748b;">IVA (21%):</td>
                <td style="text-align: right; font-weight: bold;">{{ number_format($iva, 2) }} €</td>
            </tr>
            <tr class="row-total">
                <td style="text-align: right;">TOTAL FACTURA:</td>
                <td style="text-align: right;">{{ number_format($factura->importe_total, 2) }} €</td>
            </tr>
        </table>

        <!-- Pie de Pagina -->
        <div class="invoice-footer">
            Gracias por confiar en nuestros servicios profesionalizados.<br>
            Documento fiscal generado electrónicamente por <strong>Zana CRM</strong>.
        </div>
    </div>

</body>
</html>
