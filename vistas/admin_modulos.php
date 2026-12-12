<?php
// VISTA: ADMIN - LISTADO DE MÓDULOS
// Todos los módulos con su sala, tipo, puestos frente a capacidad y estado de ahora mismo.
// Filtros que se suman: sala y tipo.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
// Deja en $modulos_estado cada módulo con su sala, sus llocs y su estado calculado
require_once '../includes/estado_modulos.php';

$nombres_tipo = [
    'solo' => 'Solo',
    'duo' => 'Dúo',
    'squad' => 'Squad',
    'party' => 'Party'
];

$filtro_sala = '';
$filtro_tipo = '';

if (isset($_GET['id_sala'])) {
    $filtro_sala = limpiarDato($_GET['id_sala']);
}
if (isset($_GET['tipo'])) {
    $filtro_tipo = limpiarDato($_GET['tipo']);
}

try {
    $stmt = $conexion->prepare("SELECT id_sala, nombre FROM salas ORDER BY id_sala");
    $stmt->execute();
    $salas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar las salas: " . $e->getMessage();
    die();
}

// Los módulos ya los tenemos todos con su estado: filtramos aquí con un foreach,
// igual que en ocupados.php. Un módulo entra si cumple todos los filtros elegidos
$modulos = [];
foreach ($modulos_estado as $modulo) {
    $cumple = true;
    if (!empty($filtro_sala) && $modulo['id_sala'] != $filtro_sala) {
        $cumple = false;
    }
    if (!empty($filtro_tipo) && $modulo['tipo'] != $filtro_tipo) {
        $cumple = false;
    }
    if ($cumple) {
        $modulos[] = $modulo;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Módulos - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <h1 class="cabecera-titulo">Gestión de módulos</h1>
        <a href="admin_modulo_form.php" class="boton-nuevo"><i class="fa-solid fa-plus"></i> Nuevo módulo</a>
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
        <!-- Filtros en una sola línea -->
        <form method="GET" action="admin_modulos.php" class="barra-filtros">
            <i class="fa-solid fa-filter"></i>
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
            <select name="tipo" aria-label="Tipo de módulo">
                <option value="">Todos los tipos</option>
                <?php foreach ($nombres_tipo as $valor => $texto) { ?>
                    <?php if ($valor == $filtro_tipo) { ?>
                        <option value="<?php echo $valor; ?>" selected><?php echo $texto; ?></option>
                    <?php } else { ?>
                        <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                    <?php } ?>
                <?php } ?>
            </select>
            <button type="submit" class="boton-filtrar">Filtrar</button>
            <a href="admin_modulos.php" class="boton-limpiar">Limpiar</a>
        </form>

        <section class="crud-panel">
            <div class="crud-panel-cabecera">
                <h2>Módulos</h2>
                <span><?php echo count($modulos); ?> módulos</span>
            </div>

            <?php if (empty($modulos)) { ?>
                <p class="mensaje-vacio">No hay módulos con estos filtros.</p>
            <?php } else { ?>
                <div class="crud-tabla-contenedor">
                    <table class="crud-tabla">
                        <thead>
                            <tr>
                                <th>Sala</th>
                                <th>Módulo</th>
                                <th>Tipo</th>
                                <th>Puestos</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($modulos as $modulo) { ?>
                                <tr>
                                    <td class="texto-secundario"><?php echo $modulo['sala']; ?></td>
                                    <td><strong><?php echo $modulo['nombre']; ?></strong></td>
                                    <td><?php echo $nombres_tipo[$modulo['tipo']]; ?></td>
                                    <td>
                                        <!-- Asignados / capacidad. En naranja si no tiene ninguno operativo -->
                                        <?php if ($modulo['operativos'] == 0) { ?>
                                            <span class="capacidad capacidad-aviso"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo count($modulo['llocs']); ?>/<?php echo $modulo['capacidad']; ?></span>
                                        <?php } else { ?>
                                            <span class="capacidad"><?php echo count($modulo['llocs']); ?>/<?php echo $modulo['capacidad']; ?></span>
                                        <?php } ?>
                                        <span class="texto-secundario">· <?php echo $modulo['operativos']; ?> operativos</span>
                                    </td>
                                    <td>
                                        <span class="etiqueta-estado etiqueta-<?php echo $modulo['estado']; ?>"><?php echo $modulo['estado_texto']; ?></span>
                                    </td>
                                    <td>
                                        <div class="crud-acciones">
                                            <a href="admin_modulo_llocs.php?id=<?php echo $modulo['id_modulo']; ?>" class="boton-puestos"><i class="fa-solid fa-plug"></i> Puestos</a>
                                            <a href="admin_modulo_form.php?id=<?php echo $modulo['id_modulo']; ?>" class="boton-editar"><i class="fa-solid fa-pen"></i> Editar</a>
                                            <?php if ($modulo['estado'] == 'ocupat') { ?>
                                                <!-- Ocupado ahora mismo: no se puede borrar (el proceso también lo comprueba) -->
                                                <span class="texto-secundario" title="Está ocupado ahora mismo"><i class="fa-solid fa-lock"></i></span>
                                            <?php } else { ?>
                                                <a href="../procs/modulo_eliminar_proc.php?id_modulo=<?php echo $modulo['id_modulo']; ?>"
                                                   class="boton-eliminar"
                                                   data-pregunta="¿Eliminar el módulo?"
                                                   data-texto="<?php echo $modulo['nombre']; ?> se borrará. Sus puestos vuelven al almacén y sus reservas futuras se cancelan."
                                                   data-peligro="si"
                                                   onclick="return confirmarEnlace(this)"><i class="fa-solid fa-trash"></i> Eliminar</a>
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
