<?php
// PROCESO: EDITAR SALA
// Lo envía admin_sala_form.php?id=... después del SweetAlert de confirmación.
// Si llega una imagen nueva, se sube, se guarda su nombre y se borra la anterior del disco.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_POST['id_sala']) || !isset($_POST['nombre']) || !isset($_POST['tipo'])) {
    header('Location: ../vistas/admin_salas.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$id_sala = limpiarDato($_POST['id_sala']);
$nombre = limpiarDato($_POST['nombre']);
$tipo = limpiarDato($_POST['tipo']);

$volver = '../vistas/admin_sala_form.php?id=' . $id_sala;
$tipos_validos = ['pc', 'consola', 'vip', 'mixta'];
$extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp'];

if (empty($id_sala) || empty($nombre) || empty($tipo)) {
    $_SESSION['error'] = 'El nombre y el tipo son obligatorios.';
    header('Location: ' . $volver);
    exit();
}

if (mb_strlen($nombre) > 50) {
    $_SESSION['error'] = 'El nombre no puede pasar de 50 caracteres.';
    header('Location: ' . $volver);
    exit();
}

if (!in_array($tipo, $tipos_validos)) {
    $_SESSION['error'] = 'El tipo de sala no es válido.';
    header('Location: ' . $volver);
    exit();
}

try {
    // Necesitamos la imagen que tiene ahora para poder borrarla si la cambian
    $stmt = $conexion->prepare("SELECT imagen, tipo FROM salas WHERE id_sala = ?");
    $stmt->execute([$id_sala]);
    $sala = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sala) {
        $_SESSION['error'] = 'La sala que quieres editar no existe.';
        header('Location: ../vistas/admin_salas.php');
        exit();
    }

    // Si cambia el tipo, los puestos de sus módulos tienen que seguir encajando:
    // una sala con PCs no puede pasar a ser de consolas (ni al revés). A 'mixta' sí, ahí cabe todo
    if ($tipo != $sala['tipo'] && $tipo != 'mixta') {
        if ($tipo == 'consola') {
            $sql = "SELECT COUNT(*) AS total FROM llocs
                    WHERE tipo_dispositivo = 'pc' AND id_modulo IN (SELECT id_modulo FROM modulos WHERE id_sala = ?)";
        } else {
            $sql = "SELECT COUNT(*) AS total FROM llocs
                    WHERE tipo_dispositivo != 'pc' AND id_modulo IN (SELECT id_modulo FROM modulos WHERE id_sala = ?)";
        }
        $stmt = $conexion->prepare($sql);
        $stmt->execute([$id_sala]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($fila['total'] > 0) {
            $_SESSION['error'] = 'No se puede cambiar el tipo: la sala tiene puestos que no encajan (' . $fila['total'] . '). Quítalos al almacén antes.';
            header('Location: ' . $volver);
            exit();
        }
    }

    // El nombre no puede tenerlo OTRA sala (el suyo propio sí vale)
    $stmt = $conexion->prepare("SELECT id_sala FROM salas WHERE nombre = ? AND id_sala != ?");
    $stmt->execute([$nombre, $id_sala]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'Ya existe otra sala con ese nombre.';
        header('Location: ' . $volver);
        exit();
    }
} catch (PDOException $e) {
    echo "Error al comprobar la sala: " . $e->getMessage();
    die();
}

// Imagen nueva (opcional). Si se queda vacía, se mantiene la actual
$imagen_nueva = '';

if (!empty($_FILES['imagen']['name'])) {
    $array_fichero = explode('.', $_FILES['imagen']['name']);
    $extension = strtolower(end($array_fichero));

    if (!in_array($extension, $extensiones_permitidas)) {
        $_SESSION['error'] = 'La imagen tiene que ser JPG, JPEG, PNG o WEBP.';
        header('Location: ' . $volver);
        exit();
    }

    if ($_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        if ($_FILES['imagen']['size'] > 2 * 1024 * 1024) {
            $_SESSION['error'] = 'La imagen no puede pasar de 2 MB.';
            header('Location: ' . $volver);
            exit();
        }

        // La extensión se puede falsear, así que miramos que de verdad sea una imagen
        if (getimagesize($_FILES['imagen']['tmp_name']) === false) {
            $_SESSION['error'] = 'El archivo no es una imagen válida.';
            header('Location: ' . $volver);
            exit();
        }

        $imagen_nueva = uniqid('sala_') . '.' . $extension;

        if (!move_uploaded_file($_FILES['imagen']['tmp_name'], '../uploads/salas/' . $imagen_nueva)) {
            $_SESSION['error'] = 'No se ha podido guardar la imagen en el servidor.';
            header('Location: ' . $volver);
            exit();
        }
    } else {
        switch ($_FILES['imagen']['error']) {
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                $_SESSION['error'] = 'La imagen no puede pasar de 2 MB.';
                break;
            case UPLOAD_ERR_PARTIAL:
                $_SESSION['error'] = 'La imagen no se ha subido entera, prueba otra vez.';
                break;
            default:
                $_SESSION['error'] = 'Error al subir la imagen.';
                break;
        }
        header('Location: ' . $volver);
        exit();
    }
}

// Solo se ejecuta uno de los dos UPDATE, así que sin transacción
try {
    if (empty($imagen_nueva)) {
        $stmt = $conexion->prepare("UPDATE salas SET nombre = ?, tipo = ? WHERE id_sala = ?");
        $stmt->execute([$nombre, $tipo, $id_sala]);
    } else {
        $stmt = $conexion->prepare("UPDATE salas SET nombre = ?, tipo = ?, imagen = ? WHERE id_sala = ?");
        $stmt->execute([$nombre, $tipo, $imagen_nueva, $id_sala]);
    }
} catch (PDOException $e) {
    echo "Error al editar la sala: " . $e->getMessage();
    die();
}

// La imagen vieja se borra al final, cuando el UPDATE ya ha ido bien:
// así la sala nunca se queda apuntando a un archivo que ya no existe
if (!empty($imagen_nueva) && !empty($sala['imagen']) && file_exists('../uploads/salas/' . $sala['imagen'])) {
    unlink('../uploads/salas/' . $sala['imagen']);
}

$_SESSION['exito'] = 'Sala ' . $nombre . ' actualizada.';
header('Location: ../vistas/admin_salas.php');
exit();
?>
