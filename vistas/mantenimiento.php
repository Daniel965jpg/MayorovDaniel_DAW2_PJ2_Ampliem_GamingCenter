<?php
// VISTA: MANTENIMIENTO (rol manteniment, Pas 8 del guión)
// Todos los puestos (en módulo y en almacén). Desde aquí se retira/avería un puesto operativo
// (vuelve al almacén como averiat) y se repara uno averiado (operatiu, sigue en el almacén).
// Filtros que se suman: pastillas de situación + buscador por nombre del puesto o de la sala.

session_start();

$roles_permitidos = ['manteniment'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
// Para saber si el módulo de cada puesto está Ocupat ahora mismo
require_once '../includes/estado_modulos.php';

$nombres_dispositivo = [
    'pc' => 'PC',
    'mando' => 'Mando',
    'vr' => 'Gafas VR',
    'simulador' => 'Simulador'
];
$iconos_dispositivo = [
    'pc' => 'fa-desktop',
    'mando' => 'fa-gamepad',
    'vr' => 'fa-vr-cardboard',
    'simulador' => 'fa-car-side'
];
$situaciones = [
    '' => 'Todos',
    'modulo' => 'En módulo',
    'almacen' => 'En almacén',
    'averiados' => 'Averiados'
];

$filtro_buscar = '';
$filtro_situacion = '';

if (isset($_GET['buscar'])) {
    $filtro_buscar = limpiarDato($_GET['buscar']);
}
if (isset($_GET['situacion'])) {
    $filtro_situacion = limpiarDato($_GET['situacion']);
}

try {
    $sql = "SELECT llocs.id_lloc, llocs.nombre, llocs.tipo_dispositivo, llocs.estado, llocs.id_modulo,
                   modulos.nombre AS modulo, salas.nombre AS sala
            FROM llocs
            LEFT JOIN modulos ON llocs.id_modulo = modulos.id_modulo
            LEFT JOIN salas ON modulos.id_sala = salas.id_sala
            WHERE 1=1";
    $datos = [];

    if (!empty($filtro_buscar)) {
        // El mismo texto se busca en el nombre del puesto y en el de la sala
        $sql = $sql . " AND (llocs.nombre LIKE ? OR salas.nombre LIKE ?)";
        $datos[] = '%' . $filtro_buscar . '%';
        $datos[] = '%' . $filtro_buscar . '%';
    }
    if ($filtro_situacion == 'modulo') {
        $sql = $sql . " AND llocs.id_modulo IS NOT NULL";
    } elseif ($filtro_situacion == 'almacen') {
        $sql = $sql . " AND llocs.id_modulo IS NULL";
    } elseif ($filtro_situacion == 'averiados') {
        $sql = $sql . " AND llocs.estado = 'averiat'";
    }

    // Los averiados primero (ENUM: 'averiat' va después de 'operatiu', por eso DESC)
    $sql = $sql . " ORDER BY llocs.estado DESC, llocs.nombre";

    $stmt = $conexion->prepare($sql);
    $stmt->execute($datos);
    $llocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar los puestos: " . $e->getMessage();
    die();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mantenimiento - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <h1 class="cabecera-titulo">Mantenimiento</h1>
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
        <form method="GET" action="mantenimiento.php" class="barra-filtros">
            <i class="fa-solid fa-filter"></i>
            <input type="hidden" name="situacion" value="<?php echo $filtro_situacion; ?>">
            <input type="text" name="buscar" placeholder="Puesto o sala (PC-10, VR...)" aria-label="Buscar" value="<?php echo $filtro_buscar; ?>">
            <button type="submit" class="boton-filtrar">Filtrar</button>
            <a href="mantenimiento.php" class="boton-limpiar">Limpiar</a>

            <div class="pastillas">
                <?php foreach ($situaciones as $valor => $texto) { ?>
                    <?php $enlace = 'mantenimiento.php?situacion=' . $valor . '&buscar=' . urlencode($filtro_buscar); ?>
                    <?php if ($valor == $filtro_situacion) { ?>
                        <a href="<?php echo $enlace; ?>" class="pastilla pastilla-activa"><?php echo $texto; ?></a>
                    <?php } else { ?>
                        <a href="<?php echo $enlace; ?>" class="pastilla"><?php echo $texto; ?></a>
                    <?php } ?>
                <?php } ?>
            </div>
        </form>

        <section class="crud-panel">
            <div class="crud-panel-cabecera">
                <h2>Puestos</h2>
                <span><?php echo count($llocs); ?> puestos</span>
            </div>

            <?php if (empty($llocs)) { ?>
                <p class="mensaje-vacio">No hay puestos con estos filtros.</p>
            <?php } else { ?>
                <div class="crud-tabla-contenedor">
                    <table class="crud-tabla">
                        <thead>
                            <tr>
                                <th>Puesto</th>
                                <th>Dispositivo</th>
                                <th>Ubicación</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($llocs as $lloc) { ?>
                                <?php
                                // ¿Está en un módulo con gente jugando ahora mismo?
                                $en_uso = false;
                                if (!empty($lloc['id_modulo']) && $modulos_estado[$lloc['id_modulo']]['estado'] == 'ocupat') {
                                    $en_uso = true;
                                }
                                ?>
                                <tr>
                                    <td>
                                        <i class="fa-solid <?php echo $iconos_dispositivo[$lloc['tipo_dispositivo']]; ?> icono-dispositivo"></i>
                                        <strong><?php echo $lloc['nombre']; ?></strong>
                                    </td>
                                    <td><?php echo $nombres_dispositivo[$lloc['tipo_dispositivo']]; ?></td>
                                    <td>
                                        <?php if (empty($lloc['id_modulo'])) { ?>
                                            <span class="texto-secundario"><i class="fa-solid fa-box"></i> Almacén</span>
                                        <?php } else { ?>
                                            <?php echo $lloc['modulo']; ?> <span class="texto-secundario">· <?php echo $lloc['sala']; ?></span>
                                            <?php if ($en_uso) { ?>
                                                <span class="etiqueta-estado etiqueta-ocupat">Ocupat</span>
                                            <?php } ?>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($lloc['estado'] == 'averiat') { ?>
                                            <span class="etiqueta-estado etiqueta-averiat">Averiat</span>
                                        <?php } else { ?>
                                            <span class="etiqueta-estado etiqueta-lliure">Operatiu</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($lloc['estado'] == 'averiat') { ?>
                                            <a href="../procs/mantenimiento_reparar_proc.php?id_lloc=<?php echo $lloc['id_lloc']; ?>"
                                               class="boton-reparar"
                                               data-pregunta="¿Marcar como reparado?"
                                               data-texto="<?php echo $lloc['nombre']; ?> pasará a operatiu y se quedará en el almacén, listo para asignarlo a un módulo."
                                               onclick="return confirmarEnlace(this)"><i class="fa-solid fa-screwdriver-wrench"></i> Reparar</a>
                                        <?php } elseif ($en_uso) { ?>
                                            <!-- Módulo en uso: no se deja retirar (el proceso también lo comprueba) -->
                                            <span class="puesto-bloqueado"><i class="fa-solid fa-lock"></i> Módulo en uso</span>
                                        <?php } else { ?>
                                            <a href="../procs/mantenimiento_retirar_proc.php?id_lloc=<?php echo $lloc['id_lloc']; ?>"
                                               class="boton-eliminar"
                                               data-pregunta="¿Retirar como averiado?"
                                               data-texto="<?php echo $lloc['nombre']; ?> pasará a averiat y saldrá de su módulo al almacén."
                                               data-peligro="si"
                                               onclick="return confirmarEnlace(this)"><i class="fa-solid fa-triangle-exclamation"></i> Retirar / Averiar</a>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            <?php } ?>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
