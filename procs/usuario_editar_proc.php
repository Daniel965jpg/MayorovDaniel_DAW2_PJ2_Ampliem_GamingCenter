<?php
// PROCESO: EDITAR USUARIO
// Lo envía por POST el formulario de admin_usuario_form.php?id=... después de
// confirmar en el SweetAlert. La contraseña solo se cambia si se ha escrito una nueva.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_POST['id_usuario']) || !isset($_POST['username']) || !isset($_POST['nom_real']) || !isset($_POST['cognom_real']) || !isset($_POST['rol']) || !isset($_POST['password'])) {
    header('Location: ../vistas/admin_usuarios.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$id_usuario = limpiarDato($_POST['id_usuario']);
$username = limpiarDato($_POST['username']);
$nom_real = limpiarDato($_POST['nom_real']);
$cognom_real = limpiarDato($_POST['cognom_real']);
$rol = limpiarDato($_POST['rol']);
$password = $_POST['password'];

$volver = '../vistas/admin_usuario_form.php?id=' . $id_usuario;
$roles_validos = ['admin', 'gamemaster', 'gerent', 'manteniment'];

// Aquí la contraseña no es obligatoria
if (empty($id_usuario) || empty($username) || empty($nom_real) || empty($cognom_real) || empty($rol)) {
    $_SESSION['error'] = 'Usuario, nombre, apellido y rol son obligatorios.';
    header('Location: ' . $volver);
    exit();
}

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

if (!in_array($rol, $roles_validos)) {
    $_SESSION['error'] = 'El rol elegido no es válido.';
    header('Location: ' . $volver);
    exit();
}

// El admin no puede quitarse su propio rol: se quedaría sin acceso a esta zona
if ($id_usuario == $mi_id && $rol != 'admin') {
    $_SESSION['error'] = 'No puedes quitarte el rol de admin a ti mismo.';
    header('Location: ' . $volver);
    exit();
}

try {
    // El usuario a editar tiene que existir
    $stmt = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([$id_usuario]);
    if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'El usuario que quieres editar no existe.';
        header('Location: ../vistas/admin_usuarios.php');
        exit();
    }

    // El nombre de usuario no puede estar cogido por OTRO usuario (el suyo propio sí vale)
    $stmt = $conexion->prepare("SELECT id_usuario FROM usuarios WHERE username = ? AND id_usuario != ?");
    $stmt->execute([$username, $id_usuario]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'Ya existe otro usuario llamado ' . $username . '.';
        header('Location: ' . $volver);
        exit();
    }

    // Solo se ejecuta uno de los dos UPDATE, así que tampoco hace falta transacción
    if (empty($password)) {
        $stmt = $conexion->prepare("UPDATE usuarios SET username = ?, nom_real = ?, cognom_real = ?, rol = ? WHERE id_usuario = ?");
        $stmt->execute([$username, $nom_real, $cognom_real, $rol, $id_usuario]);
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conexion->prepare("UPDATE usuarios SET username = ?, nom_real = ?, cognom_real = ?, rol = ?, password = ? WHERE id_usuario = ?");
        $stmt->execute([$username, $nom_real, $cognom_real, $rol, $hash, $id_usuario]);
    }
} catch (PDOException $e) {
    echo "Error al editar el usuario: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Usuario ' . $username . ' actualizado.';
header('Location: ../vistas/admin_usuarios.php');
exit();
?>
