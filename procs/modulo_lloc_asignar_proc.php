<?php
// PROCESO: AÑADIR UN PUESTO DEL ALMACÉN A UN MÓDULO (Pas 6 del guión)
// Llega por POST desde admin_modulo_llocs.php (volver=modulo) o desde el inventario (volver=llocs).
// Si el módulo ya estaba en su capacidad, se permite igualmente y la capacidad sube
// con GREATEST para que la BD no diga "Dúo de 2" teniendo 3 puestos.

session_start();

$roles_permitidos = ['admin', 'gamemaster'];
require_once '../includes/control_rol.php';

if (!isset($_POST['id_modulo']) || !isset($_POST['id_lloc'])) {
    header('Location: ../vistas/dashboard.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

$id_modulo = limpiarDato($_POST['id_modulo']);
$id_lloc = limpiarDato($_POST['id_lloc']);

// A dónde volvemos al terminar
if (isset($_POST['volver']) && $_POST['volver'] == 'llocs') {
    $volver = '../vistas/admin_llocs.php';
} else {
    $volver = '../vistas/admin_modulo_llocs.php?id=' . $id_modulo;
}

if (empty($id_modulo) || !isset($modulos_estado[$id_modulo])) {
    $_SESSION['error'] = 'Elige un módulo de destino válido.';
    header('Location: ' . $volver);
    exit();
}

$modulo = $modulos_estado[$id_modulo];

// Con gente jugando no se cambian los puestos del módulo
if ($modulo['estado'] == 'ocupat') {
    $_SESSION['error'] = $modulo['nombre'] . ' está ocupado ahora mismo: no se le pueden añadir puestos.';
    header('Location: ' . $volver);
    exit();
}

try {
    // Solo vale un puesto del almacén y operativo: nunca se roba uno de otro módulo
    $stmt = $conexion->prepare("SELECT nombre, tipo_dispositivo FROM llocs WHERE id_lloc = ? AND id_modulo IS NULL AND estado = 'operatiu'");
    $stmt->execute([$id_lloc]);
    $lloc = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al comprobar el puesto: " . $e->getMessage();
    die();
}

if (!$lloc) {
    $_SESSION['error'] = 'Ese puesto ya no está libre en el almacén (o está averiado).';
    header('Location: ' . $volver);
    exit();
}

// Un mando no puede ir a una sala de PC ni un PC a una de consolas
if (!dispositivoCompatible($lloc['tipo_dispositivo'], $modulo['tipo_sala'])) {
    $_SESSION['error'] = $lloc['nombre'] . ' no es compatible con ' . $modulo['sala'] . '.';
    header('Location: ' . $volver);
    exit();
}

$nuevo_total = count($modulo['llocs']) + 1;

// Dos modificaciones que van juntas: mover el puesto y ajustar la capacidad
try {
    $conexion->beginTransaction();

    // 1. El puesto entra en el módulo. Repetimos las condiciones en el WHERE por si otro
    //    usuario lo ha cogido justo ahora: en ese caso rowCount() da 0 y deshacemos
    $stmt1 = $conexion->prepare("UPDATE llocs SET id_modulo = ? WHERE id_lloc = ? AND id_modulo IS NULL AND estado = 'operatiu'");
    $stmt1->execute([$id_modulo, $id_lloc]);

    if ($stmt1->rowCount() != 1) {
        $conexion->rollBack();
        $_SESSION['error'] = 'Otro usuario acaba de mover ese puesto. Prueba con otro.';
        header('Location: ' . $volver);
        exit();
    }

    // 2. GREATEST se queda con el mayor de los dos: si cabía, la capacidad no cambia;
    //    si se ha pasado, sube hasta el número real de puestos
    $sql = "UPDATE modulos
            SET capacidad = GREATEST(capacidad, (SELECT COUNT(*) FROM llocs WHERE id_modulo = ?))
            WHERE id_modulo = ?";
    $stmt2 = $conexion->prepare($sql);
    $stmt2->execute([$id_modulo, $id_modulo]);

    $conexion->commit();
} catch (PDOException $e) {
    $conexion->rollBack();
    echo "Error al añadir el puesto: " . $e->getMessage();
    die();
}

if ($nuevo_total > $modulo['capacidad']) {
    $_SESSION['exito'] = $lloc['nombre'] . ' añadido a ' . $modulo['nombre'] . '. Capacidad ampliada de ' . $modulo['capacidad'] . ' a ' . $nuevo_total . '.';
} else {
    $_SESSION['exito'] = $lloc['nombre'] . ' añadido a ' . $modulo['nombre'] . '.';
}
header('Location: ' . $volver);
exit();
?>
