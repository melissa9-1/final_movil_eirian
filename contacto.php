<?php
session_start();
require_once 'conexion.php';
require_once 'helpers.php';

$mensajeRespuesta = '';
$tipoRespuesta = '';
$clienteLogueado = isset($_SESSION['cliente_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $asunto = trim($_POST['asunto'] ?? '');
    $mensaje = trim($_POST['mensaje'] ?? '');

    if ($nombre === '' || $email === '' || $asunto === '' || $mensaje === '') {
        $mensajeRespuesta = 'Por favor completa los campos obligatorios.';
        $tipoRespuesta = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensajeRespuesta = 'Ingresa un email válido.';
        $tipoRespuesta = 'error';
    } elseif ($telefono !== '' && !preg_match('/^\d{9}$/', $telefono)) {
        $mensajeRespuesta = 'El teléfono debe contener exactamente 9 dígitos.';
        $tipoRespuesta = 'error';
    } elseif (mb_strlen($nombre) > 120 || mb_strlen($email) > 120 || mb_strlen($asunto) > 150 || mb_strlen($mensaje) > 1000) {
        $mensajeRespuesta = 'Uno de los campos excede el límite de caracteres permitido.';
        $tipoRespuesta = 'error';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO mensajes_contacto (nombre, email, telefono, asunto, mensaje) VALUES (:nombre, :email, :telefono, :asunto, :mensaje)"
            );
            $stmt->execute([
                ':nombre' => $nombre,
                ':email' => $email,
                ':telefono' => $telefono,
                ':asunto' => $asunto,
                ':mensaje' => $mensaje,
            ]);
            $mensajeRespuesta = 'Tu mensaje fue enviado correctamente. Nos pondremos en contacto pronto.';
            $tipoRespuesta = 'exito';
            $_POST = [];
        } catch (PDOException $e) {
            error_log('Error en contacto: ' . $e->getMessage());
            $mensajeRespuesta = 'No se pudo enviar el mensaje. Intenta nuevamente.';
            $tipoRespuesta = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contacto | Florería Eirian</title>
    <!-- Google Fonts Premium -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="estilos.css?v=9">
    <link rel="stylesheet" href="contacto.css">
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
        <section class="contacto-hero">
            <p>Estamos para ayudarte</p>
            <h1>Contacta con Floreria Eirian</h1>
            <span>Cuentanos que ocasion quieres preparar y te ayudamos a elegir el arreglo ideal.</span>
        </section>

        <section class="contacto-layout">
            <div class="info">
                <div class="info-destacado">
                    <p><strong>Horario de atención:</strong> Lunes a Sábado 8:00 - 20:00</p>
                    <p><strong>WhatsApp:</strong> 987654321</p>
                </div>
                <span class="mini-etiqueta">Atencion personalizada</span>
                <h2>Detalles florales a tu medida</h2>
                <p>Escribenos para consultar disponibilidad, precios especiales o pedidos personalizados.</p>
                <div class="beneficios">
                    <article><strong>01</strong><span>Ramos para regalo</span></article>
                    <article><strong>02</strong><span>Arreglos para eventos</span></article>
                    <article><strong>03</strong><span>Decoracion floral</span></article>
                </div>
            </div>

            <form class="formulario" method="POST" action="contacto.php">
                <?php if ($mensajeRespuesta !== ''): ?>
                    <div class="alerta <?= limpiar($tipoRespuesta) ?>"><?= limpiar($mensajeRespuesta) ?></div>
                <?php endif; ?>
                <label>Nombre *</label>
                <input type="text" name="nombre" required autocomplete="name" maxlength="80" value="<?= limpiar($_POST['nombre'] ?? '') ?>">

                <label>Email *</label>
                <input type="email" name="email" required autocomplete="email" maxlength="120" value="<?= limpiar($_POST['email'] ?? '') ?>">

                <label>Telefono</label>
                <input type="tel" name="telefono" inputmode="numeric" maxlength="9" pattern="\d{9}" title="Ingresa 9 dígitos" placeholder="987654321" autocomplete="tel" value="<?= limpiar($_POST['telefono'] ?? '') ?>">

                <label>Asunto *</label>
                <input type="text" name="asunto" required maxlength="150" placeholder="Por ejemplo, pedido para evento" value="<?= limpiar($_POST['asunto'] ?? '') ?>">

                <label>Mensaje *</label>
                <textarea name="mensaje" required maxlength="1000" placeholder="Cuéntanos tu mensaje con más detalles."><?= limpiar($_POST['mensaje'] ?? '') ?></textarea>

                <button type="submit">Enviar mensaje</button>
            </form>
        </section>
        </main>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                var telefonoInput = document.querySelector('input[name="telefono"]');
                if (telefonoInput) {
                    telefonoInput.addEventListener('input', function () {
                        var valor = this.value.replace(/\D/g, '').slice(0, 9);
                        this.value = valor;
                        if (valor.length > 9) {
                            this.setCustomValidity('El teléfono no puede tener más de 9 dígitos.');
                        } else {
                            this.setCustomValidity('');
                        }
                    });
                }
            });
        </script>
        <?php include 'wa-fab.php'; ?>
    </body>
    </html>

