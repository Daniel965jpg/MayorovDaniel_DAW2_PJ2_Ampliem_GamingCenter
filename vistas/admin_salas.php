<?php
// VISTA: ADMIN - LISTADO DE SALAS
// Tabla de salas con su miniatura, tipo y cuántos módulos tiene.
// Filtros que se suman: nombre y tipo.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

// Tipos de sala: texto en pantalla e icono de Font Awesome
$nombres_tipo = [
    'pc' => 'PC',
    'consola' => 'Consola',
    'vip' => 'VIP',
    'mixta' => 'Mixta'
];
$iconos_tipo = [
    'pc' => 'fa-desktop',
    'consola' => 'fa-gamepad',
    'vip' => 'fa-crown',
    'mixta' => 'fa-shuffle'
];

$filtro_buscar = '';
$filtro_tipo = '';

if (isset($_GET['buscar'])) {
    $filtro_buscar = limpiarDato($_GET['buscar']);
}
if (isset($_GET['tipo'])) {
    $filtro_tipo = limpiarDato($_GET['tipo']);
}

try {
    // LEFT JOIN para que también salgan las salas sin módulos (con 0).
    // COUNT(modulos.id_modulo) no cuenta los NULL, por eso una sala vacía da 0 y no 1
    $sql = "SELECT salas.id_sala, salas.nombre, salas.tipo, salas.imagen,
                   COUNT(modulos.id_modulo) AS total_modulos
            FROM salas
            LEFT JOIN modulos ON modulos.id_sala = salas.id_sala
            WHERE 1=1";
    $datos = [];

    if (!empty($filtro_buscar)) {
        $sql = $sql . " AND salas.nombre LIKE ?";
        $datos[] = '%' . $filtro_buscar . '%';
    }
    if (!empty($filtro_tipo)) {
        $sql = $sql . " AND salas.tipo = ?";
        $datos[] = $filtro_tipo;
    }

    $sql = $sql . " GROUP BY salas.id_sala, salas.nombre, salas.tipo, salas.imagen
                    ORDER BY salas.id_sala";

    $stmt = $conexion->prepare($sql);
    $stmt->execute($datos);
    $salas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar las salas: " . $e->getMessage();
    die();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salas - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <h1 class="cabecera-titulo">Gestión de salas</h1>
        <a href="admin_sala_form.php" class="boton-nuevo"><i class="fa-solid fa-plus"></i> Nueva sala</a>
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
        <form method="GET" action="admin_salas.php" class="barra-filtros">
            <i class="fa-solid fa-filter"></i>
            <input type="text" name="buscar" placeholder="Nombre de la sala" aria-label="Buscar" value="<?php echo $filtro_buscar; ?>">
            <select name="tipo" aria-label="Tipo de sala">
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
            <a href="admin_salas.php" class="boton-limpiar">Limpiar</a>
        </form>

        <section class="crud-panel">
            <div class="crud-panel-cabecera">
                <h2>Salas</h2>
                <span><?php echo count($salas); ?> salas</span>
            </div>

            <?php if (empty($salas)) { ?>
                <p class="mensaje-vacio">No hay salas con estos filtros.</p>
            <?php } else { ?>
                <div class="crud-tabla-contenedor">
                    <table class="crud-tabla">
                        <thead>
                            <tr>
                                <th>Imagen</th>
                                <th>Nombre</th>
                                <th>Tipo</th>
                                <th>Módulos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($salas as $sala) { ?>
                                <?php $ruta_imagen = imagenSala($sala['imagen']); ?>
                                <tr>
                                    <td>
                                        <?php if (!empty($ruta_imagen)) { ?>
                                            <img src="<?php echo htmlspecialchars($ruta_imagen); ?>" alt="<?php echo $sala['nombre']; ?>" class="crud-miniatura imagen-ampliable" title="Ver en grande" onclick="verImagenSala(this.src, this.alt)">
                                        <?php } else { ?>
                                            <!-- Sin foto (o el archivo no está en uploads/salas/): icono -->
                                            <div class="crud-miniatura crud-miniatura-vacia"><i class="fa-solid fa-image"></i></div>
                                        <?php } ?>
                                    </td>
                                    <td><?php echo $sala['nombre']; ?></td>
                                    <td>
                                        <span class="etiqueta-estado etiqueta-tipo-<?php echo $sala['tipo']; ?>">
                                            <i class="fa-solid <?php echo $iconos_tipo[$sala['tipo']]; ?>"></i> <?php echo $nombres_tipo[$sala['tipo']]; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="texto-secundario"><i class="fa-solid fa-cubes"></i> <?php echo $sala['total_modulos']; ?></span>
                                    </td>
                                    <td>
                                        <div class="crud-acciones">
                                            <a href="admin_sala_form.php?id=<?php echo $sala['id_sala']; ?>" class="boton-editar"><i class="fa-solid fa-pen"></i> Editar</a>
                                            <!-- data-modulos: si es mayor que 0, script.js avisa de que no se puede borrar -->
                                            <a href="../procs/sala_eliminar_proc.php?id_sala=<?php echo $sala['id_sala']; ?>"
                                               class="boton-eliminar"
                                               data-nombre="<?php echo $sala['nombre']; ?>"
                                               data-modulos="<?php echo $sala['total_modulos']; ?>"
                                               data-pregunta="¿Eliminar la sala?"
                                               data-texto="<?php echo $sala['nombre']; ?> se borrará para siempre junto con su imagen."
                                               data-peligro="si"
                                               onclick="return confirmarEliminarSala(this)"><i class="fa-solid fa-trash"></i> Eliminar</a>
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
