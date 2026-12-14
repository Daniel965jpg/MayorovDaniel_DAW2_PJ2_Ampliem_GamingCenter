<?php
// PROCESO: ELIMINAR SALA
// Se llama desde el botón Eliminar de admin_salas.php tras el SweetAlert rojo:
// sala_eliminar_proc.php?id_sala=4

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_GET['id_sala'])) {
    header('Location: ../vistas/admin_salas.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$id_sala = limpiarDato($_GET['id_sala']);

try {
    $stmt = $conexion->prepare("SELECT nombre, imagen FROM salas WHERE id_sala = ?");
    $stmt->execute([$id_sala]);
    $sala = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sala) {
        $_SESSION['error'] = 'La sala que quieres eliminar no existe.';
        header('Location: ../vistas/admin_salas.php');
        exit();
    }

    // Una sala con módulos no se borra: se quedarían módulos (y sus puestos) sin sala.
    // Primero hay que borrar o mover sus módulos desde el CRUD de módulos
    $stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM modulos WHERE id_sala = ?");
    $stmt->execute([$id_sala]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fila['total'] > 0) {
        $_SESSION['error'] = 'No se puede eliminar ' . $sala['nombre'] . ': todavía tiene módulos (' . $fila['total'] . '). Bórralos o muévelos a otra sala antes.';
        header('Location: ../vistas/admin_salas.php');
        exit();
    }

    // Un solo DELETE: sin transacción
    $stmt = $conexion->prepare("DELETE FROM salas WHERE id_sala = ?");
    $stmt->execute([$id_sala]);
} catch (PDOException $e) {
    echo "Error al eliminar la sala: " . $e->getMessage();
    die();
}

// La fila ya no existe: borramos también su imagen del disco para no dejar basura
if (!empty($sala['imagen']) && file_exists('../uploads/salas/' . $sala['imagen'])) {
    unlink('../uploads/salas/' . $sala['imagen']);
}

$_SESSION['exito'] = 'Sala ' . $sala['nombre'] . ' eliminada.';
header('Location: ../vistas/admin_salas.php');
exit();
?>
