<?php
// PROCESO: EDITAR MÓDULO
// Lo envía admin_modulo_form.php?id=... tras el SweetAlert de confirmación.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_POST['id_modulo']) || !isset($_POST['id_sala']) || !isset($_POST['nombre']) || !isset($_POST['tipo']) || !isset($_POST['capacidad'])) {
    header('Location: ../vistas/admin_modulos.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$id_modulo = limpiarDato($_POST['id_modulo']);
$id_sala = limpiarDato($_POST['id_sala']);
$nombre = limpiarDato($_POST['nombre']);
$tipo = limpiarDato($_POST['tipo']);
$capacidad = limpiarDato($_POST['capacidad']);

$volver = '../vistas/admin_modulo_form.php?id=' . $id_modulo;
$tipos_validos = ['solo', 'duo', 'squad', 'party'];

if (empty($id_modulo) || empty($id_sala) || empty($nombre) || empty($tipo) || empty($capacidad)) {
    $_SESSION['error'] = 'Todos los campos son obligatorios.';
    header('Location: ' . $volver);
    exit();
}

if (!preg_match('/^[A-Za-z0-9-]*$/', $nombre) || strlen($nombre) > 50) {
    $_SESSION['error'] = 'El nombre solo puede tener letras, números y guiones (máximo 50).';
    header('Location: ' . $volver);
    exit();
}

if (!in_array($tipo, $tipos_validos)) {
    $_SESSION['error'] = 'El tipo de módulo no es válido.';
    header('Location: ' . $volver);
    exit();
}

if (!preg_match('/^[0-9]+$/', $capacidad) || $capacidad < 1 || $capacidad > 50) {
    $_SESSION['error'] = 'La capacidad tiene que ser un número entre 1 y 50.';
    header('Location: ' . $volver);
    exit();
}

try {
    $stmt = $conexion->prepare("SELECT id_modulo FROM modulos WHERE id_modulo = ?");
    $stmt->execute([$id_modulo]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'El módulo que quieres editar no existe.';
        header('Location: ../vistas/admin_modulos.php');
        exit();
    }

    $stmt = $conexion->prepare("SELECT tipo FROM salas WHERE id_sala = ?");
    $stmt->execute([$id_sala]);
    $sala = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$sala) {
        $_SESSION['error'] = 'La sala elegida no existe.';
        header('Location: ' . $volver);
        exit();
    }

    // Si lo movemos de sala, sus puestos tienen que encajar en la nueva:
    // un módulo con PCs no puede acabar en una sala de consolas (ni al revés)
    if ($sala['tipo'] == 'consola') {
        $sql = "SELECT COUNT(*) AS total FROM llocs WHERE id_modulo = ? AND tipo_dispositivo = 'pc'";
    } else {
        $sql = "SELECT COUNT(*) AS total FROM llocs WHERE id_modulo = ? AND tipo_dispositivo != 'pc'";
    }
    $stmt = $conexion->prepare($sql);
    $stmt->execute([$id_modulo]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fila['total'] > 0 && $sala['tipo'] != 'mixta') {
        $_SESSION['error'] = 'Este módulo tiene puestos que no encajan en esa sala (' . $fila['total'] . '). Quítalos al almacén antes de moverlo.';
        header('Location: ' . $volver);
        exit();
    }

    // El nombre no puede tenerlo OTRO módulo
    $stmt = $conexion->prepare("SELECT id_modulo FROM modulos WHERE nombre = ? AND id_modulo != ?");
    $stmt->execute([$nombre, $id_modulo]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'Ya existe otro módulo llamado ' . $nombre . '.';
        header('Location: ' . $volver);
        exit();
    }

    // La capacidad no puede quedar por debajo de los puestos que ya tiene:
    // la BD diría que un Dúo con 3 puestos tiene capacidad 2
    $stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM llocs WHERE id_modulo = ?");
    $stmt->execute([$id_modulo]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($capacidad < $fila['total']) {
        $_SESSION['error'] = 'La capacidad no puede ser menor que los ' . $fila['total'] . ' puestos que ya tiene. Quita antes algún puesto.';
        header('Location: ' . $volver);
        exit();
    }

    // Un solo UPDATE: sin transacción
    $stmt = $conexion->prepare("UPDATE modulos SET id_sala = ?, nombre = ?, tipo = ?, capacidad = ? WHERE id_modulo = ?");
    $stmt->execute([$id_sala, $nombre, $tipo, $capacidad, $id_modulo]);
} catch (PDOException $e) {
    echo "Error al editar el módulo: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Módulo ' . $nombre . ' actualizado.';
header('Location: ../vistas/admin_modulos.php');
exit();
?>
