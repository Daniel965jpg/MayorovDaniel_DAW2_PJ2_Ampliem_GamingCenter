// JS DEL PROYECTO
// Lo cargan login.php, sala.php, ocupados.php y las vistas admin; cada parte mira antes si su elemento existe

// Colores oscuros que usamos en todos los SweetAlert
const FONDO_MODAL = "#161b22";
const TEXTO_MODAL = "#e6edf3";
const COLOR_CANCELAR = "#30363d";


// Login: no dejamos enviar el formulario con campos vacíos
const formularioLogin = document.getElementById("formulario-login");
if (formularioLogin != null) {
    formularioLogin.onsubmit = validarLogin;
    document.getElementById("usuario").onblur = validarUsuario;
    document.getElementById("contrasena").onblur = validarContrasena;
}

// Si devolvemos false, el formulario no se envía
function validarLogin() {
    // Validamos los dos campos para que salgan los dos avisos a la vez
    const usuarioValido = validarUsuario();
    const contrasenaValida = validarContrasena();

    if (!usuarioValido) {
        document.getElementById("usuario").focus();
        avisoCampoVacio("el usuario");
        return false;
    }

    if (!contrasenaValida) {
        document.getElementById("contrasena").focus();
        avisoCampoVacio("la contraseña");
        return false;
    }

    return true;
}

function validarUsuario() {
    const valor = document.getElementById("usuario").value;
    const error = document.getElementById("usuario-error");

    // Vacío o solo con espacios
    if (valor == null || valor.length == 0 || /^\s+$/.test(valor)) {
        error.textContent = "Falta escribir el usuario.";
        return false;
    }

    error.textContent = "";
    return true;
}

function validarContrasena() {
    const valor = document.getElementById("contrasena").value;
    const error = document.getElementById("contrasena-error");

    if (valor == null || valor.length == 0 || /^\s+$/.test(valor)) {
        error.textContent = "Falta escribir la contraseña.";
        return false;
    }

    error.textContent = "";
    return true;
}

function avisoCampoVacio(nombreCampo) {
    Swal.fire({
        icon: "warning",
        title: "¡Ups! Falta un dato",
        text: "Falta escribir " + nombreCampo + ".",
        confirmButtonText: "Vale, lo corrijo",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: "#00d2ff"
    });
}


// Sala: al cambiar el desplegable cargamos la otra sala
const formularioSala = document.getElementById("formulario-sala");
if (formularioSala != null) {
    document.getElementById("id_sala").onchange = cambiarSala;
}

function cambiarSala() {
    document.getElementById("formulario-sala").submit();
}


// Ocupados: al cambiar un filtro recargamos la página filtrada
const formularioFiltros = document.getElementById("formulario-filtros");
if (formularioFiltros != null) {
    document.getElementById("filtro-sala").onchange = enviarFiltros;
    document.getElementById("filtro-gamemaster").onchange = enviarFiltros;
}

function enviarFiltros() {
    document.getElementById("formulario-filtros").submit();
}


// Módulos: pedimos confirmación antes de ocupar o liberar
// Color del botón según la zona: azul PC, morado consolas y dorado VIP
function colorSala(tipo) {
    let color;
    if (tipo == "vip") {
        color = "#f59e0b";
    } else if (tipo == "consola") {
        color = "#a855f7";
    } else {
        color = "#00d2ff";
    }
    return color;
}

// La tarjeta llega por parámetro (onclick="return confirmarCambio(this)") y devolvemos false
// para que el enlace solo se abra si se confirma en el SweetAlert
function confirmarCambio(enlace) {
    const tipo = enlace.getAttribute("data-tipo");

    // Si el módulo está reservado, data-aviso trae la hora de la reserva y la enseñamos antes de ocupar
    const aviso = enlace.getAttribute("data-aviso");
    let icono = "question";
    let texto = "El cambio quedará guardado en el histórico.";
    if (aviso != null && aviso.length > 0) {
        icono = "warning";
        texto = aviso + " " + texto;
    }

    Swal.fire({
        icon: icono,
        title: "¿" + enlace.title + "?",
        text: texto,
        showCancelButton: true,
        confirmButtonText: "Sí, confirmar",
        cancelButtonText: "Cancelar",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: colorSala(tipo),
        cancelButtonColor: COLOR_CANCELAR,
        // Borde del color de la zona (swal-sala-pc, swal-sala-consola o swal-sala-vip)
        customClass: {
            popup: "swal-sala-" + tipo
        },
        // Sin esto SweetAlert cambia la altura de la página
        heightAuto: false
    }).then(function (resultado) {
        // Al cerrar el modal, solo seguimos el enlace si se ha pulsado "Sí"
        if (resultado.isConfirmed) {
            window.location.href = enlace.href;
        }
    });

    return false;
}


// Cierre de local: aviso en rojo antes de liberar todo
const botonCierre = document.getElementById("boton-cierre");
if (botonCierre != null) {
    botonCierre.onclick = confirmarCierre;
}

