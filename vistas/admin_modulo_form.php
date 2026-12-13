<?php
// VISTA: ADMIN - FORMULARIO DE MÓDULO
// Crear (sin ?id) o editar (con ?id=...). Campos: sala, nombre, tipo y capacidad.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$nombres_tipo = [
    'solo' => 'Solo',
    'duo' => 'Dúo',
    'squad' => 'Squad',
    'party' => 'Party'
];

$editando = false;
$id_modulo = '';
$id_sala = '';
$nombre = '';
$tipo = '';
$capacidad = '';
$asignados = 0;

try {
    $stmt = $conexion->prepare("SELECT id_sala, nombre FROM salas ORDER BY id_sala");
    $stmt->execute();
    $salas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (isset($_GET['id'])) {
        $id_modulo = limpiarDato($_GET['id']);

        $stmt = $conexion->prepare("SELECT id_modulo, id_sala, nombre, tipo, capacidad FROM modulos WHERE id_modulo = ?");
        $stmt->execute([$id_modulo]);
        $modulo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$modulo) {
            $_SESSION['error'] = 'El módulo que quieres editar no existe.';
            header('Location: admin_modulos.php');
            exit();
        }

        // Cuántos puestos tiene ya: la capacidad no puede bajar de aquí
        $stmt = $conexion->prepare("SELECT COUNT(*) AS total FROM llocs WHERE id_modulo = ?");
        $stmt->execute([$id_modulo]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        $editando = true;
        $id_sala = $modulo['id_sala'];
        $nombre = $modulo['nombre'];
        $tipo = $modulo['tipo'];
        $capacidad = $modulo['capacidad'];
        $asignados = $fila['total'];
    }
} catch (PDOException $e) {
    echo "Error al cargar el módulo: " . $e->getMessage();
    die();
}

if ($editando) {
    $titulo = 'Editar módulo';
    $accion_form = '../procs/modulo_editar_proc.php';
    $texto_boton = 'Guardar cambios';
} else {
    $titulo = 'Nuevo módulo';
    $accion_form = '../procs/modulo_crear_proc.php';
    $texto_boton = 'Crear módulo';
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
        <a href="admin_modulos.php" class="boton-volver"><i class="fa-solid fa-chevron-left"></i> Volver a módulos</a>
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
                <?php if ($editando) { ?>
                    <span><i class="fa-solid fa-plug"></i> <?php echo $asignados; ?> puestos asignados</span>
                <?php } ?>
            </div>

            <form action="<?php echo $accion_form; ?>" method="POST" id="formulario-modulo" class="crud-formulario"
                  data-pregunta="¿Guardar los cambios?" data-texto="Se actualizará el módulo <?php echo $nombre; ?>." novalidate>
                <?php if ($editando) { ?>
                    <input type="hidden" name="id_modulo" id="id_modulo" value="<?php echo $id_modulo; ?>">
                <?php } ?>
                <!-- script.js lo usa para no dejar bajar la capacidad por debajo de los puestos asignados -->
                <input type="hidden" id="asignados" value="<?php echo $asignados; ?>">

                <div class="crud-campo">
                    <label for="id_sala_modulo">Sala</label>
                    <select name="id_sala" id="id_sala_modulo">
                        <option value="">- Selecciona una sala -</option>
                        <?php foreach ($salas as $sala) { ?>
                            <?php if ($sala['id_sala'] == $id_sala) { ?>
                                <option value="<?php echo $sala['id_sala']; ?>" selected><?php echo $sala['nombre']; ?></option>
                            <?php } else { ?>
                                <option value="<?php echo $sala['id_sala']; ?>"><?php echo $sala['nombre']; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                    <small id="id_sala_modulo-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="nombre_modulo">Nombre</label>
                    <input type="text" name="nombre" id="nombre_modulo" maxlength="50" placeholder="S1-DUO-3" value="<?php echo $nombre; ?>">
                    <small id="nombre_modulo-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="tipo_modulo_form">Tipo</label>
                    <select name="tipo" id="tipo_modulo_form">
                        <option value="">- Selecciona un tipo -</option>
                        <?php foreach ($nombres_tipo as $valor => $texto) { ?>
                            <?php if ($valor == $tipo) { ?>
                                <option value="<?php echo $valor; ?>" selected><?php echo $texto; ?></option>
                            <?php } else { ?>
                                <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                    <small id="tipo_modulo_form-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="capacidad">Capacidad (puestos)</label>
                    <input type="number" name="capacidad" id="capacidad" min="1" max="50" placeholder="2" value="<?php echo $capacidad; ?>">
                    <?php if ($editando) { ?>
                        <small class="crud-nota">Mínimo <?php echo $asignados; ?>: no puede ser menor que los puestos que ya tiene.</small>
                    <?php } else { ?>
                        <small class="crud-nota">Solo 1, Dúo 2, Party 4, Squad 5.</small>
                    <?php } ?>
                    <small id="capacidad-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-botones">
                    <a href="admin_modulos.php" class="boton-cancelar">Cancelar</a>
                    <button type="submit" class="boton-guardar"><?php echo $texto_boton; ?></button>
                </div>
            </form>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
