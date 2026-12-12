<?php
// CONTROL DE ROL
// Lo incluyen las vistas y los procesos justo después de session_start().
// Antes de incluirlo, cada archivo define $roles_permitidos (por ejemplo ['admin', 'gamemaster']).
// Si todo va bien, deja listos $rol_actual y $nombre_actual para el menú y la vista.

require_once '../bd/conexion.php';

// Sin sesión, al login
if (!isset($_SESSION['usuario'])) {
    header('Location: ../vistas/login.php');
    exit();
}

// El rol lo leemos de la BD en cada petición y no de $_SESSION: si el admin le cambia
// el rol a alguien (o lo borra), lo notamos al momento aunque tenga la sesión abierta
try {
    $stmt_rol = $conexion->prepare("SELECT rol, nom_real FROM usuarios WHERE id_usuario = ?");
    $stmt_rol->execute([$_SESSION['usuario']]);
    $fila_rol = $stmt_rol->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar el usuario: " . $e->getMessage();
    die();
}

// El usuario ya no existe en la BD (lo han borrado con la sesión abierta): cerramos la sesión
if (!$fila_rol) {
    session_unset();
    session_destroy();
    header('Location: ../vistas/login.php');
    exit();
}

$rol_actual = $fila_rol['rol'];
$nombre_actual = $fila_rol['nom_real'];

// Su rol no está entre los permitidos para este archivo: al panel, que lo ven todos los roles
if (!in_array($rol_actual, $roles_permitidos)) {
    $_SESSION['error'] = 'Acceso denegado: tu rol no tiene permiso para entrar ahí.';
    header('Location: ../vistas/dashboard.php');
    exit();
}
?>
