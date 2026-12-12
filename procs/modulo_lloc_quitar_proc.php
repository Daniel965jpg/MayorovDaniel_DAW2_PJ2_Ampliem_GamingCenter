<?php
// PROCESO: QUITAR UN PUESTO DE UN MÓDULO (vuelve al almacén)
// Se llama desde admin_modulo_llocs.php tras el SweetAlert:
// modulo_lloc_quitar_proc.php?id_modulo=5&id_lloc=17
// La capacidad no se toca: el módulo sigue admitiendo los mismos puestos.

session_start();

$roles_permitidos = ['admin', 'gamemaster'];
require_once '../includes/control_rol.php';

if (!isset($_GET['id_modulo']) || !isset($_GET['id_lloc'])) {
    header('Location: ../vistas/dashboard.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

$id_modulo = limpiarDato($_GET['id_modulo']);
$id_lloc = limpiarDato($_GET['id_lloc']);
$volver = '../vistas/admin_modulo_llocs.php?id=' . $id_modulo;

if (!isset($modulos_estado[$id_modulo])) {
    $_SESSION['error'] = 'El módulo no existe.';
    header('Location: ../vistas/dashboard.php');
    exit();
}

$modulo = $modulos_estado[$id_modulo];

if ($modulo['estado'] == 'ocupat') {
    $_SESSION['error'] = $modulo['nombre'] . ' está ocupado ahora mismo: no se le pueden quitar puestos.';
    header('Location: ' . $volver);
    exit();
}

try {
    // El puesto tiene que ser de ESTE módulo
    $stmt = $conexion->prepare("SELECT nombre FROM llocs WHERE id_lloc = ? AND id_modulo = ?");
    $stmt->execute([$id_lloc, $id_modulo]);
    $lloc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lloc) {
        $_SESSION['error'] = 'Ese puesto no está en este módulo.';
        header('Location: ' . $volver);
        exit();
    }

    // Un solo UPDATE: sin transacción
    $stmt = $conexion->prepare("UPDATE llocs SET id_modulo = NULL WHERE id_lloc = ? AND id_modulo = ?");
    $stmt->execute([$id_lloc, $id_modulo]);
} catch (PDOException $e) {
    echo "Error al quitar el puesto: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = $lloc['nombre'] . ' ha vuelto al almacén.';
header('Location: ' . $volver);
exit();
?>
