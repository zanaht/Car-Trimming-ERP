<?php

namespace Database\Factories;

use App\Models\Empresa;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Empresa>
 */
class EmpresaFactory extends Factory
{
    protected $model = Empresa::class;

    public function definition(): array
    {
        $nombre = 'Tapicería ' . fake()->company();

        return [
            'nombre' => $nombre,
            'slug' => Str::slug($nombre) . '-' . fake()->unique()->numberBetween(100, 9999),
            'nif' => 'B' . fake()->numerify('########'),
            'email' => fake()->companyEmail(),
            'telefono' => fake()->numerify('6########'),
            'direccion' => fake()->streetAddress(),
            'ciudad' => fake()->city(),
            'codigo_postal' => fake()->postcode(),
            'moneda' => 'EUR',
            'iva_defecto' => 21.00,
            'serie_factura' => 'F',
            'siguiente_numero_factura' => 1,
            'plan' => 'pro',
            'estado_suscripcion' => 'active',
            'activo' => true,
        ];
    }
}
