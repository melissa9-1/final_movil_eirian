<?php
session_start();
require_once 'conexion.php';
require_once 'helpers.php';

$idProducto = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$producto = null;
$otrasImagenes = [];
$clienteLogueado = isset($_SESSION['cliente_id']);

try {
    $stmt = $pdo->prepare("SELECT p.*, c.nombre AS categoria FROM productos p LEFT JOIN categorias c ON c.id = p.id_categoria WHERE p.id = :id AND p.activo = 1");
    $stmt->execute([':id' => $idProducto]);
    $producto = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Error cargando producto: ' . $e->getMessage());
}

if (!$producto) {
    header('Location: catalogo.php');
    exit;
}

// Si deseas añadir más imágenes de producto en el futuro, puedes cargar desde otra tabla o campo.
$fotoPrincipal = trim($producto['foto_url'] ?? '');
$otrasImagenes = array_values(array_filter(array_unique([
    $fotoPrincipal,
    trim($producto['foto_url_2'] ?? ''),
    trim($producto['foto_url_3'] ?? ''),
])));
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= limpiar($producto['nombre']) ?> | Florería Eirian</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css?v=9">
</head>
<body>
    <header class="encabezado">
        <nav class="nav">
            <a class="logo" href="index.php">
                <img src="img/logo1.jpg" alt="Florería Eirian" class="logo-img" style="width:44px; height:auto;">
            </a>
            <button class="menu-btn" type="button" aria-label="Abrir menú">Menú</button>
            <ul class="menu">
                <li><a href="index.php">Inicio</a></li>
                <li><a href="catalogo.php">Catálogo</a></li>
                <li><a href="contacto.php">Contacto</a></li>
                <li><a href="carrito.php" class="nav-icon cart-icon" aria-label="Carrito de compras">
                    <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        <path d="M6 6h15l-1.5 9h-12z" fill="currentColor"/>
                        <circle cx="9" cy="19" r="1.5" fill="currentColor"/>
                        <circle cx="18" cy="19" r="1.5" fill="currentColor"/>
                        <path d="M6 6l1.5-4h3l1.5 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </a></li>
                <?= renderCuentaClienteNav($clienteLogueado) ?>
            </ul>
        </nav>
    </header>

    <main class="producto-detalle-page">
        <section class="detalle-hero">
            <div class="detalle-breadcrumb">
                <a href="catalogo.php">Inicio</a>
                <span>›</span>
                <a href="catalogo.php?categoria=<?= (int)$producto['id_categoria'] ?>"><?= limpiar($producto['categoria'] ?? 'Categoría') ?></a>
                <span>›</span>
                <span><?= limpiar($producto['nombre']) ?></span>
            </div>
            <div class="detalle-titulo">
                <h1><?= limpiar($producto['nombre']) ?></h1>
                <p><?= limpiar($producto['descripcion'] ?? 'Producto floral disponible.') ?></p>
            </div>
        </section>

        <section class="detalle-contenedor">
            <aside class="detalle-imagenes">
                <?php foreach ($otrasImagenes as $indice => $imagen): ?>
                    <button type="button" class="miniatura <?= $indice === 0 ? 'activo' : '' ?>" data-img="<?= limpiar($imagen) ?>">
                        <?= obtenerImagenHtml($imagen, $producto['nombre'], false, '') ?>
                    </button>
                <?php endforeach; ?>
                <div class="imagen-principal">
                    <?= obtenerImagenHtml($fotoPrincipal, $producto['nombre'], false, '') ?>
                </div>
            </aside>

            <article class="detalle-informacion">
                <div class="detalle-card detalle-card--top">
                    <div class="detalle-tag">Oferta especial</div>
                    <div class="detalle-precio">S/ <?= number_format((float) $producto['precio'], 2) ?></div>
                    <div class="detalle-stock">Stock disponible: <strong><?= (int) $producto['stock'] ?></strong></div>
                </div>

                <div class="detalle-card detalle-card--info">
                    <h2>Información del producto</h2>
                    <ul>
                        <li><strong>Categoría:</strong> <?= limpiar($producto['categoria'] ?? 'Sin categoría') ?></li>
                        <li><strong>Referencia (SKU):</strong> <?= limpiar($producto['codigo'] ?? 'RAM' . str_pad((int)$producto['id'], 3, '0', STR_PAD_LEFT)) ?></li>
                        <li><strong>Disponible desde:</strong> <?= date('d/m/Y', strtotime($producto['created_at'] ?? date('Y-m-d'))) ?></li>
                        <li><strong>Materiales:</strong> Flores frescas, hojas verdes y empaque premium.</li>
                        <li><strong>Garantía:</strong> Entrega con garantía de frescura y embalaje seguro.</li>
                    </ul>
                </div>

                <form id="form-agregar" class="detalle-card detalle-card--actions" method="POST" action="carrito.php"
                      data-id="<?= (int)$producto['id'] ?>"
                      data-nombre="<?= limpiar($producto['nombre']) ?>"
                      data-precio="<?= (float) $producto['precio'] ?>"
                      data-stock="<?= (int) $producto['stock'] ?>"
                      data-imagen="<?= limpiar($fotoPrincipal) ?>">
                    <input type="hidden" name="id_producto" value="<?= (int) $producto['id'] ?>">
                    <div class="cantidad-control">
                        <label for="cantidad">Cantidad</label>
                        <div class="cantidad-input">
                            <button type="button" class="btn-cantidad" data-action="minus">-</button>
                            <input id="cantidad" name="cantidad" type="number" min="1" max="<?= (int) $producto['stock'] ?>" value="1" required>
                            <button type="button" class="btn-cantidad" data-action="plus">+</button>
                        </div>
                    </div>
                    <button type="submit" class="boton btn-carrito"><span>🛒</span> Añadir al carrito</button>
                    <div class="detalle-opciones">
                        <button type="button" class="boton boton-secundario">Guardar en favoritos</button>
                        <button type="button" class="boton boton-secundario">Compartir</button>
                    </div>
                </form>

                <div class="detalle-card detalle-card--extras">
                    <h2>Detalles adicionales</h2>
                    <p>Este ramo está diseñado para entregar una experiencia premium: flores seleccionadas a diario, empaque elegante y entrega puntual. Ideal para cumpleaños, aniversarios y momentos románticos.</p>
                    <div class="detalle-beneficios">
                        <div><strong>✔</strong> Arreglos personalizados</div>
                        <div><strong>✔</strong> Fotos de producto reales</div>
                        <div><strong>✔</strong> Soporte vía WhatsApp</div>
                        <div><strong>✔</strong> Envío rápido y seguro</div>
                    </div>
                </div>
            </article>
        </section>
    </main>

    <?php include 'wa-fab.php'; ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var miniaturas = document.querySelectorAll('.miniatura');
            var imagenPrincipal = document.querySelector('.imagen-principal img');

            miniaturas.forEach(function (boton) {
                boton.addEventListener('click', function () {
                    miniaturas.forEach(function (item) {
                        item.classList.remove('activo');
                    });
                    boton.classList.add('activo');
                    var src = boton.getAttribute('data-img');
                    if (imagenPrincipal && src) {
                        imagenPrincipal.src = src;
                    }
                });
            });

            var botonesCantidad = document.querySelectorAll('.btn-cantidad');
            var inputCantidad = document.getElementById('cantidad');
            botonesCantidad.forEach(function (boton) {
                boton.addEventListener('click', function () {
                    var action = boton.getAttribute('data-action');
                    var current = parseInt(inputCantidad.value, 10) || 1;
                    if (action === 'minus' && current > 1) {
                        inputCantidad.value = current - 1;
                    }
                    if (action === 'plus' && current < <?= (int) $producto['stock'] ?>) {
                        inputCantidad.value = current + 1;
                    }
                });
            });

            // Interceptar envío del form para añadir al carrito en localStorage
            var formAgregar = document.getElementById('form-agregar');
            if (formAgregar) {
                formAgregar.addEventListener('submit', function (e) {
                    e.preventDefault();
                    var id = formAgregar.getAttribute('data-id');
                    var nombre = formAgregar.getAttribute('data-nombre');
                    var precio = parseFloat(formAgregar.getAttribute('data-precio')) || 0;
                    var imagen = formAgregar.getAttribute('data-imagen') || '';
                    var cantidad = parseInt(document.getElementById('cantidad').value, 10) || 1;

                    var productoObj = {
                        id: parseInt(id, 10),
                        nombre: nombre,
                        precio: precio,
                        cantidad: cantidad,
                        imagen: imagen
                    };

                    // Usar misma clave que el resto del sitio
                    var CLAVE = 'carrito_eirian';
                    var carrito = JSON.parse(localStorage.getItem(CLAVE)) || [];
                    var existente = carrito.find(function (p) { return p.id === productoObj.id; });
                    if (existente) {
                        existente.cantidad = Math.min((existente.cantidad || 0) + productoObj.cantidad, parseInt(formAgregar.getAttribute('data-stock')) || 9999);
                    } else {
                        carrito.push(productoObj);
                    }
                    localStorage.setItem(CLAVE, JSON.stringify(carrito));

                    // Mostrar confirmación y opción de ir al carrito
                    if (confirm('Producto agregado al carrito. ¿Ir al carrito?')) {
                        window.location.href = 'carrito.php';
                    } else {
                        // pequeña animación visual podría añadirse aquí
                    }
                });
            }
        });
    </script>
</body>
</html>
