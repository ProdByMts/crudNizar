<?php
// ============================================================================
//  PÁGINA PÚBLICA: catálogo de Distribuidora NIZAR.
//  Lee de la base de datos (solo lectura) lo mismo que está en el catálogo PDF:
//  categorías, productos, promociones y servicios de impresión.
// ============================================================================
require_once __DIR__ . '/modelo.php';

try {
    $catalogo   = new Catalogo_model();
    $categorias = $catalogo->categorias();
    $productos  = $catalogo->productos();
    $promos     = $catalogo->promociones();
    $servicios  = $catalogo->servicios();
} catch (PDOException $ex) {
    http_response_code(500);
    require __DIR__ . '/includes/error_bd.php';
    exit;
}

// Nombre de cada categoría por id (para el buscador) y promoción asociada a cada producto
$nombreCategoria = [];
foreach ($categorias as $c) { $nombreCategoria[$c['id_categoria']] = $c['nombre']; }
$promoPorProducto = [];
foreach ($promos as $pr) {
    if ($pr['id_producto']) { $promoPorProducto[$pr['id_producto']] = $pr; }
}
$destacadas = array_values(array_filter($promos, function ($p) { return (int) $p['destacada'] === 1; }));

// Servicios agrupados por tipo (y el título que se muestra para cada grupo)
$titulosServicio = ['Impresión' => 'Impresiones', 'Fotocopia' => 'Fotocopias', 'Escáner' => 'Escáner', 'Plastificado' => 'Plastificado'];
$serviciosPorTipo = [];
foreach ($servicios as $s) { $serviciosPorTipo[$s['tipo']][] = $s; }

// Texto de disponibilidad (solo si el administrador lo activó en config.php)
function disponibilidad($stock) {
    if (!MOSTRAR_DISPONIBILIDAD) { return null; }
    if ($stock <= 0) { return ['agotado', 'Agotado']; }
    if ($stock <= 5) { return ['pocas', 'Últimas unidades']; }
    return ['hay', 'Disponible'];
}
?><!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Distribuidora NIZAR · Aseo, limpieza, higiene y bazar en La Serena</title>
    <meta name="description" content="Catálogo de productos de aseo, limpieza, higiene y bazar. Para hogar, empresas, instituciones y comercio. Despacho en La Serena, todo medio de pago, boleta o factura.">
    <link rel="icon" type="image/webp" href="assets/img/logo-leon.webp">
    <link rel="stylesheet" href="assets/css/base.css">
    <link rel="stylesheet" href="assets/css/sitio.css">
</head>
<body>
<a class="saltar" href="#catalogo">Saltar al catálogo</a>

<header class="cabecera">
    <div class="contenedor cabecera-fila">
        <a class="marca" href="#inicio" aria-label="NIZAR Distribuidora, ir al inicio">
            <img src="assets/img/logo-nizar.webp" alt="NIZAR Distribuidora" width="46" height="52">
        </a>
        <nav class="menu" aria-label="Secciones">
            <a href="#catalogo">Catálogo</a>
            <?php if ($destacadas) : ?><a href="#promociones">Promociones</a><?php endif; ?>
            <?php if ($serviciosPorTipo) : ?><a href="#servicios">Servicios</a><?php endif; ?>
            <a href="#contacto">Contacto</a>
        </nav>
        <a class="boton boton-oro boton-wa" href="<?= e(whatsapp_url('Hola, quisiera hacer una consulta.')) ?>" target="_blank" rel="noopener">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.5 8.5 0 0 1-12.6 7.4L3 20.5l1.7-5.2A8.5 8.5 0 1 1 21 11.5Z"/><path d="M9 8.5c.3 2.6 2.900 5.200 6 6l1.200-1.300-2.300-1.100-.9.800c-.9-.4-1.700-1.200-2.100-2.100l.8-.9-1.100-2.300L9 8.500Z"/></svg>
            <span>WhatsApp</span>
        </a>
    </div>
</header>

