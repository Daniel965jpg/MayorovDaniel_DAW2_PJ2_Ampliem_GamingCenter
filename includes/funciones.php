<?php
// FUNCIONES
// Funciones sencillas que usamos en varias páginas (sin consultas ni redirecciones).

// Quitamos espacios y convertimos < > " ' & en texto normal para evitar XSS
function limpiarDato($dato) {
    $dato = trim($dato);
    $dato = htmlspecialchars($dato);
    return $dato;
}

// Devuelve true si alguno de los dos campos está vacío
function camposVacios($campo1, $campo2) {
    if (empty($campo1) || empty($campo2)) {
        $error = true;
    } else {
        $error = false;
    }
    return $error;
}

// Cuenta cuántos módulos de una lista están Lliure, Ocupat y Reservat.
// Cada módulo de la lista trae su 'estado' ya calculado (viene de estado_modulos.php)
function contarEstados($lista) {
    $conteo = ['total' => 0, 'lliure' => 0, 'ocupat' => 0, 'reservat' => 0];
    foreach ($lista as $modulo) {
        $conteo['total'] = $conteo['total'] + 1;
        $conteo[$modulo['estado']] = $conteo[$modulo['estado']] + 1;
    }
    return $conteo;
}

// ¿Puede ir este aparato en este tipo de sala? Los PC van en salas pc y vip;
// mandos, gafas VR y simuladores, en las salas de consola. En una sala mixta cabe todo
function dispositivoCompatible($tipo_dispositivo, $tipo_sala) {
    if ($tipo_sala == 'mixta') {
        $compatible = true;
    } elseif ($tipo_dispositivo == 'pc') {
        $compatible = ($tipo_sala == 'pc' || $tipo_sala == 'vip');
    } else {
        $compatible = ($tipo_sala == 'consola');
    }
    return $compatible;
}

// Nombre del gamemaster de una ocupación o reserva. Con el LEFT JOIN llega NULL si se borró
function nombreResponsable($nom_real, $cognom_real) {
    if ($nom_real == null) {
        $nombre = 'Usuario eliminado';
    } else {
        $nombre = $nom_real . ' ' . $cognom_real;
    }
    return $nombre;
}

// Pasa segundos a texto corto: "45 min" o "1h 20m"
function duracionTexto($segundos) {
    $minutos = ceil($segundos / 60);
    if ($minutos < 60) {
        $texto = $minutos . ' min';
    } else {
        $texto = floor($minutos / 60) . 'h ' . ($minutos % 60) . 'm';
    }
    return $texto;
}

// Cuánto le queda a una reserva en curso o cuánto falta para que empiece.
// Todo en segundos con time() y strtotime(), así solo hay que restar
function tiempoRestanteReserva($fecha, $hora_inicio, $hora_fin) {
    $ahora = time();
    $inicio = strtotime($fecha . ' ' . $hora_inicio);
    $fin = strtotime($fecha . ' ' . $hora_fin);
    $hoy = date('Y-m-d');
    $manana = date('Y-m-d', strtotime('+1 day'));

    if ($ahora >= $inicio && $ahora < $fin) {
        if ($fin - $ahora < 3600) {
            $texto = 'Quedan ' . duracionTexto($fin - $ahora);
        } else {
            $texto = 'Queda ' . duracionTexto($fin - $ahora);
        }
    } elseif ($fecha == $hoy) {
        $texto = 'En ' . duracionTexto($inicio - $ahora);
    } elseif ($fecha == $manana) {
        $texto = 'Mañana';
    } else {
        // round por si algún día tiene 23 o 25 horas (cambio de hora)
        $dias = round((strtotime($fecha) - strtotime($hoy)) / 86400);
        $texto = 'En ' . $dias . ' días';
    }
    return $texto;
}

// Ruta de la imagen de una sala. Si la sala no tiene imagen o el archivo no está
// en uploads/salas/, devolvemos vacío y la vista pinta un fondo oscuro en su lugar
function imagenSala($imagen) {
    $ruta = '';
    if (!empty($imagen) && file_exists('../uploads/salas/' . $imagen)) {
        $ruta = '../uploads/salas/' . $imagen;
    }
    return $ruta;
}
?>
