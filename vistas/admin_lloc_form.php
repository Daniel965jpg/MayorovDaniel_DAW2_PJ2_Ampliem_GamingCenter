<?php
// VISTA: ADMIN - FORMULARIO DE PUESTO (LLOC)
// Crear (sin ?id) o editar (con ?id=...). Campos: nombre, tipo de dispositivo,
// módulo (vacío = almacén) y estado.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

$nombres_dispositivo = [
    'pc' => 'PC',
    'mando' => 'Mando',
    'vr' => 'Gafas VR',
    'simulador' => 'Simulador'
];
$nombres_estado = [
    'operatiu' => 'Operatiu',
    'averiat' => 'Averiat'
];

$editando = false;
$id_lloc = '';
$nombre = '';
$tipo_dispositivo = '';
$id_modulo = '';
$estado = 'operatiu';

if (isset($_GET['id'])) {
    $id_lloc = limpiarDato($_GET['id']);

    try {
        $stmt = $conexion->prepare("SELECT id_lloc, nombre, tipo_dispositivo, id_modulo, estado FROM llocs WHERE id_lloc = ?");
        $stmt->execute([$id_lloc]);
        $lloc = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error al cargar el puesto: " . $e->getMessage();
        die();
    }

    if (!$lloc) {
        $_SESSION['error'] = 'El puesto que quieres editar no existe.';
        header('Location: admin_llocs.php');
        exit();
    }

    $editando = true;
    $nombre = $lloc['nombre'];
    $tipo_dispositivo = $lloc['tipo_dispositivo'];
    $id_modulo = $lloc['id_modulo'];
    $estado = $lloc['estado'];
}

if ($editando) {
    $titulo = 'Editar puesto';
    $accion_form = '../procs/lloc_editar_proc.php';
    $texto_boton = 'Guardar cambios';
} else {
    $titulo = 'Nuevo puesto';
    $accion_form = '../procs/lloc_crear_proc.php';
    $texto_boton = 'Crear puesto';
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
        <a href="admin_llocs.php" class="boton-volver"><i class="fa-solid fa-chevron-left"></i> Volver al inventario</a>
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

            <form action="<?php echo $accion_form; ?>" method="POST" id="formulario-lloc" class="crud-formulario"
                  data-pregunta="¿Guardar los cambios?" data-texto="Se actualizará el puesto <?php echo $nombre; ?>." novalidate>
                <?php if ($editando) { ?>
                    <input type="hidden" name="id_lloc" id="id_lloc" value="<?php echo $id_lloc; ?>">
                <?php } ?>

                <div class="crud-campo">
                    <label for="nombre_lloc">Nombre</label>
                    <input type="text" name="nombre" id="nombre_lloc" maxlength="50" placeholder="PC-10, MND-05..." value="<?php echo $nombre; ?>">
                    <small id="nombre_lloc-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="tipo_dispositivo">Dispositivo</label>
                    <select name="tipo_dispositivo" id="tipo_dispositivo">
                        <option value="">- Selecciona un dispositivo -</option>
                        <?php foreach ($nombres_dispositivo as $valor => $texto) { ?>
                            <?php if ($valor == $tipo_dispositivo) { ?>
                                <option value="<?php echo $valor; ?>" selected><?php echo $texto; ?></option>
                            <?php } else { ?>
                                <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                    <small id="tipo_dispositivo-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="id_modulo_lloc">Ubicación</label>
                    <select name="id_modulo" id="id_modulo_lloc">
                        <option value="">Almacén (sin asignar)</option>
                        <?php foreach ($modulos_estado as $modulo) { ?>
                            <?php if ($modulo['id_modulo'] == $id_modulo) { ?>
                                <option value="<?php echo $modulo['id_modulo']; ?>" selected><?php echo $modulo['nombre']; ?> (<?php echo count($modulo['llocs']); ?>/<?php echo $modulo['capacidad']; ?>) · <?php echo $modulo['estado_texto']; ?></option>
                            <?php } else { ?>
                                <option value="<?php echo $modulo['id_modulo']; ?>"><?php echo $modulo['nombre']; ?> (<?php echo count($modulo['llocs']); ?>/<?php echo $modulo['capacidad']; ?>) · <?php echo $modulo['estado_texto']; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                    <small class="crud-nota">Para pasar de la capacidad de un módulo usa "Gestionar puestos".</small>
                    <small id="id_modulo_lloc-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="estado_lloc">Estado</label>
                    <select name="estado" id="estado_lloc">
                        <?php foreach ($nombres_estado as $valor => $texto) { ?>
                            <?php if ($valor == $estado) { ?>
                                <option value="<?php echo $valor; ?>" selected><?php echo $texto; ?></option>
                            <?php } else { ?>
                                <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                    <small class="crud-nota">Un puesto averiado siempre está en el almacén.</small>
                </div>

                <div class="crud-botones">
                    <a href="admin_llocs.php" class="boton-cancelar">Cancelar</a>
                    <button type="submit" class="boton-guardar"><?php echo $texto_boton; ?></button>
                </div>
            </form>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
