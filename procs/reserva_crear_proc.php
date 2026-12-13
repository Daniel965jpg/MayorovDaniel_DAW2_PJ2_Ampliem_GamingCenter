<?php
// PROCESO: CREAR RESERVA (puntos 28-30 del guión)
// Lo envía el formulario de reservas.php. Antes del INSERT comprobamos que la reserva sea viable:
// franja válida, nada en el pasado, módulo con puestos operativos y sin solaparse con nada.

session_start();

// 1. Solo el gamemaster reserva (rol leído de la BD)
$roles_permitidos = ['gamemaster'];
require_once '../includes/control_rol.php';

if (!isset($_POST['id_modulo']) || !isset($_POST['fecha']) || !isset($_POST['hora_inicio']) || !isset($_POST['hora_fin'])) {
    header('Location: ../vistas/reservas.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

$mi_id = $_SESSION['usuario'];
$id_modulo = limpiarDato($_POST['id_modulo']);
$fecha = limpiarDato($_POST['fecha']);
$hora_inicio = limpiarDato($_POST['hora_inicio']);
$hora_fin = limpiarDato($_POST['hora_fin']);

// Si algo falla volvemos al formulario con el módulo ya elegido
$volver = '../vistas/reservas.php?id_modulo=' . $id_modulo;

if (empty($id_modulo) || empty($fecha) || empty($hora_inicio) || empty($hora_fin)) {
    $_SESSION['error'] = 'Elige módulo, día, hora de inicio y hora de fin.';
    header('Location: ' . $volver);
    exit();
}

// Formatos que mandan los input date (2026-12-20) y time (17:00)
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) || !preg_match('/^\d{2}:\d{2}$/', $hora_inicio) || !preg_match('/^\d{2}:\d{2}$/', $hora_fin)) {
    $_SESSION['error'] = 'La fecha o las horas no tienen un formato válido.';
    header('Location: ' . $volver);
    exit();
}

// El formato puede estar bien y el día no existir (2026-02-31) o la hora pasarse (25:00)
$partes_fecha = explode('-', $fecha);
if (!checkdate($partes_fecha[1], $partes_fecha[2], $partes_fecha[0]) || $hora_inicio > '23:59' || $hora_fin > '23:59') {
    $_SESSION['error'] = 'La fecha o las horas no existen.';
    header('Location: ' . $volver);
    exit();
}

// 2. La franja tiene que tener sentido. Con el formato HH:MM, comparar como texto funciona
if ($hora_fin <= $hora_inicio) {
    $_SESSION['error'] = 'La hora de fin tiene que ser posterior a la de inicio.';
    header('Location: ' . $volver);
    exit();
}

if (!isset($modulos_estado[$id_modulo])) {
    $_SESSION['error'] = 'El módulo elegido no existe.';
    header('Location: ../vistas/reservas.php');
    exit();
}

$modulo = $modulos_estado[$id_modulo];

// 3. Sin ningún puesto operativo no hay nada que reservar
if ($modulo['operativos'] < 1) {
    $_SESSION['error'] = $modulo['nombre'] . ' no tiene ningún puesto operativo: no se puede reservar.';
    header('Location: ' . $volver);
    exit();
}

try {
    // 4. Nada en el pasado. Hoy y la hora actual nos los da MySQL, como en los estados
    $stmt = $conexion->prepare("SELECT CURDATE() AS hoy, TIME_FORMAT(CURTIME(), '%H:%i') AS ahora");
    $stmt->execute();
    $reloj = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fecha < $reloj['hoy']) {
        $_SESSION['error'] = 'No se puede reservar un día que ya ha pasado.';
        header('Location: ' . $volver);
        exit();
    }

    if ($fecha == $reloj['hoy'] && $hora_inicio <= $reloj['ahora']) {
        $_SESSION['error'] = 'Para hoy la reserva tiene que empezar después de las ' . $reloj['ahora'] . '.';
        header('Location: ' . $volver);
        exit();
    }

    // 5. Solape: dos franjas se pisan si la que ya existe empieza antes de que acabe la nueva
    //    y acaba después de que empiece la nueva (16:00-18:00 bloquea 17:00-19:00 y 15:00-16:30)
    $sql = "SELECT COUNT(*) AS total FROM reservas
            WHERE id_modulo = ? AND fecha = ? AND hora_inicio < ? AND hora_fin > ?";
    $stmt = $conexion->prepare($sql);
    $stmt->execute([$id_modulo, $fecha, $hora_fin, $hora_inicio]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fila['total'] > 0) {
        $_SESSION['error'] = $modulo['nombre'] . ' ya tiene una reserva que se cruza con ' . $hora_inicio . '–' . $hora_fin . ' ese día.';
        header('Location: ' . $volver);
        exit();
    }

    // 6. Si es para hoy y ahora hay una ocupación directa abierta, no sabemos cuándo acabará:
    //    lo bloqueamos para no prometer un módulo que puede seguir ocupado
    if ($fecha == $reloj['hoy'] && $modulo['origen'] == 'directa') {
        $_SESSION['error'] = $modulo['nombre'] . ' tiene una ocupación directa abierta desde las ' . $modulo['desde'] . '. Libéralo antes o reserva otro día.';
        header('Location: ' . $volver);
        exit();
    }

    // Un solo INSERT: sin transacción
    $stmt = $conexion->prepare("INSERT INTO reservas (id_modulo, id_usuario, fecha, hora_inicio, hora_fin) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$id_modulo, $mi_id, $fecha, $hora_inicio, $hora_fin]);
} catch (PDOException $e) {
    echo "Error al crear la reserva: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Reserva de ' . $modulo['nombre'] . ' el ' . date('d/m/Y', strtotime($fecha)) . ' de ' . $hora_inicio . ' a ' . $hora_fin . ' guardada.';
header('Location: ../vistas/reservas.php');
exit();
?>
