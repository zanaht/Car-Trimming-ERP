@extends('layouts/blankLayout')

@section('title', 'Zana CRM - Sistema de Gestión Empresarial & Facturación Multi-Empresa')

@section('content')
<link rel="stylesheet" href="{{ asset('assets/css/custom/landing.css') }}?v={{ time() }}">

<!-- Top Sticky Navbar Light -->
<header class="top-header-light sticky-top">
    <div class="container d-flex justify-content-between align-items-center py-3">
        <a class="navbar-brand d-flex align-items-center" href="#">
            @include('_partials.macros', ['height' => '42'])
        </a>
        <div class="d-none d-lg-flex gap-1 align-items-center">
            <a href="#funcionalidades" class="nav-link-light">Funcionalidades</a>
            <a href="#sectores" class="nav-link-light">Sectores</a>
            <a href="#comparativa" class="nav-link-light">Comparativa</a>
            <a href="#planes" class="nav-link-light">Planes</a>
            <a href="#faq" class="nav-link-light">FAQ</a>
        </div>
        <div class="d-flex gap-3 align-items-center">
            <a href="{{ route('login') }}" class="btn btn-zana-brand text-nowrap">
                <i class="ri-user-shared-line me-1"></i> Acceder a Zana CRM
            </a>
        </div>
    </div>
</header>

<!-- Hero Section Light -->
<section class="hero-section-light">
    <div class="container">
        <div class="row align-items-center g-5">
            <!-- Left Hero Content -->
            <div class="col-lg-6 text-start">
                <div class="badge-pill-light mb-4">
                    <span class="pulse-dot-green"></span> PLATAFORMA CORPORATIVA MULTI-EMPRESA
                </div>
                <h1 class="display-4 fw-bolder text-gradient-dark mb-4" style="line-height: 1.15;">
                    El CRM y ERP Inteligente para <span class="text-gradient-brand">Cualquier Negocio</span>
                </h1>
                <p class="lead text-slate-600 fs-5 mb-4" style="line-height: 1.6;">
                    Centraliza la gestión de tus <strong>clientes</strong>, <strong>encargos</strong>, <strong>presupuestos</strong> y <strong>facturación oficial en PDF</strong> en una plataforma rápida, segura y basada en la nube.
                </p>

                <div class="d-flex flex-wrap gap-3 mb-5">
                    <a href="{{ route('login') }}" class="btn btn-zana-brand btn-lg px-5">
                        <i class="ri-rocket-2-fill me-2"></i> Iniciar Sesión en el Panel
                    </a>
                    <a href="#funcionalidades" class="btn btn-zana-dark btn-lg px-4">
                        <i class="ri-search-eye-line me-2"></i> Explorar Módulos
                    </a>
                </div>

                <!-- Trust Points -->
                <div class="row g-3 pt-4 border-top border-slate-200">
                    <div class="col-6 col-sm-4">
                        <div class="d-flex align-items-center">
                            <i class="ri-shield-check-fill text-success fs-4 me-2"></i>
                            <span class="small font-semibold text-slate-700">Seguridad SSL 256-bit</span>
                        </div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="d-flex align-items-center">
                            <i class="ri-cloud-fill text-primary fs-4 me-2"></i>
                            <span class="small font-semibold text-slate-700">Acceso Cloud 24/7</span>
                        </div>
                    </div>
                    <div class="col-6 col-sm-4">
                        <div class="d-flex align-items-center">
                            <i class="ri-file-excel-2-fill text-success fs-4 me-2"></i>
                            <span class="small font-semibold text-slate-700">Exportaciones Excel</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Hero App Preview Window -->
            <div class="col-lg-6">
                <div class="mockup-window-light">
                    <div class="mockup-bar-light">
                        <span class="dot-red"></span>
                        <span class="dot-yellow"></span>
                        <span class="dot-green"></span>
                        <span class="ms-2 small text-slate-500 font-monospace">zanacrm.com/dashboard</span>
                        <span class="ms-auto badge bg-success bg-opacity-10 text-success px-2 py-1 small rounded-pill">
                            <i class="ri-checkbox-circle-fill me-1"></i> Estado Óptimo
                        </span>
                    </div>

                    <div class="p-4 bg-white">
                        <!-- Mockup Header -->
                        <div class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
                            <div>
                                <h6 class="fw-bold mb-0 text-slate-900">Panel de Operaciones General</h6>
                                <small class="text-slate-500">Zana CRM — Tiempo Real</small>
                            </div>
                            <span class="badge bg-primary px-3 py-2 rounded-pill text-white">Resumen Mensual</span>
                        </div>

                        <!-- KPI Grid Inside Mockup -->
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-4">
                                <div class="p-3 bg-slate-50 rounded-3 border">
                                    <span class="d-block small text-slate-500 mb-1">Presupuestos Aprobados</span>
                                    <span class="fs-4 fw-bold text-success">88.4%</span>
                                    <div class="progress mt-2" style="height: 5px;">
                                        <div class="progress-bar bg-success" style="width: 88%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="p-3 bg-slate-50 rounded-3 border">
                                    <span class="d-block small text-slate-500 mb-1">Clientes Activos</span>
                                    <span class="fs-4 fw-bold text-primary">+240</span>
                                    <div class="progress mt-2" style="height: 5px;">
                                        <div class="progress-bar bg-primary" style="width: 75%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12 col-md-4">
                                <div class="p-3 bg-slate-50 rounded-3 border">
                                    <span class="d-block small text-slate-500 mb-1">Facturación Total</span>
                                    <span class="fs-4 fw-bold text-warning">€ 48,290</span>
                                    <div class="progress mt-2" style="height: 5px;">
                                        <div class="progress-bar bg-warning" style="width: 92%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Mini Table Preview inside Mockup -->
                        <div class="p-3 bg-slate-50 rounded-3 border">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="small fw-bold text-slate-800"><i class="ri-history-line text-primary me-1"></i> Últimas Facturas Emitidas</span>
                                <span class="badge bg-label-success text-success small">PDF Listo</span>
                            </div>
                            <div class="d-flex align-items-center justify-content-between py-1 small border-bottom">
                                <span class="text-slate-700">FAC-000412 — Servicio a Empresa Corp</span>
                                <span class="badge bg-success bg-opacity-10 text-success">PAGADO</span>
                            </div>
                            <div class="d-flex align-items-center justify-content-between py-1 small">
                                <span class="text-slate-700">FAC-000413 — Presupuesto Trabajo #89</span>
                                <span class="badge bg-warning bg-opacity-10 text-warning">PENDIENTE</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Stats Counter Light Banner -->
