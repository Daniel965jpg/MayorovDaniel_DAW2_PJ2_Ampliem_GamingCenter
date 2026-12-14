// JS del proyecto. Lo cargan todas las vistas, así que cada bloque mira antes si su formulario existe

const FONDO_MODAL = "#161b22";
const TEXTO_MODAL = "#e6edf3";
const COLOR_CANCELAR = "#30363d";


// AVISOS Y CONFIRMACIONES

// Toast en la esquina que se cierra solo (éxito, error o "revisa los campos")
function mostrarToast(icono, texto, tiempo) {
    Swal.fire({
        toast: true,
        position: "top-end",
        icon: icono,
        titleText: texto,
        timer: tiempo,
        timerProgressBar: true,
        showConfirmButton: false,
        background: FONDO_MODAL,
        color: TEXTO_MODAL
    });
}

function avisoFormulario() {
    mostrarToast("warning", "Revisa los campos marcados en rojo.", 2500);
}

// Los textos del modal salen de los atributos del botón o formulario:
// data-pregunta, data-texto, data-peligro="si" (rojo) y data-tipo (color de la zona)
function opcionesConfirmacion(elemento) {
    const tipo = elemento.getAttribute("data-tipo");
    let icono = "question";
    let color = "#00d2ff";
    let borde = "swal-sala-pc";

    if (elemento.getAttribute("data-peligro") == "si") {
        icono = "warning";
        color = "#ff4655";
        borde = "swal-peligro";
    } else if (tipo != null) {
        icono = "warning";
        borde = "swal-sala-" + tipo;
        if (tipo == "vip") {
            color = "#f59e0b";
        } else if (tipo == "consola") {
            color = "#a855f7";
        }
    }

    return {
        icon: icono,
        title: elemento.getAttribute("data-pregunta"),
        text: elemento.getAttribute("data-texto"),
        showCancelButton: true,
        confirmButtonText: "Sí, confirmar",
        cancelButtonText: "Cancelar",
        background: FONDO_MODAL,
        color: TEXTO_MODAL,
        confirmButtonColor: color,
        cancelButtonColor: COLOR_CANCELAR,
        customClass: {
            popup: borde
        },
        heightAuto: false
    };
}

// onclick="return confirmarEnlace(this)": devolvemos false y solo seguimos el enlace si se confirma
function confirmarEnlace(enlace) {
    Swal.fire(opcionesConfirmacion(enlace)).then(function (resultado) {
        if (resultado.isConfirmed) {
            window.location.href = enlace.href;
        }
    });
    return false;
}

// Igual que el anterior pero para formularios. submit() desde JS no vuelve a lanzar onsubmit
function confirmarFormulario(formulario) {
    Swal.fire(opcionesConfirmacion(formulario)).then(function (resultado) {
        if (resultado.isConfirmed) {
            formulario.submit();
        }
    });
    return false;
}

// Una sala con módulos no se puede borrar: avisamos sin abrir el modal
function confirmarEliminarSala(enlace) {
    const modulos = Number(enlace.getAttribute("data-modulos"));
    if (modulos > 0) {
        mostrarToast("info", enlace.getAttribute("data-nombre") + " todavía tiene módulos (" + modulos + "). Bórralos o muévelos antes.", 4000);
        return false;
    }
    return confirmarEnlace(enlace);
}

function verImagenSala(ruta, titulo) {
    Swal.fire({
        imageUrl: ruta,
        imageAlt: titulo,
        titleText: titulo,
        width: "800px",
        showConfirmButton: false,
        showCloseButton: true,
        background: "#0f172a",
        color: "#f8fafc"
    });
}


// VALIDACIONES GENÉRICAS (el error se escribe en el <small> con id campo + "-error")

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

// La primera opción de los select tiene value vacío
function selectObligatorio(idCampo, mensaje) {
    const valor = document.getElementById(idCampo).value;
    const error = document.getElementById(idCampo + "-error");

    if (valor.length == 0) {
        error.textContent = mensaje;
        return false;
    }

    error.textContent = "";
    return true;
}

// Nombres de módulos y puestos: S1-DUO-3, PC-10...
function nombreConGuiones(idCampo, ejemplo) {
    if (!campoObligatorio(idCampo, "Falta escribir el nombre.")) {
        return false;
    }
    if (!(/^[A-Za-z0-9-]+$/.test(document.getElementById(idCampo).value))) {
        document.getElementById(idCampo + "-error").textContent = "Solo letras, números y guiones (ej: " + ejemplo + ").";
        return false;
    }
    return true;
}

// Final común de los formularios de admin: si hay errores no se envía, si es nuevo (INSERT)
// se envía tal cual y si existe el campo oculto del id es una edición (UPDATE) y se confirma antes
function enviarFormulario(todoValido, idFormulario, idOculto) {
    if (!todoValido) {
        avisoFormulario();
        return false;
    }
    if (document.getElementById(idOculto) == null) {
        return true;
    }
    return confirmarFormulario(document.getElementById(idFormulario));
}


