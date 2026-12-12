<?php
// VISTA: MÓDULOS OCUPADOS
// Todos los módulos Ocupat del local (por ocupación directa o por reserva en curso),
// con filtros por sala y gamemaster y el cierre de local.

session_start();

$roles_permitidos = ['admin', 'gamemaster'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

$mi_id = $_SESSION['usuario'];

// Leemos los filtros de la URL; si llegan vacíos, no se filtra
$filtro_sala = '';
$filtro_usuario = '';

if (isset($_GET['id_sala'])) {
    $filtro_sala = limpiarDato($_GET['id_sala']);
}
if (isset($_GET['id_usuario'])) {
    $filtro_usuario = limpiarDato($_GET['id_usuario']);
}

// El botón de Cierre de Local solo lo ve el admin (el rol viene de control_rol.php, de la BD)
if ($rol_actual == 'admin') {
    $es_admin = true;
} else {
    $es_admin = false;
}

try {
    // Opciones de los desplegables de sala y gamemaster
    $stmt = $conexion->prepare("SELECT id_sala, nombre FROM salas ORDER BY id_sala");
    $stmt->execute();
    $salas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // En el de gamemaster no sale el admin, porque no ocupa módulos
    $stmt = $conexion->prepare("SELECT id_usuario, nom_real, cognom_real FROM usuarios WHERE rol = ? ORDER BY nom_real");
    $stmt->execute(['gamemaster']);
    $usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar los filtros: " . $e->getMessage();
    die();
}

// El estado se calcula en PHP (estado_modulos.php), así que los filtros se aplican aquí:
// el módulo tiene que estar Ocupat y cumplir todos los filtros que se hayan elegido
$ocupados = [];
foreach ($modulos_estado as $modulo) {
    if ($modulo['estado'] == 'ocupat') {
        $cumple = true;
        if (!empty($filtro_sala) && $modulo['id_sala'] != $filtro_sala) {
            $cumple = false;
        }
        if (!empty($filtro_usuario) && $modulo['responsable_id'] != $filtro_usuario) {
            $cumple = false;
        }
        if ($cumple) {
            $ocupados[] = $modulo;
        }
    }
}

// Aquí los botones de las tarjetas tienen que volver a esta página
$desde_ocupados = true;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Módulos ocupados - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-panel">
    <!-- Vídeo de fondo -->
    <video id="bg-video" class="video-fondo" autoplay loop muted playsinline>
        <source src="../img/video-fondo-gamingcenter.mp4" type="video/mp4">
    </video>

    <?php include '../includes/menu.php'; ?>

    <!-- Cabecera: volver, título y botón de cierre -->
    <header class="cabecera">
        <a href="dashboard.php" class="boton-volver">&lt; Volver al panel</a>
        <h1 class="cabecera-titulo">Módulos ocupados (<?php echo count($ocupados); ?>)</h1>
        <div class="cabecera-acciones">
            <!-- Cierre de Local: solo para el admin -->
            <?php if ($es_admin) { ?>
                <a href="../procs/cierre_local_proc.php" id="boton-cierre" class="boton-cierre">Cierre de Local</a>
            <?php } ?>
        </div>
    </header>

    <?php
    // Dejamos los mensajes en divs ocultos y script.js los enseña en un SweetAlert
    if (isset($_SESSION['error'])) {
        echo "<div id='aviso-error' class='oculto'>" . $_SESSION['error'] . "</div>";
        unset($_SESSION['error']);
    }
    if (isset($_SESSION['exito'])) {
        echo "<div id='aviso-exito' class='oculto'>" . $_SESSION['exito'] . "</div>";
        unset($_SESSION['exito']);
    }
    ?>

    <main class="vista-ocupados">
        <!-- Filtros: al cambiar un desplegable, script.js envía el formulario -->
        <form method="GET" action="ocupados.php" id="formulario-filtros" class="caja-filtros">
            <div class="filtro">
                <label for="filtro-sala">Sala</label>
                <select name="id_sala" id="filtro-sala">
                    <option value="">Todas</option>
                    <?php foreach ($salas as $sala) { ?>
                        <?php if ($sala['id_sala'] == $filtro_sala) { ?>
                            <option value="<?php echo $sala['id_sala']; ?>" selected><?php echo htmlspecialchars($sala['nombre']); ?></option>
                        <?php } else { ?>
                            <option value="<?php echo $sala['id_sala']; ?>"><?php echo htmlspecialchars($sala['nombre']); ?></option>
                        <?php } ?>
                    <?php } ?>
                </select>
            </div>

            <div class="filtro">
                <label for="filtro-gamemaster">Gamemaster</label>
                <select name="id_usuario" id="filtro-gamemaster">
                    <option value="">Todos</option>
                    <?php foreach ($usuarios as $gamemaster) { ?>
                        <?php if ($gamemaster['id_usuario'] == $filtro_usuario) { ?>
                            <option value="<?php echo $gamemaster['id_usuario']; ?>" selected><?php echo htmlspecialchars($gamemaster['nom_real'] . ' ' . $gamemaster['cognom_real']); ?></option>
                        <?php } else { ?>
                            <option value="<?php echo $gamemaster['id_usuario']; ?>"><?php echo htmlspecialchars($gamemaster['nom_real'] . ' ' . $gamemaster['cognom_real']); ?></option>
                        <?php } ?>
                    <?php } ?>
                </select>
            </div>

            <div class="filtro-botones">
                <a href="ocupados.php" class="boton-limpiar">Quitar filtros</a>
            </div>
        </form>

        <?php if (empty($ocupados)) { ?>
            <p class="mensaje-vacio">No hay módulos ocupados.</p>
        <?php } ?>

        <!-- Tarjetas de los módulos ocupados -->
        <div class="rejilla-modulos">
            <?php foreach ($ocupados as $modulo) { ?>
                <?php include '../includes/tarjeta_modulo.php'; ?>
            <?php } ?>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
