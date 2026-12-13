<?php
// VISTA: GESTIONAR PUESTOS DE UN MÓDULO (adecuación dinámica, Pas 4 y Pas 6 del guión)
// admin_modulo_llocs.php?id=5. La ven el admin y el gamemaster.
// Izquierda: puestos que tiene el módulo (Quitar al almacén).
// Derecha: puestos libres del almacén (Añadir al módulo). Si se pasa de la capacidad,
// el proceso la amplía (ej. un 3.er puesto en un Dúo porque han venido 3 clientes).

session_start();

$roles_permitidos = ['admin', 'gamemaster'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

if (!isset($_GET['id'])) {
    header('Location: dashboard.php');
    exit();
}

$id_modulo = limpiarDato($_GET['id']);

if (!isset($modulos_estado[$id_modulo])) {
    $_SESSION['error'] = 'El módulo que buscas no existe.';
    header('Location: dashboard.php');
    exit();
}

$modulo = $modulos_estado[$id_modulo];

// Si está Ocupat no se toca nada: hay gente jugando con esos puestos
if ($modulo['estado'] == 'ocupat') {
    $bloqueado = true;
} else {
    $bloqueado = false;
}

// El admin vuelve a su listado de módulos; el gamemaster, a la sala del módulo
if ($rol_actual == 'admin') {
    $enlace_volver = 'admin_modulos.php';
    $texto_volver = 'Volver a módulos';
} else {
    $enlace_volver = 'sala.php?tipo=' . $modulo['tipo_sala'] . '&id_sala=' . $modulo['id_sala'];
    $texto_volver = 'Volver a la sala';
}

try {
    // Los puestos del módulo ya vienen en $modulo['llocs'], pero sin id_lloc; los pedimos aquí
    $stmt = $conexion->prepare("SELECT id_lloc, nombre, tipo_dispositivo, estado FROM llocs WHERE id_modulo = ? ORDER BY nombre");
    $stmt->execute([$id_modulo]);
    $asignados = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Solo los libres del almacén y operativos (nunca se coge un puesto de otro módulo)
    $stmt = $conexion->prepare("SELECT id_lloc, nombre, tipo_dispositivo FROM llocs WHERE id_modulo IS NULL AND estado = 'operatiu' ORDER BY tipo_dispositivo, nombre");
    $stmt->execute();
    $almacen = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar los puestos: " . $e->getMessage();
    die();
}

// Del almacén solo enseñamos los aparatos que encajan en esta sala (PC en pc/vip; el resto en consola; todo en mixta)
$disponibles = [];
foreach ($almacen as $lloc) {
    if (dispositivoCompatible($lloc['tipo_dispositivo'], $modulo['tipo_sala'])) {
        $disponibles[] = $lloc;
    }
}

// Imagen de cada tipo de aparato (las mismas que en las tarjetas de sala)
$imagenes_dispositivo = [
    'pc' => 'ordenador-estandar.png',
    'mando' => 'consola-sala.png',
    'vr' => 'gafasrv.webp',
    'simulador' => 'simulador-coche.png'
];
$nombres_dispositivo = [
    'pc' => 'PC',
    'mando' => 'Mando',
    'vr' => 'Gafas VR',
    'simulador' => 'Simulador'
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Puestos de <?php echo $modulo['nombre']; ?> - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <a href="<?php echo $enlace_volver; ?>" class="boton-volver"><i class="fa-solid fa-chevron-left"></i> <?php echo $texto_volver; ?></a>
        <h1 class="cabecera-titulo">Gestionar puestos</h1>
    </header>

    <?php
    if (isset($_SESSION['error'])) {
        echo "<div id='aviso-error' class='oculto'>" . $_SESSION['error'] . "</div>";
        unset($_SESSION['error']);
    }
    if (isset($_SESSION['exito'])) {
        echo "<div id='aviso-exito' class='oculto'>" . $_SESSION['exito'] . "</div>";
        unset($_SESSION['exito']);
    }
    ?>

    <main class="crud-contenido">
        <!-- Resumen del módulo -->
        <div class="modulo-resumen">
            <strong><?php echo $modulo['nombre']; ?></strong>
            <span><?php echo $modulo['sala']; ?></span>
            <span class="modulo-tipo"><?php echo $modulo['tipo_texto']; ?></span>
            <span class="etiqueta-estado etiqueta-<?php echo $modulo['estado']; ?>"><?php echo $modulo['estado_texto']; ?></span>
            <span class="capacidad"><i class="fa-solid fa-plug"></i> <?php echo count($asignados); ?>/<?php echo $modulo['capacidad']; ?> puestos</span>
        </div>

        <?php if ($bloqueado) { ?>
            <p class="aviso-bloqueo"><i class="fa-solid fa-lock"></i> El módulo está ocupado ahora mismo. Cuando se libere podrás añadir o quitar puestos.</p>
        <?php } ?>

        <div class="puestos-columnas">
            <!-- Puestos del módulo -->
            <section class="crud-panel">
                <div class="crud-panel-cabecera">
                    <h2>En el módulo</h2>
                    <span><?php echo count($asignados); ?> puestos</span>
                </div>

                <?php if (empty($asignados)) { ?>
                    <p class="mensaje-vacio">Este módulo no tiene puestos. Añade alguno del almacén.</p>
                <?php } else { ?>
                    <div class="puestos-grid">
                        <?php foreach ($asignados as $lloc) { ?>
                            <div class="puesto-tarjeta">
                                <img src="../img/<?php echo $imagenes_dispositivo[$lloc['tipo_dispositivo']]; ?>" alt="<?php echo $nombres_dispositivo[$lloc['tipo_dispositivo']]; ?>">
                                <span class="puesto-nombre"><?php echo $lloc['nombre']; ?></span>
                                <span class="puesto-tipo"><?php echo $nombres_dispositivo[$lloc['tipo_dispositivo']]; ?></span>
                                <?php if ($bloqueado) { ?>
                                    <span class="puesto-bloqueado"><i class="fa-solid fa-lock"></i> En uso</span>
                                <?php } else { ?>
                                    <a href="../procs/modulo_lloc_quitar_proc.php?id_modulo=<?php echo $id_modulo; ?>&id_lloc=<?php echo $lloc['id_lloc']; ?>"
                                       class="boton-eliminar"
                                       data-pregunta="¿Quitar al almacén?"
                                       data-texto="<?php echo $lloc['nombre']; ?> saldrá de <?php echo $modulo['nombre']; ?> y volverá al almacén."
                                       data-peligro="si"
                                       onclick="return confirmarEnlace(this)"
                                       title="Quitar al almacén"><i class="fa-solid fa-box-archive"></i> Quitar</a>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </section>

            <!-- Puestos libres del almacén -->
            <section class="crud-panel">
                <div class="crud-panel-cabecera">
                    <h2>Disponibles en el almacén</h2>
                    <span><?php echo count($disponibles); ?> libres</span>
                </div>

                <?php if (empty($disponibles)) { ?>
                    <p class="mensaje-vacio">No hay puestos operativos libres en el almacén.</p>
                <?php } else { ?>
                    <div class="puestos-grid">
                        <?php foreach ($disponibles as $lloc) { ?>
                            <div class="puesto-tarjeta">
                                <img src="../img/<?php echo $imagenes_dispositivo[$lloc['tipo_dispositivo']]; ?>" alt="<?php echo $nombres_dispositivo[$lloc['tipo_dispositivo']]; ?>">
                                <span class="puesto-nombre"><?php echo $lloc['nombre']; ?></span>
                                <span class="puesto-tipo"><?php echo $nombres_dispositivo[$lloc['tipo_dispositivo']]; ?></span>
                                <?php if ($bloqueado) { ?>
                                    <span class="puesto-bloqueado"><i class="fa-solid fa-lock"></i> Módulo ocupado</span>
                                <?php } else { ?>
                                    <?php
                                    // Si el módulo ya está lleno, el SweetAlert avisa de que la capacidad sube
                                    if (count($asignados) >= $modulo['capacidad']) {
                                        $texto_aviso = 'El módulo está lleno: su capacidad pasará a ' . (count($asignados) + 1) . '.';
                                    } else {
                                        $texto_aviso = 'Pasará del almacén a ' . $modulo['nombre'] . '.';
                                    }
                                    ?>
                                    <form action="../procs/modulo_lloc_asignar_proc.php" method="POST"
                                          data-pregunta="¿Añadir <?php echo $lloc['nombre']; ?>?"
                                          data-texto="<?php echo $texto_aviso; ?>"
                                          onsubmit="return confirmarFormulario(this)">
                                        <input type="hidden" name="id_modulo" value="<?php echo $id_modulo; ?>">
                                        <input type="hidden" name="id_lloc" value="<?php echo $lloc['id_lloc']; ?>">
                                        <input type="hidden" name="volver" value="modulo">
                                        <button type="submit" title="Añadir al módulo"><i class="fa-solid fa-plus"></i> Añadir</button>
                                    </form>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>
            </section>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
