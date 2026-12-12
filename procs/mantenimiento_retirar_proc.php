<?php
// PROCESO: RETIRAR / AVERIAR UN PUESTO (Pas 8, punto 43 del guión)
// Se llama desde mantenimiento.php tras el SweetAlert: mantenimiento_retirar_proc.php?id_lloc=12
// El puesto pasa a averiat y sale al almacén (id_modulo = NULL).

session_start();

$roles_permitidos = ['manteniment'];
require_once '../includes/control_rol.php';

if (!isset($_GET['id_lloc'])) {
    header('Location: ../vistas/mantenimiento.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

$id_lloc = limpiarDato($_GET['id_lloc']);

try {
    $stmt = $conexion->prepare("SELECT nombre, id_modulo, estado FROM llocs WHERE id_lloc = ?");
    $stmt->execute([$id_lloc]);
    $lloc = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al buscar el puesto: " . $e->getMessage();
    die();
}

if (!$lloc) {
    $_SESSION['error'] = 'El puesto no existe.';
    header('Location: ../vistas/mantenimiento.php');
    exit();
}

if ($lloc['estado'] == 'averiat') {
    $_SESSION['error'] = $lloc['nombre'] . ' ya está marcado como averiado.';
    header('Location: ../vistas/mantenimiento.php');
    exit();
}

// Si su módulo está Ocupat (ocupación directa o reserva en curso) hay gente usándolo:
// no lo quitamos para no dejar un módulo ocupado con un puesto menos a mitad de partida
if (!empty($lloc['id_modulo']) && $modulos_estado[$lloc['id_modulo']]['estado'] == 'ocupat') {
    $_SESSION['error'] = 'No se puede retirar ' . $lloc['nombre'] . ': ' . $modulos_estado[$lloc['id_modulo']]['nombre'] . ' está en uso ahora mismo. Espera a que se libere.';
    header('Location: ../vistas/mantenimiento.php');
    exit();
}

// Un solo UPDATE: cambia el estado y lo saca al almacén a la vez, sin transacción
try {
    $stmt = $conexion->prepare("UPDATE llocs SET estado = 'averiat', id_modulo = NULL WHERE id_lloc = ? AND estado = 'operatiu'");
    $stmt->execute([$id_lloc]);
} catch (PDOException $e) {
    echo "Error al retirar el puesto: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = $lloc['nombre'] . ' retirado al almacén como averiado.';
header('Location: ../vistas/mantenimiento.php');
exit();
?>
