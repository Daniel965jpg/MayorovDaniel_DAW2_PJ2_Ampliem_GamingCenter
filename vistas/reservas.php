<?php
// VISTA: RESERVAS ANTICIPADAS (rol gamemaster, puntos 28-30 del guión)
// Arriba, el formulario para reservar un módulo (llega ?id_modulo=... desde el botón Reservar de sala.php).
// Abajo, las reservas que están en curso o por llegar, con filtro por sala y día y botón Cancelar.
// El admin también entra, pero solo para consultar y cancelar: reservar es cosa del gamemaster.

session_start();

$roles_permitidos = ['gamemaster', 'admin'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';
require_once '../includes/estado_modulos.php';

// Módulo que viene preseleccionado desde sala.php
$id_modulo_elegido = '';
if (isset($_GET['id_modulo'])) {
    $id_modulo_elegido = limpiarDato($_GET['id_modulo']);
}

$filtro_sala = '';
$filtro_fecha = '';
if (isset($_GET['id_sala'])) {
    $filtro_sala = limpiarDato($_GET['id_sala']);
}
if (isset($_GET['fecha'])) {
    $filtro_fecha = limpiarDato($_GET['fecha']);
}

// Módulos que se pueden reservar (con al menos un puesto operativo), agrupados por sala
// para pintar un <optgroup> por sala
$salas_reserva = [];
foreach ($modulos_estado as $modulo) {
    if ($modulo['operativos'] > 0) {
        if (!isset($salas_reserva[$modulo['id_sala']])) {
            $salas_reserva[$modulo['id_sala']] = [
                'nombre' => $modulo['sala'],
                'modulos' => []
            ];
        }
        $salas_reserva[$modulo['id_sala']]['modulos'][] = $modulo;
    }
}

try {
    // Hoy y la hora de ahora los decide MySQL (igual que los estados); los usa script.js
    $stmt = $conexion->prepare("SELECT CURDATE() AS hoy, TIME_FORMAT(CURTIME(), '%H:%i') AS ahora");
    $stmt->execute();
    $reloj = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $conexion->prepare("SELECT id_sala, nombre FROM salas ORDER BY id_sala");
    $stmt->execute();
    $salas = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Reservas que no han terminado: de días futuros o de hoy con hora_fin por llegar.
    // en_curso = 1 si ya ha empezado (esas ya no se pueden cancelar)
    $sql = "SELECT reservas.id_reserva, reservas.fecha,
                   TIME_FORMAT(reservas.hora_inicio, '%H:%i') AS inicio,
                   TIME_FORMAT(reservas.hora_fin, '%H:%i') AS fin,
                   modulos.nombre AS modulo, salas.nombre AS sala,
                   usuarios.nom_real, usuarios.cognom_real,
                   (reservas.fecha = CURDATE() AND reservas.hora_inicio <= CURTIME()) AS en_curso
            FROM reservas
            JOIN modulos ON reservas.id_modulo = modulos.id_modulo
            JOIN salas ON modulos.id_sala = salas.id_sala
            LEFT JOIN usuarios ON reservas.id_usuario = usuarios.id_usuario
            WHERE (reservas.fecha > CURDATE() OR (reservas.fecha = CURDATE() AND reservas.hora_fin > CURTIME()))";
    $datos = [];

    if (!empty($filtro_sala)) {
        $sql = $sql . " AND salas.id_sala = ?";
        $datos[] = $filtro_sala;
    }
    if (!empty($filtro_fecha)) {
        $sql = $sql . " AND reservas.fecha = ?";
        $datos[] = $filtro_fecha;
    }

    $sql = $sql . " ORDER BY reservas.fecha, reservas.hora_inicio";

    $stmt = $conexion->prepare($sql);
    $stmt->execute($datos);
    $reservas = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar las reservas: " . $e->getMessage();
    die();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservas - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <h1 class="cabecera-titulo">Reservas</h1>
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
        <!-- Nueva reserva: solo el gamemaster (el admin ve la lista y puede cancelar) -->
        <?php if ($rol_actual == 'gamemaster') { ?>
        <section class="crud-panel panel-reserva">
            <div class="crud-panel-cabecera">
                <h2><i class="fa-solid fa-calendar-plus"></i> Nueva reserva</h2>
                <span>Hoy <?php echo date('d/m/Y', strtotime($reloj['hoy'])); ?> · <?php echo $reloj['ahora']; ?></span>
            </div>

            <form action="../procs/reserva_crear_proc.php" method="POST" id="formulario-reserva" class="crud-formulario formulario-reserva" novalidate>
                <!-- Fecha y hora de MySQL para que script.js no deje elegir el pasado -->
                <input type="hidden" id="hoy" value="<?php echo $reloj['hoy']; ?>">
                <input type="hidden" id="ahora" value="<?php echo $reloj['ahora']; ?>">

                <div class="crud-campo">
                    <label for="id_modulo_reserva">Módulo</label>
                    <select name="id_modulo" id="id_modulo_reserva">
                        <option value="">- Selecciona un módulo -</option>
                        <?php foreach ($salas_reserva as $sala_reserva) { ?>
                            <optgroup label="<?php echo $sala_reserva['nombre']; ?>">
                                <?php foreach ($sala_reserva['modulos'] as $modulo) { ?>
                                    <?php if ($modulo['id_modulo'] == $id_modulo_elegido) { ?>
                                        <option value="<?php echo $modulo['id_modulo']; ?>" selected><?php echo $modulo['nombre']; ?> · <?php echo $modulo['tipo_texto']; ?> (<?php echo $modulo['operativos']; ?> puestos)</option>
                                    <?php } else { ?>
                                        <option value="<?php echo $modulo['id_modulo']; ?>"><?php echo $modulo['nombre']; ?> · <?php echo $modulo['tipo_texto']; ?> (<?php echo $modulo['operativos']; ?> puestos)</option>
                                    <?php } ?>
                                <?php } ?>
                            </optgroup>
                        <?php } ?>
                    </select>
                    <small id="id_modulo_reserva-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="fecha_reserva">Día</label>
                    <input type="date" name="fecha" id="fecha_reserva" min="<?php echo $reloj['hoy']; ?>">
                    <small id="fecha_reserva-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="hora_inicio">Desde</label>
                    <input type="time" name="hora_inicio" id="hora_inicio">
                    <small id="hora_inicio-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="hora_fin">Hasta</label>
                    <input type="time" name="hora_fin" id="hora_fin">
                    <small id="hora_fin-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-botones">
                    <button type="submit" class="boton-guardar"><i class="fa-solid fa-check"></i> Reservar</button>
                </div>
            </form>
        </section>
        <?php } ?>

        <form method="GET" action="reservas.php" class="barra-filtros">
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
            <input type="date" name="fecha" aria-label="Día" value="<?php echo $filtro_fecha; ?>">
            <button type="submit" class="boton-filtrar">Filtrar</button>
            <a href="reservas.php" class="boton-limpiar">Limpiar</a>
        </form>

        <section class="crud-panel">
            <div class="crud-panel-cabecera">
                <h2>Próximas reservas</h2>
                <span><?php echo count($reservas); ?> reservas</span>
            </div>

            <?php if (empty($reservas)) { ?>
                <p class="mensaje-vacio">No hay reservas en curso ni futuras con estos filtros.</p>
            <?php } else { ?>
                <div class="crud-tabla-contenedor">
                    <table class="crud-tabla">
                        <thead>
                            <tr>
                                <th>Día</th>
                                <th>Franja</th>
                                <th>Módulo</th>
                                <th>Gamemaster</th>
                                <th>Estado</th>
                                <th>Acción</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservas as $reserva) { ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($reserva['fecha'])); ?></td>
                                    <td><strong><?php echo $reserva['inicio']; ?>–<?php echo $reserva['fin']; ?></strong></td>
                                    <td><?php echo $reserva['modulo']; ?> <span class="texto-secundario">· <?php echo $reserva['sala']; ?></span></td>
                                    <td>
                                        <?php if ($reserva['nom_real'] == null) { ?>
                                            <span class="texto-secundario">Usuario eliminado</span>
                                        <?php } else { ?>
                                            <?php echo $reserva['nom_real'] . ' ' . $reserva['cognom_real']; ?>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($reserva['en_curso'] == 1) { ?>
                                            <span class="etiqueta-estado etiqueta-ocupat">En curso</span>
                                        <?php } else { ?>
                                            <span class="etiqueta-estado etiqueta-reservat">Pendiente</span>
                                        <?php } ?>
                                        <small class="texto-secundario tiempo-reserva"><?php echo tiempoRestanteReserva($reserva['fecha'], $reserva['inicio'], $reserva['fin']); ?></small>
                                    </td>
                                    <td>
                                        <?php if ($reserva['en_curso'] == 1) { ?>
                                            <!-- Ya ha empezado: acaba sola a su hora -->
                                            <span class="puesto-bloqueado"><i class="fa-solid fa-lock"></i> Ya ha empezado</span>
                                        <?php } else { ?>
                                            <a href="../procs/reserva_cancelar_proc.php?id_reserva=<?php echo $reserva['id_reserva']; ?>"
                                               class="boton-eliminar"
                                               data-pregunta="¿Cancelar la reserva?"
                                               data-texto="<?php echo $reserva['modulo']; ?> el <?php echo date('d/m/Y', strtotime($reserva['fecha'])); ?> de <?php echo $reserva['inicio']; ?> a <?php echo $reserva['fin']; ?>. Se borrará y el módulo quedará libre."
                                               data-peligro="si"
                                               onclick="return confirmarEnlace(this)"><i class="fa-solid fa-xmark"></i> Cancelar reserva</a>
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
