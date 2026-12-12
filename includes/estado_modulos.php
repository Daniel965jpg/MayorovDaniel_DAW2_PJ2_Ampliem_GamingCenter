<?php
// ESTADO DE LOS MÓDULOS EN TIEMPO REAL
// Lo incluyen dashboard.php, sala.php, ocupados.php y cambiar_estado_proc.php.
// Deja en $modulos_estado todos los módulos (con su id_modulo como clave) y el estado
// que tienen AHORA MISMO. No hay columna de estado en la BD, se calcula así:
//   Ocupat   -> tiene una ocupación abierta (fecha_fin IS NULL) o una reserva en curso
//   Reservat -> tiene una reserva hoy que empieza más tarde
//   Lliure   -> ninguna de las dos cosas
// La hora la decide siempre MySQL (CURDATE y CURTIME) y no PHP, para que no haya desfases.
// En vez de preguntar por cada módulo, hacemos 4 SELECT para todo el local y unimos los datos aquí.

require_once '../bd/conexion.php';

try {
    // 1. Todos los módulos con los datos de su sala
    $sql = "SELECT modulos.id_modulo, modulos.id_sala, modulos.nombre, modulos.tipo, modulos.capacidad,
                   salas.nombre AS sala, salas.tipo AS tipo_sala
            FROM modulos
            JOIN salas ON modulos.id_sala = salas.id_sala
            ORDER BY modulos.id_sala, modulos.id_modulo";
    $stmt_est = $conexion->prepare($sql);
    $stmt_est->execute();
    $est_modulos = $stmt_est->fetchAll(PDO::FETCH_ASSOC);

    // 2. Puestos (llocs) que tiene asignados cada módulo; los del almacén no entran
    $sql = "SELECT id_modulo, nombre, tipo_dispositivo, estado
            FROM llocs
            WHERE id_modulo IS NOT NULL
            ORDER BY nombre";
    $stmt_est = $conexion->prepare($sql);
    $stmt_est->execute();
    $est_llocs = $stmt_est->fetchAll(PDO::FETCH_ASSOC);

    // 3. Ocupaciones directas abiertas y quién las tiene (LEFT JOIN por si el usuario se borró)
    $sql = "SELECT ocupaciones.id_modulo, ocupaciones.id_usuario, usuarios.nom_real, usuarios.cognom_real,
                   DATE_FORMAT(ocupaciones.fecha_inicio, '%H:%i') AS desde
            FROM ocupaciones
            LEFT JOIN usuarios ON ocupaciones.id_usuario = usuarios.id_usuario
            WHERE ocupaciones.fecha_fin IS NULL AND ocupaciones.id_modulo IS NOT NULL";
    $stmt_est = $conexion->prepare($sql);
    $stmt_est->execute();
    $est_ocupaciones = $stmt_est->fetchAll(PDO::FETCH_ASSOC);

    // 4. Reservas de hoy que todavía no han terminado, por orden de hora.
    //    en_curso vale 1 si ya han empezado (hora_inicio <= ahora) y 0 si empiezan más tarde
    $sql = "SELECT reservas.id_modulo, reservas.id_usuario, usuarios.nom_real, usuarios.cognom_real,
                   TIME_FORMAT(reservas.hora_inicio, '%H:%i') AS inicio,
                   TIME_FORMAT(reservas.hora_fin, '%H:%i') AS fin,
                   (reservas.hora_inicio <= CURTIME()) AS en_curso
            FROM reservas
            LEFT JOIN usuarios ON reservas.id_usuario = usuarios.id_usuario
            WHERE reservas.fecha = CURDATE() AND reservas.hora_fin > CURTIME() AND reservas.id_modulo IS NOT NULL
            ORDER BY reservas.hora_inicio";
    $stmt_est = $conexion->prepare($sql);
    $stmt_est->execute();
    $est_reservas = $stmt_est->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al calcular el estado de los módulos: " . $e->getMessage();
    die();
}