<section class="py-5 bg-white border-y border-slate-200">
    <div class="container">
        <div class="row g-4">
            <div class="col-6 col-md-3">
                <div class="stat-card-light">
                    <div class="stat-val text-primary">99.9%</div>
                    <div class="small font-semibold text-slate-600">Disponibilidad Cloud</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card-light">
                    <div class="stat-val text-success">&lt; 30s</div>
                    <div class="small font-semibold text-slate-600">Generación PDF de Facturas</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card-light">
                    <div class="stat-val text-warning">+85%</div>
                    <div class="small font-semibold text-slate-600">Ahorro de Tiempo de Gestión</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-card-light">
                    <div class="stat-val text-info">100%</div>
                    <div class="small font-semibold text-slate-600">Exportable a Excel / CSV</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Core Features Section (MAX INFO 6 Pillars) -->
<section id="funcionalidades" class="py-5">
    <div class="container py-4">
        <div class="text-center mb-5 max-w-75 mx-auto">
            <span class="badge-pill-light mb-3">MÓDULOS DEL CRM</span>
            <h2 class="display-5 fw-bold text-slate-900 mb-3">Una Suite Completa para Gestionar Tu Empresa</h2>
            <p class="lead text-slate-600 fs-6">
                Todas las herramientas indispensables para tu gestión diaria organizadas de forma lógica e intuitiva.
            </p>
        </div>

        <div class="row g-4">
            <!-- Feature 1: CRM Clientes -->
            <div class="col-md-4">
                <div class="card-feature-light">
                    <div class="feature-icon-light bg-primary bg-opacity-10 text-primary">
                        <i class="ri-user-star-line"></i>
                    </div>
                    <h4 class="fw-bold text-slate-900 mb-3">1. CRM y Gestión de Clientes</h4>
                    <p class="text-slate-600 small mb-4">
                        Fichas detalladas con información de contacto, historial completo de encargos, presupuestos solicitados y facturación asociada.
                    </p>
                    <ul class="list-unstyled small text-slate-700 gap-2 d-flex flex-column mb-0">
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Búsqueda en tiempo real instantánea</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Registro de bienes/activos del cliente</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Exportación a Excel en un clic</li>
                    </ul>
                </div>
            </div>

            <!-- Feature 2: Proyectos y Encargos -->
            <div class="col-md-4">
                <div class="card-feature-light">
                    <div class="feature-icon-light bg-success bg-opacity-10 text-success">
                        <i class="ri-task-line"></i>
                    </div>
                    <h4 class="fw-bold text-slate-900 mb-3">2. Encargos y Proyectos</h4>
                    <p class="text-slate-600 small mb-4">
                        Seguimiento visual del estado del trabajo: desde la recepción del pedido hasta el trabajo en proceso y la entrega final.
                    </p>
                    <ul class="list-unstyled small text-slate-700 gap-2 d-flex flex-column mb-0">
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Estados: Pendiente, En Taller, Finalizado</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Asignación de fechas límite de entrega</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Conversión directa a Factura PDF</li>
                    </ul>
                </div>
            </div>

            <!-- Feature 3: Facturación PDF -->
            <div class="col-md-4">
                <div class="card-feature-light">
                    <div class="feature-icon-light bg-warning bg-opacity-10 text-warning">
                        <i class="ri-file-list-3-line"></i>
                    </div>
                    <h4 class="fw-bold text-slate-900 mb-3">3. Presupuestos y Facturación PDF</h4>
                    <p class="text-slate-600 small mb-4">
                        Emisión automática de documentos oficiales con desglose de conceptos e impuestos, listo para imprimir o enviar.
                    </p>
                    <ul class="list-unstyled small text-slate-700 gap-2 d-flex flex-column mb-0">
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Plantilla oficial homologada</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Control de cobros (Pagado / Pendiente)</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Generador PDF de 1 clic</li>
                    </ul>
                </div>
            </div>

            <!-- Feature 4: Inventario -->
            <div class="col-md-4">
                <div class="card-feature-light">
                    <div class="feature-icon-light bg-info bg-opacity-10 text-info">
                        <i class="ri-box-3-line"></i>
                    </div>
                    <h4 class="fw-bold text-slate-900 mb-3">4. Inventario y Alertas de Stock</h4>
                    <p class="text-slate-600 small mb-4">
                        Control de insumos, materiales y componentes con avisos automáticos en pantalla cuando el stock es bajo.
                    </p>
                    <ul class="list-unstyled small text-slate-700 gap-2 d-flex flex-column mb-0">
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Alertas automáticas de stock mínimo</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Control de costes e insumos</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Evita roturas de stock imprevistas</li>
                    </ul>
                </div>
            </div>

            <!-- Feature 5: Analíticas -->
            <div class="col-md-4">
                <div class="card-feature-light">
                    <div class="feature-icon-light bg-danger bg-opacity-10 text-danger">
                        <i class="ri-bar-chart-box-line"></i>
                    </div>
                    <h4 class="fw-bold text-slate-900 mb-3">5. Dashboard & Analíticas</h4>
                    <p class="text-slate-600 small mb-4">
                        Visualización clara del volumen de facturación, estado de presupuestos activos y métricas clave en tiempo real.
                    </p>
                    <ul class="list-unstyled small text-slate-700 gap-2 d-flex flex-column mb-0">
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Gráfico Donut de presupuestos y encargos</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Medidor de facturación global</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> KPIs actualizados automáticamente</li>
                    </ul>
                </div>
            </div>

            <!-- Feature 6: Roles y Seguridad -->
            <div class="col-md-4">
                <div class="card-feature-light">
                    <div class="feature-icon-light bg-secondary bg-opacity-10 text-secondary">
                        <i class="ri-lock-password-line"></i>
                    </div>
                    <h4 class="fw-bold text-slate-900 mb-3">6. Roles de Usuario y Seguridad</h4>
                    <p class="text-slate-600 small mb-4">
                        Control de acceso con perfiles diferenciados (Administrador, Empleado, Gestor) para proteger tus finanzas.
                    </p>
                    <ul class="list-unstyled small text-slate-700 gap-2 d-flex flex-column mb-0">
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Perfiles de acceso restringido</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Protección de datos de clientes</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Sesiones seguras SSL</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Adaptable Multi-Sector Section -->
<section id="sectores" class="py-5 bg-white border-y border-slate-200">
    <div class="container py-4">
        <div class="text-center mb-5 max-w-75 mx-auto">
            <span class="badge-pill-light mb-3">SOLUCIÓN MULTI-EMPRESA</span>
            <h2 class="display-5 fw-bold text-slate-900 mb-3">Diseñado para Cualquier Tipo de Empresa</h2>
            <p class="text-slate-600 fs-6">Zana CRM es totalmente neutro y flexible para amoldarse a los procesos de tu negocio.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-lg-3">
                <div class="sector-card text-center h-100">
                    <div class="bg-primary bg-opacity-10 text-primary p-3 rounded-circle d-inline-flex mb-3 fs-2">
                        <i class="ri-tools-line"></i>
                    </div>
                    <h5 class="fw-bold text-slate-900 mb-2">Talleres & Reparaciones</h5>
                    <p class="text-slate-600 small mb-0">
                        Registro de bienes (vehículos/máquinas), presupuesto previo, seguimiento de reparación y entrega.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="sector-card text-center h-100">
                    <div class="bg-success bg-opacity-10 text-success p-3 rounded-circle d-inline-flex mb-3 fs-2">
                        <i class="ri-building-line"></i>
                    </div>
                    <h5 class="fw-bold text-slate-900 mb-2">Servicios & Reformas</h5>
                    <p class="text-slate-600 small mb-0">
                        Control de proyectos por obra, presupuestos detallados por partidas y facturación oficial.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="sector-card text-center h-100">
                    <div class="bg-warning bg-opacity-10 text-warning p-3 rounded-circle d-inline-flex mb-3 fs-2">
                        <i class="ri-briefcase-line"></i>
                    </div>
                    <h5 class="fw-bold text-slate-900 mb-2">Consultoras & Agencias</h5>
                    <p class="text-slate-600 small mb-0">
                        Ficha 360° de cliente, facturación recurrente o por hito de proyecto y control de cobros.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-lg-3">
                <div class="sector-card text-center h-100">
                    <div class="bg-info bg-opacity-10 text-info p-3 rounded-circle d-inline-flex mb-3 fs-2">
                        <i class="ri-shopping-bag-3-line"></i>
                    </div>
                    <h5 class="fw-bold text-slate-900 mb-2">Comercio & PYMES</h5>
                    <p class="text-slate-600 small mb-0">
                        Gestión de stock, control de proveedores, albaranes, facturas y exportaciones periódicas.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Tabla Comparativa -->