function confirmarCierre() {
    const enlace = this;

    Swal.fire({
        icon: "warning",
        title: "¿Estás seguro?",
        text: "Se cerrarán todas las ocupaciones abiertas. Las reservas en curso no se tocan.",
        showCancelButton: true,
        confirmButtonText: "Sí, cerrar el local",
        cancelButtonText: "Cancelar",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: "#ff4655",
        cancelButtonColor: COLOR_CANCELAR,
        customClass: {
            popup: "swal-peligro"
        },
        heightAuto: false
    }).then(function (resultado) {
        if (resultado.isConfirmed) {
            window.location.href = enlace.href;
        }
    });

    return false;
}


// Admin - formulario de usuario (crear y editar)
// Si existe el campo oculto id_usuario estamos editando: la contraseña pasa a ser opcional
// y antes de enviar pedimos confirmación (es un UPDATE)
const formularioUsuario = document.getElementById("formulario-usuario");
if (formularioUsuario != null) {
    formularioUsuario.onsubmit = validarFormularioUsuario;
    document.getElementById("username").onblur = validarUsername;
    document.getElementById("nom_real").onblur = validarNomReal;
    document.getElementById("cognom_real").onblur = validarCognomReal;
    document.getElementById("rol_usuario").onchange = validarRolUsuario;
    document.getElementById("password").onblur = validarPasswordUsuario;
}

function estamosEditando() {
    return document.getElementById("id_usuario") != null;
}

function validarFormularioUsuario() {
    // Las llamamos todas para que se vean todos los errores a la vez
    const usernameValido = validarUsername();
    const nomValido = validarNomReal();
    const cognomValido = validarCognomReal();
    const rolValido = validarRolUsuario();
    const passwordValida = validarPasswordUsuario();

    if (!usernameValido || !nomValido || !cognomValido || !rolValido || !passwordValida) {
        avisoFormulario("Revisa los campos marcados en rojo.");
        return false;
    }

    // Crear: un INSERT, se envía directamente
    if (!estamosEditando()) {
        return true;
    }

    // Editar: el formulario solo se envía si se confirma en el SweetAlert
    Swal.fire({
        icon: "question",
        title: "¿Guardar los cambios?",
        text: "Se actualizarán los datos de " + document.getElementById("username").value + ".",
        showCancelButton: true,
        confirmButtonText: "Sí, guardar",
        cancelButtonText: "Cancelar",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: "#00d2ff",
        cancelButtonColor: COLOR_CANCELAR,
        customClass: {
            popup: "swal-sala-pc"
        },
        heightAuto: false
    }).then(function (resultado) {
        // submit() desde JS no vuelve a lanzar onsubmit, así que no entra en bucle
        if (resultado.isConfirmed) {
            document.getElementById("formulario-usuario").submit();
        }
    });

    return false;
}

// Comprueba un campo de texto obligatorio y escribe el error debajo
function campoObligatorio(idCampo, mensaje) {
    const valor = document.getElementById(idCampo).value;
    const error = document.getElementById(idCampo + "-error");

    if (valor == null || valor.length == 0 || /^\s+$/.test(valor)) {
        error.textContent = mensaje;
        return false;
    }

    error.textContent = "";
    return true;
}

function validarUsername() {
    if (!campoObligatorio("username", "Falta escribir el usuario.")) {
        return false;
    }

    // \w son letras, números y guion bajo (lo mismo que comprueba el proceso)
    const valor = document.getElementById("username").value;
    if (!(/^\w+$/.test(valor))) {
        document.getElementById("username-error").textContent = "Solo letras, números y guion bajo, sin espacios.";
        return false;
    }

    return true;
}

function validarNomReal() {
    return campoObligatorio("nom_real", "Falta escribir el nombre.");
}

function validarCognomReal() {
    return campoObligatorio("cognom_real", "Falta escribir el apellido.");
}

function validarRolUsuario() {
    // La primera opción ("- Selecciona un rol -") tiene value vacío
    const valor = document.getElementById("rol_usuario").value;
    const error = document.getElementById("rol-error");

    if (valor.length == 0) {
        error.textContent = "Elige un rol.";
        return false;
    }

    error.textContent = "";
    return true;
}

function validarPasswordUsuario() {
    // Al editar se puede dejar vacía (se mantiene la actual)
    if (estamosEditando() && document.getElementById("password").value.length == 0) {
        document.getElementById("password-error").textContent = "";
        return true;
    }
    return campoObligatorio("password", "Falta escribir la contraseña.");
}

function avisoFormulario(texto) {
    Swal.fire({
        icon: "warning",
        title: "¡Ups! Faltan datos",
        text: texto,
        confirmButtonText: "Vale, lo corrijo",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: "#00d2ff",
        heightAuto: false
    });
}


// Admin - eliminar usuario: aviso en rojo antes del DELETE
// Hay un botón por fila, por eso el enlace llega por parámetro (onclick="return confirmarEliminarUsuario(this)")
function confirmarEliminarUsuario(enlace) {
    Swal.fire({
        icon: "warning",
        title: "¿Eliminar a " + enlace.getAttribute("data-nombre") + "?",
        text: "Se borrará para siempre junto con sus reservas futuras. Su histórico se conserva sin nombre.",
        showCancelButton: true,
        confirmButtonText: "Sí, eliminar",
        cancelButtonText: "Cancelar",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: "#ff4655",
        cancelButtonColor: COLOR_CANCELAR,
        customClass: {
            popup: "swal-peligro"
        },
        heightAuto: false
    }).then(function (resultado) {
        if (resultado.isConfirmed) {
            window.location.href = enlace.href;
        }
    });

    return false;
}