// LOGIN
const formularioLogin = document.getElementById("formulario-login");
if (formularioLogin != null) {
    formularioLogin.onsubmit = validarLogin;
    document.getElementById("usuario").onblur = validarUsuario;
    document.getElementById("contrasena").onblur = validarContrasena;
}

function validarLogin() {
    const usuarioValido = validarUsuario();
    const contrasenaValida = validarContrasena();

    if (!usuarioValido || !contrasenaValida) {
        avisoFormulario();
        return false;
    }
    return true;
}

function validarUsuario() {
    return campoObligatorio("usuario", "Falta escribir el usuario.");
}

function validarContrasena() {
    return campoObligatorio("contrasena", "Falta escribir la contraseña.");
}


// SALA Y OCUPADOS: los desplegables recargan la página al cambiar
const formularioSala = document.getElementById("formulario-sala");
if (formularioSala != null) {
    document.getElementById("id_sala").onchange = cambiarSala;
}

function cambiarSala() {
    document.getElementById("formulario-sala").submit();
}

const formularioFiltros = document.getElementById("formulario-filtros");
if (formularioFiltros != null) {
    document.getElementById("filtro-sala").onchange = enviarFiltros;
    document.getElementById("filtro-gamemaster").onchange = enviarFiltros;
}

function enviarFiltros() {
    document.getElementById("formulario-filtros").submit();
}


// ADMIN - USUARIO
const formularioUsuario = document.getElementById("formulario-usuario");
if (formularioUsuario != null) {
    formularioUsuario.onsubmit = validarFormularioUsuario;
    document.getElementById("username").onblur = validarUsername;
    document.getElementById("nom_real").onblur = validarNomReal;
    document.getElementById("cognom_real").onblur = validarCognomReal;
    document.getElementById("rol_usuario").onchange = validarRolUsuario;
    document.getElementById("password").onblur = validarPasswordUsuario;
}

function validarFormularioUsuario() {
    const usernameValido = validarUsername();
    const nomValido = validarNomReal();
    const cognomValido = validarCognomReal();
    const rolValido = validarRolUsuario();
    const passwordValida = validarPasswordUsuario();

    return enviarFormulario(usernameValido && nomValido && cognomValido && rolValido && passwordValida, "formulario-usuario", "id_usuario");
}

function validarUsername() {
    if (!campoObligatorio("username", "Falta escribir el usuario.")) {
        return false;
    }
    // Letras, números y guion bajo, igual que en el proceso
    if (!(/^[a-zA-Z0-9_]+$/.test(document.getElementById("username").value))) {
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
    return selectObligatorio("rol_usuario", "Elige un rol.");
}

// Al editar se puede dejar vacía y se mantiene la actual
function validarPasswordUsuario() {
    if (document.getElementById("id_usuario") != null && document.getElementById("password").value.length == 0) {
        document.getElementById("password-error").textContent = "";
        return true;
    }
    return campoObligatorio("password", "Falta escribir la contraseña.");
}


// ADMIN - SALA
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

    return enviarFormulario(nombreValido && tipoValido && imagenValida, "formulario-sala-admin", "id_sala");
}

function validarNombreSala() {
    return campoObligatorio("nombre_sala", "Falta escribir el nombre de la sala.");
}

function validarTipoSala() {
    return selectObligatorio("tipo_sala", "Elige el tipo de sala.");
}

// La imagen es opcional. El tamaño lo controla el servidor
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


// ADMIN - MÓDULO
const formularioModulo = document.getElementById("formulario-modulo");
if (formularioModulo != null) {
    formularioModulo.onsubmit = validarFormularioModulo;
    document.getElementById("id_sala_modulo").onchange = validarSalaModulo;
    document.getElementById("nombre_modulo").onblur = validarNombreModulo;
    document.getElementById("tipo_modulo_form").onchange = validarTipoModulo;
    document.getElementById("capacidad").onblur = validarCapacidad;
}

function validarFormularioModulo() {
    const salaValida = validarSalaModulo();
    const nombreValido = validarNombreModulo();
    const tipoValido = validarTipoModulo();
    const capacidadValida = validarCapacidad();

    return enviarFormulario(salaValida && nombreValido && tipoValido && capacidadValida, "formulario-modulo", "id_modulo");
}

function validarSalaModulo() {
    return selectObligatorio("id_sala_modulo", "Elige la sala del módulo.");
}

function validarTipoModulo() {
    return selectObligatorio("tipo_modulo_form", "Elige el tipo de módulo.");
}

function validarNombreModulo() {
    return nombreConGuiones("nombre_modulo", "S1-DUO-3");
}