<section id="comparativa" class="py-5">
    <div class="container py-4">
        <div class="text-center mb-5 max-w-75 mx-auto">
            <span class="badge-pill-light mb-3">POR QUÉ DAR EL PASO</span>
            <h2 class="display-5 fw-bold text-slate-900 mb-3">Zana CRM vs Métodos Tradicionales</h2>
            <p class="text-slate-600 fs-6">Descubre la diferencia entre gestionar tu empresa con hojas de cálculo o con un CRM especializado.</p>
        </div>

        <div class="table-responsive">
            <table class="table table-comparison text-slate-700">
                <thead>
                    <tr>
                        <th>Característica / Funcionalidad</th>
                        <th class="text-center text-slate-500 w-25">Hojas de Cálculo / Papel</th>
                        <th class="text-center text-primary w-25 bg-primary bg-opacity-10">Zana CRM</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-bold">Generación Automática de Facturas PDF</td>
                        <td class="text-center text-danger"><i class="ri-close-circle-fill me-1"></i> Manual y lento</td>
                        <td class="text-center text-success fw-bold bg-primary bg-opacity-10"><i class="ri-checkbox-circle-fill me-1"></i> Instantánea (1 Clic)</td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Historial 360° por Cliente</td>
                        <td class="text-center text-danger"><i class="ri-close-circle-fill me-1"></i> Desperdigado en carpetas</td>
                        <td class="text-center text-success fw-bold bg-primary bg-opacity-10"><i class="ri-checkbox-circle-fill me-1"></i> Centralizado y accesible</td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Alertas Automáticas de Stock Mínimo</td>
                        <td class="text-center text-danger"><i class="ri-close-circle-fill me-1"></i> No disponible</td>
                        <td class="text-center text-success fw-bold bg-primary bg-opacity-10"><i class="ri-checkbox-circle-fill me-1"></i> Alertas automáticas en pantalla</td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Exportación a Excel / CSV</td>
                        <td class="text-center text-warning"><i class="ri-alert-fill me-1"></i> Complejo de mantener</td>
                        <td class="text-center text-success fw-bold bg-primary bg-opacity-10"><i class="ri-checkbox-circle-fill me-1"></i> Exportaciones directas</td>
                    </tr>
                    <tr>
                        <td class="fw-bold">Seguridad y Permisos por Usuario</td>
                        <td class="text-center text-danger"><i class="ri-close-circle-fill me-1"></i> Sin control de acceso</td>
                        <td class="text-center text-success fw-bold bg-primary bg-opacity-10"><i class="ri-checkbox-circle-fill me-1"></i> Control estricto por Roles</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- Planes & Precios Transparentes -->
