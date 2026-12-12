<?php
// PROCESO: CANCELAR RESERVA
// Se llama desde reservas.php tras el SweetAlert rojo: reserva_cancelar_proc.php?id_reserva=14
// Solo se cancelan las que aún no han empezado; la que está en curso acaba sola a su hora.

session_start();

$roles_permitidos = ['gamemaster'];
require_once '../includes/control_rol.php';

if (!isset($_GET['id_reserva'])) {
    header('Location: ../vistas/reservas.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$id_reserva = limpiarDato($_GET['id_reserva']);

// "Aún no ha empezado": un día futuro, o hoy con la hora de inicio por llegar
$condicion_futura = "(fecha > CURDATE() OR (fecha = CURDATE() AND hora_inicio > CURTIME()))";

try {
    $stmt = $conexion->prepare("SELECT id_reserva FROM reservas WHERE id_reserva = ? AND " . $condicion_futura);
    $stmt->execute([$id_reserva]);

    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'Esa reserva no existe o ya ha empezado: no se puede cancelar.';
        header('Location: ../vistas/reservas.php');
        exit();
    }

    // Un solo DELETE (repetimos la condición por si empieza justo entre las dos consultas)
    $stmt = $conexion->prepare("DELETE FROM reservas WHERE id_reserva = ? AND " . $condicion_futura);
    $stmt->execute([$id_reserva]);
} catch (PDOException $e) {
    echo "Error al cancelar la reserva: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Reserva cancelada.';
header('Location: ../vistas/reservas.php');
exit();
?>
