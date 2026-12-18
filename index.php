<?php
session_start();
require_once 'conexion.php';
require_once 'helpers.php';

$productosDestacados = [];
$categorias = [];
$clienteLogueado = isset($_SESSION['cliente_id']);
$mensajeCliente = $_SESSION['cliente_flash'] ?? '';
unset($_SESSION['cliente_flash']);

try {
    // Consulta optimizada para productos destacados usando UNION ALL para evitar duplicidades
    $stmt = $pdo->prepare("
        SELECT p.*, c.nombre AS categoria,
               COALESCE((
                   SELECT SUM(cantidad)
                   FROM (
                       SELECT id_producto, cantidad FROM detalle_pedidos
                       UNION ALL
                       SELECT id_producto, cantidad FROM detalle_ventas
                   ) AS ventas_totales
                   WHERE ventas_totales.id_producto = p.id
               ), 0) AS total_vendido
        FROM productos p
        LEFT JOIN categorias c ON c.id = p.id_categoria
        WHERE p.activo = 1 AND p.stock > 0
        ORDER BY total_vendido DESC, p.id DESC
        LIMIT 4
    ");
    $stmt->execute();
    $productosDestacados = $stmt->fetchAll();

    // Consulta de categorías corregida para usar c.id e id_categoria correcto, filtrando las activas
    $stmtCategorias = $pdo->prepare("
        SELECT c.id, c.nombre, COUNT(p.id) AS total_productos
        FROM categorias c
        LEFT JOIN productos p ON p.id_categoria = c.id AND p.activo = 1
        WHERE c.activo = 1
        GROUP BY c.id, c.nombre
        ORDER BY c.nombre
        LIMIT 6
    ");
    $stmtCategorias->execute();
    $categorias = $stmtCategorias->fetchAll();
} catch (PDOException $e) {
    error_log('Error en inicio: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Floreria Eirian | Flores frescas para momentos inolvidables</title>
    <!-- Google Fonts Premium -->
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
                <li><a href="index.php" class="activo">Inicio</a></li>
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

    <main>
        <?php if ($mensajeCliente !== ''): ?>
            <div class="cliente-flash"><?= limpiar($mensajeCliente) ?></div>
        <?php endif; ?>
        <!-- Hero Section Rediseñado -->
        <section class="hero">
            <div class="hero-inner">
                <div class="hero-left">
                    <div class="hero-imagen">
                        <img src="img/logo2.jpg" alt="Florería Eirian" class="hero-logo-grande">
                    </div>
                </div>
                <div class="hero-right">
                    <p class="etiqueta">Arreglos florales con amor & estilo</p>
                    <h1>Flores frescas para momentos inolvidables</h1>
                    <p>En Florería Eirian creamos ramos únicos, detalles premium y arreglos personalizados para sorprender a tus seres queridos en cualquier ocasión especial.</p>
                    <div class="hero-botones">
                        <a class="boton" href="catalogo.php">Explorar catálogo</a>
                        <a class="boton secundario" href="contacto.php">Diseño a medida</a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Nuestra historia -->
        <section class="seccion nuestra-historia-seccion">
            <div class="titulo-seccion">
                <p>Nuestra historia</p>
                <h2>El arte floral que nos define</h2>
            </div>
            <div class="historia-grid">
                <div class="historia-bloc historia-bloc--text">
                    <span class="historia-pretitulo">De nuestros comienzos a cada ramo</span>
                    <h3>Diseños elegantes creados con pasión y detalle</h3>
                    <p>En Florería Eirian nacimos con un propósito claro: transformar flores frescas en recuerdos inolvidables. Cada arreglo se diseña pensando en la emoción del destinatario y la personalidad de cada ocasión.</p>
                    <p>Combinamos tradición artesanal con toques contemporáneos para crear piezas premium que muestran elegancia, frescura y estilo propio.</p>
                </div>
                <div class="historia-bloc historia-bloc--images">
                    <div class="historia-imagen historia-imagen--large">
                        <img src="img/img1.jpg" alt="Diseño floral elegante grande">
                        <div class="historia-label">Estilo exclusivo y atemporal</div>
                    </div>
                   
                </div>
            </div>
        </section>

        <!-- Carrusel de imágenes -->
        <section class="carrusel-seccion">
            <div class="titulo-seccion">
                <p>Inspiración floral</p>
                <h2>Galería destacada</h2>
            </div>
            <div class="carrusel-contenedor">
                <div class="carrusel-track">
                    <article class="carrusel-slide">
                        <img src="img/img1.jpg" alt="Ramos frescos" />
                    </article>
                    <article class="carrusel-slide">
                        <img src="img/img2.jpg" alt="Arreglo de flores" />
                    </article>
                    <article class="carrusel-slide">
                        <img src="img/img3.jpg" alt="Decoración floral" />
                    </article>
                    <article class="carrusel-slide">
                        <img src="img/img4.jpg" alt="Arreglos exclusivos" />
                    </article>
                    <article class="carrusel-slide">
                        <img src="img/img5.jpg" alt="Detalles florales" />
                    </article>
                </div>
                <div class="carrusel-controls">
                    <button class="carrusel-control" data-direction="prev" aria-label="Anterior">‹</button>
                    <button class="carrusel-control" data-direction="next" aria-label="Siguiente">›</button>
                </div>
                <div class="carrusel-dots">
                    <button class="carrusel-dot activo" data-slide="0" aria-label="Página 1"></button>
                    <button class="carrusel-dot" data-slide="1" aria-label="Página 2"></button>
                    <button class="carrusel-dot" data-slide="2" aria-label="Página 3"></button>
                </div>
            </div>
        </section>

        <!-- Galería interactiva -->
        <section class="seccion galeria-interactiva-seccion">
            <div class="titulo-seccion">
                <p>Galería interactiva</p>
                <h2>Ramos que emocionan al corazon</h2>
            </div>
            <div class="galeria-interactiva-contenedor">
                <div class="galeria-imagen">
                    <img id="galeria-principal" src="img/hero-flores.png" alt="Ramo floral en mesa" data-src="img/hero-flores.png" data-hover="img/login-flores.png">
                </div>
                <div class="galeria-texto">
                    <p></p>
                </div>
            </div>
        </section>

        <!-- Beneficios / ¿Por qué elegirnos? -->
        <section class="seccion beneficios-seccion">
            <div class="titulo-seccion">
                <p>Calidad Eirian</p>
                <h2>¿Por qué elegirnos?</h2>
            </div>
            <div class="grid-beneficios">
                <article class="beneficio-card">
                    <div class="icono-circulo">🌸</div>
                    <h3>Flores frescas</h3>
                    <p>Seleccionamos nuestras flores a diario para garantizar la máxima frescura, aroma y durabilidad en cada arreglo floral.</p>
                </article>
                <article class="beneficio-card">
                    <div class="icono-circulo">🚚</div>
                    <h3>Entrega rápida</h3>
                    <p>Llegamos a tiempo con envíos programados y entregas cuidadosas para que tus sorpresas sean perfectas y memorables.</p>
                </article>
                <article class="beneficio-card">
                    <div class="icono-circulo">💝</div>
                    <h3>Detalles personalizados</h3>
                    <p>Nuestros floristas expertos diseñan arreglos a medida adaptados a tu estilo, colores preferidos y tipo de ocasión.</p>
                </article>
            </div>
        </section>

        <!-- Productos Destacados -->
        <section class="seccion destacados-seccion">
            <div class="titulo-seccion">
                <p>Selección especial</p>
                <h2>Productos destacados</h2>
            </div>

            <div class="grid-productos">
                <?php if (count($productosDestacados) > 0): ?>
                    <?php foreach ($productosDestacados as $producto): ?>
                        <article class="producto-card">
                            <div class="img-wrapper">
                                <?= obtenerImagenHtml($producto['foto_url'], $producto['nombre'], false, 'producto-imagen') ?>
                            </div>
                            <div class="producto-info">
                                <span class="categoria-tag"><?= limpiar($producto['categoria'] ?? 'Sin categoría') ?></span>
                                <h3><?= limpiar($producto['nombre']) ?></h3>
                                <p class="desc-corta"><?= limpiar($producto['descripcion'] ?? 'Arreglo floral disponible.') ?></p>
                                <div class="datos">
                                    <strong>S/ <?= number_format((float) $producto['precio'], 2) ?></strong>
                                    <small class="stock-tag">Stock: <?= (int) $producto['stock'] ?></small>
                                </div>
                                <a class="btn-ver-catalogo" href="catalogo.php">Ver catálogo</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="mensaje-vacio">Aún no hay productos destacados disponibles.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Cómo comprar -->
        <section class="seccion pasos-seccion">
            <div class="titulo-seccion">
                <p>Sencillo y rápido</p>
                <h2>Cómo comprar tu arreglo</h2>
            </div>
            <div class="grid-pasos">
                <article class="paso-card">
                    <strong>01</strong>
                    <h3>Elige tu diseño</h3>
                    <p>Navega por nuestro catálogo en línea y selecciona el arreglo o ramo de flores ideal para tu ser querido.</p>
                </article>
                <article class="paso-card">
                    <strong>02</strong>
                    <h3>Completa el carrito</h3>
                    <p>Añade los productos al carrito de compras, proporciona los datos de la entrega y dinos tu mensaje especial.</p>
                </article>
                <article class="paso-card">
                    <strong>03</strong>
                    <h3>Coordinamos el envío</h3>
                    <p>Realizas tu pago seguro y nosotros nos encargamos de preparar las flores con mimo y llevarlas a su destino.</p>
                </article>
            </div>
        </section>

        <!-- Categorías -->
        <section class="seccion categorias-seccion">
            <div class="titulo-seccion">
                <p>Compra por ocasión</p>
                <h2>Categorías</h2>
            </div>
            <div class="grid-categorias">
                <?php if (count($categorias) > 0): ?>
                    <?php foreach ($categorias as $categoria): ?>
                        <a class="categoria-card" href="catalogo.php?categoria=<?= (int)$categoria['id'] ?>">
                            <h3><?= limpiar($categoria['nombre']) ?></h3>
                            <p><?= (int) $categoria['total_productos'] ?> productos</p>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="mensaje-vacio">No hay categorías registradas.</p>
                <?php endif; ?>
            </div>
        </section>

        <!-- Contacto Breve -->
        <section class="contacto-breve">
            <div class="contacto-breve-info">
                <p class="etiqueta">Atención personalizada</p>
                <h2>¿Tienes una idea especial en mente?</h2>
                <p>Escríbenos para consultar sobre arreglos florales especiales para bodas, aniversarios, eventos corporativos o personalizaciones exclusivas.</p>
            </div>
            <a class="boton secundario" href="contacto.php">Enviar un mensaje</a>
        </section>
    </main>

    <footer class="footer">
        <div class="footer-grid">
            <div class="footer-col brand-col">
                <h3>Florería Eirian</h3>
                <p>Llevando alegría, elegancia y fragancia fresca a tus momentos más memorables con arreglos de alta costura floral.</p>
            </div>
            <div class="footer-col">
                <h4>Enlaces rápidos</h4>
                <ul>
                    <li><a href="index.php">Inicio</a></li>
                    <li><a href="catalogo.php">Catálogo</a></li>
                    <li><a href="carrito.php">Carrito de compras</a></li>
                    <li><a href="contacto.php">Contacto</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Horario de atención</h4>
                <p>Lunes a Sábado: 8:00 AM - 8:00 PM<br>Domingos: 9:00 AM - 2:00 PM</p>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> Florería Eirian. Todos los derechos reservados. Hecho con amor.</p>
        </div>
    </footer>

    <script src="script.js"></script>
    <?php include 'wa-fab.php'; ?>
</body>
</html>
