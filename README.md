# Hidden Arena — PJ2 Ampliem el Gaming Center

Hidden Arena es la app interna de nuestro gaming center. En el PJ1 era una foto en tiempo real del local (qué puestos estaban libres u ocupados y quién los tenía). En este PJ2 la he ampliado yo de forma individual para que se pueda gestionar el local entero:

- **Módulos y puestos separados**: un módulo es un grupo (Solo, Dúo, Squad o Party) con su capacidad, y un puesto (`llocs`) es el aparato físico (PC, mando, simulador, gafas VR). Los puestos están en un inventario y pueden estar en un módulo o en el almacén.
- **Reservas** de módulos por día y franja horaria, comprobando que no se solapen.
- **3 estados calculados en tiempo real** para cada módulo: `Libre`, `Ocupado` y `Reservado`.
- **Panel de administración** con 4 CRUDs (usuarios, salas, módulos e inventario) y filtros sumativos.
- **Subida de imágenes** para las salas.
- **4 roles** con permisos distintos: `admin`, `gamemaster`, `gerent` y `manteniment`.

Está hecha con PHP (procedural con PDO), MySQL, HTML, CSS y JavaScript. Para los avisos uso SweetAlert2 y para los iconos Font Awesome. Las dos se cargan por CDN, así que hace falta conexión a internet para verlas.

---

## Instalación

1. Copiar la carpeta del proyecto dentro de `www` de Wamp, por ejemplo `C:\wamp64\www\MayorovDaniel_DAW2_PJ2_Ampliem_GamingCenter`.
2. Arrancar Wamp y en phpMyAdmin importar [`sql/db_pj2_ampliem_gamingCenter.sql`](sql/db_pj2_ampliem_gamingCenter.sql). El script borra la base de datos `db_pj2_ampliem_gamingcenter` si ya existe y la vuelve a crear con todas las tablas y los datos de prueba.
3. Revisar que [`bd/conexion.php`](bd/conexion.php) coincide con nuestro MySQL. Viene con `localhost`, usuario `root` y sin contraseña, que es lo normal en Wamp.
4. Abrir `http://localhost/MayorovDaniel_DAW2_PJ2_Ampliem_GamingCenter/` (o el nombre que tenga la carpeta). El `index.php` redirige al login.

**Imágenes de las salas:** en la BD solo se guarda el nombre del archivo (`sala1-pc-standard.jpg`...) y los ficheros van en `uploads/salas/`. Si la carpeta está vacía, la sala sale con el icono de su zona en vez de la foto. Se puede subir una imagen desde *Salas → Editar*, o copiar en esa carpeta archivos con los mismos nombres que hay en el SQL.

---

## Usuarios de prueba

**La contraseña de todos es `1234`.**

| Usuario | Rol | Qué puede hacer |
|---|---|---|
| `admin` | admin | Los 4 CRUDs (usuarios, salas con imagen, módulos e inventario), gestionar los puestos de cada módulo, ver y cancelar reservas, ver los ocupados y hacer el **Cierre de Local**, y consultar el histórico. No ocupa, no libera y no crea reservas. |
| `izan`, `hao`, `enric`, `dani` | gamemaster | Ocupar y liberar módulos, crear y cancelar reservas, ver el inventario (con filtro de almacén) y añadir puestos del almacén a un módulo libre aunque pase de su capacidad. Solo puede liberar lo que ha ocupado él. |
| `laura` | gerent | El **histórico**: ocupaciones directas y reservas con filtros sumativos (sala, módulo, gamemaster y fechas). |
| `marc` | manteniment | Ver todos los puestos (en módulo y en almacén), **retirar** un puesto averiado (pasa a `averiat` y vuelve al almacén) y marcarlo como **reparado** (`operatiu`) para que se pueda volver a asignar. No deja retirar un puesto de un módulo que está ocupado en ese momento. |

Las contraseñas están guardadas con `password_hash` y al entrar se comprueban con `password_verify`.

---

## Datos de prueba

Al importar el SQL hay:

