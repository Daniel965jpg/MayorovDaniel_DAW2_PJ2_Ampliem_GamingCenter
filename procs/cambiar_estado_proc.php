<?php
// PROCESO: OCUPAR / LIBERAR UN MÓDULO
// Se llama desde las tarjetas de sala.php y ocupados.php:
// cambiar_estado_proc.php?id_modulo=5&accion=ocupar (o accion=liberar)

session_start();

// Solo el gamemaster ocupa y libera. control_rol.php mira su rol en la BD y,
// si no es gamemaster (el admin tampoco), lo devuelve al panel con un aviso
$roles_permitidos = ['gamemaster'];
require_once '../includes/control_rol.php';

// Sin módulo o sin acción en la URL, al panel
if (!isset($_GET['id_modulo']) || !isset($_GET['accion'])) {
    header('Location: ../vistas/dashboard.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
// Con este include tenemos el estado actual de todos los módulos en $modulos_estado
require_once '../includes/estado_modulos.php';

$mi_id = $_SESSION['usuario'];
$id_modulo = limpiarDato($_GET['id_modulo']);
$accion = limpiarDato($_GET['accion']);

// Si el id no existe (escrito a mano en la URL), volvemos al panel
if (!isset($modulos_estado[$id_modulo])) {
    $_SESSION['error'] = 'El módulo que has pulsado no existe.';
    header('Location: ../vistas/dashboard.php');
    exit();
}

$modulo = $modulos_estado[$id_modulo];

// Decidimos a dónde volver: ocupados.php manda &desde=ocupados, si no volvemos a la sala
if (isset($_GET['desde']) && $_GET['desde'] == 'ocupados') {
    $volver = '../vistas/ocupados.php';
} else {
    $volver = '../vistas/sala.php?tipo=' . $modulo['tipo_sala'] . '&id_sala=' . $modulo['id_sala'];
}

if ($accion == 'ocupar') {
    // No se puede ocupar un módulo que ya está Ocupat (ocupación directa o reserva en curso)
    if ($modulo['estado'] == 'ocupat') {
        $_SESSION['error'] = 'Este módulo ya está ocupado.';
        header('Location: ' . $volver);
        exit();
    }

    // Y tiene que tener al menos un puesto operativo
    if ($modulo['operativos'] < 1) {
        $_SESSION['error'] = 'Este módulo no tiene ningún puesto operativo, no se puede ocupar.';
        header('Location: ' . $volver);
        exit();
    }

    // Una sola sentencia, así que no hace falta transacción
    try {
        $stmt = $conexion->prepare("INSERT INTO ocupaciones (id_modulo, id_usuario, fecha_inicio) VALUES (?, ?, NOW())");
        $stmt->execute([$id_modulo, $mi_id]);
    } catch (PDOException $e) {
        echo "Error al ocupar el módulo: " . $e->getMessage();
        die();
    }

    $_SESSION['exito'] = 'Has ocupado ' . $modulo['nombre'] . '.';
} elseif ($accion == 'liberar') {
    // Solo se libera una ocupación directa abierta; la reserva en curso acaba sola
    if ($modulo['origen'] != 'directa') {
        $_SESSION['error'] = 'Este módulo no tiene ninguna ocupación directa que liberar.';
        header('Location: ' . $volver);
        exit();
    }

    // Solo puede liberarlo el gamemaster que lo ocupó
    if ($modulo['responsable_id'] != $mi_id) {
        $_SESSION['error'] = 'Acceso denegado: Solo el Gamemaster que ocupó este módulo puede liberarlo';
        header('Location: ' . $volver);
        exit();
    }

    // Una sola sentencia, sin transacción. Llevamos también el id_usuario en el WHERE
    // para que solo pueda cerrar su propia ocupación
    try {
        $stmt = $conexion->prepare("UPDATE ocupaciones SET fecha_fin = NOW() WHERE id_modulo = ? AND id_usuario = ? AND fecha_fin IS NULL");
        $stmt->execute([$id_modulo, $mi_id]);
    } catch (PDOException $e) {
        echo "Error al liberar el módulo: " . $e->getMessage();
        die();
    }

    $_SESSION['exito'] = 'Has liberado ' . $modulo['nombre'] . '.';
} else {
    $_SESSION['error'] = 'Acción no válida.';
}

// Volvemos a la vista: así, al recargar, no se repite la acción
header('Location: ' . $volver);
exit();
?>
