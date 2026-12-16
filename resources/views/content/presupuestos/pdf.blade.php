<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Presupuesto {{ $presupuesto->codigo_mostrado }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif; color: #1e293b; background: #ffffff; margin: 0; padding: 20px; font-size: 14px; line-height: 1.5; }
        .invoice-card { max-width: 800px; margin: auto; padding: 40px; border: 1px solid #e2e8f0; border-radius: 12px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .invoice-header { display: flex; justify-content: space-between; align-items: flex-start; padding-bottom: 24px; border-bottom: 2px solid #ff9f43; margin-bottom: 30px; }
        .brand-title { font-size: 26px; font-weight: 800; color: #7367f0; letter-spacing: -0.5px; margin: 0 0 4px 0; }
        .company-info { font-size: 12px; color: #64748b; }
        .invoice-title-block { text-align: right; }
        .invoice-title { font-size: 24px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0; }
        .meta-text { font-size: 13px; color: #475569; }
        .badge-status { display: inline-block; padding: 6px 16px; border-radius: 50px; font-size: 12px; font-weight: 800; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 6px; }
        .badge-accepted { background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .badge-pending { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; }
        
        .client-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 20px; margin-bottom: 30px; }
        .client-title { font-size: 11px; font-weight: 800; color: #ff9f43; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }

        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        table th { background: #f1f5f9; color: #0f172a; font-weight: 700; text-transform: uppercase; font-size: 11px; padding: 12px 16px; text-align: left; border-bottom: 2px solid #cbd5e1; }
        table td { padding: 14px 16px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        
        .totals-table { width: 320px; margin-left: auto; border-collapse: collapse; }
        .totals-table td { padding: 8px 12px; border: none; }
        .row-total { font-size: 18px; font-weight: 800; color: #ff9f43; border-top: 2px solid #ff9f43 !important; }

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
        <button onclick="window.print()" style="padding: 12px 28px; font-size: 15px; font-weight: bold; background: #ff9f43; color: #ffffff; border: none; border-radius: 50px; cursor: pointer; box-shadow: 0 4px 12px rgba(255,159,67,0.3);">
            🖨️ Imprimir / Descargar Presupuesto PDF
        </button>
        <a href="{{ route('presupuestos.index') }}" style="margin-left: 16px; color: #64748b; text-decoration: none; font-weight: 600;">← Volver a Presupuestos</a>
    </div>

    <div class="invoice-card">
        <!-- Header -->
        @php
            $emp = $presupuesto->empresa;
            $cli = $presupuesto->encargo->vehiculo->cliente;
            $ivaPorcentaje = (float) ($presupuesto->iva_porcentaje ?: ($emp?->iva_defecto ?? 21));
            $baseImponible = (float) $presupuesto->subtotal > 0 ? (float) $presupuesto->subtotal : round($presupuesto->total / (1 + ($ivaPorcentaje / 100)), 2);
            $iva = (float) $presupuesto->iva_total > 0 ? (float) $presupuesto->iva_total : round($presupuesto->total - $baseImponible, 2);
        @endphp
        <div class="invoice-header">
            <div>
                <div class="brand-title">{{ $emp?->nombre ?? 'Taller de Tapicería' }}</div>
                <div class="company-info">
                    @if($emp?->nif)<strong>NIF/CIF:</strong> {{ $emp->nif }}<br>@endif
                    @if($emp?->direccion){{ $emp->direccion }} {{ $emp->codigo_postal }} {{ $emp->ciudad }}<br>@endif
                    @if($emp?->telefono)Tel: {{ $emp->telefono }}@endif
                    @if($emp?->email) | {{ $emp->email }}@endif
                </div>
            </div>
            <div class="invoice-title-block">
                <div class="invoice-title" style="color: #ff9f43;">PRESUPUESTO</div>
                <div class="meta-text">
                    <strong>Número:</strong> {{ $presupuesto->codigo_mostrado }}<br>
                    <strong>Fecha:</strong> {{ $presupuesto->created_at->format('d/m/Y') }}<br>
                    @if($presupuesto->valido_hasta)
                    <strong>Válido hasta:</strong> {{ $presupuesto->valido_hasta->format('d/m/Y') }}<br>
                    @endif
                    @if($presupuesto->aceptado)
                    <span class="badge-status badge-accepted">✔ PRESUPUESTO ACEPTADO</span>
                    @else
                    <span class="badge-status badge-pending">⏳ PENDIENTE DE APROBACIÓN</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Cliente / Bien -->
        <div class="client-box">
            <div class="client-title">PRESUPUESTADO A:</div>
            <div style="font-size: 16px; font-weight: bold; color: #0f172a;">
                {{ $cli->nombre_mostrado }}
            </div>
            <div style="margin-top: 4px; color: #475569;">
                @if($cli->nif_cif)NIF/CIF: {{ $cli->nif_cif }} | @endif
                Teléfono: {{ $cli->telefono }} |
                Email: {{ $cli->correo ?? 'No especificado' }}<br>
                <strong>Vehículo:</strong> {{ $presupuesto->encargo->vehiculo->marca }} {{ $presupuesto->encargo->vehiculo->modelo }} ({{ $presupuesto->encargo->vehiculo->matricula }})
            </div>
        </div>

        <!-- Tabla de Detalle -->
        @if($presupuesto->lineas->isNotEmpty())
        <table>
            <thead>
                <tr>
                    <th style="width: 48%;">Concepto</th>
                    <th style="text-align: right; width: 12%;">Cant.</th>
                    <th style="text-align: right; width: 16%;">Precio Base</th>
                    <th style="text-align: right; width: 10%;">Dto %</th>
                    <th style="text-align: right; width: 14%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($presupuesto->lineas as $linea)
                <tr>
                    <td>
                        <strong>{{ $linea->concepto }}</strong>
                        <div style="font-size: 11px; color: #64748b;">{{ strtoupper(str_replace('_', ' ', $linea->tipo)) }} (IVA {{ number_format($linea->iva_porcentaje, 0) }}%)</div>
                    </td>
                    <td style="text-align: right;">{{ number_format($linea->cantidad, 2) }}</td>
                    <td style="text-align: right;">{{ number_format($linea->precio_unitario, 2) }} €</td>
                    <td style="text-align: right;">{{ number_format($linea->descuento, 0) }}%</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format($linea->total_linea, 2) }} €</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @else
        <table>
            <thead>
                <tr>
                    <th style="width: 60%;">Concepto / Descripción del Trabajo</th>
                    <th style="text-align: right; width: 20%;">Materiales</th>
                    <th style="text-align: right; width: 20%;">Mano de Obra</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <strong style="color: #0f172a;">Encargo nº #{{ $presupuesto->encargo->id }}</strong><br>
                        <span>{{ $presupuesto->encargo->descripcion }}</span>
                        @if($presupuesto->notas)
                        <div style="margin-top: 6px; font-size: 12px; color: #64748b;">
                            <em>Nota: {{ $presupuesto->notas }}</em>
                        </div>
                        @endif
                    </td>
                    <td style="text-align: right; font-weight: bold; color: #0f172a;">
                        {{ number_format($presupuesto->precio_materiales, 2) }} €
                    </td>
                    <td style="text-align: right; font-weight: bold; color: #0f172a;">
                        {{ number_format($presupuesto->precio_horas, 2) }} €
                    </td>
                </tr>
            </tbody>
        </table>
        @endif

        @if($presupuesto->notas && $presupuesto->lineas->isNotEmpty())
        <p style="font-size: 12px; color: #64748b; margin-top: -15px; margin-bottom: 20px;">
            <strong>Notas:</strong> {{ $presupuesto->notas }}
        </p>
        @endif

        <!-- Totales e Impuestos -->
        <table class="totals-table">
            <tr>
                <td style="text-align: right; color: #64748b;">Base Imponible:</td>
                <td style="text-align: right; font-weight: bold;">{{ number_format($baseImponible, 2) }} €</td>
            </tr>
            <tr>
                <td style="text-align: right; color: #64748b;">IVA ({{ number_format($ivaPorcentaje, 0) }}%):</td>
                <td style="text-align: right; font-weight: bold;">{{ number_format($iva, 2) }} €</td>
            </tr>
            <tr class="row-total">
                <td style="text-align: right;">TOTAL PRESUPUESTO:</td>
                <td style="text-align: right;">{{ number_format($presupuesto->total, 2) }} €</td>
            </tr>
        </table>

        <!-- Pie de Pagina -->
        <div class="invoice-footer">
            Presupuesto no vinculante hasta su confirmación por el cliente.<br>
            Documento expedido por <strong>{{ $emp?->nombre ?? 'GestorTaller' }}</strong>.
        </div>
    </div>

</body>
</html>
