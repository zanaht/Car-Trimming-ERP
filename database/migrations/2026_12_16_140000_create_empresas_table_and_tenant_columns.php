<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TENANT_TABLES = [
        'clientes',
        'vehiculos',
        'encargos',
        'materiales',
        'usos_materiales',
        'citas',
        'fotos',
        'presupuestos',
        'facturas',
    ];

    public function up(): void
    {
        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->string('nif', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('telefono', 30)->nullable();
            $table->string('direccion')->nullable();
            $table->string('ciudad', 100)->nullable();
            $table->string('codigo_postal', 20)->nullable();
            $table->string('logo_path')->nullable();
            $table->string('moneda', 3)->default('EUR');
            $table->decimal('iva_defecto', 5, 2)->default(21.00);
            $table->string('serie_factura', 10)->default('F');
            $table->unsignedInteger('siguiente_numero_factura')->default(1);
            $table->string('plan', 30)->default('free');
            $table->string('stripe_id')->nullable()->index();
            $table->string('estado_suscripcion', 30)->default('trial');
            $table->timestamp('trial_ends_at')->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('empresa_id')
                ->nullable()
                ->after('id')
                ->constrained('empresas')
                ->nullOnDelete();
        });

        foreach (self::TENANT_TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('empresa_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('empresas')
                    ->cascadeOnDelete();
            });
        }

        // Si ya existían datos de la versión DAW, los asignamos a un taller inicial para no dejar huérfanos
        $hasExistingData = DB::table('users')->exists()
            || DB::table('clientes')->exists()
            || DB::table('materiales')->exists();

        if ($hasExistingData) {
            $now = now();
            $empresaId = DB::table('empresas')->insertGetId([
                'nombre' => 'Taller Principal',
                'slug' => 'taller-principal',
                'moneda' => 'EUR',
                'iva_defecto' => 21.00,
                'serie_factura' => 'F',
                'siguiente_numero_factura' => 1,
                'plan' => 'pro',
                'estado_suscripcion' => 'active',
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('users')->whereNull('empresa_id')->update(['empresa_id' => $empresaId]);

            foreach (self::TENANT_TABLES as $tableName) {
                DB::table($tableName)->whereNull('empresa_id')->update(['empresa_id' => $empresaId]);
            }
        }
    }

    public function down(): void
    {
        foreach (array_reverse(self::TENANT_TABLES) as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('empresa_id');
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('empresa_id');
        });

        Schema::dropIfExists('empresas');
    }
};