<section id="planes" class="py-5 bg-white border-t border-slate-200">
    <div class="container py-4">
        <div class="text-center mb-5 max-w-75 mx-auto">
            <span class="badge-pill-light mb-3">PLANES Y PRECIOS</span>
            <h2 class="display-5 fw-bold text-slate-900 mb-3">Sin sorpresas ni contratos de permanencia</h2>
            <p class="text-slate-600 fs-6">Elige el plan ideal para el tamaño de tu negocio.</p>
        </div>

        <div class="row g-4 align-items-center">
            <!-- Plan Starter -->
            <div class="col-lg-4">
                <div class="pricing-card-light">
                    <h4 class="fw-bold text-slate-900 mb-2">Starter</h4>
                    <p class="text-slate-500 small mb-4">Para autónomos y negocios emergentes.</p>
                    <div class="d-flex align-items-baseline mb-4">
                        <span class="display-5 fw-bold text-slate-900">€29</span>
                        <span class="text-slate-500 ms-2">/ mes</span>
                    </div>
                    <ul class="list-unstyled text-slate-700 small gap-3 d-flex flex-column mb-4">
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Hasta 200 Clientes</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Encargos y Facturas ilimitadas</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Generador PDF de 1 clic</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Exportación a Excel</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> 1 Usuario Administrador</li>
                    </ul>
                    <a href="{{ route('login') }}" class="btn btn-zana-dark w-100">Comenzar Ahora</a>
                </div>
            </div>

            <!-- Plan Empresa Pro -->
            <div class="col-lg-4">
                <div class="pricing-card-light featured">
                    <span class="pricing-badge-light">MÁS POPULAR</span>
                    <h4 class="fw-bold text-slate-900 mb-2">Empresa Pro</h4>
                    <p class="text-slate-500 small mb-4">Para empresas en consolidación.</p>
                    <div class="d-flex align-items-baseline mb-4">
                        <span class="display-4 fw-bold text-primary">€59</span>
                        <span class="text-slate-500 ms-2">/ mes</span>
                    </div>
                    <ul class="list-unstyled text-slate-700 small gap-3 d-flex flex-column mb-4">
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Clientes e Historias Ilimitados</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Control de Stock e Inventario</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Multi-usuario con Sistema de Roles</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Dashboard de Analíticas Avanzadas</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Soporte Prioritario</li>
                    </ul>
                    <a href="{{ route('login') }}" class="btn btn-zana-brand w-100">Probar Empresa Pro</a>
                </div>
            </div>

            <!-- Plan Corporativo -->
            <div class="col-lg-4">
                <div class="pricing-card-light">
                    <h4 class="fw-bold text-slate-900 mb-2">Corporativo</h4>
                    <p class="text-slate-500 small mb-4">Para grandes volúmenes y equipos amplios.</p>
                    <div class="d-flex align-items-baseline mb-4">
                        <span class="display-5 fw-bold text-slate-900">€119</span>
                        <span class="text-slate-500 ms-2">/ mes</span>
                    </div>
                    <ul class="list-unstyled text-slate-700 small gap-3 d-flex flex-column mb-4">
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Todo lo del plan Pro</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Integraciones personalizadas</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Gestor de Cuenta Dedicado</li>
                        <li><i class="ri-checkbox-circle-fill text-success me-2"></i> Copias de seguridad automáticas</li>
                    </ul>
                    <a href="{{ route('login') }}" class="btn btn-zana-dark w-100">Contactar Ventas</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonios -->
