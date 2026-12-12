<?php
// PROCESO: CREAR MÓDULO
// Lo envía admin_modulo_form.php (modo crear). El módulo nace vacío: los puestos
// se le añaden luego desde "Gestionar puestos" o desde el inventario.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_POST['id_sala']) || !isset($_POST['nombre']) || !isset($_POST['tipo']) || !isset($_POST['capacidad'])) {
    header('Location: ../vistas/admin_modulos.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$id_sala = limpiarDato($_POST['id_sala']);
$nombre = limpiarDato($_POST['nombre']);
$tipo = limpiarDato($_POST['tipo']);
$capacidad = limpiarDato($_POST['capacidad']);

$volver = '../vistas/admin_modulo_form.php';
$tipos_validos = ['solo', 'duo', 'squad', 'party'];

if (empty($id_sala) || empty($nombre) || empty($tipo) || empty($capacidad)) {
    $_SESSION['error'] = 'Todos los campos son obligatorios.';
    header('Location: ' . $volver);
    exit();
}

// Nombre tipo S1-DUO-3: letras, números y guiones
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

// Solo cifras (así no cuela "2.5" ni "-1") y entre 1 y 50
if (!preg_match('/^[0-9]+$/', $capacidad) || $capacidad < 1 || $capacidad > 50) {
    $_SESSION['error'] = 'La capacidad tiene que ser un número entre 1 y 50.';
    header('Location: ' . $volver);
    exit();
}

try {
    // La sala tiene que existir (el select se puede manipular)
    $stmt = $conexion->prepare("SELECT id_sala FROM salas WHERE id_sala = ?");
    $stmt->execute([$id_sala]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'La sala elegida no existe.';
        header('Location: ' . $volver);
        exit();
    }

    $stmt = $conexion->prepare("SELECT id_modulo FROM modulos WHERE nombre = ?");
    $stmt->execute([$nombre]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'Ya existe un módulo llamado ' . $nombre . '.';
        header('Location: ' . $volver);
        exit();
    }

    // Un solo INSERT: sin transacción
    $stmt = $conexion->prepare("INSERT INTO modulos (id_sala, nombre, tipo, capacidad) VALUES (?, ?, ?, ?)");
    $stmt->execute([$id_sala, $nombre, $tipo, $capacidad]);
} catch (PDOException $e) {
    echo "Error al crear el módulo: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Módulo ' . $nombre . ' creado. Ahora puedes añadirle puestos desde "Puestos".';
header('Location: ../vistas/admin_modulos.php');
exit();
?>
