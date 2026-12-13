<?php
// MENÚ DE NAVEGACIÓN
// Se incluye al principio del body de cada vista. Usa $rol_actual y $nombre_actual,
// que ya deja preparados control_rol.php leyéndolos de la BD.

// Enlaces de cada rol (página => texto que se ve)
if ($rol_actual == 'admin') {
    $enlaces_menu = [
        'dashboard.php' => 'Panel',
        'admin_usuarios.php' => 'Usuarios',
        'admin_salas.php' => 'Salas',
        'admin_modulos.php' => 'Módulos',
        'admin_llocs.php' => 'Inventario',
        'ocupados.php' => 'Ocupados',
        'reservas.php' => 'Reservas',
        'historico.php' => 'Histórico'
    ];
} elseif ($rol_actual == 'gamemaster') {
    $enlaces_menu = [
        'dashboard.php' => 'Panel',
        'reservas.php' => 'Reservas',
        'admin_llocs.php' => 'Inventario',
        'ocupados.php' => 'Ocupados'
    ];
} elseif ($rol_actual == 'gerent') {
    $enlaces_menu = [
        'dashboard.php' => 'Panel',
        'historico.php' => 'Histórico'
    ];
} else {
    $enlaces_menu = [
        'mantenimiento.php' => 'Mantenimiento',
        'dashboard.php' => 'Panel'
    ];
}

// Página en la que estamos, para marcar su enlace
$pagina_actual = basename($_SERVER['PHP_SELF']);
?>
<nav class="menu">
    <!-- Logo y nombre del local a la izquierda -->
    <a href="dashboard.php" class="menu-marca">
        <img src="../img/logo-hidden-mini.png" alt="Hidden Arena">
        <span class="menu-marca-texto">Hidden<strong>Arena</strong></span>
    </a>

    <!-- Hamburguesa sin JavaScript: el label marca un checkbox oculto y el CSS enseña la lista -->
    <input type="checkbox" id="menu-check" class="menu-check">
    <label for="menu-check" class="menu-hamburguesa" title="Abrir menú">
        <i class="fa-solid fa-bars icono-abrir"></i>
        <i class="fa-solid fa-xmark icono-cerrar"></i>
    </label>

    <div class="menu-desplegable">
    <!-- Enlaces del rol en el centro -->
    <ul class="menu-lista">
        <?php foreach ($enlaces_menu as $pagina_menu => $texto_menu) { ?>
            <li>
                <?php if ($pagina_menu == $pagina_actual) { ?>
                    <a href="<?php echo $pagina_menu; ?>" class="menu-enlace menu-activo"><?php echo $texto_menu; ?></a>
                <?php } else { ?>
                    <a href="<?php echo $pagina_menu; ?>" class="menu-enlace"><?php echo $texto_menu; ?></a>
                <?php } ?>
            </li>
        <?php } ?>
    </ul>

    <!-- Usuario y cierre de sesión a la derecha -->
    <div class="menu-derecha">
        <!-- nom_real ya se guarda pasado por limpiarDato: se pinta tal cual para no escaparlo dos veces -->
        <span class="menu-usuario">
            <span class="menu-avatar"><i class="fa-solid fa-user"></i></span>
            <span class="menu-nombre"><?php echo $nombre_actual; ?></span>
            <span class="menu-rol rol-<?php echo $rol_actual; ?>"><?php echo $rol_actual; ?></span>
        </span>
        <a href="../procs/logout.php" class="menu-salir" title="Cerrar sesión"><i class="fa-solid fa-power-off"></i> <span>Salir</span></a>
    </div>
    </div>
</nav>
