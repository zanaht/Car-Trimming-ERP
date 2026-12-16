<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clientes', function (Blueprint $table) {
            $table->string('apellido')->nullable()->change();
            $table->string('tipo_cliente', 30)->default('particular')->after('empresa_id');
            $table->string('razon_social')->nullable()->after('apellido');
            $table->string('nif_cif', 30)->nullable()->after('razon_social');
            $table->string('direccion_fiscal')->nullable()->after('correo');
            $table->string('ciudad', 100)->nullable()->after('direccion_fiscal');
            $table->string('codigo_postal', 20)->nullable()->after('ciudad');
            $table->string('origen', 40)->nullable()->after('codigo_postal');
            $table->text('notas_crm')->nullable()->after('origen');
        });

        Schema::create('solicitudes_presupuesto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
            $table->foreignId('asignado_a')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('encargo_id')->nullable()->constrained('encargos')->nullOnDelete();
            $table->string('nombre_contacto');
            $table->string('telefono', 30)->nullable();
            $table->string('correo')->nullable();
            $table->string('canal_origen', 40)->default('whatsapp');
            $table->string('vehiculo_texto')->nullable();
            $table->string('servicio_solicitado', 50)->default('otro');
            $table->text('descripcion');
            $table->decimal('importe_estimado', 10, 2)->nullable();
            $table->string('etapa', 30)->default('nuevo');
            $table->string('motivo_perdida')->nullable();
            $table->date('fecha_proximo_seguimiento')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('interacciones_crm', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignId('cliente_id')->nullable()->constrained('clientes')->cascadeOnDelete();
            $table->foreignId('solicitud_id')->nullable()->constrained('solicitudes_presupuesto')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tipo', 30)->default('nota');
            $table->text('resumen');
            $table->date('fecha_recordatorio')->nullable();
            $table->boolean('completada')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interacciones_crm');
        Schema::dropIfExists('solicitudes_presupuesto');

        Schema::table('clientes', function (Blueprint $table) {
            $table->dropColumn([
                'tipo_cliente',
                'razon_social',
                'nif_cif',
                'direccion_fiscal',
                'ciudad',
                'codigo_postal',
                'origen',
                'notas_crm',
            ]);
        });
    }
};
