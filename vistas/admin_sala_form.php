<?php
// VISTA: ADMIN - FORMULARIO DE SALA
// Crear (sin ?id) o editar (con ?id=...). Lleva enctype="multipart/form-data"
// porque puede subir una imagen, que llega al proceso en $_FILES['imagen'].

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$nombres_tipo = [
    'pc' => 'PC',
    'consola' => 'Consola',
    'vip' => 'VIP',
    'mixta' => 'Mixta'
];

$editando = false;
$id_sala = '';
$nombre = '';
$tipo = '';
$ruta_imagen = '';

if (isset($_GET['id'])) {
    $id_sala = limpiarDato($_GET['id']);

    try {
        $stmt = $conexion->prepare("SELECT id_sala, nombre, tipo, imagen FROM salas WHERE id_sala = ?");
        $stmt->execute([$id_sala]);
        $sala = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error al cargar la sala: " . $e->getMessage();
        die();
    }

    if (!$sala) {
        $_SESSION['error'] = 'La sala que quieres editar no existe.';
        header('Location: admin_salas.php');
        exit();
    }

    $editando = true;
    $nombre = $sala['nombre'];
    $tipo = $sala['tipo'];
    // Vacío si no tiene imagen o si el archivo no está en el disco
    $ruta_imagen = imagenSala($sala['imagen']);
}

if ($editando) {
    $titulo = 'Editar sala';
    $accion_form = '../procs/sala_editar_proc.php';
    $texto_boton = 'Guardar cambios';
} else {
    $titulo = 'Nueva sala';
    $accion_form = '../procs/sala_crear_proc.php';
    $texto_boton = 'Crear sala';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?> - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <a href="admin_salas.php" class="boton-volver"><i class="fa-solid fa-chevron-left"></i> Volver a salas</a>
        <h1 class="cabecera-titulo"><?php echo $titulo; ?></h1>
    </header>

    <?php
    if (isset($_SESSION['error'])) {
        echo "<div id='aviso-error' class='oculto'>" . $_SESSION['error'] . "</div>";
        unset($_SESSION['error']);
    }
    ?>

    <main class="crud-contenido">
        <section class="crud-panel crud-formulario-panel">
            <div class="crud-panel-cabecera">
                <h2><?php echo $titulo; ?></h2>
            </div>

            <form action="<?php echo $accion_form; ?>" method="POST" enctype="multipart/form-data" id="formulario-sala-admin" class="crud-formulario"
                  data-pregunta="¿Guardar los cambios?" data-texto="Se actualizará la sala <?php echo $nombre; ?>." novalidate>
                <?php if ($editando) { ?>
                    <input type="hidden" name="id_sala" id="id_sala" value="<?php echo $id_sala; ?>">
                <?php } ?>
                <!-- Tamaño máximo 2 MB (2 * 1024 * 1024). Si se pasa, PHP da UPLOAD_ERR_FORM_SIZE -->
                <input type="hidden" name="MAX_FILE_SIZE" value="2097152">

                <div class="crud-campo">
                    <label for="nombre_sala">Nombre</label>
                    <input type="text" name="nombre" id="nombre_sala" maxlength="50" placeholder="SALA 10: PC STANDARD" value="<?php echo $nombre; ?>">
                    <small id="nombre_sala-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="tipo_sala">Tipo</label>
                    <select name="tipo" id="tipo_sala">
                        <option value="">- Selecciona un tipo -</option>
                        <?php foreach ($nombres_tipo as $valor => $texto) { ?>
                            <?php if ($valor == $tipo) { ?>
                                <option value="<?php echo $valor; ?>" selected><?php echo $texto; ?></option>
                            <?php } else { ?>
                                <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                    <small id="tipo_sala-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo crud-campo-ancho">
                    <label for="imagen_sala">Imagen</label>
                    <?php if ($editando) { ?>
                        <?php if (!empty($ruta_imagen)) { ?>
                            <img src="<?php echo htmlspecialchars($ruta_imagen); ?>" alt="Imagen actual de la sala" class="crud-imagen-actual">
                        <?php } else { ?>
                            <div class="crud-imagen-actual crud-miniatura-vacia"><i class="fa-solid fa-image"></i> Sin imagen</div>
                        <?php } ?>
                    <?php } ?>
                    <input type="file" name="imagen" id="imagen_sala" accept=".jpg,.jpeg,.png,.webp">
                    <?php if ($editando) { ?>
                        <small class="crud-nota">Déjalo vacío para mantener la imagen actual. JPG, PNG o WEBP de menos de 2 MB.</small>
                    <?php } else { ?>
                        <small class="crud-nota">Opcional. JPG, PNG o WEBP de menos de 2 MB.</small>
                    <?php } ?>
                    <small id="imagen_sala-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-botones">
                    <a href="admin_salas.php" class="boton-cancelar">Cancelar</a>
                    <button type="submit" class="boton-guardar"><?php echo $texto_boton; ?></button>
                </div>
            </form>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
