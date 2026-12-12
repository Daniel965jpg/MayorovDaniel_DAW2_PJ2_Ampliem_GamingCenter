<?php
// PROCESO: ELIMINAR MÓDULO
// Se llama desde admin_modulos.php tras el SweetAlert rojo: modulo_eliminar_proc.php?id_modulo=8

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_GET['id_modulo'])) {
    header('Location: ../vistas/admin_modulos.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
// Para saber si el módulo está Ocupat ahora mismo
require_once '../includes/estado_modulos.php';

$id_modulo = limpiarDato($_GET['id_modulo']);

if (!isset($modulos_estado[$id_modulo])) {
    $_SESSION['error'] = 'El módulo que quieres eliminar no existe.';
    header('Location: ../vistas/admin_modulos.php');
    exit();
}

$modulo = $modulos_estado[$id_modulo];

// Si hay gente jugando (ocupación directa o reserva en curso) no se puede borrar
if ($modulo['estado'] == 'ocupat') {
    $_SESSION['error'] = $modulo['nombre'] . ' está ocupado ahora mismo. Espera a que se libere para eliminarlo.';
    header('Location: ../vistas/admin_modulos.php');
    exit();
}

// Tres modificaciones encadenadas: o se hacen todas o ninguna
try {
    $conexion->beginTransaction();

    // 1. Sus puestos vuelven al almacén (no se borran: siguen siendo aparatos del local)
    $stmt1 = $conexion->prepare("UPDATE llocs SET id_modulo = NULL WHERE id_modulo = ?");
    $stmt1->execute([$id_modulo]);

    // 2. Las reservas que aún no han empezado se cancelan: el módulo deja de existir.
    //    Las pasadas se quedan en el histórico
    $sql = "DELETE FROM reservas
            WHERE id_modulo = ?
              AND (fecha > CURDATE() OR (fecha = CURDATE() AND hora_inicio > CURTIME()))";
    $stmt2 = $conexion->prepare($sql);
    $stmt2->execute([$id_modulo]);

    // 3. Borramos el módulo. Ocupaciones y reservas pasadas quedan con id_modulo NULL (ON DELETE SET NULL)
    $stmt3 = $conexion->prepare("DELETE FROM modulos WHERE id_modulo = ?");
    $stmt3->execute([$id_modulo]);

    $conexion->commit();
} catch (PDOException $e) {
    $conexion->rollBack();
    echo "Error al eliminar el módulo: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Módulo ' . $modulo['nombre'] . ' eliminado. Sus ' . count($modulo['llocs']) . ' puestos han vuelto al almacén.';
header('Location: ../vistas/admin_modulos.php');
exit();
?>
