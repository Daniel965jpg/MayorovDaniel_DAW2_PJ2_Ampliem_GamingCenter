<?php
// TARJETA DE UN MÓDULO
// La incluyen sala.php y ocupados.php dentro de su foreach. Necesita $modulo (viene de
// estado_modulos.php), $rol_actual, $mi_id y $desde_ocupados (true si estamos en ocupados.php,
// para que los botones vuelvan allí). Ocupar/liberar/reservar solo los ve el gamemaster;
// gestionar los puestos (botón y miniaturas clicables) lo pueden hacer el gamemaster y el admin.

if ($modulo['operativos'] > 0) {
    $hay_puestos = true;
} else {
    $hay_puestos = false;
}

if ($rol_actual == 'admin' || $rol_actual == 'gamemaster') {
    $puede_gestionar = true;
} else {
    $puede_gestionar = false;
}

// A dónde vuelve el proceso al terminar
if ($desde_ocupados) {
    $parametro_desde = '&desde=ocupados';
} else {
    $parametro_desde = '';
}

$enlace_base = '../procs/cambiar_estado_proc.php?id_modulo=' . $modulo['id_modulo'];
$enlace_gestionar = 'admin_modulo_llocs.php?id=' . $modulo['id_modulo'];

// Imagen del aparato según su tipo (las de img/)
$imagenes_dispositivo = ['pc' => 'ordenador-estandar.png', 'mando' => 'consola-sala.png', 'vr' => 'gafasrv.webp', 'simulador' => 'simulador-coche.png'];
?>
<article class="tarjeta-modulo modulo-<?php echo $modulo['estado']; ?>">
    <div class="modulo-cabecera">
        <span class="modulo-tipo"><?php echo $modulo['tipo_texto']; ?></span>
        <span class="etiqueta-estado etiqueta-<?php echo $modulo['estado']; ?>"><?php echo $modulo['estado_texto']; ?></span>
    </div>

    <h3 class="modulo-nombre"><?php echo $modulo['nombre']; ?></h3>
    <?php if ($desde_ocupados) { ?>
        <p class="modulo-sala"><?php echo $modulo['sala']; ?></p>
    <?php } ?>

    <!-- Línea informativa según el estado: qué lo tiene ocupado/reservado y quién lo gestiona -->
    <?php if ($modulo['origen'] == 'directa') { ?>
        <p class="modulo-info"><i class="fa-solid fa-user-clock"></i> Ocupación directa desde las <?php echo $modulo['desde']; ?><br><span class="modulo-responsable"><?php echo $modulo['responsable']; ?></span></p>
    <?php } elseif ($modulo['origen'] == 'reserva') { ?>
        <p class="modulo-info"><i class="fa-solid fa-calendar-check"></i> Reserva en curso <?php echo $modulo['franja']; ?><br><span class="modulo-responsable"><?php echo $modulo['responsable']; ?></span></p>
    <?php } elseif ($modulo['estado'] == 'reservat') { ?>
        <p class="modulo-info"><i class="fa-solid fa-clock"></i> Reservado hoy <?php echo $modulo['franja']; ?><br><span class="modulo-responsable"><?php echo $modulo['responsable']; ?></span></p>
    <?php } ?>

    <!-- Puestos asignados. Para admin y gamemaster cada miniatura lleva a gestionar los puestos -->
    <ul class="chips-puestos">
        <?php foreach ($modulo['llocs'] as $lloc) { ?>
            <?php
            if ($lloc['estado'] == 'averiat') {
                $clase_chip = 'chip-puesto chip-averiat';
            } else {
                $clase_chip = 'chip-puesto';
            }
            ?>
            <li>
                <?php if ($puede_gestionar) { ?>
                    <a href="<?php echo $enlace_gestionar; ?>" class="<?php echo $clase_chip; ?> chip-enlace" title="Gestionar los puestos de <?php echo $modulo['nombre']; ?>">
                <?php } else { ?>
                    <span class="<?php echo $clase_chip; ?>">
                <?php } ?>
                    <img src="../img/<?php echo $imagenes_dispositivo[$lloc['tipo_dispositivo']]; ?>" alt="<?php echo $lloc['tipo_dispositivo']; ?>">
                    <span class="chip-nombre"><?php echo $lloc['nombre']; ?></span>
                    <?php if ($lloc['estado'] == 'averiat') { ?>
                        <span class="chip-estado">Averiat</span>
                    <?php } ?>
                <?php if ($puede_gestionar) { ?>
                    </a>
                <?php } else { ?>
                    </span>
                <?php } ?>
            </li>
        <?php } ?>
    </ul>
    <p class="modulo-capacidad"><i class="fa-solid fa-plug"></i> <?php echo count($modulo['llocs']); ?>/<?php echo $modulo['capacidad']; ?> puestos</p>

    <?php if (!$hay_puestos) { ?>
        <p class="modulo-aviso"><i class="fa-solid fa-triangle-exclamation"></i> Sin puestos operativos: no se puede ocupar ni reservar.</p>
    <?php } ?>

    <?php if ($rol_actual == 'gamemaster') { ?>
        <div class="modulo-acciones">
            <?php if ($modulo['origen'] == 'directa') { ?>
                <?php if ($modulo['responsable_id'] == $mi_id) { ?>
                    <!-- Liberar es una acción directa: sin modal, el aviso sale después como toast -->
                    <a href="<?php echo $enlace_base; ?>&accion=liberar<?php echo $parametro_desde; ?>" class="boton-modulo boton-liberar"><i class="fa-solid fa-unlock"></i> Liberar</a>
                <?php } else { ?>
                    <span class="modulo-nota"><i class="fa-solid fa-lock"></i> Solo <?php echo $modulo['responsable']; ?> puede liberarlo</span>
                <?php } ?>
            <?php } elseif ($modulo['origen'] == 'reserva') { ?>
                <span class="modulo-nota"><i class="fa-solid fa-hourglass-half"></i> Se libera solo al acabar la reserva</span>
            <?php } elseif ($hay_puestos) { ?>
                <?php if ($modulo['estado'] == 'reservat') { ?>
                    <!-- Reservado más tarde: antes de ocupar avisamos de la hora de la reserva -->
                    <a href="<?php echo $enlace_base; ?>&accion=ocupar<?php echo $parametro_desde; ?>"
                       class="boton-modulo boton-ocupar"
                       data-tipo="<?php echo $modulo['tipo_sala']; ?>"
                       data-aviso="Este módulo está reservado hoy de <?php echo str_replace('–', ' a ', $modulo['franja']); ?> (<?php echo $modulo['responsable']; ?>)."
                       title="Ocupar <?php echo $modulo['nombre']; ?>"
                       onclick="return confirmarCambio(this)"><i class="fa-solid fa-play"></i> Ocupar</a>
                <?php } else { ?>
                    <a href="<?php echo $enlace_base; ?>&accion=ocupar<?php echo $parametro_desde; ?>" class="boton-modulo boton-ocupar"><i class="fa-solid fa-play"></i> Ocupar</a>
                <?php } ?>
            <?php } ?>

            <?php if ($hay_puestos && !$desde_ocupados) { ?>
                <a href="reservas.php?id_modulo=<?php echo $modulo['id_modulo']; ?>" class="boton-modulo boton-reservar"><i class="fa-solid fa-calendar-plus"></i> Reservar</a>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if ($puede_gestionar) { ?>
        <!-- Añadir o quitar puestos del módulo (Pas 6: adecuar un Dúo a 3 clientes, por ejemplo) -->
        <a href="<?php echo $enlace_gestionar; ?>" class="enlace-gestionar"><i class="fa-solid fa-gear"></i> Gestionar puestos</a>
    <?php } ?>
</article>