- **9 salas**: 4 de PC Standard, 3 de consolas y simuladores y 2 VIP. El tipo `mixta` (PC y consolas en la misma sala) existe, pero no hay ninguna creada de inicio: se puede crear desde *Salas → Nueva sala*.
- **41 módulos** (Solo, Dúo, Squad y Party) repartidos por las salas.
- **Unos 100 puestos** en el inventario: la mayoría montados en módulos, algunos en el almacén y alguno averiado para probar mantenimiento.
- **Reservas** pasadas, de hoy y futuras. Tres se calculan con la hora a la que se importa el SQL, para que siempre se vea algo al arrancar: una en curso (S3-DUO-1 sale `Ocupado` por reserva), otra dentro de 2 horas (S2-DUO-1 sale `Reservado`) y una de mañana en S3-SOLO-1, que solo tiene un puesto operativo y sirve para ver que no se deja retirar ni quitar.
- **Histórico de ocupaciones** terminadas y alguna en curso.
- **Usuarios de los 4 roles** (los de la tabla de arriba).

---

## Cómo funciona

### Base de datos

| Tabla | Para qué sirve |
|---|---|
| `usuarios` | El personal del local con su `rol` (`admin`, `gamemaster`, `gerent`, `manteniment`). |
| `salas` | Las salas con su `tipo` (`pc`, `consola`, `vip`, `mixta`) y el nombre de su `imagen`. |
| `modulos` | Los grupos de cada sala (`solo`, `duo`, `squad`, `party`) con su capacidad. |
| `llocs` | Los aparatos físicos. `id_modulo` es `NULL` cuando el puesto está en el almacén, y `estado` es `operatiu` o `averiat`. |
| `ocupaciones` | Las ocupaciones directas: quién ocupa un módulo y desde cuándo. Mientras `fecha_fin` está vacía, sigue ocupado. |
| `reservas` | Las reservas de un módulo para una fecha y una franja (`hora_inicio` y `hora_fin`). |

En `ocupaciones` y `reservas` las claves foráneas llevan `ON DELETE SET NULL`. Así, si se borra un usuario o un módulo, el histórico no se pierde: solo se queda sin ese dato. Al borrar un usuario, sus reservas futuras se borran antes en una **transacción** junto con el usuario, para que no se quede ninguna a medias.

### Estados en tiempo real

El estado no se guarda en ninguna columna: se calcula cada vez que se carga la página (`includes/estado_modulos.php`) con la fecha y la hora de MySQL.

- **Ocupado**: tiene una ocupación directa abierta, o una reserva de hoy cuya franja incluye la hora actual.
- **Reservado**: tiene una reserva hoy más tarde.
- **Libre**: ninguna de las dos.

### Reservas

El gamemaster elige el módulo, la fecha y la franja. Antes de guardarla se comprueba en PHP que la fecha y las horas son válidas (no en el pasado y la hora de fin después de la de inicio), que el módulo tiene puestos operativos y que no se solapa con otra reserva del mismo módulo.

### Inventario y mantenimiento

- A un módulo solo se le pueden añadir puestos que estén en el almacén y operativos, y que encajen con la sala (los PC van en salas de PC o VIP, el resto en salas de consolas, y en una sala mixta cabe todo). Quitar un puesto lo devuelve al almacén.
- Mantenimiento retira un puesto averiado: lo marca como `averiat` y lo saca del módulo. Cuando lo arregla lo marca como `operatiu` y ya se puede volver a asignar a cualquier módulo.

---

## Las pantallas

- **Login**: con el vídeo de fondo y validación antes de enviar.
- **Panel**: resumen del local (libres, ocupados y reservados), las 3 zonas con sus salas y el acceso al histórico o a la zona de cada rol.
- **Sala**: los módulos de la sala con su estado, sus puestos y los botones de ocupar, liberar y reservar. Para admin y gamemaster, el botón "Gestionar puestos" de cada tarjeta lleva a la gestión de puestos del módulo.
- **Ocupados**: todos los módulos ocupados del local, tanto por ocupación directa como por reserva en curso, con quién los gestiona. Filtros por sala y por gamemaster. El admin tiene aquí el Cierre de Local.
- **Reservas**: crear una reserva (gamemaster) y ver y cancelar las próximas (gamemaster y admin).
- **Mantenimiento**: el inventario completo con filtros y los botones de retirar y reparar.
- **Histórico**: ocupaciones directas y reservas con filtros sumativos.
- **Administración**: los 4 CRUDs con filtros sumativos y la gestión de puestos de cada módulo.

