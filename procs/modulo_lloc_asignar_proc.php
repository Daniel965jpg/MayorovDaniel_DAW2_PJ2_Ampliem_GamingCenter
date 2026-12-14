<?php
// PROCESO: AÑADIR UN PUESTO DEL ALMACÉN A UN MÓDULO (Pas 6 del guión)
// Llega por POST desde admin_modulo_llocs.php (volver=modulo) o desde el inventario (volver=llocs).
// Si el módulo ya estaba en su capacidad, se permite igualmente y la capacidad sube
// al número real de puestos, para que la BD no diga "Dúo de 2" teniendo 3 puestos.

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

// Puestos que tendrá el módulo contando el nuevo
$nuevo_total = count($modulo['llocs']) + 1;

if ($nuevo_total > $modulo['capacidad']) {
    // Se pasa de su capacidad: movemos el puesto Y subimos la capacidad.
    // Son dos modificaciones que van juntas, así que van en transacción
    try {
        $conexion->beginTransaction();

        $stmt1 = $conexion->prepare("UPDATE llocs SET id_modulo = ? WHERE id_lloc = ?");
        $stmt1->execute([$id_modulo, $id_lloc]);

        $stmt2 = $conexion->prepare("UPDATE modulos SET capacidad = ? WHERE id_modulo = ?");
        $stmt2->execute([$nuevo_total, $id_modulo]);

        $conexion->commit();
    } catch (PDOException $e) {
        $conexion->rollBack();
        echo "Error al añadir el puesto: " . $e->getMessage();
        die();
    }
} else {
    // Todavía cabe: un solo UPDATE, sin transacción
    try {
        $stmt = $conexion->prepare("UPDATE llocs SET id_modulo = ? WHERE id_lloc = ?");
        $stmt->execute([$id_modulo, $id_lloc]);
    } catch (PDOException $e) {
        echo "Error al añadir el puesto: " . $e->getMessage();
        die();
    }
}

if ($nuevo_total > $modulo['capacidad']) {
    $_SESSION['exito'] = $lloc['nombre'] . ' añadido a ' . $modulo['nombre'] . '. Capacidad ampliada de ' . $modulo['capacidad'] . ' a ' . $nuevo_total . '.';
} else {
    $_SESSION['exito'] = $lloc['nombre'] . ' añadido a ' . $modulo['nombre'] . '.';
}
header('Location: ' . $volver);
exit();
?>
