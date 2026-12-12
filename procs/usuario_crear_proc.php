<?php
// PROCESO: CREAR USUARIO
// Lo envía por POST el formulario de admin_usuario_form.php (modo crear).

session_start();

// Solo el admin. control_rol.php mira el rol en la BD, no en la sesión
$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_POST['username']) || !isset($_POST['nom_real']) || !isset($_POST['cognom_real']) || !isset($_POST['rol']) || !isset($_POST['password'])) {
    header('Location: ../vistas/admin_usuarios.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$username = limpiarDato($_POST['username']);
$nom_real = limpiarDato($_POST['nom_real']);
$cognom_real = limpiarDato($_POST['cognom_real']);
$rol = limpiarDato($_POST['rol']);
// La contraseña no pasa por limpiarDato: se encripta tal cual la ha escrito
$password = $_POST['password'];

$volver = '../vistas/admin_usuario_form.php';
$roles_validos = ['admin', 'gamemaster', 'gerent', 'manteniment'];

// Al crear, todos los campos son obligatorios (también la contraseña)
if (empty($username) || empty($nom_real) || empty($cognom_real) || empty($rol) || empty($password)) {
    $_SESSION['error'] = 'Todos los campos son obligatorios.';
    header('Location: ' . $volver);
    exit();
}

// El usuario se usa para entrar, así que solo letras, números y guion bajo
if (!preg_match('/^[a-zA-Z0-9_]*$/', $username)) {
    $_SESSION['error'] = 'El usuario solo puede tener letras, números y guion bajo.';
    header('Location: ' . $volver);
    exit();
}

if (strlen($username) > 30 || mb_strlen($nom_real) > 50 || mb_strlen($cognom_real) > 80) {
    $_SESSION['error'] = 'Algún campo es demasiado largo.';
    header('Location: ' . $volver);
    exit();
}

// El select se puede modificar desde el navegador: comprobamos que el rol sea uno de los 4
if (!in_array($rol, $roles_validos)) {
    $_SESSION['error'] = 'El rol elegido no es válido.';
    header('Location: ' . $volver);
    exit();
}

try {
    // ¿Ya hay alguien con ese usuario?
    $stmt = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'Ya existe un usuario llamado ' . $username . '.';
        header('Location: ' . $volver);
        exit();
    }

    // Un solo INSERT, así que sin transacción
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $conexion->prepare("INSERT INTO usuarios (username, password, nom_real, cognom_real, rol) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$username, $hash, $nom_real, $cognom_real, $rol]);
} catch (PDOException $e) {
    echo "Error al crear el usuario: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Usuario ' . $username . ' creado.';
header('Location: ../vistas/admin_usuarios.php');
exit();
?>
