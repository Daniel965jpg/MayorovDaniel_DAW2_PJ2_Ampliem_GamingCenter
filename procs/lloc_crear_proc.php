<?php
// PROCESO: CREAR PUESTO (LLOC)
// Lo envía admin_lloc_form.php (modo crear). Puede nacer en el almacén o ya dentro de un módulo.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_POST['nombre']) || !isset($_POST['tipo_dispositivo']) || !isset($_POST['id_modulo']) || !isset($_POST['estado'])) {
    header('Location: ../vistas/admin_llocs.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

$nombre = limpiarDato($_POST['nombre']);
$tipo_dispositivo = limpiarDato($_POST['tipo_dispositivo']);
$id_modulo = limpiarDato($_POST['id_modulo']);
$estado = limpiarDato($_POST['estado']);

$volver = '../vistas/admin_lloc_form.php';
$dispositivos_validos = ['pc', 'mando', 'vr', 'simulador'];
$estados_validos = ['operatiu', 'averiat'];

if (empty($nombre) || empty($tipo_dispositivo) || empty($estado)) {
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

// Sin módulo = almacén: en la BD va NULL, no un texto vacío
if (empty($id_modulo)) {
    $id_modulo = null;
} else {
    if (!isset($modulos_estado[$id_modulo])) {
        $_SESSION['error'] = 'El módulo elegido no existe.';
        header('Location: ' . $volver);
        exit();
    }

    $modulo = $modulos_estado[$id_modulo];

    if ($estado == 'averiat') {
        $_SESSION['error'] = 'Un puesto averiado tiene que quedarse en el almacén.';
        header('Location: ' . $volver);
        exit();
    }

    if ($modulo['estado'] == 'ocupat') {
        $_SESSION['error'] = $modulo['nombre'] . ' está ocupado ahora mismo: no se le pueden cambiar los puestos.';
        header('Location: ' . $volver);
        exit();
    }

    // El aparato tiene que encajar en la sala del módulo (PC en pc/vip; el resto en consola)
    if (!dispositivoCompatible($tipo_dispositivo, $modulo['tipo_sala'])) {
        $_SESSION['error'] = 'Ese dispositivo no es compatible con ' . $modulo['sala'] . '.';
        header('Location: ' . $volver);
        exit();
    }

    // Desde aquí se respeta la capacidad; ampliarla es cosa de "Gestionar puestos"
    if (count($modulo['llocs']) >= $modulo['capacidad']) {
        $_SESSION['error'] = $modulo['nombre'] . ' ya está lleno. Para ampliarlo usa "Gestionar puestos".';
        header('Location: ' . $volver);
        exit();
    }
}

try {
    $stmt = $conexion->prepare("SELECT id_lloc FROM llocs WHERE nombre = ?");
    $stmt->execute([$nombre]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'Ya existe un puesto llamado ' . $nombre . '.';
        header('Location: ' . $volver);
        exit();
    }

    // Un solo INSERT: sin transacción
    $stmt = $conexion->prepare("INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES (?, ?, ?, ?)");
    $stmt->execute([$id_modulo, $nombre, $tipo_dispositivo, $estado]);
} catch (PDOException $e) {
    echo "Error al crear el puesto: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Puesto ' . $nombre . ' creado.';
header('Location: ../vistas/admin_llocs.php');
exit();
?>