// Admin - formulario de sala (crear y editar)
// Igual que el de usuarios: si existe el campo oculto id_sala estamos editando y pedimos confirmación
const formularioSalaAdmin = document.getElementById("formulario-sala-admin");
if (formularioSalaAdmin != null) {
    formularioSalaAdmin.onsubmit = validarFormularioSala;
    document.getElementById("nombre_sala").onblur = validarNombreSala;
    document.getElementById("tipo_sala").onchange = validarTipoSala;
    document.getElementById("imagen_sala").onchange = validarImagenSala;
}

function validarFormularioSala() {
    const nombreValido = validarNombreSala();
    const tipoValido = validarTipoSala();
    const imagenValida = validarImagenSala();

    if (!nombreValido || !tipoValido || !imagenValida) {
        avisoFormulario("Revisa los campos marcados en rojo.");
        return false;
    }

    // Crear: un INSERT, se envía directamente
    if (document.getElementById("id_sala") == null) {
        return true;
    }

    Swal.fire({
        icon: "question",
        title: "¿Guardar los cambios?",
        text: "Se actualizará la sala " + document.getElementById("nombre_sala").value + ".",
        showCancelButton: true,
        confirmButtonText: "Sí, guardar",
        cancelButtonText: "Cancelar",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: "#00d2ff",
        cancelButtonColor: COLOR_CANCELAR,
        customClass: {
            popup: "swal-sala-pc"
        },
        heightAuto: false
    }).then(function (resultado) {
        if (resultado.isConfirmed) {
            document.getElementById("formulario-sala-admin").submit();
        }
    });

    return false;
}

function validarNombreSala() {
    return campoObligatorio("nombre_sala", "Falta escribir el nombre de la sala.");
}

function validarTipoSala() {
    const valor = document.getElementById("tipo_sala").value;
    const error = document.getElementById("tipo_sala-error");

    if (valor.length == 0) {
        error.textContent = "Elige el tipo de sala.";
        return false;
    }

    error.textContent = "";
    return true;
}

// La imagen es opcional; si hay una elegida, miramos que la extensión sea de imagen.
// El tamaño (2 MB) lo controla el servidor
function validarImagenSala() {
    const valor = document.getElementById("imagen_sala").value;
    const error = document.getElementById("imagen_sala-error");

    if (valor.length > 0 && !(/\.(jpg|jpeg|png|webp)$/i.test(valor))) {
        error.textContent = "Solo se permiten imágenes JPG, JPEG, PNG o WEBP.";
        return false;
    }

    error.textContent = "";
    return true;
}


// Admin - eliminar sala: si tiene módulos solo avisamos (no se puede borrar);
// si está vacía, aviso en rojo antes del DELETE
function confirmarEliminarSala(enlace) {
    const nombre = enlace.getAttribute("data-nombre");
    const modulos = Number(enlace.getAttribute("data-modulos"));

    if (modulos > 0) {
        Swal.fire({
            icon: "info",
            title: "No se puede eliminar",
            text: nombre + " tiene " + modulos + " módulos. Bórralos o muévelos a otra sala antes.",
            confirmButtonText: "Entendido",
            background: FONDO_MODAL,
            color: TEXTO_MODAL,
            confirmButtonColor: "#00d2ff",
            heightAuto: false
        });
        return false;
    }

    Swal.fire({
        icon: "warning",
        title: "¿Eliminar la sala?",
        text: nombre + " se borrará para siempre junto con su imagen.",
        showCancelButton: true,
        confirmButtonText: "Sí, eliminar",
        cancelButtonText: "Cancelar",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: "#ff4655",
        cancelButtonColor: COLOR_CANCELAR,
        customClass: {
            popup: "swal-peligro"
        },
        heightAuto: false
    }).then(function (resultado) {
        if (resultado.isConfirmed) {
            window.location.href = enlace.href;
        }
    });

    return false;
}


// Mensajes del servidor: PHP deja el texto en un div oculto (aviso-error o aviso-exito)
// y aquí lo enseñamos en un SweetAlert
const avisoError = document.getElementById("aviso-error");
if (avisoError != null) {
    Swal.fire({
        icon: "error",
        title: "No permitido",
        text: avisoError.textContent,
        confirmButtonText: "Entendido",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: "#ff4655",
        customClass: {
            popup: "swal-peligro"
        },
        heightAuto: false
    });
}

const avisoExito = document.getElementById("aviso-exito");
if (avisoExito != null) {
    Swal.fire({
        icon: "success",
        title: "Hecho",
        text: avisoExito.textContent,
        confirmButtonText: "Vale",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: "#00ff88",
        customClass: {
            popup: "swal-exito"
        },
        heightAuto: false
    });
}