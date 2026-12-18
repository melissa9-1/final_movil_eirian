<?php
session_start();
require_once 'conexion.php';
require_once 'helpers.php';

$categoriaSeleccionada = isset($_GET['categoria']) ? trim($_GET['categoria']) : '';
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';
$categorias = [];
$productos = [];
$clienteLogueado = isset($_SESSION['cliente_id']);

try {
    $stmtCategorias = $pdo->prepare("SELECT id, nombre FROM categorias WHERE activo = 1 ORDER BY nombre");
    $stmtCategorias->execute();
    $categorias = $stmtCategorias->fetchAll();

    $sql = "
        SELECT p.*, c.nombre AS categoria
        FROM productos p
        LEFT JOIN categorias c ON c.id = p.id_categoria
        WHERE p.activo = 1 AND p.stock > 0
    ";
    $params = [];

    if ($categoriaSeleccionada !== '') {
        if (is_numeric($categoriaSeleccionada)) {
            $sql .= " AND c.id = :categoria";
            $params[':categoria'] = (int) $categoriaSeleccionada;
        } else {
            $sql .= " AND c.nombre = :categoria";
            $params[':categoria'] = $categoriaSeleccionada;
        }
    }

    if ($busqueda !== '') {
        $sql .= " AND p.nombre LIKE :busqueda";
        $params[':busqueda'] = '%' . $busqueda . '%';
    }

    $sql .= " ORDER BY p.nombre";
    $stmtProductos = $pdo->prepare($sql);
    $stmtProductos->execute($params);
    $productos = $stmtProductos->fetchAll();
} catch (PDOException $e) {
    error_log('Error en catalogo: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catálogo | Florería Eirian</title>
    <!-- Google Fonts Premium -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css?v=9">
    <link rel="stylesheet" href="catalogo.css?v=2">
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
                <li><a href="catalogo.php">Catalogo</a></li>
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

    <main class="contenedor">
        <section class="cabecera-catalogo">
            <div>
                <p>Flores frescas y detalles especiales</p>
                <h1>Catalogo de productos</h1>
                <span>Elige arreglos florales disponibles y agregalos al carrito.</span>
            </div>
        </section>

        <form class="filtros" method="GET" action="catalogo.php">
            <input type="search" name="buscar" placeholder="Buscar producto" value="<?= limpiar($busqueda) ?>" autocomplete="off" maxlength="80">
            <select name="categoria">
                <option value="">Todas las categorías</option>
                <?php foreach ($categorias as $categoria): ?>
                    <option value="<?= (int) $categoria['id'] ?>" <?= ($categoriaSeleccionada == $categoria['id'] || $categoriaSeleccionada === $categoria['nombre']) ? 'selected' : '' ?>>
                        <?= limpiar($categoria['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit">Filtrar</button>
            <a href="catalogo.php">Limpiar</a>
        </form>

        <section class="grid-productos">
            <?php if (count($productos) > 0): ?>
                <?php foreach ($productos as $producto): ?>
                    <?php
                    $fotoUrl = trim($producto['foto_url'] ?? '');
                    $imagenValida = false;
                    $imagenSrc = '';
                    if ($fotoUrl !== '') {
                        if (preg_match('/^https?:\/\//i', $fotoUrl)) {
                            $imagenSrc = $fotoUrl;
                            $imagenValida = true;
                        } else {
                            $nombreArchivo = basename(str_replace('\\', '/', $fotoUrl));
                            if (file_exists(__DIR__ . '/img/' . $nombreArchivo)) {
                                $imagenSrc = 'img/' . $nombreArchivo;
                                $imagenValida = true;
                            }
                        }
                    }
                    ?>
                    <article class="producto-card">
                        <a class="producto-card-link" href="producto.php?id=<?= (int) $producto['id'] ?>">
                            <?= obtenerImagenHtml($producto['foto_url'], $producto['nombre'], false, '') ?>
                        </a>
                        <div class="producto-info">
                            <span class="categoria"><?= limpiar($producto['categoria'] ?? 'Sin categoria') ?></span>
                            <h2><a class="producto-titulo-link" href="producto.php?id=<?= (int) $producto['id'] ?>"><?= limpiar($producto['nombre']) ?></a></h2>
                            <p><?= limpiar($producto['descripcion'] ?? 'Producto floral disponible.') ?></p>
                            <div class="datos">
                                <strong>S/ <?= number_format((float) $producto['precio'], 2) ?></strong>
                                <small>Stock: <?= (int) $producto['stock'] ?></small>
                            </div>
                            <button
                                type="button"
                                class="btn-agregar"
                                data-id="<?= (int) $producto['id'] ?>"
                                data-nombre="<?= limpiar($producto['nombre']) ?>"
                                data-precio="<?= (float) $producto['precio'] ?>"
                                data-stock="<?= (int) $producto['stock'] ?>"
                                data-imagen="<?= $imagenValida ? limpiar($imagenSrc) : '' ?>"
                            >
                                Agregar al carrito
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="mensaje-vacio">
                    <strong>No se encontraron productos disponibles.</strong>
                    <span>Prueba limpiando los filtros o revisa el stock desde el panel admin.</span>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script src="script-catalogo.js"></script>
    <?php include 'wa-fab.php'; ?>
</body>
</html>