<main id="inicio">

    <!-- ===================== PORTADA ===================== -->
    <section class="portada">
        <div class="contenedor portada-fila">
            <div class="portada-texto">
                <p class="sobretitulo">Distribuidora · La Serena</p>
                <h1>Catálogo de <span>productos</span></h1>
                <p class="portada-sub">Aseo · Limpieza · Higiene · Bazar</p>
                <ul class="publicos" aria-label="Atendemos a">
                    <li>Hogar</li><li>Empresas</li><li>Instituciones</li><li>Comercio</li>
                </ul>
                <div class="portada-botones">
                    <a class="boton boton-tinta" href="#catalogo">Ver el catálogo</a>
                    <a class="boton boton-borde" href="<?= e(whatsapp_url('Hola, quisiera hacer un pedido.')) ?>" target="_blank" rel="noopener">Hacer un pedido</a>
                </div>
                <p class="portada-cifras"><strong><?= count($productos) ?></strong> productos en <strong><?= count($categorias) ?></strong> categorías</p>
            </div>
            <div class="portada-logo">
                <img src="assets/img/logo-leon.webp" alt="" width="462" height="524">
            </div>
        </div>
        <div class="contenedor">
            <ul class="garantias">
                <li>
                    <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M4 12h24v21H4zM28 19h8l6 7v7H28z"/><circle cx="13" cy="36" r="4"/><circle cx="36" cy="36" r="4"/></svg>
                    <span><strong>Despacho en La Serena</strong></span>
                </li>
                <li>
                    <svg viewBox="0 0 48 48" aria-hidden="true"><rect x="5" y="10" width="38" height="27" rx="4"/><path d="M5 18h38M12 29h9"/></svg>
                    <span><strong>Todo medio de pago</strong>Boleta o factura</span>
                </li>
                <li>
                    <svg viewBox="0 0 48 48" aria-hidden="true"><path d="M24 5l15 6v11c0 10-6 17-15 21C15 39 9 32 9 22V11z"/><path d="M17 24l5 5 9-10"/></svg>
                    <span><strong>Productos de confianza</strong></span>
                </li>
            </ul>
        </div>
    </section>

    <!-- ===================== PROMOCIONES ===================== -->
    <?php if ($destacadas) : ?>
    <section class="seccion seccion-crema" id="promociones" aria-labelledby="t-promos">
        <div class="contenedor">
            <header class="seccion-cabecera">
                <p class="sobretitulo">Aprovecha</p>
                <h2 id="t-promos">Promociones</h2>
            </header>
            <ul class="promos">
                <?php foreach ($destacadas as $pr) : ?>
                    <li class="promo">
                        <span class="promo-tag"><?= e(texto_promo($pr)) ?></span>
                        <img src="<?= e($pr['imagen']) ?>" alt="" loading="lazy" decoding="async">
                        <h3><?= e($pr['titulo']) ?></h3>
                        <a class="promo-enlace" target="_blank" rel="noopener"
                           href="<?= e(whatsapp_url('Hola, quisiera la promoción: ' . $pr['titulo'] . ' (' . texto_promo($pr) . ')')) ?>">
                            Quiero esta promo<span class="solo-lector">: <?= e($pr['titulo']) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </section>
    <?php endif; ?>

    <!-- ===================== CATÁLOGO ===================== -->
    <section class="seccion" id="catalogo" aria-labelledby="t-catalogo">
        <div class="contenedor">
            <header class="seccion-cabecera">
                <p class="sobretitulo">Todo en un solo lugar</p>
                <h2 id="t-catalogo">Nuestros productos</h2>
            </header>

            <div class="filtros" role="group" aria-label="Categorías">
                <button type="button" class="chip" data-cat="" aria-pressed="true">Todos <span><?= count($productos) ?></span></button>
                <?php foreach ($categorias as $c) : ?>
                    <button type="button" class="chip" data-cat="<?= (int) $c['id_categoria'] ?>" aria-pressed="false">
                        <?= e($c['nombre']) ?> <span><?= (int) $c['total'] ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="barra">
                <label class="buscador">
                    <span class="solo-lector">Buscar productos</span>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
                    <input type="search" id="buscar" placeholder="Buscar producto o marca…" autocomplete="off">
                </label>
                <label class="orden">
                    <span>Ordenar</span>
                    <select id="orden">
                        <option value="catalogo">Como en el catálogo</option>
                        <option value="precio-asc">Precio: menor a mayor</option>
                        <option value="precio-desc">Precio: mayor a menor</option>
                        <option value="nombre">Nombre A-Z</option>
                    </select>
                </label>
            </div>
            <p class="resultado" id="resultado" aria-live="polite"></p>

            <div class="productos" id="productos">
                <?php foreach ($productos as $i => $p) :
                    $promo = $promoPorProducto[$p['id_producto']] ?? null;
                    $disp  = disponibilidad((int) $p['stock']);
                    $mensaje = 'Hola, quisiera consultar por: ' . $p['nombre'] . ($p['marca'] ? ' (' . $p['marca'] . ')' : '') . ' - ' . clp($p['precio_venta']);
                ?>
                    <article class="prod" data-cat="<?= (int) $p['id_categoria'] ?>" data-precio="<?= (int) $p['precio_venta'] ?>"
                             data-orden="<?= $i ?>" data-nombre="<?= e($p['nombre']) ?>"
                             data-texto="<?= e($p['nombre'] . ' ' . $p['marca'] . ' ' . $p['descripcion'] . ' ' . ($nombreCategoria[$p['id_categoria']] ?? '')) ?>">
                        <div class="prod-foto">
                            <?php if ($p['imagen']) : ?>
                                <img src="<?= e($p['imagen']) ?>" alt="<?= e($p['nombre']) ?>" loading="lazy" decoding="async">
                            <?php endif; ?>
                            <?php if ($promo) : ?><span class="prod-promo"><?= e(texto_promo($promo)) ?></span><?php endif; ?>
                        </div>
                        <div class="prod-cuerpo">
                            <?php if ($p['marca']) : ?><p class="prod-marca"><?= e($p['marca']) ?></p><?php endif; ?>
                            <h3 class="prod-nombre"><?= e($p['nombre']) ?></h3>
                            <?php if ($p['descripcion']) : ?><p class="prod-desc"><?= e($p['descripcion']) ?></p><?php endif; ?>
                            <?php if ($disp) : ?><p class="disp disp-<?= $disp[0] ?>"><?= e($disp[1]) ?></p><?php endif; ?>
                            <div class="prod-pie">
                                <span class="precio"><?= e(clp($p['precio_venta'])) ?></span>
                                <a class="consultar" target="_blank" rel="noopener" href="<?= e(whatsapp_url($mensaje)) ?>">
                                    Consultar<span class="solo-lector"> por <?= e($p['nombre']) ?> en WhatsApp</span>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="vacio" id="vacio" hidden>No encontramos productos con esa búsqueda. Prueba con otra palabra o escríbenos por WhatsApp.</p>
        </div>
    </section>

    <!-- ===================== SERVICIOS ===================== -->
    <?php if ($serviciosPorTipo) : ?>
    <section class="seccion seccion-crema" id="servicios" aria-labelledby="t-serv">
        <div class="contenedor">
            <header class="seccion-cabecera">
                <p class="sobretitulo">También te ayudamos con</p>
                <h2 id="t-serv">Impresiones y servicios</h2>
            </header>
            <div class="servicios">
                <?php foreach ($serviciosPorTipo as $tipo => $lista) : ?>
                    <article class="servicio">
                        <h3><?= e($titulosServicio[$tipo] ?? $tipo) ?></h3>
                        <ul>
                            <?php foreach ($lista as $s) : ?>
                                <li>
                                    <span>
                                        <?= e($s['nombre']) ?>
                                        <?php if ($s['detalle']) : ?><small><?= e($s['detalle']) ?></small><?php endif; ?>
                                    </span>
                                    <span class="servicio-precio"><?= e(clp($s['precio'])) ?> <small><?= e($s['unidad']) ?></small></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ===================== CONTACTO ===================== -->
    <section class="contacto" id="contacto" aria-labelledby="t-contacto">
        <div class="contenedor contacto-fila">
            <div>
                <p class="sobretitulo">Escríbenos</p>
                <h2 id="t-contacto">¿Necesitas algo que no ves aquí?</h2>
                <p class="contacto-sub">Pronto sumaremos más productos. Cuéntanos qué buscas y te ayudamos.</p>
                <a class="boton boton-oro" href="<?= e(whatsapp_url('Hola, quisiera consultar por un producto.')) ?>" target="_blank" rel="noopener">Escribir por WhatsApp</a>
            </div>
            <ul class="datos">
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 21s7-6.100 7-11.500A7 7 0 0 0 5 9.500C5 14.900 12 21 12 21Z"/><circle cx="12" cy="9.500" r="2.500"/></svg>
                    <span>Dirección<strong><a href="https://www.google.com/maps/search/?api=1&amp;query=<?= rawurlencode(NEGOCIO_DIRECCION) ?>" target="_blank" rel="noopener"><?= e(NEGOCIO_DIRECCION) ?></a></strong></span>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.500a8.500 8.500 0 0 1-12.600 7.400L3 20.500l1.700-5.200A8.500 8.500 0 1 1 21 11.500Z"/></svg>
                    <span>WhatsApp<strong><a href="<?= e(whatsapp_url()) ?>" target="_blank" rel="noopener"><?= e(NEGOCIO_TELEFONO) ?></a></strong></span>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.500" y="3.500" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17" cy="7" r=".6"/></svg>
                    <span>Instagram<strong><a href="https://www.instagram.com/<?= e(strtolower(NEGOCIO_INSTAGRAM)) ?>/" target="_blank" rel="noopener">@<?= e(NEGOCIO_INSTAGRAM) ?></a></strong></span>
                </li>
            </ul>
        </div>
    </section>
</main>

<footer class="pie">
    <div class="contenedor pie-fila">
        <p>&copy; <?= date('Y') ?> <?= e(NEGOCIO_NOMBRE) ?> · Precios en pesos chilenos (CLP).</p>
        <a href="controlador.php?action=listar">Administración</a>
    </div>
</footer>

<script src="assets/js/catalogo.js" defer></script>
</body>
</html>
