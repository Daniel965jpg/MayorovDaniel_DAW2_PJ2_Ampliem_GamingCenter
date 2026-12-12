<?php
// PROCESO: ELIMINAR PUESTO (LLOC)
// Se llama desde admin_llocs.php tras el SweetAlert rojo: lloc_eliminar_proc.php?id_lloc=12
// Solo se pueden borrar puestos que están en el almacén.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_GET['id_lloc'])) {
    header('Location: ../vistas/admin_llocs.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$id_lloc = limpiarDato($_GET['id_lloc']);

try {
    $stmt = $conexion->prepare("SELECT nombre, id_modulo FROM llocs WHERE id_lloc = ?");
    $stmt->execute([$id_lloc]);
    $lloc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lloc) {
        $_SESSION['error'] = 'El puesto que quieres eliminar no existe.';
        header('Location: ../vistas/admin_llocs.php');
        exit();
    }

    // Si está montado en un módulo, primero hay que devolverlo al almacén
    if (!empty($lloc['id_modulo'])) {
        $_SESSION['error'] = $lloc['nombre'] . ' está asignado a un módulo. Quítalo al almacén antes de eliminarlo.';
        header('Location: ../vistas/admin_llocs.php');
        exit();
    }

    // Un solo DELETE (con el IS NULL también en el WHERE como segunda protección)
    $stmt = $conexion->prepare("DELETE FROM llocs WHERE id_lloc = ? AND id_modulo IS NULL");
    $stmt->execute([$id_lloc]);
} catch (PDOException $e) {
    echo "Error al eliminar el puesto: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Puesto ' . $lloc['nombre'] . ' eliminado del inventario.';
header('Location: ../vistas/admin_llocs.php');
exit();
?>
