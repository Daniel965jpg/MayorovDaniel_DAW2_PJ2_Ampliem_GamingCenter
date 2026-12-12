<?php
// VISTA: SALA
// Módulos de una sala por GET (sala.php?tipo=pc&id_sala=3) con su estado en tiempo real.

session_start();

// En las salas se ocupa y se libera: gamemaster, y el admin para consultarlas
$roles_permitidos = ['admin', 'gamemaster'];
require_once '../includes/control_rol.php';

// Sin zona en la URL no sabemos qué sala enseñar, así que volvemos al panel
if (!isset($_GET['tipo'])) {
    header('Location: dashboard.php');
    exit();
}

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

$mi_id = $_SESSION['usuario'];
$tipo = limpiarDato($_GET['tipo']);

try {
    // Salas de esta zona para el desplegable
    $sql = "SELECT id_sala, nombre, tipo, imagen FROM salas WHERE tipo = ? ORDER BY id_sala";
    $stmt = $conexion->prepare($sql);
    $stmt->execute([$tipo]);
    $salas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar la sala: " . $e->getMessage();
    die();
}

// Si la zona no tiene salas (o el tipo es inventado), volvemos al panel con un aviso
if (empty($salas)) {
    $_SESSION['error'] = 'Esta zona todavía no tiene salas.';
    header('Location: dashboard.php');
    exit();
}

// Por defecto enseñamos la primera sala; si llega otra, la buscamos entre las de esta zona
$sala_activa = $salas[0];
if (isset($_GET['id_sala'])) {
    $id_elegido = limpiarDato($_GET['id_sala']);
    foreach ($salas as $sala) {
        if ($sala['id_sala'] == $id_elegido) {
            $sala_activa = $sala;
        }
    }
}

// Nos quedamos con los módulos de la sala elegida
$modulos_de_sala = [];
foreach ($modulos_estado as $modulo) {
    if ($modulo['id_sala'] == $sala_activa['id_sala']) {
        $modulos_de_sala[] = $modulo;
    }
}

$conteo = contarEstados($modulos_de_sala);
$ruta_imagen = imagenSala($sala_activa['imagen']);

// Texto e icono de la zona para el banner, y banner compacto si la sala no tiene imagen
$zonas_sala = [
    'pc' => ['texto' => 'PC STANDARD', 'icono' => 'fa-computer'],
    'consola' => ['texto' => 'CONSOLA', 'icono' => 'fa-gamepad'],
    'vip' => ['texto' => 'VIP', 'icono' => 'fa-crown']
];
$zona_sala = $zonas_sala[$sala_activa['tipo']];
if ($ruta_imagen == '') {
    $clase_banner = 'banner-sin-imagen';
} else {
    $clase_banner = '';
}

// Esta vista no es la de ocupados (lo mira tarjeta_modulo.php)
$desde_ocupados = false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($sala_activa['nombre']); ?> - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-panel pagina-sala">
    <!-- Vídeo de fondo -->
    <video id="bg-video" class="video-fondo" autoplay loop muted playsinline>
        <source src="../img/video-fondo-gamingcenter.mp4" type="video/mp4">
    </video>

    <?php include '../includes/menu.php'; ?>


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

    <main class="contenido-sala">
        <!-- Barra de la sala: volver, selector de sala y botón de histórico (solo admin) -->
        <div class="barra-sala barra-<?php echo $sala_activa['tipo']; ?>">
            <a href="dashboard.php" class="boton-volver"><i class="fa-solid fa-chevron-left"></i> Volver</a>

            <!-- Selector de sala: script.js envía el formulario al cambiarlo -->
            <form method="GET" action="sala.php" id="formulario-sala" class="selector-sala">
                <!-- Reenviamos la zona para no perderla al cambiar de sala -->
                <input type="hidden" name="tipo" value="<?php echo $sala_activa['tipo']; ?>">
                <label for="id_sala">Sala:</label>
                <select name="id_sala" id="id_sala">
                    <?php foreach ($salas as $sala) { ?>
                        <?php if ($sala['id_sala'] == $sala_activa['id_sala']) { ?>
                            <option value="<?php echo $sala['id_sala']; ?>" selected><?php echo htmlspecialchars($sala['nombre']); ?></option>
                        <?php } else { ?>
                            <option value="<?php echo $sala['id_sala']; ?>"><?php echo htmlspecialchars($sala['nombre']); ?></option>
                        <?php } ?>
                    <?php } ?>
                </select>
            </form>

            <!-- El histórico solo lo ven admin y gerent, así que el gamemaster no tiene este botón -->
            <?php if ($rol_actual == 'admin') { ?>
                <a href="historico.php?id_sala=<?php echo $sala_activa['id_sala']; ?>" class="boton-cabecera">Historial de Sala</a>
            <?php } ?>
        </div>
        <!-- Banner con la imagen de la sala (si no hay imagen se queda el fondo oscuro) -->
        <section class="banner-sala banner-<?php echo $sala_activa['tipo']; ?> <?php echo $clase_banner; ?>">
            <?php if ($ruta_imagen != '') { ?>
                <img src="<?php echo htmlspecialchars($ruta_imagen); ?>" alt="<?php echo htmlspecialchars($sala_activa['nombre']); ?>" class="banner-imagen">
            <?php } ?>
            <div class="banner-texto">
                <span class="badge-zona"><i class="fa-solid <?php echo $zona_sala['icono']; ?>"></i> <?php echo $zona_sala['texto']; ?></span>
                <h1><?php echo htmlspecialchars($sala_activa['nombre']); ?></h1>
                <p><?php echo $conteo['total']; ?> módulos ·
                    <span class="etiqueta-estado etiqueta-lliure"><?php echo $conteo['lliure']; ?> Lliure</span>
                    <span class="etiqueta-estado etiqueta-ocupat"><?php echo $conteo['ocupat']; ?> Ocupat</span>
                    <span class="etiqueta-estado etiqueta-reservat"><?php echo $conteo['reservat']; ?> Reservat</span>
                </p>
            </div>
        </section>

        <!-- Leyenda de los 3 estados -->
        <div class="leyenda-estados">
            <span><span class="etiqueta-estado etiqueta-lliure">Lliure</span> sin ocupación ni reservas ahora</span>
            <span><span class="etiqueta-estado etiqueta-ocupat">Ocupat</span> ocupación directa o reserva en curso</span>
            <span><span class="etiqueta-estado etiqueta-reservat">Reservat</span> reserva más tarde hoy</span>
        </div>

        <?php if (empty($modulos_de_sala)) { ?>
            <p class="mensaje-vacio">Esta sala todavía no tiene módulos.</p>
        <?php } ?>

        <div class="rejilla-modulos">
            <?php foreach ($modulos_de_sala as $modulo) { ?>
                <?php include '../includes/tarjeta_modulo.php'; ?>
            <?php } ?>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
