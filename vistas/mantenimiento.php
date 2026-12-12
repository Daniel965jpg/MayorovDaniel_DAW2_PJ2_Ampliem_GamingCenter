<?php
// VISTA: MANTENIMIENTO
// Pantalla de inicio del rol manteniment. De momento solo lista los puestos del almacén
// (los averiados primero); retirar y reparar se añaden con sus procesos más adelante.

session_start();

$roles_permitidos = ['manteniment'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';

try {
    // Puestos que están en el almacén (id_modulo IS NULL). El estado es un ENUM y
    // 'averiat' va después de 'operatiu', por eso con DESC salen primero los averiados
    $sql = "SELECT nombre, tipo_dispositivo, estado
            FROM llocs
            WHERE id_modulo IS NULL
            ORDER BY estado DESC, nombre";
    $stmt = $conexion->prepare($sql);
    $stmt->execute();
    $almacen = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "Error al cargar el almacén: " . $e->getMessage();
    die();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mantenimiento - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-historico">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <h1 class="cabecera-titulo">Mantenimiento</h1>
    </header>

    <?php
    // Mensajes que dejan los procesos (por ejemplo un acceso denegado)
    if (isset($_SESSION['error'])) {
        echo "<div class='mensaje-aviso mensaje-aviso-error'>" . $_SESSION['error'] . "</div>";
        unset($_SESSION['error']);
    }
    ?>

    <main class="contenido-historico">
        <section class="panel-historico">
            <div class="cabecera-historico-tabla">
                <h2>Puestos en el almacén</h2>
                <span><?php echo count($almacen); ?> puestos</span>
            </div>

            <?php if (empty($almacen)) { ?>
                <p class="mensaje-vacio">No hay puestos en el almacén.</p>
            <?php } else { ?>
                <div class="tabla-historico-contenedor">
                    <table class="tabla-historico">
                        <thead>
                            <tr>
                                <th>Puesto</th>
                                <th>Dispositivo</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($almacen as $lloc) { ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($lloc['nombre']); ?></td>
                                    <td><?php echo htmlspecialchars($lloc['tipo_dispositivo']); ?></td>
                                    <td>
                                        <?php if ($lloc['estado'] == 'averiat') { ?>
                                            <span class="etiqueta-estado etiqueta-averiat">Averiat</span>
                                        <?php } else { ?>
                                            <span class="etiqueta-estado etiqueta-lliure">Operatiu</span>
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
</body>
</html>
