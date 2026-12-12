<?php
// VISTA: INVENTARIO DE PUESTOS (LLOCS)
// La ven el admin (CRUD completo) y el gamemaster (consulta + "Asignar a módulo", Pas 6 del guión).
// Filtros que se suman: nombre, tipo de dispositivo y situación (pastillas de filtro rápido).

session_start();

$roles_permitidos = ['admin', 'gamemaster'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
// Lo usamos para el desplegable de "Asignar a módulo" (solo módulos que no estén ocupados)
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
// Pastillas del filtro rápido: valor en la URL => texto
$situaciones = [
    '' => 'Todos',
    'almacen' => 'Sin asignar / Almacén',
    'asignados' => 'Asignados',
    'averiados' => 'Averiados'
];

$filtro_buscar = '';
$filtro_tipo = '';
$filtro_situacion = '';

if (isset($_GET['buscar'])) {
    $filtro_buscar = limpiarDato($_GET['buscar']);
}
if (isset($_GET['tipo'])) {
    $filtro_tipo = limpiarDato($_GET['tipo']);
}
if (isset($_GET['situacion'])) {
    $filtro_situacion = limpiarDato($_GET['situacion']);
}

try {
    // LEFT JOIN: los puestos del almacén no tienen módulo ni sala, pero tienen que salir
    $sql = "SELECT llocs.id_lloc, llocs.nombre, llocs.tipo_dispositivo, llocs.estado, llocs.id_modulo,
                   modulos.nombre AS modulo, salas.nombre AS sala
            FROM llocs
            LEFT JOIN modulos ON llocs.id_modulo = modulos.id_modulo
            LEFT JOIN salas ON modulos.id_sala = salas.id_sala
            WHERE 1=1";
    $datos = [];

    if (!empty($filtro_buscar)) {
        $sql = $sql . " AND llocs.nombre LIKE ?";
        $datos[] = '%' . $filtro_buscar . '%';
    }
    if (!empty($filtro_tipo)) {
        $sql = $sql . " AND llocs.tipo_dispositivo = ?";
        $datos[] = $filtro_tipo;
    }
    // La situación no lleva "?" porque no viene ningún dato del usuario dentro del SQL
    if ($filtro_situacion == 'almacen') {
        $sql = $sql . " AND llocs.id_modulo IS NULL";
    } elseif ($filtro_situacion == 'asignados') {
        $sql = $sql . " AND llocs.id_modulo IS NOT NULL";
    } elseif ($filtro_situacion == 'averiados') {
        $sql = $sql . " AND llocs.estado = 'averiat'";
    }

    $sql = $sql . " ORDER BY llocs.nombre";

    $stmt = $conexion->prepare($sql);
    $stmt->execute($datos);
    $llocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar el inventario: " . $e->getMessage();
    die();
}

// Módulos a los que se puede llevar un puesto del almacén (los que no están Ocupat),
// agrupados por sala para pintar un <optgroup> por sala en el desplegable
$salas_destino = [];
foreach ($modulos_estado as $modulo) {
    if ($modulo['estado'] != 'ocupat') {
        if (!isset($salas_destino[$modulo['id_sala']])) {
            $salas_destino[$modulo['id_sala']] = [
                'nombre' => $modulo['sala'],
                'tipo' => $modulo['tipo_sala'],
                'modulos' => []
            ];
        }
        $salas_destino[$modulo['id_sala']]['modulos'][] = $modulo;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventario - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <h1 class="cabecera-titulo">Inventario de puestos</h1>
        <?php if ($rol_actual == 'admin') { ?>
            <a href="admin_lloc_form.php" class="boton-nuevo"><i class="fa-solid fa-plus"></i> Nuevo puesto</a>
        <?php } ?>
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
        <form method="GET" action="admin_llocs.php" class="barra-filtros">
            <i class="fa-solid fa-filter"></i>
            <!-- La situación elegida en las pastillas se mantiene al pulsar Filtrar -->
            <input type="hidden" name="situacion" value="<?php echo $filtro_situacion; ?>">
            <input type="text" name="buscar" placeholder="Nombre (PC-10, MND...)" aria-label="Buscar" value="<?php echo $filtro_buscar; ?>">
            <select name="tipo" aria-label="Tipo de dispositivo">
                <option value="">Todos los dispositivos</option>
                <?php foreach ($nombres_dispositivo as $valor => $texto) { ?>
                    <?php if ($valor == $filtro_tipo) { ?>
                        <option value="<?php echo $valor; ?>" selected><?php echo $texto; ?></option>
                    <?php } else { ?>
                        <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                    <?php } ?>
                <?php } ?>
            </select>
            <button type="submit" class="boton-filtrar">Filtrar</button>
            <a href="admin_llocs.php" class="boton-limpiar">Limpiar</a>

            <!-- Pastillas: cada una es un enlace que mantiene el texto y el tipo ya elegidos -->
            <div class="pastillas">
                <?php foreach ($situaciones as $valor => $texto) { ?>
                    <?php $enlace = 'admin_llocs.php?situacion=' . $valor . '&tipo=' . urlencode($filtro_tipo) . '&buscar=' . urlencode($filtro_buscar); ?>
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
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($llocs as $lloc) { ?>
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
                                        <div class="crud-acciones">
                                            <?php if (empty($lloc['id_modulo']) && $lloc['estado'] == 'operatiu') { ?>
                                                <!-- Puesto libre del almacén: se puede llevar a un módulo que no esté ocupado -->
                                                <form action="../procs/modulo_lloc_asignar_proc.php" method="POST" class="form-en-linea"
                                                      data-pregunta="¿Asignar el puesto?"
                                                      data-texto="<?php echo $lloc['nombre']; ?> saldrá del almacén. Si el módulo ya está lleno, su capacidad se amplía."
                                                      onsubmit="return confirmarFormulario(this)">
                                                    <input type="hidden" name="id_lloc" value="<?php echo $lloc['id_lloc']; ?>">
                                                    <input type="hidden" name="volver" value="llocs">
                                                    <select name="id_modulo" aria-label="Módulo de destino" required>
                                                        <option value="">Módulo...</option>
                                                        <!-- Solo las salas donde encaja este aparato (un mando nunca sale en una sala de PC) -->
                                                        <?php foreach ($salas_destino as $sala_destino) { ?>
                                                            <?php if (dispositivoCompatible($lloc['tipo_dispositivo'], $sala_destino['tipo'])) { ?>
                                                                <optgroup label="<?php echo $sala_destino['nombre']; ?>">
                                                                    <?php foreach ($sala_destino['modulos'] as $destino) { ?>
                                                                        <option value="<?php echo $destino['id_modulo']; ?>"><?php echo $destino['nombre']; ?> (<?php echo count($destino['llocs']); ?>/<?php echo $destino['capacidad']; ?>)</option>
                                                                    <?php } ?>
                                                                </optgroup>
                                                            <?php } ?>
                                                        <?php } ?>
                                                    </select>
                                                    <button type="submit"><i class="fa-solid fa-plus"></i> Asignar a módulo</button>
                                                </form>
                                            <?php } ?>

                                            <?php if ($rol_actual == 'admin') { ?>
                                                <a href="admin_lloc_form.php?id=<?php echo $lloc['id_lloc']; ?>" class="boton-editar"><i class="fa-solid fa-pen"></i> Editar</a>
                                                <?php if (empty($lloc['id_modulo'])) { ?>
                                                    <!-- Solo se borra lo que está en el almacén -->
                                                    <a href="../procs/lloc_eliminar_proc.php?id_lloc=<?php echo $lloc['id_lloc']; ?>"
                                                       class="boton-eliminar"
                                                       data-pregunta="¿Eliminar el puesto?"
                                                       data-texto="<?php echo $lloc['nombre']; ?> se borrará del inventario para siempre."
                                                       data-peligro="si"
                                                       onclick="return confirmarEnlace(this)"><i class="fa-solid fa-trash"></i> Eliminar</a>
                                                <?php } ?>
                                            <?php } ?>
                                        </div>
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
