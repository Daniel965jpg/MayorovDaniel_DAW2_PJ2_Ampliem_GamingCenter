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

// Texto e icono de la zona para la cabecera
$zonas_sala = [
    'pc' => ['texto' => 'PC STANDARD', 'icono' => 'fa-computer'],
    'consola' => ['texto' => 'CONSOLA', 'icono' => 'fa-gamepad'],
    'vip' => ['texto' => 'VIP', 'icono' => 'fa-crown'],
    'mixta' => ['texto' => 'MIXTA', 'icono' => 'fa-shuffle']
];
$zona_sala = $zonas_sala[$sala_activa['tipo']];

// Esta vista no es la de ocupados (lo mira tarjeta_modulo.php)
$desde_ocupados = false;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $sala_activa['nombre']; ?> - Hidden Arena</title>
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
        <!-- Una sola cabecera: imagen, nombre y contadores a la izquierda; selector e historial a la derecha -->
        <section class="sala-cabecera sala-<?php echo $sala_activa['tipo']; ?>">
            <div class="sala-titulo">
                <?php if ($ruta_imagen != '') { ?>
                    <img src="<?php echo htmlspecialchars($ruta_imagen); ?>" alt="<?php echo $sala_activa['nombre']; ?>" class="sala-miniatura imagen-ampliable" title="Ver en grande" onclick="verImagenSala(this.src, this.alt)">
                <?php } else { ?>
                    <!-- Sin imagen (o el archivo no está en uploads/salas/): el icono de la zona -->
                    <div class="sala-miniatura sala-miniatura-vacia"><i class="fa-solid <?php echo $zona_sala['icono']; ?>"></i></div>
                <?php } ?>
                <div>
                    <span class="badge-zona"><i class="fa-solid <?php echo $zona_sala['icono']; ?>"></i> <?php echo $zona_sala['texto']; ?></span>
                    <h1><?php echo $sala_activa['nombre']; ?></h1>
                    <!-- El title de cada etiqueta hace de leyenda de los 3 estados -->
                    <p class="sala-contadores">
                        <?php echo $conteo['total']; ?> módulos
                        <span class="etiqueta-estado etiqueta-lliure" title="Sin ocupación ni reservas ahora"><?php echo $conteo['lliure']; ?> Lliure</span>
                        <span class="etiqueta-estado etiqueta-ocupat" title="Ocupación directa o reserva en curso"><?php echo $conteo['ocupat']; ?> Ocupat</span>
                        <span class="etiqueta-estado etiqueta-reservat" title="Reserva más tarde hoy"><?php echo $conteo['reservat']; ?> Reservat</span>
                    </p>
                </div>
            </div>

            <div class="sala-controles">
                <!-- Selector de sala: script.js envía el formulario al cambiarlo -->
                <form method="GET" action="sala.php" id="formulario-sala" class="selector-sala">
                    <!-- Reenviamos la zona para no perderla al cambiar de sala -->
                    <input type="hidden" name="tipo" value="<?php echo $sala_activa['tipo']; ?>">
                    <label for="id_sala">Sala</label>
                    <select name="id_sala" id="id_sala">
                        <?php foreach ($salas as $sala) { ?>
                            <?php if ($sala['id_sala'] == $sala_activa['id_sala']) { ?>
                                <option value="<?php echo $sala['id_sala']; ?>" selected><?php echo $sala['nombre']; ?></option>
                            <?php } else { ?>
                                <option value="<?php echo $sala['id_sala']; ?>"><?php echo $sala['nombre']; ?></option>
                            <?php } ?>
                        <?php } ?>
                    </select>
                </form>

                <!-- El histórico solo lo ven admin y gerent, así que el gamemaster no tiene este botón -->
                <?php if ($rol_actual == 'admin') { ?>
                    <a href="historico.php?id_sala=<?php echo $sala_activa['id_sala']; ?>" class="boton-cabecera"><i class="fa-solid fa-clock-rotate-left"></i> Historial</a>
                <?php } ?>
            </div>
        </section>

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
