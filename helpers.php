<?php
/**
 * Helpers y funciones globales reutilizables para Floreria Karen
 */

if (!function_exists('limpiar')) {
    function limpiar($valor)
    {
        return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('renderCuentaClienteNav')) {
    function renderCuentaClienteNav($clienteLogueado)
    {
        $adminLogueado = isset($_SESSION['admin_id']);
        $sesionActiva = $clienteLogueado || $adminLogueado;
        $href = $sesionActiva ? ($adminLogueado ? 'admin/logout.php' : 'logout_cliente.php') : 'login.php';
        $label = $sesionActiva ? 'Cerrar sesion' : 'Iniciar sesion o crear cuenta';
        $clase = $sesionActiva ? 'nav-icon cuenta-icon cuenta-icon--salir' : 'nav-icon cuenta-icon';

        ob_start();
        ?>
        <li>
            <a href="<?= $href ?>" class="<?= $clase ?>" aria-label="<?= $label ?>" title="<?= $label ?>">
                <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zm0 2c-3.33 0-10 1.667-10 5v3h20v-3c0-3.333-6.67-5-10-5z" fill="currentColor"/>
                </svg>
                <?php if ($sesionActiva): ?>
                    <span>Salir</span>
                <?php endif; ?>
            </a>
        </li>
        <?php

        return ob_get_clean();
    }
}

/**
 * Resuelve y retorna el HTML de la imagen de un producto o su respectivo placeholder.
 * Soporta URLs externas, rutas relativas locales (img/nombre.jpg, nombre.jpg, ../img/nombre.jpg),
 * valores vacíos o archivos que no existen en el disco.
 *
 * @param string $fotoUrl Ruta de la imagen de la base de datos
 * @param string $nombreProducto Nombre del producto para alt e inicial
 * @param bool $enAdmin Si se llama desde la carpeta admin/
 * @param string $claseAdicional Clase CSS adicional para la imagen/placeholder
 * @return string HTML de la imagen o del placeholder
 */
function obtenerImagenHtml($fotoUrl, $nombreProducto, $enAdmin = false, $claseAdicional = '')
{
    $fotoUrl = trim((string) $fotoUrl);
    $imagenValida = false;
    $ruta = '';

    if ($fotoUrl !== '') {
        if (preg_match('/^https?:\/\//i', $fotoUrl)) {
            $ruta = $fotoUrl;
            $imagenValida = true;
        } else {
            // Normalizar separadores de rutas
            $fotoUrlNormalizada = str_replace('\\', '/', $fotoUrl);
            $nombreArchivo = basename($fotoUrlNormalizada);
            
            //helpers.php está en la raíz del proyecto, por ende __DIR__ es la raíz.
            $rutaLocalAbsoluta = __DIR__ . '/img/' . $nombreArchivo;
            
            if (file_exists($rutaLocalAbsoluta)) {
                $ruta = $enAdmin ? '../img/' . $nombreArchivo : 'img/' . $nombreArchivo;
                $imagenValida = true;
            }
        }
    }

    if ($imagenValida) {
        return '<img class="' . htmlspecialchars($claseAdicional, ENT_QUOTES, 'UTF-8') . '" src="' . htmlspecialchars($ruta, ENT_QUOTES, 'UTF-8') . '" alt="' . htmlspecialchars($nombreProducto, ENT_QUOTES, 'UTF-8') . '">';
    } else {
        $inicial = strtoupper(mb_substr($nombreProducto, 0, 1, 'UTF-8'));
        if ($enAdmin) {
            return '<span class="' . htmlspecialchars($claseAdicional, ENT_QUOTES, 'UTF-8') . ' sin-foto">' . htmlspecialchars($inicial, ENT_QUOTES, 'UTF-8') . '</span>';
        } else {
            return '<div class="sin-imagen"><span>' . htmlspecialchars($inicial, ENT_QUOTES, 'UTF-8') . '</span></div>';
        }
    }
}
