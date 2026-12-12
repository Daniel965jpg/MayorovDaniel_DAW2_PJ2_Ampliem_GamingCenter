<?php
// PROCESO: ELIMINAR USUARIO (BORRADO FÍSICO)
// Se llama desde el botón Eliminar de admin_usuarios.php, después del SweetAlert rojo:
// usuario_eliminar_proc.php?id_usuario=5

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_GET['id_usuario'])) {
    header('Location: ../vistas/admin_usuarios.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];
$id_usuario = limpiarDato($_GET['id_usuario']);

// 1. El admin no se puede borrar a sí mismo (aunque escriba su id a mano en la URL)
if ($id_usuario == $mi_id) {
    $_SESSION['error'] = 'No puedes eliminar tu propio usuario.';
    header('Location: ../vistas/admin_usuarios.php');
    exit();
}

try {
    // Miramos que exista y nos guardamos el nombre para el mensaje final
    $stmt = $conexion->prepare("SELECT username FROM usuarios WHERE id_usuario = ?");
    $stmt->execute([$id_usuario]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al buscar el usuario: " . $e->getMessage();
    die();
}

if (!$usuario) {
    $_SESSION['error'] = 'El usuario que quieres eliminar no existe.';
    header('Location: ../vistas/admin_usuarios.php');
    exit();
}

// Son tres modificaciones encadenadas: o se hacen las tres o ninguna
try {
    $conexion->beginTransaction();

    // 2. Sus reservas que todavía no han empezado se borran: ya no hay nadie que las atienda.
    //    Las pasadas (y la que esté en curso) se quedan para el histórico
    $sql = "DELETE FROM reservas
            WHERE id_usuario = ?
              AND (fecha > CURDATE() OR (fecha = CURDATE() AND hora_inicio > CURTIME()))";
    $stmt1 = $conexion->prepare($sql);
    $stmt1->execute([$id_usuario]);

    // 3. Si tenía módulos ocupados, los cerramos ahora para que no se queden ocupados para siempre
    $stmt2 = $conexion->prepare("UPDATE ocupaciones SET fecha_fin = NOW() WHERE id_usuario = ? AND fecha_fin IS NULL");
    $stmt2->execute([$id_usuario]);

    // 4. Borrado físico. Lo que queda en ocupaciones y reservas pasa a id_usuario NULL
    //    por el ON DELETE SET NULL. El "!= ?" con mi id es una segunda protección
    $stmt3 = $conexion->prepare("DELETE FROM usuarios WHERE id_usuario = ? AND id_usuario != ?");
    $stmt3->execute([$id_usuario, $mi_id]);

    $conexion->commit();
} catch (PDOException $e) {
    $conexion->rollBack();
    echo "Error al eliminar el usuario: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Usuario ' . $usuario['username'] . ' eliminado.';
header('Location: ../vistas/admin_usuarios.php');
exit();
?>