// Cómo escribimos en pantalla los tipos y los estados
$est_tipos = ['solo' => 'SOLO', 'duo' => 'DÚO', 'squad' => 'SQUAD', 'party' => 'PARTY'];
$est_textos = ['lliure' => 'Lliure', 'ocupat' => 'Ocupat', 'reservat' => 'Reservat'];

// Partimos de todos los módulos libres y sin puestos; luego vamos rellenando
$modulos_estado = [];
foreach ($est_modulos as $est_fila) {
    $est_fila['tipo_texto'] = $est_tipos[$est_fila['tipo']];
    $est_fila['estado'] = 'lliure';
    $est_fila['origen'] = '';          // 'directa' (ocupación abierta) o 'reserva' (reserva en curso)
    $est_fila['responsable_id'] = null;
    $est_fila['responsable'] = '';
    $est_fila['desde'] = '';           // hora en que empezó la ocupación directa
    $est_fila['franja'] = '';          // franja de la reserva (ej: 22:00–23:00)
    $est_fila['llocs'] = [];
    $est_fila['operativos'] = 0;
    $modulos_estado[$est_fila['id_modulo']] = $est_fila;
}

// Puestos de cada módulo y cuántos están operativos
foreach ($est_llocs as $est_lloc) {
    $est_id = $est_lloc['id_modulo'];
    $modulos_estado[$est_id]['llocs'][] = $est_lloc;
    if ($est_lloc['estado'] == 'operatiu') {
        $modulos_estado[$est_id]['operativos'] = $modulos_estado[$est_id]['operativos'] + 1;
    }
}

// Ocupación directa abierta: el módulo está Ocupat
foreach ($est_ocupaciones as $est_ocup) {
    $est_id = $est_ocup['id_modulo'];
    if ($modulos_estado[$est_id]['estado'] == 'lliure') {
        if ($est_ocup['nom_real'] == null) {
            $est_nombre = 'Usuario eliminado';
        } else {
            $est_nombre = $est_ocup['nom_real'] . ' ' . $est_ocup['cognom_real'];
        }
        $modulos_estado[$est_id]['estado'] = 'ocupat';
        $modulos_estado[$est_id]['origen'] = 'directa';
        $modulos_estado[$est_id]['responsable_id'] = $est_ocup['id_usuario'];
        $modulos_estado[$est_id]['responsable'] = $est_nombre;
        $modulos_estado[$est_id]['desde'] = $est_ocup['desde'];
    }
}

// Reservas de hoy. Llegan ordenadas por hora, así que de cada módulo nos quedamos con
// la primera que le toca: si ya ha empezado, Ocupat; si empieza más tarde, Reservat.
// Un módulo que ya está Ocupat (por ocupación directa o por otra reserva) no cambia
foreach ($est_reservas as $est_res) {
    $est_id = $est_res['id_modulo'];
    if ($modulos_estado[$est_id]['estado'] == 'lliure') {
        if ($est_res['nom_real'] == null) {
            $est_nombre = 'Usuario eliminado';
        } else {
            $est_nombre = $est_res['nom_real'] . ' ' . $est_res['cognom_real'];
        }
        if ($est_res['en_curso'] == 1) {
            $modulos_estado[$est_id]['estado'] = 'ocupat';
            $modulos_estado[$est_id]['origen'] = 'reserva';
        } else {
            $modulos_estado[$est_id]['estado'] = 'reservat';
        }
        $modulos_estado[$est_id]['responsable_id'] = $est_res['id_usuario'];
        $modulos_estado[$est_id]['responsable'] = $est_nombre;
        $modulos_estado[$est_id]['franja'] = $est_res['inicio'] . '–' . $est_res['fin'];
    }
}

// Texto del estado para las etiquetas
foreach ($modulos_estado as $est_id => $est_fila) {
    $modulos_estado[$est_id]['estado_texto'] = $est_textos[$est_fila['estado']];
}
?>
