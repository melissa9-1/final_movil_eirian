<?php
session_start();

unset(
    $_SESSION['cliente_id'],
    $_SESSION['cliente_nombre'],
    $_SESSION['cliente_email']
);

$_SESSION['cliente_flash'] = 'Sesion cerrada correctamente.';

header('Location: index.php');
exit;
