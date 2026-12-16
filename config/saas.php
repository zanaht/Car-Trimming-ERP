<?php

return [
    'trial_days' => (int) env('SAAS_TRIAL_DAYS', 14),

    // Si es true, los talleres nuevos se crean desactivados hasta que el SuperAdmin los apruebe
    'require_approval_on_register' => (bool) env('SAAS_REQUIRE_APPROVAL', false),

    'plans' => [
        'free' => [
            'nombre' => 'Prueba Gratuita',
            'precio_mensual' => 0,
            'max_usuarios' => 2,
            'descripcion' => 'Hasta 2 usuarios para probar el CRM/ERP durante 14 días.',
        ],
        'basico' => [
            'nombre' => 'Plan Básico',
            'precio_mensual' => 29,
            'max_usuarios' => 3,
            'descripcion' => 'Ideal para taller pequeño (hasta 3 trabajadores).',
        ],
        'pro' => [
            'nombre' => 'Plan Taller Pro',
            'precio_mensual' => 49,
            'max_usuarios' => 10,
            'descripcion' => 'Para talleres en crecimiento (hasta 10 trabajadores).',
        ],
        'ilimitado' => [
            'nombre' => 'Plan Multi-Sede / Ilimitado',
            'precio_mensual' => 89,
            'max_usuarios' => null,
            'descripcion' => 'Trabajadores ilimitados y soporte prioritario.',
        ],
    ],
];
