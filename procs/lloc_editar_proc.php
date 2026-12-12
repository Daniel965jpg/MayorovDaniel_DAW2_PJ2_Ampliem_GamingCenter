<?php
// PROCESO: EDITAR PUESTO (LLOC)
// Lo envía admin_lloc_form.php?id=... tras el SweetAlert de confirmación.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_POST['id_lloc']) || !isset($_POST['nombre']) || !isset($_POST['tipo_dispositivo']) || !isset($_POST['id_modulo']) || !isset($_POST['estado'])) {
    header('Location: ../vistas/admin_llocs.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

$id_lloc = limpiarDato($_POST['id_lloc']);
$nombre = limpiarDato($_POST['nombre']);
$tipo_dispositivo = limpiarDato($_POST['tipo_dispositivo']);
$id_modulo = limpiarDato($_POST['id_modulo']);
$estado = limpiarDato($_POST['estado']);

$volver = '../vistas/admin_lloc_form.php?id=' . $id_lloc;
$dispositivos_validos = ['pc', 'mando', 'vr', 'simulador'];
$estados_validos = ['operatiu', 'averiat'];

if (empty($id_lloc) || empty($nombre) || empty($tipo_dispositivo) || empty($estado)) {
    $_SESSION['error'] = 'El nombre, el dispositivo y el estado son obligatorios.';
    header('Location: ' . $volver);
    exit();
}

if (!preg_match('/^[A-Za-z0-9-]*$/', $nombre) || strlen($nombre) > 50) {
    $_SESSION['error'] = 'El nombre solo puede tener letras, números y guiones (máximo 50).';
    header('Location: ' . $volver);
    exit();
}

if (!in_array($tipo_dispositivo, $dispositivos_validos) || !in_array($estado, $estados_validos)) {
    $_SESSION['error'] = 'El dispositivo o el estado no son válidos.';
    header('Location: ' . $volver);
    exit();
}

try {
    // Dónde está ahora el puesto (para saber si lo estamos moviendo)
    $stmt = $conexion->prepare("SELECT id_modulo FROM llocs WHERE id_lloc = ?");
    $stmt->execute([$id_lloc]);
    $lloc = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$lloc) {
        $_SESSION['error'] = 'El puesto que quieres editar no existe.';
        header('Location: ../vistas/admin_llocs.php');
        exit();
    }

    $stmt = $conexion->prepare("SELECT id_lloc FROM llocs WHERE nombre = ? AND id_lloc != ?");
    $stmt->execute([$nombre, $id_lloc]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'Ya existe otro puesto llamado ' . $nombre . '.';
        header('Location: ' . $volver);
        exit();
    }
} catch (PDOException $e) {
    echo "Error al comprobar el puesto: " . $e->getMessage();
    die();
}

$modulo_actual = $lloc['id_modulo'];

if (empty($id_modulo)) {
    $id_modulo = null;
}

// Si el puesto está ahora en un módulo Ocupat, no se puede sacar de ahí ni marcarlo averiado:
// la gente está jugando con él
if (!empty($modulo_actual) && ($id_modulo != $modulo_actual || $estado == 'averiat')) {
    if ($modulos_estado[$modulo_actual]['estado'] == 'ocupat') {
        $_SESSION['error'] = 'Este puesto está en ' . $modulos_estado[$modulo_actual]['nombre'] . ', que está ocupado ahora mismo.';
        header('Location: ' . $volver);
        exit();
    }
}

if (!empty($id_modulo)) {
    if ($estado == 'averiat') {
        $_SESSION['error'] = 'Un puesto averiado tiene que quedarse en el almacén.';
        header('Location: ' . $volver);
        exit();
    }

    if (!isset($modulos_estado[$id_modulo])) {
        $_SESSION['error'] = 'El módulo elegido no existe.';
        header('Location: ' . $volver);
        exit();
    }

    // El aparato tiene que encajar en la sala del módulo (también si solo cambia el tipo)
    if (!dispositivoCompatible($tipo_dispositivo, $modulos_estado[$id_modulo]['tipo_sala'])) {
        $_SESSION['error'] = 'Ese dispositivo no es compatible con ' . $modulos_estado[$id_modulo]['sala'] . '.';
        header('Location: ' . $volver);
        exit();
    }

    // Solo comprobamos destino y capacidad si lo cambiamos de módulo
    if ($id_modulo != $modulo_actual) {
        $modulo = $modulos_estado[$id_modulo];

        if ($modulo['estado'] == 'ocupat') {
            $_SESSION['error'] = $modulo['nombre'] . ' está ocupado ahora mismo: no se le pueden cambiar los puestos.';
            header('Location: ' . $volver);
            exit();
        }

        if (count($modulo['llocs']) >= $modulo['capacidad']) {
            $_SESSION['error'] = $modulo['nombre'] . ' ya está lleno. Para ampliarlo usa "Gestionar puestos".';
            header('Location: ' . $volver);
            exit();
        }
    }
}

// Un solo UPDATE: sin transacción
try {
    $stmt = $conexion->prepare("UPDATE llocs SET nombre = ?, tipo_dispositivo = ?, id_modulo = ?, estado = ? WHERE id_lloc = ?");
    $stmt->execute([$nombre, $tipo_dispositivo, $id_modulo, $estado, $id_lloc]);
} catch (PDOException $e) {
    echo "Error al editar el puesto: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Puesto ' . $nombre . ' actualizado.';
header('Location: ../vistas/admin_llocs.php');
exit();
?>
