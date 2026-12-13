<?php
// VISTA: HISTÓRICO (gerent y admin, Pas 7 del guión)
// Ocupaciones directas y reservas, con pestañas (Todo / Ocupaciones / Reservas) y filtros que se suman:
// sala, módulo, gamemaster y fechas desde/hasta. Llega ?id_sala=... desde "Historial de Sala" de sala.php.
// Todo va con LEFT JOIN: si se borra un usuario o un módulo, su histórico sigue saliendo.

session_start();

$roles_permitidos = ['admin', 'gerent'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$pestanas = [
    'todo' => 'Todo',
    'ocupaciones' => 'Ocupaciones',
    'reservas' => 'Reservas'
];

// Valores de los filtros (los que no lleguen se quedan vacíos y no filtran)
$vista = 'todo';
$filtro_sala = '';
$filtro_modulo = '';
$filtro_usuario = '';
$filtro_desde = '';
$filtro_hasta = '';

if (isset($_GET['vista']) && isset($pestanas[$_GET['vista']])) {
    $vista = $_GET['vista'];
}
if (isset($_GET['id_sala'])) {
    $filtro_sala = limpiarDato($_GET['id_sala']);
}
if (isset($_GET['id_modulo'])) {
    $filtro_modulo = limpiarDato($_GET['id_modulo']);
}
if (isset($_GET['id_usuario'])) {
    $filtro_usuario = limpiarDato($_GET['id_usuario']);
}
if (isset($_GET['desde'])) {
    $filtro_desde = limpiarDato($_GET['desde']);
}
if (isset($_GET['hasta'])) {
    $filtro_hasta = limpiarDato($_GET['hasta']);
}

// Los filtros en la URL, para que las pestañas los mantengan al cambiar de una a otra
$parametros = '&id_sala=' . $filtro_sala . '&id_modulo=' . $filtro_modulo . '&id_usuario=' . $filtro_usuario
            . '&desde=' . $filtro_desde . '&hasta=' . $filtro_hasta;

try {
    // 1. Opciones de los desplegables
    $stmt = $conexion->prepare("SELECT id_sala, nombre FROM salas ORDER BY id_sala");
    $stmt->execute();
    $salas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $sql = "SELECT modulos.id_modulo, modulos.nombre, modulos.id_sala, salas.nombre AS sala
            FROM modulos
            JOIN salas ON modulos.id_sala = salas.id_sala
            ORDER BY modulos.id_sala, modulos.nombre";
    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    $lista_modulos = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Solo gamemasters: son los únicos que ocupan y reservan
    $stmt = $conexion->prepare("SELECT id_usuario, nom_real, cognom_real FROM usuarios WHERE rol = ? ORDER BY nom_real");
    $stmt->execute(['gamemaster']);
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // 2. Ocupaciones directas. LEFT JOIN en las tres tablas: con un JOIN normal, una fila con
    //    id_usuario o id_modulo a NULL (por el ON DELETE SET NULL) desaparecería del histórico
    $sql_ocup = "SELECT ocupaciones.fecha_inicio, ocupaciones.fecha_fin,
                        modulos.nombre AS modulo, salas.nombre AS sala,
                        usuarios.nom_real, usuarios.cognom_real
                 FROM ocupaciones
                 LEFT JOIN modulos ON ocupaciones.id_modulo = modulos.id_modulo
                 LEFT JOIN salas ON modulos.id_sala = salas.id_sala
                 LEFT JOIN usuarios ON ocupaciones.id_usuario = usuarios.id_usuario
                 WHERE 1=1";
    $datos_ocup = [];

    // 3. Reservas, con el mismo criterio. terminada / en_curso los calcula MySQL con la hora de ahora
    $sql_res = "SELECT reservas.fecha,
                       TIME_FORMAT(reservas.hora_inicio, '%H:%i') AS inicio,
                       TIME_FORMAT(reservas.hora_fin, '%H:%i') AS fin,
                       modulos.nombre AS modulo, salas.nombre AS sala,
                       usuarios.nom_real, usuarios.cognom_real,
                       (reservas.fecha < CURDATE() OR (reservas.fecha = CURDATE() AND reservas.hora_fin <= CURTIME())) AS terminada,
                       (reservas.fecha = CURDATE() AND reservas.hora_inicio <= CURTIME() AND reservas.hora_fin > CURTIME()) AS en_curso
                FROM reservas
                LEFT JOIN modulos ON reservas.id_modulo = modulos.id_modulo
                LEFT JOIN salas ON modulos.id_sala = salas.id_sala
                LEFT JOIN usuarios ON reservas.id_usuario = usuarios.id_usuario
                WHERE 1=1";
    $datos_res = [];

    // Cada filtro elegido se añade a las DOS consultas (WHERE 1=1 + "AND ... = ?")
    if (!empty($filtro_sala)) {
        $sql_ocup = $sql_ocup . " AND salas.id_sala = ?";
        $datos_ocup[] = $filtro_sala;
        $sql_res = $sql_res . " AND salas.id_sala = ?";
        $datos_res[] = $filtro_sala;
    }
    if (!empty($filtro_modulo)) {
        $sql_ocup = $sql_ocup . " AND ocupaciones.id_modulo = ?";
        $datos_ocup[] = $filtro_modulo;
        $sql_res = $sql_res . " AND reservas.id_modulo = ?";
        $datos_res[] = $filtro_modulo;
    }
    if (!empty($filtro_usuario)) {
        $sql_ocup = $sql_ocup . " AND ocupaciones.id_usuario = ?";
        $datos_ocup[] = $filtro_usuario;
        $sql_res = $sql_res . " AND reservas.id_usuario = ?";
        $datos_res[] = $filtro_usuario;
    }
    if (!empty($filtro_desde)) {
        // DATE() quita la hora para comparar solo el día
        $sql_ocup = $sql_ocup . " AND DATE(ocupaciones.fecha_inicio) >= ?";
        $datos_ocup[] = $filtro_desde;
        $sql_res = $sql_res . " AND reservas.fecha >= ?";
        $datos_res[] = $filtro_desde;
    }
    if (!empty($filtro_hasta)) {
        $sql_ocup = $sql_ocup . " AND DATE(ocupaciones.fecha_inicio) <= ?";
        $datos_ocup[] = $filtro_hasta;
        $sql_res = $sql_res . " AND reservas.fecha <= ?";
        $datos_res[] = $filtro_hasta;
    }

    $sql_ocup = $sql_ocup . " ORDER BY ocupaciones.fecha_inicio DESC";
    $sql_res = $sql_res . " ORDER BY reservas.fecha DESC, reservas.hora_inicio DESC";

    $stmt = $conexion->prepare($sql_ocup);
    $stmt->execute($datos_ocup);
    $ocupaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $conexion->prepare($sql_res);
    $stmt->execute($datos_res);
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar el histórico: " . $e->getMessage();
    die();
}

// Contador de cada pestaña
$contadores = [
    'todo' => count($ocupaciones) + count($reservas),
    'ocupaciones' => count($ocupaciones),
    'reservas' => count($reservas)
];

// Módulos agrupados por sala para el <optgroup> del filtro
$modulos_por_sala = [];
foreach ($lista_modulos as $fila) {
    $modulos_por_sala[$fila['sala']][] = $fila;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <a href="dashboard.php" class="boton-volver"><i class="fa-solid fa-chevron-left"></i> Volver al panel</a>
        <h1 class="cabecera-titulo">Histórico</h1>
    </header>

    <main class="crud-contenido">
        <!-- Pestañas con su contador; cada una mantiene los filtros elegidos -->
        <nav class="pestanas">
            <?php foreach ($pestanas as $valor => $texto) { ?>
                <?php if ($valor == $vista) { ?>
                    <a href="historico.php?vista=<?php echo $valor . $parametros; ?>" class="pestana pestana-activa"><?php echo $texto; ?> <span class="pestana-contador"><?php echo $contadores[$valor]; ?></span></a>
                <?php } else { ?>
                    <a href="historico.php?vista=<?php echo $valor . $parametros; ?>" class="pestana"><?php echo $texto; ?> <span class="pestana-contador"><?php echo $contadores[$valor]; ?></span></a>
                <?php } ?>
            <?php } ?>
        </nav>

        <!-- Filtros en una línea: se suman entre ellos y valen para las dos tablas -->
        <form method="GET" action="historico.php" class="barra-filtros">
            <i class="fa-solid fa-filter"></i>
            <input type="hidden" name="vista" value="<?php echo $vista; ?>">

            <select name="id_sala" aria-label="Sala">
                <option value="">Todas las salas</option>
                <?php foreach ($salas as $sala) { ?>
                    <?php if ($sala['id_sala'] == $filtro_sala) { ?>
                        <option value="<?php echo $sala['id_sala']; ?>" selected><?php echo $sala['nombre']; ?></option>
                    <?php } else { ?>
                        <option value="<?php echo $sala['id_sala']; ?>"><?php echo $sala['nombre']; ?></option>
                    <?php } ?>
                <?php } ?>
            </select>

            <select name="id_modulo" aria-label="Módulo">
                <option value="">Todos los módulos</option>
                <?php foreach ($modulos_por_sala as $nombre_sala => $modulos_sala) { ?>
                    <optgroup label="<?php echo $nombre_sala; ?>">
                        <?php foreach ($modulos_sala as $fila) { ?>
                            <?php if ($fila['id_modulo'] == $filtro_modulo) { ?>
                                <option value="<?php echo $fila['id_modulo']; ?>" selected><?php echo $fila['nombre']; ?></option>
                            <?php } else { ?>
                                <option value="<?php echo $fila['id_modulo']; ?>"><?php echo $fila['nombre']; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </optgroup>
                <?php } ?>
            </select>

            <select name="id_usuario" aria-label="Gamemaster">
                <option value="">Todos los gamemasters</option>
                <?php foreach ($usuarios as $gamemaster) { ?>
                    <?php if ($gamemaster['id_usuario'] == $filtro_usuario) { ?>
                        <option value="<?php echo $gamemaster['id_usuario']; ?>" selected><?php echo $gamemaster['nom_real'] . ' ' . $gamemaster['cognom_real']; ?></option>
                    <?php } else { ?>
                        <option value="<?php echo $gamemaster['id_usuario']; ?>"><?php echo $gamemaster['nom_real'] . ' ' . $gamemaster['cognom_real']; ?></option>
                    <?php } ?>
                <?php } ?>
            </select>

            <label class="filtro-fecha">Desde <input type="date" name="desde" value="<?php echo $filtro_desde; ?>"></label>
            <label class="filtro-fecha">Hasta <input type="date" name="hasta" value="<?php echo $filtro_hasta; ?>"></label>

            <button type="submit" class="boton-filtrar">Filtrar</button>
            <a href="historico.php?vista=<?php echo $vista; ?>" class="boton-limpiar">Limpiar</a>
        </form>

        <?php if ($vista == 'todo' || $vista == 'ocupaciones') { ?>
            <section class="crud-panel panel-historial">
                <div class="crud-panel-cabecera">
                    <h2><i class="fa-solid fa-gamepad"></i> Ocupaciones directas</h2>
                    <span><?php echo count($ocupaciones); ?> registros</span>
                </div>

                <?php if (empty($ocupaciones)) { ?>
                    <p class="mensaje-vacio">No hay ocupaciones con estos filtros.</p>
                <?php } else { ?>
                    <div class="crud-tabla-contenedor">
                        <table class="crud-tabla">
                            <thead>
                                <tr>
                                    <th>Sala</th>
                                    <th>Módulo</th>
                                    <th>Gamemaster</th>
                                    <th>Inicio</th>
                                    <th>Fin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ocupaciones as $ocupacion) { ?>
                                    <tr>
                                        <td class="texto-secundario">
                                            <?php if ($ocupacion['sala'] == null) { ?>
                                                —
                                            <?php } else { ?>
                                                <?php echo $ocupacion['sala']; ?>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <!-- Con LEFT JOIN, si el módulo se borró llega NULL -->
                                            <?php if ($ocupacion['modulo'] == null) { ?>
                                                <span class="etiqueta-eliminado">Módulo eliminado</span>
                                            <?php } else { ?>
                                                <strong><?php echo $ocupacion['modulo']; ?></strong>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ($ocupacion['nom_real'] == null) { ?>
                                                <span class="etiqueta-eliminado">Usuario eliminado</span>
                                            <?php } else { ?>
                                                <?php echo $ocupacion['nom_real'] . ' ' . $ocupacion['cognom_real']; ?>
                                            <?php } ?>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($ocupacion['fecha_inicio'])); ?></td>
                                        <td>
                                            <?php if (empty($ocupacion['fecha_fin'])) { ?>
                                                <span class="etiqueta-estado etiqueta-ocupat">En curso</span>
                                            <?php } else { ?>
                                                <?php echo date('d/m/Y H:i', strtotime($ocupacion['fecha_fin'])); ?>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </section>
        <?php } ?>

        <?php if ($vista == 'todo' || $vista == 'reservas') { ?>
            <section class="crud-panel panel-historial">
                <div class="crud-panel-cabecera">
                    <h2><i class="fa-solid fa-calendar-check"></i> Reservas</h2>
                    <span><?php echo count($reservas); ?> registros</span>
                </div>

                <?php if (empty($reservas)) { ?>
                    <p class="mensaje-vacio">No hay reservas con estos filtros.</p>
                <?php } else { ?>
                    <div class="crud-tabla-contenedor">
                        <table class="crud-tabla">
                            <thead>
                                <tr>
                                    <th>Día</th>
                                    <th>Franja</th>
                                    <th>Sala</th>
                                    <th>Módulo</th>
                                    <th>Gamemaster</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reservas as $reserva) { ?>
                                    <tr>
                                        <td><?php echo date('d/m/Y', strtotime($reserva['fecha'])); ?></td>
                                        <td><strong><?php echo $reserva['inicio']; ?>–<?php echo $reserva['fin']; ?></strong></td>
                                        <td class="texto-secundario">
                                            <?php if ($reserva['sala'] == null) { ?>
                                                —
                                            <?php } else { ?>
                                                <?php echo $reserva['sala']; ?>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ($reserva['modulo'] == null) { ?>
                                                <span class="etiqueta-eliminado">Módulo eliminado</span>
                                            <?php } else { ?>
                                                <strong><?php echo $reserva['modulo']; ?></strong>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ($reserva['nom_real'] == null) { ?>
                                                <span class="etiqueta-eliminado">Usuario eliminado</span>
                                            <?php } else { ?>
                                                <?php echo $reserva['nom_real'] . ' ' . $reserva['cognom_real']; ?>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <?php if ($reserva['en_curso'] == 1) { ?>
                                                <span class="etiqueta-estado etiqueta-ocupat">En curso</span>
                                            <?php } elseif ($reserva['terminada'] == 1) { ?>
                                                <span class="etiqueta-estado etiqueta-pasada">Pasada</span>
                                            <?php } else { ?>
                                                <span class="etiqueta-estado etiqueta-reservat">Futura</span>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                <?php } ?>
            </section>
        <?php } ?>
    </main>
</body>
</html>
