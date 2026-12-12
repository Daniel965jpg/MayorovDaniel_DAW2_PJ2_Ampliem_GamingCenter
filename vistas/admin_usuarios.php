<?php
// VISTA: ADMIN - LISTADO DE USUARIOS
// Tabla de todos los usuarios con dos filtros que se suman (texto y rol).
// Desde aquí se va al formulario (crear/editar) y al proceso de eliminar.

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];

// Roles que existen en la BD y cómo los escribimos en pantalla
$nombres_rol = [
    'admin' => 'Admin',
    'gamemaster' => 'Gamemaster',
    'gerent' => 'Gerent',
    'manteniment' => 'Manteniment'
];

// Filtros (si no llegan se quedan vacíos y no filtran)
$filtro_buscar = '';
$filtro_rol = '';

if (isset($_GET['buscar'])) {
    $filtro_buscar = limpiarDato($_GET['buscar']);
}
if (isset($_GET['rol'])) {
    $filtro_rol = limpiarDato($_GET['rol']);
}

try {
    // Igual que en el histórico: WHERE 1=1 y cada filtro elegido añade su "AND ..."
    $sql = "SELECT id_usuario, username, nom_real, cognom_real, rol FROM usuarios WHERE 1=1";
    $datos = [];

    if (!empty($filtro_buscar)) {
        // El mismo texto se busca en las tres columnas, por eso va tres veces en $datos
        $sql = $sql . " AND (username LIKE ? OR nom_real LIKE ? OR cognom_real LIKE ?)";
        $datos[] = '%' . $filtro_buscar . '%';
        $datos[] = '%' . $filtro_buscar . '%';
        $datos[] = '%' . $filtro_buscar . '%';
    }
    if (!empty($filtro_rol)) {
        $sql = $sql . " AND rol = ?";
        $datos[] = $filtro_rol;
    }

    $sql = $sql . " ORDER BY rol, username";

    $stmt = $conexion->prepare($sql);
    $stmt->execute($datos);
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar los usuarios: " . $e->getMessage();
    die();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Usuarios - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <h1 class="cabecera-titulo">Gestión de usuarios</h1>
        <a href="admin_usuario_form.php" class="boton-nuevo"><i class="fa-solid fa-plus"></i> Nuevo usuario</a>
    </header>

    <?php
    // Los mensajes de los procesos los enseña script.js en un SweetAlert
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
        <!-- Filtros sumativos: se pueden usar los dos a la vez -->
        <form method="GET" action="admin_usuarios.php" class="caja-filtros">
            <div class="filtro">
                <label for="buscar">Buscar</label>
                <input type="text" name="buscar" id="buscar" placeholder="Usuario, nombre o apellido" value="<?php echo $filtro_buscar; ?>">
            </div>

            <div class="filtro">
                <label for="rol">Rol</label>
                <select name="rol" id="rol">
                    <option value="">Todos</option>
                    <?php foreach ($nombres_rol as $valor => $texto) { ?>
                        <?php if ($valor == $filtro_rol) { ?>
                            <option value="<?php echo $valor; ?>" selected><?php echo $texto; ?></option>
                        <?php } else { ?>
                            <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                        <?php } ?>
                    <?php } ?>
                </select>
            </div>

            <div class="filtro-botones">
                <button type="submit" class="boton-filtrar">Filtrar</button>
                <a href="admin_usuarios.php" class="boton-limpiar">Limpiar</a>
            </div>
        </form>

        <section class="crud-panel">
            <div class="crud-panel-cabecera">
                <h2>Usuarios</h2>
                <span><?php echo count($usuarios); ?> usuarios</span>
            </div>

            <?php if (empty($usuarios)) { ?>
                <p class="mensaje-vacio">No hay usuarios con estos filtros.</p>
            <?php } else { ?>
                <div class="crud-tabla-contenedor">
                    <table class="crud-tabla">
                        <thead>
                            <tr>
                                <th>Usuario</th>
                                <th>Nombre</th>
                                <th>Apellido</th>
                                <th>Rol</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($usuarios as $usuario) { ?>
                                <tr>
                                    <!-- Los datos se guardan pasando por limpiarDato, así que se pintan tal cual -->
                                    <td><?php echo $usuario['username']; ?></td>
                                    <td><?php echo $usuario['nom_real']; ?></td>
                                    <td><?php echo $usuario['cognom_real']; ?></td>
                                    <td>
                                        <span class="etiqueta-estado etiqueta-rol-<?php echo $usuario['rol']; ?>"><?php echo $nombres_rol[$usuario['rol']]; ?></span>
                                    </td>
                                    <td>
                                        <div class="crud-acciones">
                                            <a href="admin_usuario_form.php?id=<?php echo $usuario['id_usuario']; ?>" class="boton-editar"><i class="fa-solid fa-pen"></i> Editar</a>
                                            <?php if ($usuario['id_usuario'] == $mi_id) { ?>
                                                <!-- El admin no puede borrarse a sí mismo: en su fila no hay botón -->
                                                <span class="texto-secundario">(tú)</span>
                                            <?php } else { ?>
                                                <a href="../procs/usuario_eliminar_proc.php?id_usuario=<?php echo $usuario['id_usuario']; ?>"
                                                   class="boton-eliminar"
                                                   data-nombre="<?php echo $usuario['username']; ?>"
                                                   onclick="return confirmarEliminarUsuario(this)"><i class="fa-solid fa-trash"></i> Eliminar</a>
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
