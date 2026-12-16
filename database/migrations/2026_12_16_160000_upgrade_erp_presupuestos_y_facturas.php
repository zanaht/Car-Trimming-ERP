<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('presupuestos', function (Blueprint $table) {
            $table->string('numero', 40)->nullable()->after('empresa_id');
            $table->decimal('iva_porcentaje', 5, 2)->default(21.00)->after('precio_horas');
            $table->decimal('subtotal', 10, 2)->default(0)->after('iva_porcentaje');
            $table->decimal('iva_total', 10, 2)->default(0)->after('subtotal');
            $table->date('valido_hasta')->nullable()->after('aceptado');
        });

        Schema::create('lineas_presupuesto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('presupuesto_id')->constrained('presupuestos')->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materiales')->nullOnDelete();
            $table->string('tipo', 20)->default('servicio');
            $table->string('concepto');
            $table->decimal('cantidad', 10, 2)->default(1);
            $table->decimal('precio_unitario', 10, 2)->default(0);
            $table->decimal('descuento', 5, 2)->default(0);
            $table->decimal('iva_porcentaje', 5, 2)->default(21.00);
            $table->decimal('total_linea', 10, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('facturas', function (Blueprint $table) {
            $table->string('serie', 10)->nullable()->after('empresa_id');
            $table->unsignedInteger('numero')->nullable()->after('serie');
            $table->string('codigo', 40)->nullable()->after('numero');
            $table->string('tipo', 20)->default('ordinaria')->after('codigo');
            $table->date('fecha_emision')->nullable()->after('tipo');
            $table->date('fecha_vencimiento')->nullable()->after('fecha_emision');
            $table->decimal('iva_porcentaje', 5, 2)->default(21.00)->after('fecha_vencimiento');
            $table->decimal('subtotal', 10, 2)->default(0)->after('iva_porcentaje');
            $table->decimal('iva_total', 10, 2)->default(0)->after('subtotal');
            $table->decimal('total_pagado', 10, 2)->default(0)->after('importe_total');
            $table->string('estado', 20)->default('pendiente')->after('pagado');
            $table->text('notas')->nullable()->after('fecha_pago');
        });

        Schema::create('lineas_factura', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('factura_id')->constrained('facturas')->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained('materiales')->nullOnDelete();
            $table->string('tipo', 20)->default('servicio');
            $table->string('concepto');
            $table->decimal('cantidad', 10, 2)->default(1);
            $table->decimal('precio_unitario', 10, 2)->default(0);
            $table->decimal('descuento', 5, 2)->default(0);
            $table->decimal('iva_porcentaje', 5, 2)->default(21.00);
            $table->decimal('total_linea', 10, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('pagos_factura', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('factura_id')->constrained('facturas')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('importe', 10, 2);
            $table->string('metodo', 30)->default('efectivo');
            $table->boolean('es_anticipo')->default(false);
            $table->date('fecha_pago');
            $table->string('referencia', 100)->nullable();
            $table->string('notas', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos_factura');
        Schema::dropIfExists('lineas_factura');

        Schema::table('facturas', function (Blueprint $table) {
            $table->dropColumn([
                'serie',
                'numero',
                'codigo',
                'tipo',
                'fecha_emision',
                'fecha_vencimiento',
                'iva_porcentaje',
                'subtotal',
                'iva_total',
                'total_pagado',
                'estado',
                'notas',
            ]);
        });

        Schema::dropIfExists('lineas_presupuesto');

        Schema::table('presupuestos', function (Blueprint $table) {
            $table->dropColumn([
                'numero',
                'iva_porcentaje',
                'subtotal',
                'iva_total',
                'valido_hasta',
            ]);
        });
    }
};
