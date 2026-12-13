<?php
// VISTA: PANEL DE CONTROL
// Página principal después del login: resumen del local y 4 tarjetas (3 zonas con sus salas
// y una acción según el rol), con los módulos Lliure, Ocupat y Reservat de este momento.

session_start();

// El panel lo ven los 4 roles; control_rol.php comprueba la sesión y el rol en la BD
$roles_permitidos = ['admin', 'gamemaster', 'gerent', 'manteniment'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

// Solo admin y gamemaster pueden entrar a las salas; gerent y manteniment solo miran
if ($rol_actual == 'admin' || $rol_actual == 'gamemaster') {
    $puede_entrar = true;
} else {
    $puede_entrar = false;
}

try {
    $stmt = $conexion->prepare("SELECT id_sala, nombre, tipo, imagen FROM salas ORDER BY id_sala");
    $stmt->execute();
    $lista_salas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar el panel: " . $e->getMessage();
    die();
}

// Agrupamos los módulos por sala y por zona para poder contar sus estados
$modulos_sala = [];
$modulos_zona = ['pc' => [], 'consola' => [], 'vip' => [], 'mixta' => []];
foreach ($modulos_estado as $modulo) {
    $modulos_sala[$modulo['id_sala']][] = $modulo;
    $modulos_zona[$modulo['tipo_sala']][] = $modulo;
}

// Cada sala con sus módulos y contadores, repartida por zona (la imagen se ve en sala.php, no aquí)
$salas_zona = ['pc' => [], 'consola' => [], 'vip' => [], 'mixta' => []];
foreach ($lista_salas as $sala) {
    if (isset($modulos_sala[$sala['id_sala']])) {
        $lista_modulos = $modulos_sala[$sala['id_sala']];
    } else {
        $lista_modulos = [];
    }
    $sala['modulos'] = $lista_modulos;
    $sala['conteo'] = contarEstados($lista_modulos);
    $salas_zona[$sala['tipo']][] = $sala;
}

// Las zonas del local: título, icono y descripción (el color lo pone la clase tarjeta-pc, -consola, -vip o -mixta)
$zonas = [
    'pc' => ['titulo' => 'PC Standard', 'icono' => 'fa-computer', 'descripcion' => 'Ordenadores para jugar solo, en dúo o en squad'],
    'consola' => ['titulo' => 'Consolas y Simuladores', 'icono' => 'fa-gamepad', 'descripcion' => 'PS5, simuladores y VR'],
    'vip' => ['titulo' => 'Salas VIP', 'icono' => 'fa-crown', 'descripcion' => 'Equipos Pro para grupos']
];

// Las salas mixtas (PC y consolas juntos) solo salen si hay alguna creada
if (!empty($salas_zona['mixta'])) {
    $zonas['mixta'] = ['titulo' => 'Salas Mixtas', 'icono' => 'fa-shuffle', 'descripcion' => 'PC y consolas en la misma sala'];
}

// La cuarta tarjeta cambia según el rol: a dónde lleva y qué texto enseña
if ($rol_actual == 'gamemaster') {
    $accion = ['enlace' => 'reservas.php', 'titulo' => 'Reservas', 'icono' => 'fa-calendar-check', 'descripcion' => 'Reserva un módulo para otro día u hora'];
} elseif ($rol_actual == 'manteniment') {
    $accion = ['enlace' => 'mantenimiento.php', 'titulo' => 'Mantenimiento', 'icono' => 'fa-screwdriver-wrench', 'descripcion' => 'Retira puestos averiados y márcalos como reparados'];
} else {
    $accion = ['enlace' => 'historico.php', 'titulo' => 'Histórico', 'icono' => 'fa-clock-rotate-left', 'descripcion' => 'Registro de ocupaciones y reservas'];
}

$conteo_total = contarEstados($modulos_estado);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel de Control - Hidden Arena</title>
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

    <!-- Cabecera igual que en el resto de pantallas: título y resumen de todo el local -->
    <header class="cabecera">
        <div>
            <h1 class="cabecera-titulo">Panel de control</h1>
            <p class="cabecera-subtitulo">Estado del local en tiempo real</p>
        </div>
        <p class="resumen-texto">
            <strong><?php echo $conteo_total['total']; ?> módulos</strong>
            <span class="etiqueta-estado etiqueta-lliure"><?php echo $conteo_total['lliure']; ?> Lliure</span>
            <span class="etiqueta-estado etiqueta-ocupat"><?php echo $conteo_total['ocupat']; ?> Ocupat</span>
            <span class="etiqueta-estado etiqueta-reservat"><?php echo $conteo_total['reservat']; ?> Reservat</span>
        </p>
    </header>

    <?php
    // Avisos que dejan los procesos (por ejemplo un acceso denegado)
    if (isset($_SESSION['error'])) {
        echo "<div class='mensaje-aviso mensaje-aviso-error'>" . $_SESSION['error'] . "</div>";
        unset($_SESSION['error']);
    }
    ?>

    <main class="panel-contenido">
        <!-- Las 4 tarjetas: 3 zonas con la lista de sus salas y la acción de cada rol -->
        <div class="zonas">
            <?php foreach ($zonas as $tipo_zona => $zona) { ?>
                <?php $conteo_zona = contarEstados($modulos_zona[$tipo_zona]); ?>
                <section class="tarjeta-zona tarjeta-<?php echo $tipo_zona; ?>">
                    <div class="zona-cabecera">
                        <i class="fa-solid <?php echo $zona['icono']; ?> icono-dashboard"></i>
                        <div>
                            <h2><?php echo $zona['titulo']; ?></h2>
                            <p class="zona-descripcion"><?php echo $zona['descripcion']; ?></p>
                        </div>
                    </div>

                    <!-- Resumen de la zona en una línea -->
                    <p class="zona-totales">
                        <span class="texto-lliure"><?php echo $conteo_zona['lliure']; ?> Lliure</span>
                        <span class="zona-punto">·</span>
                        <span class="texto-ocupat"><?php echo $conteo_zona['ocupat']; ?> Ocupat</span>
                        <span class="zona-punto">·</span>
                        <span class="texto-reservat"><?php echo $conteo_zona['reservat']; ?> Reservat</span>
                    </p>

                    <ul class="lista-salas">
                        <?php foreach ($salas_zona[$tipo_zona] as $sala) { ?>
                            <li>
                                <?php
                                // Sin href la fila no se puede pulsar: así queda de solo lectura
                                if ($puede_entrar) {
                                    $atributo_enlace = 'href="sala.php?tipo=' . $sala['tipo'] . '&id_sala=' . $sala['id_sala'] . '"';
                                } else {
                                    $atributo_enlace = '';
                                }
                                ?>
                                <a <?php echo $atributo_enlace; ?> class="fila-sala">
                                    <!-- Arriba el nombre completo y la flecha -->
                                    <span class="fila-cabecera">
                                        <span class="nombre-sala"><?php echo $sala['nombre']; ?></span>
                                        <?php if ($puede_entrar) { ?>
                                            <i class="fa-solid fa-chevron-right"></i>
                                        <?php } ?>
                                    </span>
                                    <!-- Abajo un punto por módulo con el color de su estado y cuántos quedan libres -->
                                    <span class="fila-estado">
                                        <span class="puntos-sala">
                                            <?php foreach ($sala['modulos'] as $modulo) { ?>
                                                <span class="punto-modulo punto-<?php echo $modulo['estado']; ?>" title="<?php echo $modulo['nombre']; ?>: <?php echo $modulo['estado_texto']; ?>"></span>
                                            <?php } ?>
                                        </span>
                                        <span class="libres-sala"><?php echo $sala['conteo']['lliure']; ?>/<?php echo $sala['conteo']['total']; ?> libres</span>
                                    </span>
                                </a>
                            </li>
                        <?php } ?>
                    </ul>
                </section>
            <?php } ?>

            <!-- Cuarta tarjeta según el rol -->
            <a href="<?php echo $accion['enlace']; ?>" class="tarjeta-zona tarjeta-accion">
                <i class="fa-solid <?php echo $accion['icono']; ?> icono-dashboard"></i>
                <h2><?php echo $accion['titulo']; ?></h2>
                <p class="zona-descripcion"><?php echo $accion['descripcion']; ?></p>
                <span class="boton-zona">Entrar <i class="fa-solid fa-arrow-right"></i></span>
            </a>
        </div>
    </main>
</body>
</html>