function validarCapacidad() {
    if (!campoObligatorio("capacidad", "Falta la capacidad.")) {
        return false;
    }

    const valor = document.getElementById("capacidad").value;
    const asignados = Number(document.getElementById("asignados").value);
    const error = document.getElementById("capacidad-error");

    if (isNaN(valor) || Number(valor) < 1 || Number(valor) > 50) {
        error.textContent = "Tiene que ser un número entre 1 y 50.";
        return false;
    }
    if (Number(valor) < asignados) {
        error.textContent = "No puede ser menor que los " + asignados + " puestos que ya tiene.";
        return false;
    }
    return true;
}


// ADMIN - PUESTO
const formularioLloc = document.getElementById("formulario-lloc");
if (formularioLloc != null) {
    formularioLloc.onsubmit = validarFormularioLloc;
    document.getElementById("nombre_lloc").onblur = validarNombreLloc;
    document.getElementById("tipo_dispositivo").onchange = validarTipoDispositivo;
    document.getElementById("id_modulo_lloc").onchange = validarUbicacionLloc;
    document.getElementById("estado_lloc").onchange = validarUbicacionLloc;
}

function validarFormularioLloc() {
    const nombreValido = validarNombreLloc();
    const tipoValido = validarTipoDispositivo();
    const ubicacionValida = validarUbicacionLloc();

    return enviarFormulario(nombreValido && tipoValido && ubicacionValida, "formulario-lloc", "id_lloc");
}

function validarNombreLloc() {
    return nombreConGuiones("nombre_lloc", "PC-10");
}

function validarTipoDispositivo() {
    return selectObligatorio("tipo_dispositivo", "Elige el tipo de dispositivo.");
}

// Un puesto averiado no puede estar dentro de un módulo
function validarUbicacionLloc() {
    const modulo = document.getElementById("id_modulo_lloc").value;
    const estado = document.getElementById("estado_lloc").value;
    const error = document.getElementById("id_modulo_lloc-error");

    if (estado == "averiat" && modulo.length > 0) {
        error.textContent = "Un puesto averiado tiene que estar en el almacén.";
        return false;
    }

    error.textContent = "";
    return true;
}


// RESERVAS
// "hoy" y "ahora" vienen de MySQL en campos ocultos. Con formato 2026-12-20 y 17:00 se comparan como texto
const formularioReserva = document.getElementById("formulario-reserva");
if (formularioReserva != null) {
    formularioReserva.onsubmit = validarFormularioReserva;
    document.getElementById("id_modulo_reserva").onchange = validarModuloReserva;
    document.getElementById("fecha_reserva").onchange = validarFechaReserva;
    document.getElementById("hora_inicio").onchange = validarHorasReserva;
    document.getElementById("hora_fin").onchange = validarHorasReserva;
}

// Crear reserva es un INSERT: se envía sin confirmar (solapes y puestos los mira el servidor)
function validarFormularioReserva() {
    const moduloValido = validarModuloReserva();
    const fechaValida = validarFechaReserva();
    const horasValidas = validarHorasReserva();

    if (!moduloValido || !fechaValida || !horasValidas) {
        avisoFormulario();
        return false;
    }
    return true;
}

function validarModuloReserva() {
    return selectObligatorio("id_modulo_reserva", "Elige el módulo que quieres reservar.");
}

function validarFechaReserva() {
    if (!campoObligatorio("fecha_reserva", "Elige el día.")) {
        return false;
    }
    if (document.getElementById("fecha_reserva").value < document.getElementById("hoy").value) {
        document.getElementById("fecha_reserva-error").textContent = "Ese día ya ha pasado.";
        return false;
    }
    return true;
}

function validarHorasReserva() {
    const inicioValido = campoObligatorio("hora_inicio", "Falta la hora de inicio.");
    const finValido = campoObligatorio("hora_fin", "Falta la hora de fin.");
    if (!inicioValido || !finValido) {
        return false;
    }

    const inicio = document.getElementById("hora_inicio").value;
    const fin = document.getElementById("hora_fin").value;
    const ahora = document.getElementById("ahora").value;

    if (fin <= inicio) {
        document.getElementById("hora_fin-error").textContent = "Tiene que ser más tarde que la hora de inicio.";
        return false;
    }
    if (document.getElementById("fecha_reserva").value == document.getElementById("hoy").value && inicio <= ahora) {
        document.getElementById("hora_inicio-error").textContent = "Para hoy tiene que empezar después de las " + ahora + ".";
        return false;
    }
    return true;
}


// MENSAJES DEL SERVIDOR: PHP deja el texto en un div oculto y aquí sale como toast
const avisoError = document.getElementById("aviso-error");
if (avisoError != null) {
    mostrarToast("error", avisoError.textContent, 4500);
}

const avisoExito = document.getElementById("aviso-exito");
if (avisoExito != null) {
    mostrarToast("success", avisoExito.textContent, 2500);
}
