<?php
// TARJETA DE UN MÓDULO
// La incluyen sala.php y ocupados.php dentro de su foreach. Necesita $modulo (viene de
// estado_modulos.php), $rol_actual, $mi_id y $desde_ocupados (true si estamos en ocupados.php,
// para que los botones vuelvan allí). Ocupar/liberar/reservar solo los ve el gamemaster;
// "Gestionar puestos" lo ven el gamemaster y el admin.

if ($modulo['operativos'] > 0) {
    $hay_puestos = true;
} else {
    $hay_puestos = false;
}

// A dónde vuelve el proceso al terminar
if ($desde_ocupados) {
    $parametro_desde = '&desde=ocupados';
} else {
    $parametro_desde = '';
}

$enlace_base = '../procs/cambiar_estado_proc.php?id_modulo=' . $modulo['id_modulo'];
?>
<article class="tarjeta-modulo modulo-<?php echo $modulo['estado']; ?>">
    <div class="modulo-cabecera">
        <span class="modulo-tipo"><?php echo $modulo['tipo_texto']; ?></span>
        <span class="etiqueta-estado etiqueta-<?php echo $modulo['estado']; ?>"><?php echo $modulo['estado_texto']; ?></span>
    </div>

    <h3 class="modulo-nombre"><?php echo htmlspecialchars($modulo['nombre']); ?></h3>
    <?php if ($desde_ocupados) { ?>
        <p class="modulo-sala"><?php echo htmlspecialchars($modulo['sala']); ?></p>
    <?php } ?>

    <!-- Línea informativa según el estado -->
    <?php if ($modulo['origen'] == 'directa') { ?>
        <p class="modulo-info"><i class="fa-solid fa-clock"></i> Ocupación directa · desde las <?php echo $modulo['desde']; ?> · <?php echo htmlspecialchars($modulo['responsable']); ?></p>
    <?php } elseif ($modulo['origen'] == 'reserva') { ?>
        <p class="modulo-info"><i class="fa-solid fa-clock"></i> Reserva en curso · <?php echo $modulo['franja']; ?> · <?php echo htmlspecialchars($modulo['responsable']); ?></p>
    <?php } elseif ($modulo['estado'] == 'reservat') { ?>
        <p class="modulo-info"><i class="fa-solid fa-clock"></i> Reservat · <?php echo $modulo['franja']; ?> · <?php echo htmlspecialchars($modulo['responsable']); ?></p>
    <?php } ?>

    <!-- Puestos asignados al módulo -->
    <ul class="chips-puestos">
        <?php foreach ($modulo['llocs'] as $lloc) { ?>
            <?php
            // Imagen del aparato según su tipo (las de img/) y marca de averiado
            $imagenes_dispositivo = ['pc' => 'ordenador-estandar.png', 'mando' => 'consola-sala.png', 'vr' => 'gafasrv.webp', 'simulador' => 'simulador-coche.png'];
            $imagen_lloc = $imagenes_dispositivo[$lloc['tipo_dispositivo']];
            if ($lloc['estado'] == 'averiat') {
                $clase_chip = 'chip-puesto chip-averiat';
            } else {
                $clase_chip = 'chip-puesto';
            }
            ?>
            <li class="<?php echo $clase_chip; ?>" title="<?php echo $lloc['tipo_dispositivo']; ?> · <?php echo $lloc['estado']; ?>">
                <img src="../img/<?php echo $imagen_lloc; ?>" alt="<?php echo $lloc['tipo_dispositivo']; ?>">
                <span class="chip-nombre"><?php echo htmlspecialchars($lloc['nombre']); ?></span>
                <?php if ($lloc['estado'] == 'averiat') { ?>
                    <span class="chip-estado">AVERIAT</span>
                <?php } ?>
            </li>
        <?php } ?>
    </ul>
    <p class="modulo-capacidad"><?php echo count($modulo['llocs']); ?>/<?php echo $modulo['capacidad']; ?> puestos</p>

    <?php if (!$hay_puestos) { ?>
        <p class="modulo-aviso"><i class="fa-solid fa-triangle-exclamation"></i> Sin puestos operativos: no se puede ocupar ni reservar.</p>
    <?php } ?>

    <?php if ($rol_actual == 'gamemaster') { ?>
        <div class="modulo-acciones">
            <?php if ($modulo['origen'] == 'directa') { ?>
                <?php if ($modulo['responsable_id'] == $mi_id) { ?>
                    <a href="<?php echo $enlace_base; ?>&accion=liberar<?php echo $parametro_desde; ?>" title="Liberar <?php echo htmlspecialchars($modulo['nombre']); ?>" data-tipo="<?php echo $modulo['tipo_sala']; ?>" data-aviso="" class="boton-modulo boton-liberar" onclick="return confirmarCambio(this)">Liberar</a>
                <?php } else { ?>
                    <span class="modulo-nota">Solo <?php echo htmlspecialchars($modulo['responsable']); ?> puede liberarlo</span>
                <?php } ?>
            <?php } elseif ($modulo['origen'] == 'reserva') { ?>
                <span class="modulo-nota">Se libera solo al acabar la reserva</span>
            <?php } elseif ($hay_puestos) { ?>
                <?php
                // Si está reservado, el SweetAlert avisa de la hora antes de ocupar
                if ($modulo['estado'] == 'reservat') {
                    $aviso = 'Este módulo está reservado de ' . str_replace('–', ' a ', $modulo['franja']) . ' (' . $modulo['responsable'] . ').';
                } else {
                    $aviso = '';
                }
                ?>
                <a href="<?php echo $enlace_base; ?>&accion=ocupar<?php echo $parametro_desde; ?>" title="Ocupar <?php echo htmlspecialchars($modulo['nombre']); ?>" data-tipo="<?php echo $modulo['tipo_sala']; ?>" data-aviso="<?php echo htmlspecialchars($aviso); ?>" class="boton-modulo boton-ocupar" onclick="return confirmarCambio(this)">Ocupar</a>
            <?php } ?>

            <?php if ($hay_puestos && !$desde_ocupados) { ?>
                <a href="reservas.php?id_modulo=<?php echo $modulo['id_modulo']; ?>" class="boton-modulo boton-reservar">Reservar</a>
            <?php } ?>
        </div>
    <?php } ?>
    <?php if ($rol_actual == 'admin' || $rol_actual == 'gamemaster') { ?>
        <!-- Añadir o quitar puestos del módulo (Pas 6: adecuar un Dúo a 3 clientes, por ejemplo) -->
        <a href="admin_modulo_llocs.php?id=<?php echo $modulo['id_modulo']; ?>" class="enlace-gestionar"><i class="fa-solid fa-gear"></i> Gestionar puestos</a>
    <?php } ?>
</article>
