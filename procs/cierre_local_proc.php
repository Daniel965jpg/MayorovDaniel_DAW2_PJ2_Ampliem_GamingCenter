<?php
// PROCESO: CIERRE DE LOCAL
// Se llama desde el botón "Cierre de Local" de ocupados.php y cierra todas las ocupaciones abiertas.

session_start();

// Esconder el botón no basta: la URL se puede escribir a mano, por eso se comprueba el rol
$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';

// El estado no se guarda en el módulo, así que basta un UPDATE (sin transacción).
// Las reservas en curso no se tocan: acaban solas al terminar su franja
try {
    $stmt = $conexion->prepare("UPDATE ocupaciones SET fecha_fin = NOW() WHERE fecha_fin IS NULL");
    $stmt->execute();
    $total_cerradas = $stmt->rowCount();
} catch (PDOException $e) {
    echo "Error en el cierre de local: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Cierre de local hecho: se han liberado ' . $total_cerradas . ' módulos.';
header('Location: ../vistas/ocupados.php');
exit();
?>
