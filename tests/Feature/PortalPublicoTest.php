<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Foto;
use App\Models\SolicitudPresupuesto;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalPublicoTest extends TestCase
{
    use RefreshDatabase;

    public function test_portal_publico_muestra_solo_galeria_del_taller_y_crea_lead_aislado(): void
    {
        $empresaA = Empresa::factory()->create([
            'nombre' => 'Tapicería Alfa',
            'slug' => 'tapiceria-alfa',
            'estado_suscripcion' => 'active',
            'activo' => true,
        ]);

        $empresaB = Empresa::factory()->create([
            'nombre' => 'Tapicería Beta',
            'slug' => 'tapiceria-beta',
            'estado_suscripcion' => 'active',
            'activo' => true,
        ]);

        TenantContext::runAs($empresaA, function () {
            Foto::create([
                'ruta' => 'galeria/volante-alfa.jpg',
                'tipo' => 'normal',
                'es_publica' => true,
                'titulo_galeria' => 'Volante Deportivo Alfa',
                'descripcion' => 'Costura roja en cuero',
                'categoria_texto' => 'Volantes',
                'categoria_badge' => 'primary',
            ]);
        });

        TenantContext::runAs($empresaB, function () {
            Foto::create([
                'ruta' => 'galeria/techo-beta.jpg',
                'tipo' => 'normal',
                'es_publica' => true,
                'titulo_galeria' => 'Techo Secreto Beta',
                'descripcion' => 'Solo de Beta',
                'categoria_texto' => 'Techos',
                'categoria_badge' => 'info',
            ]);
        });

        $this->get(route('portal.show', 'tapiceria-alfa'))
            ->assertOk()
            ->assertSee('Tapicería Alfa')
            ->assertSee('Volante Deportivo Alfa')
            ->assertDontSee('Techo Secreto Beta');

        // Solicitud pública entra directo al CRM de Tapicería Alfa
        $this->post(route('portal.solicitar', 'tapiceria-alfa'), [
            'nombre_contacto' => 'Lucía Navarro',
            'telefono' => '655444333',
            'correo' => 'lucia@cliente.test',
            'vehiculo_texto' => 'Audi TT',
            'servicio_solicitado' => 'volante',
            'descripcion' => 'Quiero retapizar el volante en alcántara negra',
        ])->assertRedirect();

        $solicitud = SolicitudPresupuesto::withoutGlobalScope('empresa')->firstOrFail();
        $this->assertSame($empresaA->id, (int) $solicitud->empresa_id);
        $this->assertSame('web', $solicitud->canal_origen);
        $this->assertSame('nuevo', $solicitud->etapa);
        $this->assertSame('Lucía Navarro', $solicitud->nombre_contacto);
    }

    public function test_honeypot_frena_bots_y_rate_limit_bloquea_spam(): void
    {
        $empresa = Empresa::factory()->create([
            'slug' => 'tapiceria-anti-spam',
            'estado_suscripcion' => 'active',
            'activo' => true,
        ]);

        // Honeypot relleno -> no crea solicitud
        $this->post(route('portal.solicitar', $empresa->slug), [
            'website' => 'https://bot-spam.example',
            'nombre_contacto' => 'Bot Spam',
            'telefono' => '600000000',
            'vehiculo_texto' => 'Bot Car',
            'servicio_solicitado' => 'techo',
            'descripcion' => 'Spam',
        ])->assertRedirect();

        $this->assertSame(0, SolicitudPresupuesto::withoutGlobalScope('empresa')->count());

        // 5 envíos legítimos permitidos, el 6º bloqueado por rate limit
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('portal.solicitar', $empresa->slug), [
                'nombre_contacto' => "Cliente {$i}",
                'telefono' => '60000000' . $i,
                'vehiculo_texto' => 'Golf',
                'servicio_solicitado' => 'techo',
                'descripcion' => 'Presupuesto techo',
            ])->assertSessionHasNoErrors();
        }

        $this->post(route('portal.solicitar', $empresa->slug), [
            'nombre_contacto' => 'Cliente 6',
            'telefono' => '600000006',
            'vehiculo_texto' => 'Golf',
            'servicio_solicitado' => 'techo',
            'descripcion' => 'Presupuesto techo',
        ])->assertSessionHasErrors('descripcion');

        $this->assertSame(5, SolicitudPresupuesto::withoutGlobalScope('empresa')->count());
    }

    public function test_portal_de_taller_suspendido_o_expirado_devuelve_404(): void
    {
        $suspendido = Empresa::factory()->create([
            'slug' => 'taller-suspendido',
            'estado_suscripcion' => 'suspended',
            'activo' => false,
        ]);

        $this->get(route('portal.show', $suspendido->slug))->assertNotFound();
        $this->post(route('portal.solicitar', $suspendido->slug), [
            'nombre_contacto' => 'Test',
            'telefono' => '600111222',
            'vehiculo_texto' => 'Seat',
            'servicio_solicitado' => 'otro',
            'descripcion' => 'Prueba',
        ])->assertNotFound();
    }
}