<section class="py-5">
    <div class="container py-4">
        <div class="text-center mb-5 max-w-75 mx-auto">
            <span class="badge-pill-light mb-3">CASOS DE ÉXITO</span>
            <h2 class="display-5 fw-bold text-slate-900 mb-3">Lo que dicen nuestras empresas</h2>
            <p class="text-slate-600 fs-6">Experiencias reales utilizando Zana CRM a diario.</p>
        </div>

        <div class="row g-4">
            <div class="col-md-4">
                <div class="card-feature-light">
                    <div class="text-warning mb-3 fs-5">
                        <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i>
                    </div>
                    <p class="text-slate-700 small mb-4">
                        "Zana CRM eliminó el desorden que teníamos con las facturas en Excel. Ahora en 1 clic emitimos la factura oficial en PDF para nuestros clientes."
                    </p>
                    <div class="d-flex align-items-center">
                        <div class="bg-primary text-white rounded-circle p-2 me-3 fw-bold">MR</div>
                        <div>
                            <h6 class="fw-bold text-slate-900 mb-0">Marcos Rodríguez</h6>
                            <small class="text-slate-500">Director de Operaciones — Servigrup</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-feature-light">
                    <div class="text-warning mb-3 fs-5">
                        <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i>
                    </div>
                    <p class="text-slate-700 small mb-4">
                        "La función de búsqueda rápida de clientes y la exportación de presupuestos a Excel nos ahorra cerca de 10 horas de administración a la semana."
                    </p>
                    <div class="d-flex align-items-center">
                        <div class="bg-success text-white rounded-circle p-2 me-3 fw-bold">EL</div>
                        <div>
                            <h6 class="fw-bold text-slate-900 mb-0">Elena López</h6>
                            <small class="text-slate-500">Gestora — Nexo Consultoría</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="card-feature-light">
                    <div class="text-warning mb-3 fs-5">
                        <i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i><i class="ri-star-fill"></i>
                    </div>
                    <p class="text-slate-700 small mb-4">
                        "Las alertas de inventario nos avisan antes de quedarnos sin piezas clave en el taller. La interfaz es intuitiva y súper limpia."
                    </p>
                    <div class="d-flex align-items-center">
                        <div class="bg-warning text-white rounded-circle p-2 me-3 fw-bold">CG</div>
                        <div>
                            <h6 class="fw-bold text-slate-900 mb-0">Carlos Gómez</h6>
                            <small class="text-slate-500">Jefe de Taller — Garatge Girona</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Accordion Light -->
