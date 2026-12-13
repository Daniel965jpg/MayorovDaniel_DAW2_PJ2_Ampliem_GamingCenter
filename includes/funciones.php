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
