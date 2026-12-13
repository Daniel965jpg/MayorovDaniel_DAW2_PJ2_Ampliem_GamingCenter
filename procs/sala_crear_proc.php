<?php
// PROCESO: CREAR SALA
// Lo envía admin_sala_form.php (modo crear). La imagen es opcional:
// si llega, se valida, se renombra y se mueve a uploads/salas/.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

if (!isset($_POST['nombre']) || !isset($_POST['tipo'])) {
    header('Location: ../vistas/admin_salas.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$nombre = limpiarDato($_POST['nombre']);
$tipo = limpiarDato($_POST['tipo']);

$volver = '../vistas/admin_sala_form.php';
$tipos_validos = ['pc', 'consola', 'vip', 'mixta'];
$extensiones_permitidas = ['jpg', 'jpeg', 'png', 'webp'];

// 1. Validamos los datos de texto antes de tocar ningún archivo
if (empty($nombre) || empty($tipo)) {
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
    // El nombre es UNIQUE en la BD: avisamos antes de que salte el error de MySQL
    $stmt = $conexion->prepare("SELECT id_sala FROM salas WHERE nombre = ?");
    $stmt->execute([$nombre]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        $_SESSION['error'] = 'Ya existe una sala con ese nombre.';
        header('Location: ' . $volver);
        exit();
    }
} catch (PDOException $e) {
    echo "Error al comprobar la sala: " . $e->getMessage();
    die();
}

// 2. Imagen (opcional). Si no se sube, la sala se guarda con imagen NULL
$imagen_nueva = null;

if (!empty($_FILES['imagen']['name'])) {
    // explode + end: nos quedamos con lo que hay tras el último punto
    $array_fichero = explode('.', $_FILES['imagen']['name']);
    $extension = strtolower(end($array_fichero));

    if (!in_array($extension, $extensiones_permitidas)) {
        $_SESSION['error'] = 'La imagen tiene que ser JPG, JPEG, PNG o WEBP.';
        header('Location: ' . $volver);
        exit();
    }

    if ($_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
        // Comprobamos el tamaño también aquí: el MAX_FILE_SIZE del formulario se puede quitar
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

        // Nombre siempre nuevo: dos salas nunca se pisan aunque suban "foto.jpg"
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

// 3. Un solo INSERT: sin transacción. En la BD solo va el nombre del archivo
try {
    $stmt = $conexion->prepare("INSERT INTO salas (nombre, tipo, imagen) VALUES (?, ?, ?)");
    $stmt->execute([$nombre, $tipo, $imagen_nueva]);
} catch (PDOException $e) {
    echo "Error al crear la sala: " . $e->getMessage();
    die();
}

$_SESSION['exito'] = 'Sala ' . $nombre . ' creada.';
header('Location: ../vistas/admin_salas.php');
exit();
?>
