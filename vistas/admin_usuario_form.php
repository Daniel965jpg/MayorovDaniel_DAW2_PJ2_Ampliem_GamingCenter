<?php
// VISTA: ADMIN - FORMULARIO DE USUARIO
// El mismo formulario sirve para crear y para editar:
//   admin_usuario_form.php          -> crear (envía a usuario_crear_proc.php)
//   admin_usuario_form.php?id=3     -> editar (carga el usuario y envía a usuario_editar_proc.php)

session_start();

$roles_permitidos = ['admin'];
require_once '../includes/control_rol.php';

require_once '../bd/conexion.php';
require_once '../includes/funciones.php';

$mi_id = $_SESSION['usuario'];

$nombres_rol = [
    'admin' => 'Admin',
    'gamemaster' => 'Gamemaster',
    'gerent' => 'Gerent',
    'manteniment' => 'Manteniment'
];

$editando = false;
$editandome = false;
$id_usuario = '';
$username = '';
$nom_real = '';
$cognom_real = '';
$rol = 'gamemaster';

if (isset($_GET['id'])) {
    $id_usuario = limpiarDato($_GET['id']);

    try {
        $stmt = $conexion->prepare("SELECT id_usuario, username, nom_real, cognom_real, rol FROM usuarios WHERE id_usuario = ?");
        $stmt->execute([$id_usuario]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        echo "Error al cargar el usuario: " . $e->getMessage();
        die();
    }

    // Id inventado en la URL: volvemos al listado
    if (!$usuario) {
        $_SESSION['error'] = 'El usuario que quieres editar no existe.';
        header('Location: admin_usuarios.php');
        exit();
    }

    $editando = true;
    $username = $usuario['username'];
    $nom_real = $usuario['nom_real'];
    $cognom_real = $usuario['cognom_real'];
    $rol = $usuario['rol'];

    // Si el admin se edita a sí mismo, solo le dejamos el rol admin (el proceso lo vuelve a comprobar)
    if ($usuario['id_usuario'] == $mi_id) {
        $editandome = true;
    }
}

if ($editando) {
    $titulo = 'Editar usuario';
    $accion_form = '../procs/usuario_editar_proc.php';
    $texto_boton = 'Guardar cambios';
} else {
    $titulo = 'Nuevo usuario';
    $accion_form = '../procs/usuario_crear_proc.php';
    $texto_boton = 'Crear usuario';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $titulo; ?> - Hidden Arena</title>
    <link rel="icon" type="image/png" href="../img/logo-hidden-mini.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/styles.css">
    <link rel="stylesheet" href="../css/responsive.css">
</head>
<body class="pagina-crud">
    <?php include '../includes/menu.php'; ?>

    <header class="cabecera">
        <a href="admin_usuarios.php" class="boton-volver"><i class="fa-solid fa-chevron-left"></i> Volver a usuarios</a>
        <h1 class="cabecera-titulo"><?php echo $titulo; ?></h1>
    </header>

    <?php
    if (isset($_SESSION['error'])) {
        echo "<div id='aviso-error' class='oculto'>" . $_SESSION['error'] . "</div>";
        unset($_SESSION['error']);
    }
    ?>

    <main class="crud-contenido">
        <section class="crud-panel crud-formulario-panel">
            <div class="crud-panel-cabecera">
                <h2><?php echo $titulo; ?></h2>
                <?php if ($editando) { ?>
                    <span>@<?php echo $username; ?></span>
                <?php } ?>
            </div>

            <!-- novalidate: las comprobaciones las hace script.js (y luego otra vez el proceso) -->
            <form action="<?php echo $accion_form; ?>" method="POST" id="formulario-usuario" class="crud-formulario"
                  data-pregunta="¿Guardar los cambios?" data-texto="Se actualizarán los datos de <?php echo $username; ?>." novalidate>
                <?php if ($editando) { ?>
                    <!-- Con este campo oculto el proceso sabe qué usuario actualizar
                         y script.js sabe que tiene que pedir confirmación -->
                    <input type="hidden" name="id_usuario" id="id_usuario" value="<?php echo $id_usuario; ?>">
                <?php } ?>

                <div class="crud-campo">
                    <label for="username">Usuario</label>
                    <input type="text" name="username" id="username" maxlength="30" placeholder="gamemaster01" value="<?php echo $username; ?>">
                    <small id="username-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="rol_usuario">Rol</label>
                    <select name="rol" id="rol_usuario">
                        <?php if ($editandome) { ?>
                            <option value="admin" selected>Admin</option>
                        <?php } else { ?>
                            <option value="">- Selecciona un rol -</option>
                            <?php foreach ($nombres_rol as $valor => $texto) { ?>
                                <?php if ($valor == $rol) { ?>
                                    <option value="<?php echo $valor; ?>" selected><?php echo $texto; ?></option>
                                <?php } else { ?>
                                    <option value="<?php echo $valor; ?>"><?php echo $texto; ?></option>
                                <?php } ?>
                            <?php } ?>
                        <?php } ?>
                    </select>
                    <?php if ($editandome) { ?>
                        <small class="crud-nota">No puedes quitarte el rol de admin a ti mismo.</small>
                    <?php } ?>
                    <small id="rol_usuario-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="nom_real">Nombre</label>
                    <input type="text" name="nom_real" id="nom_real" maxlength="50" placeholder="Laura" value="<?php echo $nom_real; ?>">
                    <small id="nom_real-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="cognom_real">Apellido</label>
                    <input type="text" name="cognom_real" id="cognom_real" maxlength="80" placeholder="Puig" value="<?php echo $cognom_real; ?>">
                    <small id="cognom_real-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-campo">
                    <label for="password">Contraseña</label>
                    <input type="password" name="password" id="password" placeholder="••••••••">
                    <?php if ($editando) { ?>
                        <small class="crud-nota">Déjala vacía para mantener la contraseña actual.</small>
                    <?php } ?>
                    <small id="password-error" class="aviso-campo-error"></small>
                </div>

                <div class="crud-botones">
                    <a href="admin_usuarios.php" class="boton-cancelar">Cancelar</a>
                    <button type="submit" class="boton-guardar"><?php echo $texto_boton; ?></button>
                </div>
            </form>
        </section>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
    <script src="../js/script.js"></script>
</body>
</html>