Los mensajes rápidos (ocupar, liberar, guardado correcto, errores) salen como un aviso pequeño arriba a la derecha que se cierra solo. Los cambios importantes (editar, borrar, retirar, reparar, cancelar una reserva o cerrar el local) piden confirmación con un SweetAlert.

Todo se adapta a tablet y móvil con `css/responsive.css`: menú hamburguesa, tarjetas en una columna, filtros apilados y las tablas con scroll horizontal dentro de su caja.

---

## Seguridad

- **PDO con sentencias preparadas** en todas las consultas: los datos van aparte con `?`, así no se puede hacer inyección SQL.
- **Rol comprobado en la BD**: cada vista y cada proceso incluye `includes/control_rol.php`, que mira el rol del usuario en la base de datos y no solo en la sesión. Si alguien escribe la URL de una página que no le toca, vuelve al panel.
- **Validación en cliente y en servidor**: el JavaScript avisa al momento, pero el PHP lo vuelve a comprobar todo (campos vacíos, formatos, que el registro exista, solapes de reservas, tipos de imagen...).
- **`htmlspecialchars` / `limpiarDato`**: los textos se limpian antes de guardarlos y pintarlos, para evitar XSS.
- **Sesiones**: en `$_SESSION['usuario']` solo se guarda el id; al cerrar sesión se hace `session_unset()` + `session_destroy()`, y el admin no se puede borrar a sí mismo.
- **Transacciones** cuando una acción cambia varias cosas a la vez (borrar un usuario con sus reservas futuras, borrar un módulo devolviendo sus puestos al almacén, asignar un puesto a un módulo).
- **Subida de imágenes**: se comprueba la extensión, el tamaño y que sea una imagen de verdad (`getimagesize`), y el archivo se guarda con `move_uploaded_file` en `uploads/salas/`.

---

## Estructura del proyecto

```
MayorovDaniel_DAW2_PJ2_Ampliem_GamingCenter/
├── index.php                 → redirige al login
├── bd/conexion.php           → conexión PDO
├── sql/                      → db_pj2_ampliem_gamingCenter.sql (estructura y datos de prueba)
├── includes/
│   ├── control_rol.php       → comprueba la sesión y el rol en la BD
│   ├── estado_modulos.php    → calcula Libre / Ocupado / Reservado de cada módulo
│   ├── funciones.php         → funciones sencillas (limpiar datos, contar estados, imagen de sala...)
│   ├── menu.php              → menú común con los enlaces de cada rol
│   └── tarjeta_modulo.php    → la tarjeta de un módulo (la usan sala y ocupados)
├── vistas/                   → login, dashboard, sala, ocupados, reservas, mantenimiento, historico
│                               y las vistas admin_* de los CRUDs
├── procs/                    → los procesos que cambian datos (*_proc.php) y vuelven a la vista
├── js/script.js              → validaciones, filtros y SweetAlerts
├── css/                      → styles.css (escritorio) y responsive.css (tablet y móvil)
├── img/                      → logos, imágenes de los dispositivos y vídeo de fondo
├── uploads/salas/            → imágenes subidas de las salas
├── documentacion/            → Gantt, plantilla de daily meeting y mockups de Figma (PJ1 y PJ2)
└── videoexposicio/           → vídeo de la exposición (.mp4)
```

Las **vistas** leen de la base de datos y pintan la página. Los **procesos** son los únicos que cambian datos y, al acabar, vuelven a la vista con `header('Location: ...')` y un mensaje de éxito o de error.

---

## Documentación

- [Diagrama de Gantt](documentacion/Diagrama_de_Gantt_PJ5_F5_GamingCenter.xlsx)
- [Plantilla de daily meeting](documentacion/Plantilla%20Scrum%20daily%20meeting%20-%20Grupo%202%20(DAW2).xlsx)
- [Mockup del PJ2 en Figma](https://www.figma.com/design/y7vy9kO8H7VonF66vHhtiu/PJ2---Hidden-Arena--Wireframes---Prototipo----Daniel-Mayorov?node-id=0-1&p=f&t=RHnfEEisjsu3AbjM-0) (con las pantallas nuevas: 4 CRUDs, reservas y mantenimiento)
- [Mockup del PJ2 en PDF](documentacion/mockup_PJ2_HiddenArena.pdf)
- [Mockup del PJ1 en Figma](documentacion/HIDDEN_PJ1.fig) (el diseño de partida)
