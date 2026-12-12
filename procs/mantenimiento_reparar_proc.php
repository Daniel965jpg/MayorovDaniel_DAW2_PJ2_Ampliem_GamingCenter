<?php
// PROCESO: REPARAR UN PUESTO
// Se llama desde mantenimiento.php tras el SweetAlert: mantenimiento_reparar_proc.php?id_lloc=12
// Pasa a operatiu y se queda en el almacén: luego el admin o el gamemaster lo asignan a un módulo.

session_start();

$roles_permitidos = ['manteniment'];
require_once '../includes/control_rol.php';

if (!isset($_GET['id_lloc'])) {
    header('Location: ../vistas/mantenimiento.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$id_lloc = limpiarDato($_GET['id_lloc']);

try {
    $stmt = $conexion->prepare("SELECT nombre, estado FROM llocs WHERE id_lloc = ?");
    $stmt->execute([$id_lloc]);
    $lloc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lloc) {
        $_SESSION['error'] = 'El puesto no existe.';
        header('Location: ../vistas/mantenimiento.php');
        exit();
    }

    if ($lloc['estado'] != 'averiat') {
        $_SESSION['error'] = $lloc['nombre'] . ' no está averiado.';
        header('Location: ../vistas/mantenimiento.php');
        exit();
    }

    // Un solo UPDATE: sin transacción. id_modulo = NULL por si acaso, un reparado empieza en el almacén
    $stmt = $conexion->prepare("UPDATE llocs SET estado = 'operatiu', id_modulo = NULL WHERE id_lloc = ? AND estado = 'averiat'");
    $stmt->execute([$id_lloc]);
} catch (PDOException $e) {
    echo "Error al reparar el puesto: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = $lloc['nombre'] . ' reparado. Ya está operativo en el almacén.';
header('Location: ../vistas/mantenimiento.php');
exit();
?>