<section id="faq" class="py-5 bg-white border-t border-slate-200">
    <div class="container py-4 max-w-75 mx-auto">
        <div class="text-center mb-5">
            <span class="badge-pill-light mb-3">PREGUNTAS FRECUENTES</span>
            <h2 class="display-5 fw-bold text-slate-900 mb-3">Resolvemos todas tus dudas</h2>
            <p class="text-slate-600 fs-6">Información detallada sobre el funcionamiento de Zana CRM.</p>
        </div>

        <div class="accordion faq-light" id="faqAccordionLight">
            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faqL1">
                        ¿Puedo adaptar Zana CRM a las necesidades de mi empresa?
                    </button>
                </h2>
                <div id="faqL1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordionLight">
                    <div class="accordion-body">
                        Sí. Zana CRM cuenta con módulos neutros de Gestión de Clientes, Proyectos/Encargos, Facturación, Inventario y Analítica que se adaptan al flujo de cualquier empresa de servicios, reformas, consultoría o taller.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqL2">
                        ¿Cómo se emiten y descargan las facturas en PDF?
                    </button>
                </h2>
                <div id="faqL2" class="accordion-collapse collapse" data-bs-parent="#faqAccordionLight">
                    <div class="accordion-body">
                        Dentro de la sección de Facturas o Encargos, dispones de un botón "Imprimir / PDF" que genera automáticamente el documento oficial con el membrete de tu empresa, datos del cliente e IVA desglosado.
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqL3">
                        ¿Puedo exportar la información a Excel?
                    </button>
                </h2>
                <div id="faqL3" class="accordion-collapse collapse" data-bs-parent="#faqAccordionLight">
                    <div class="accordion-body">
                        Sí, todas las tablas principales (Clientes, Vehículos/Activos, Presupuestos y Facturas) incluyen un botón de exportación instantánea a Excel (.xls / .csv).
                    </div>
                </div>
            </div>

            <div class="accordion-item">
                <h2 class="accordion-header">
                    <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faqL4">
                        ¿Los datos están protegidos en la nube?
                    </button>
                </h2>
                <div id="faqL4" class="accordion-collapse collapse" data-bs-parent="#faqAccordionLight">
                    <div class="accordion-body">
                        Zana CRM emplea protocolos de seguridad SSL cifrados de 256 bits, contraseñas hasheadas y permisos por roles de usuario para garantizar la confidencialidad absoluta de tus datos.
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Banner Light -->
<section class="py-5">
    <div class="container py-3">
        <div class="cta-box-light text-center">
            <h2 class="display-5 fw-bold text-white mb-3">Optimiza la Gestión de tu Empresa Hoy</h2>
            <p class="lead text-white opacity-90 mb-4 max-w-50 mx-auto fs-5">
                Accede a tu panel corporativo en Zana CRM y lleva el control profesional de tus clientes y facturación.
            </p>
            <a href="{{ route('login') }}" class="btn btn-light btn-lg px-5 py-3 fs-5 text-primary fw-bold rounded-pill">
                <i class="ri-shield-keyhole-line me-2"></i> Acceder a Zana CRM
            </a>
        </div>
    </div>
</section>

<!-- Footer Light -->
<footer class="py-5 bg-white border-t border-slate-200">
    <div class="container">
        <div class="row g-4 mb-4">
            <div class="col-lg-4">
                <div class="mb-3">
                    @include('_partials.macros', ['height' => '40'])
                </div>
                <p class="text-slate-500 small pe-lg-4">
                    Plataforma integral de gestión de clientes, proyectos, facturación en PDF e inventario multi-empresa.
                </p>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="fw-bold text-slate-900 mb-3">Navegación</h6>
                <ul class="list-unstyled small text-slate-600 gap-2 d-flex flex-column">
                    <li><a href="#funcionalidades" class="text-slate-600 text-decoration-none">Funcionalidades</a></li>
                    <li><a href="#sectores" class="text-slate-600 text-decoration-none">Sectores</a></li>
                    <li><a href="#comparativa" class="text-slate-600 text-decoration-none">Comparativa</a></li>
                </ul>
            </div>
            <div class="col-6 col-lg-2">
                <h6 class="fw-bold text-slate-900 mb-3">Recursos</h6>
                <ul class="list-unstyled small text-slate-600 gap-2 d-flex flex-column">
                    <li><a href="{{ route('login') }}" class="text-slate-600 text-decoration-none">Panel de Control</a></li>
                    <li><a href="#planes" class="text-slate-600 text-decoration-none">Planes</a></li>
                    <li><a href="#faq" class="text-slate-600 text-decoration-none">FAQ</a></li>
                </ul>
            </div>
            <div class="col-lg-4">
                <h6 class="fw-bold text-slate-900 mb-3">Acceso Corporativo</h6>
                <p class="text-slate-500 small mb-3">Sistema protegido con cifrado SSL de nivel empresarial.</p>
                <a href="{{ route('login') }}" class="btn btn-zana-dark btn-sm px-4">Acceder al Sistema</a>
            </div>
        </div>
        <div class="pt-4 border-top border-slate-200 d-flex flex-column flex-md-row justify-content-between align-items-center small text-slate-500">
            <p class="mb-0">© {{ date('Y') }} Zana CRM. Todos los derechos reservados.</p>
            <div class="d-flex gap-3 mt-2 mt-md-0">
                <a href="#" class="text-slate-500 text-decoration-none">Aviso Legal</a>
                <a href="#" class="text-slate-500 text-decoration-none">Privacidad</a>
            </div>
        </div>
    </div>
</footer>

@endsection