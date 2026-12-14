DROP DATABASE IF EXISTS db_pj2_ampliem_gamingcenter;
CREATE DATABASE db_pj2_ampliem_gamingcenter CHARACTER SET utf8mb4;
USE db_pj2_ampliem_gamingcenter;

-- Todas las tablas en InnoDB, que es el motor que permite transacciones y claves foráneas


-- Usuarios: el personal del local con sus 4 roles
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nom_real VARCHAR(50) NOT NULL,
    cognom_real VARCHAR(80) NOT NULL,
    rol ENUM('admin','gamemaster','gerent','manteniment') NOT NULL DEFAULT 'gamemaster'
) ENGINE=InnoDB;

-- Salas: en imagen guardamos solo el nombre del archivo, el fichero está en uploads/salas/
-- El tipo 'mixta' es una sala con PC y consolas a la vez
CREATE TABLE salas (
    id_sala INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) UNIQUE NOT NULL,
    tipo ENUM('pc','consola','vip','mixta') NOT NULL,
    imagen VARCHAR(255) NULL
) ENGINE=InnoDB;

-- Módulos: ahora cada fila es un GRUPO (Solo, Dúo, Squad o Party) con su capacidad máxima.
-- Ya no tienen columna de estado: Lliure, Ocupat y Reservat se calculan al momento
-- mirando ocupaciones y reservas
CREATE TABLE modulos (
    id_modulo INT AUTO_INCREMENT PRIMARY KEY,
    id_sala INT NOT NULL,
    nombre VARCHAR(50) UNIQUE NOT NULL,
    tipo ENUM('solo','duo','squad','party') NOT NULL,
    capacidad TINYINT NOT NULL,
    FOREIGN KEY (id_sala) REFERENCES salas (id_sala)
) ENGINE=InnoDB;

-- Llocs: cada aparato físico del inventario (un PC, un mando, unas gafas VR, un simulador).
-- Si id_modulo es NULL el aparato está en el almacén. Un aparato averiado siempre
-- está en el almacén (eso lo controlamos en los procesos de mantenimiento)
CREATE TABLE llocs (
    id_lloc INT AUTO_INCREMENT PRIMARY KEY,
    id_modulo INT NULL,
    nombre VARCHAR(50) UNIQUE NOT NULL,
    tipo_dispositivo ENUM('pc','mando','vr','simulador') NOT NULL,
    estado ENUM('operatiu','averiat') NOT NULL DEFAULT 'operatiu',
    FOREIGN KEY (id_modulo) REFERENCES modulos (id_modulo)
) ENGINE=InnoDB;

-- Ocupaciones directas de un módulo entero (si fecha_fin es NULL, siguen jugando).
-- Con ON DELETE SET NULL, si se borra el usuario o el módulo el registro se queda
-- en el histórico con ese campo vacío en vez de perderse
CREATE TABLE ocupaciones (
    id_ocupacion INT AUTO_INCREMENT PRIMARY KEY,
    id_modulo INT NULL,
    id_usuario INT NULL,
    fecha_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_fin DATETIME NULL,
    FOREIGN KEY (id_modulo) REFERENCES modulos (id_modulo) ON DELETE SET NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Reservas de un módulo para un día y una franja. Mismo criterio que en ocupaciones:
-- las pasadas se conservan con SET NULL y las futuras se borran a mano en una transacción
CREATE TABLE reservas (
    id_reserva INT AUTO_INCREMENT PRIMARY KEY,
    id_modulo INT NULL,
    id_usuario INT NULL,
    fecha DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    FOREIGN KEY (id_modulo) REFERENCES modulos (id_modulo) ON DELETE SET NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuarios (id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB;


-- ===== USUARIOS (ids 1 a 7), todos con la contraseña 1234 =====
INSERT INTO usuarios (username, password, nom_real, cognom_real, rol) VALUES
('admin', '$2y$10$GEMxzSEDQlhZwZY0S0sCZuLrD7/5cGiLNyj.FwRLf.7lKe06HoScO', 'Admin', 'Global', 'admin'),
('izan',  '$2y$10$GEMxzSEDQlhZwZY0S0sCZuLrD7/5cGiLNyj.FwRLf.7lKe06HoScO', 'Izan', 'Naranjo', 'gamemaster'),
('hao',   '$2y$10$GEMxzSEDQlhZwZY0S0sCZuLrD7/5cGiLNyj.FwRLf.7lKe06HoScO', 'Hao', 'Xiang', 'gamemaster'),
('enric', '$2y$10$GEMxzSEDQlhZwZY0S0sCZuLrD7/5cGiLNyj.FwRLf.7lKe06HoScO', 'Enric', 'Venanci', 'gamemaster'),
('dani',  '$2y$10$GEMxzSEDQlhZwZY0S0sCZuLrD7/5cGiLNyj.FwRLf.7lKe06HoScO', 'Dani', 'Mayorov', 'gamemaster'),
('laura', '$2y$10$GEMxzSEDQlhZwZY0S0sCZuLrD7/5cGiLNyj.FwRLf.7lKe06HoScO', 'Laura', 'Puig', 'gerent'),
('marc',  '$2y$10$GEMxzSEDQlhZwZY0S0sCZuLrD7/5cGiLNyj.FwRLf.7lKe06HoScO', 'Marc', 'Soler', 'manteniment');


-- ===== SALAS (ids 1 a 9) con el nombre de su imagen en uploads/salas/ =====
INSERT INTO salas (nombre, tipo, imagen) VALUES
('SALA 1: PC STANDARD', 'pc', 'sala1-pc-standard.jpg'),
('SALA 2: PC STANDARD', 'pc', 'sala2-pc-standard.jpg'),
('SALA 3: PC STANDARD', 'pc', 'sala3-pc-standard.jpg'),
('SALA 4: PC STANDARD', 'pc', 'sala4-pc-standard.jpg'),
('SALA 5: CONSOLE ZONE', 'consola', 'sala5-consolas.jpg'),
('SALA 6: VR', 'consola', 'sala6-vr.jpg'),
('SALA 7: SIMULADORES', 'consola', 'sala7-simuladores.jpg'),
('SALA 8: SALA VIP', 'vip', 'sala8-vip.jpg'),
('SALA 9: SALA VIP', 'vip', 'sala9-vip.jpg');


-- ===== MÓDULOS (ids 1 a 41) =====
-- Capacidades: Solo 1, Dúo 2, Party 4 y Squad 5. Apuntamos los ids porque los llocs,
-- las ocupaciones y las reservas de abajo los usan

-- Salas 1 y 2: 1 Squad y 2 Dúo cada una (ids 1 a 6)
INSERT INTO modulos (id_sala, nombre, tipo, capacidad) VALUES
(1, 'S1-SQUAD-1', 'squad', 5),   -- 1
(1, 'S1-DUO-1', 'duo', 2),       -- 2
(1, 'S1-DUO-2', 'duo', 2),       -- 3
(2, 'S2-SQUAD-1', 'squad', 5),   -- 4  (incompleto: le falta un PC averiado)
(2, 'S2-DUO-1', 'duo', 2),       -- 5
(2, 'S2-DUO-2', 'duo', 2);       -- 6

-- Salas 3 y 4: 1 Squad, 2 Dúo y 2 Solo cada una (ids 7 a 16)
INSERT INTO modulos (id_sala, nombre, tipo, capacidad) VALUES
(3, 'S3-SQUAD-1', 'squad', 5),   -- 7
(3, 'S3-DUO-1', 'duo', 2),       -- 8
(3, 'S3-DUO-2', 'duo', 2),       -- 9
(3, 'S3-SOLO-1', 'solo', 1),     -- 10
(3, 'S3-SOLO-2', 'solo', 1),     -- 11
(4, 'S4-SQUAD-1', 'squad', 5),   -- 12
(4, 'S4-DUO-1', 'duo', 2),       -- 13
(4, 'S4-DUO-2', 'duo', 2),       -- 14
(4, 'S4-SOLO-1', 'solo', 1),     -- 15
(4, 'S4-SOLO-2', 'solo', 1);     -- 16 (sin puestos: no se puede ocupar ni reservar)

-- Salas 5, 6 y 7: 1 Party, 2 Dúo y 2 Solo cada una (ids 17 a 31)
INSERT INTO modulos (id_sala, nombre, tipo, capacidad) VALUES
(5, 'S5-PARTY-1', 'party', 4),   -- 17
(5, 'S5-DUO-1', 'duo', 2),       -- 18
(5, 'S5-DUO-2', 'duo', 2),       -- 19
(5, 'S5-SOLO-1', 'solo', 1),     -- 20
(5, 'S5-SOLO-2', 'solo', 1),     -- 21
(6, 'S6-PARTY-1', 'party', 4),   -- 22
(6, 'S6-DUO-1', 'duo', 2),       -- 23
(6, 'S6-DUO-2', 'duo', 2),       -- 24
(6, 'S6-SOLO-1', 'solo', 1),     -- 25
(6, 'S6-SOLO-2', 'solo', 1),     -- 26
(7, 'S7-PARTY-1', 'party', 4),   -- 27
(7, 'S7-DUO-1', 'duo', 2),       -- 28
(7, 'S7-DUO-2', 'duo', 2),       -- 29
(7, 'S7-SOLO-1', 'solo', 1),     -- 30
(7, 'S7-SOLO-2', 'solo', 1);     -- 31

-- Salas 8 y 9 VIP: 1 Squad, 2 Dúo y 2 Solo cada una (ids 32 a 41)
INSERT INTO modulos (id_sala, nombre, tipo, capacidad) VALUES
(8, 'S8-SQUAD-1', 'squad', 5),   -- 32
(8, 'S8-DUO-1', 'duo', 2),       -- 33
(8, 'S8-DUO-2', 'duo', 2),       -- 34
(8, 'S8-SOLO-1', 'solo', 1),     -- 35
(8, 'S8-SOLO-2', 'solo', 1),     -- 36
(9, 'S9-SQUAD-1', 'squad', 5),   -- 37
(9, 'S9-DUO-1', 'duo', 2),       -- 38
(9, 'S9-DUO-2', 'duo', 2),       -- 39
(9, 'S9-SOLO-1', 'solo', 1),     -- 40
(9, 'S9-SOLO-2', 'solo', 1);     -- 41


-- ===== LLOCS: los aparatos físicos =====
-- Son los mismos 92 puestos del PJ1, ahora repartidos en sus módulos

-- Sala 1
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(1, 'PC-01', 'pc', 'operatiu'), (1, 'PC-02', 'pc', 'operatiu'), (1, 'PC-03', 'pc', 'operatiu'),
(1, 'PC-04', 'pc', 'operatiu'), (1, 'PC-05', 'pc', 'operatiu'),
(2, 'PC-06', 'pc', 'operatiu'), (2, 'PC-07', 'pc', 'operatiu'),
(3, 'PC-08', 'pc', 'operatiu'), (3, 'PC-09', 'pc', 'operatiu');

-- Sala 2: el Squad solo tiene 4 PCs porque el PC-14 está averiado en el almacén
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(4, 'PC-10', 'pc', 'operatiu'), (4, 'PC-11', 'pc', 'operatiu'), (4, 'PC-12', 'pc', 'operatiu'),
(4, 'PC-13', 'pc', 'operatiu'),
(5, 'PC-15', 'pc', 'operatiu'), (5, 'PC-16', 'pc', 'operatiu'),
(6, 'PC-17', 'pc', 'operatiu'), (6, 'PC-18', 'pc', 'operatiu');

-- Sala 3
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(7, 'PC-19', 'pc', 'operatiu'), (7, 'PC-20', 'pc', 'operatiu'), (7, 'PC-21', 'pc', 'operatiu'),
(7, 'PC-22', 'pc', 'operatiu'), (7, 'PC-23', 'pc', 'operatiu'),
(8, 'PC-24', 'pc', 'operatiu'), (8, 'PC-25', 'pc', 'operatiu'),
(9, 'PC-26', 'pc', 'operatiu'), (9, 'PC-27', 'pc', 'operatiu'),
(10, 'PC-28', 'pc', 'operatiu'),
(11, 'PC-29', 'pc', 'operatiu');

-- Sala 4: el S4-SOLO-2 se queda sin puesto (el PC-40 está en el almacén)
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(12, 'PC-30', 'pc', 'operatiu'), (12, 'PC-31', 'pc', 'operatiu'), (12, 'PC-32', 'pc', 'operatiu'),
(12, 'PC-33', 'pc', 'operatiu'), (12, 'PC-34', 'pc', 'operatiu'),
(13, 'PC-35', 'pc', 'operatiu'), (13, 'PC-36', 'pc', 'operatiu'),
(14, 'PC-37', 'pc', 'operatiu'), (14, 'PC-38', 'pc', 'operatiu'),
(15, 'PC-39', 'pc', 'operatiu');

-- Sala 5: mandos en los sofás y simuladores
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(17, 'MND-01', 'mando', 'operatiu'), (17, 'MND-02', 'mando', 'operatiu'),
(17, 'MND-03', 'mando', 'operatiu'), (17, 'MND-04', 'mando', 'operatiu'),
(18, 'SIM-01', 'simulador', 'operatiu'), (18, 'SIM-02', 'simulador', 'operatiu'),
(19, 'SIM-03', 'simulador', 'operatiu'), (19, 'SIM-04', 'simulador', 'operatiu'),
(20, 'SIM-05', 'simulador', 'operatiu'),
(21, 'SIM-06', 'simulador', 'operatiu');

-- Sala 6: mandos y gafas VR
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(22, 'MND-05', 'mando', 'operatiu'), (22, 'MND-06', 'mando', 'operatiu'),
(22, 'MND-07', 'mando', 'operatiu'), (22, 'MND-08', 'mando', 'operatiu'),
(23, 'VR-01', 'vr', 'operatiu'), (23, 'VR-02', 'vr', 'operatiu'),
(24, 'VR-03', 'vr', 'operatiu'), (24, 'VR-04', 'vr', 'operatiu'),
(25, 'VR-05', 'vr', 'operatiu'),
(26, 'VR-06', 'vr', 'operatiu');

-- Sala 7: mandos y simuladores
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(27, 'MND-09', 'mando', 'operatiu'), (27, 'MND-10', 'mando', 'operatiu'),
(27, 'MND-11', 'mando', 'operatiu'), (27, 'MND-12', 'mando', 'operatiu'),
(28, 'SIM-07', 'simulador', 'operatiu'), (28, 'SIM-08', 'simulador', 'operatiu'),
(29, 'SIM-09', 'simulador', 'operatiu'), (29, 'SIM-10', 'simulador', 'operatiu'),
(30, 'SIM-11', 'simulador', 'operatiu'),
(31, 'SIM-12', 'simulador', 'operatiu');

-- Sala 8 VIP
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(32, 'VIP-01', 'pc', 'operatiu'), (32, 'VIP-02', 'pc', 'operatiu'), (32, 'VIP-03', 'pc', 'operatiu'),
(32, 'VIP-04', 'pc', 'operatiu'), (32, 'VIP-05', 'pc', 'operatiu'),
(33, 'VIP-06', 'pc', 'operatiu'), (33, 'VIP-07', 'pc', 'operatiu'),
(34, 'VIP-08', 'pc', 'operatiu'), (34, 'VIP-09', 'pc', 'operatiu'),
(35, 'VIP-10', 'pc', 'operatiu'),
(36, 'VIP-11', 'pc', 'operatiu');

-- Sala 9 VIP
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(37, 'VIP-12', 'pc', 'operatiu'), (37, 'VIP-13', 'pc', 'operatiu'), (37, 'VIP-14', 'pc', 'operatiu'),
(37, 'VIP-15', 'pc', 'operatiu'), (37, 'VIP-16', 'pc', 'operatiu'),
(38, 'VIP-17', 'pc', 'operatiu'), (38, 'VIP-18', 'pc', 'operatiu'),
(39, 'VIP-19', 'pc', 'operatiu'), (39, 'VIP-20', 'pc', 'operatiu'),
(40, 'VIP-21', 'pc', 'operatiu'),
(41, 'VIP-22', 'pc', 'operatiu');

-- Almacén (id_modulo NULL): 6 aparatos listos para asignar y 3 averiados para mantenimiento
INSERT INTO llocs (id_modulo, nombre, tipo_dispositivo, estado) VALUES
(NULL, 'PC-40', 'pc', 'operatiu'),
(NULL, 'PC-41', 'pc', 'operatiu'),
(NULL, 'PC-42', 'pc', 'operatiu'),
(NULL, 'MND-13', 'mando', 'operatiu'),
(NULL, 'VR-07', 'vr', 'operatiu'),
(NULL, 'SIM-13', 'simulador', 'operatiu'),
(NULL, 'PC-14', 'pc', 'averiat'),
(NULL, 'VR-08', 'vr', 'averiat'),
(NULL, 'MND-14', 'mando', 'averiat');


-- ===== OCUPACIONES =====
-- Fechas relativas a hoy para que el histórico no se quede viejo:
-- TIMESTAMP(día, hora) junta el día de DATE_SUB(CURDATE(), ...) con una hora fija

-- Terminadas de los últimos 7 días (gamemasters: 2 izan, 3 hao, 4 enric, 5 dani)
INSERT INTO ocupaciones (id_modulo, id_usuario, fecha_inicio, fecha_fin) VALUES
-- Hace 7 días
(1,  2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '10:07:23'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '12:21:48')),
(2,  5, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '10:18:51'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '11:02:09')),
(17, 4, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '18:04:33'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '19:51:06')),
(32, 3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '20:13:27'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '23:47:14')),
-- Hace 6 días
(5,  3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '10:23:47'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '13:52:05')),
(10, 5, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '12:16:31'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '12:49:58')),
(23, 2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '17:36:09'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '18:03:47')),
(38, 5, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '21:04:36'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '23:58:12')),
-- Hace 5 días
(12, 4, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '16:08:14'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '18:57:26')),
(22, 4, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '17:22:40'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '18:14:03')),
(28, 3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '19:12:55'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '21:34:18')),
-- Hace 4 días
(7,  5, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '15:09:33'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '18:42:16')),
(13, 2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '16:27:49'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '17:14:02')),
(26, 4, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '18:06:57'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '18:41:23')),
(35, 2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '20:11:46'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '23:29:13')),
-- Hace 3 días
(4,  2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '09:13:29'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '10:44:52')),
(15, 5, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '16:19:58'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '20:02:44')),
(19, 4, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '17:06:12'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '18:22:37')),
(27, 3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '18:44:39'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 3 DAY), '20:51:08')),
-- Hace 2 días
(3,  3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '11:37:03'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '12:08:31')),
(24, 5, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '17:40:10'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '19:05:44')),
(40, 2, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '20:03:51'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 2 DAY), '22:16:27')),
-- Ayer
(8,  4, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '10:51:07'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '11:19:44')),
(30, 5, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '19:24:08'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '21:17:39')),
(37, 3, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '20:30:15'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '23:12:50'));

-- Una ocupación de un gamemaster que ya no trabaja aquí (id_usuario NULL),
-- para ver en el histórico cómo sale un usuario eliminado
INSERT INTO ocupaciones (id_modulo, id_usuario, fecha_inicio, fecha_fin) VALUES
(9, NULL, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 10 DAY), '17:02:11'), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 10 DAY), '19:45:30'));

-- En curso (fecha_fin NULL): empezaron hace un rato, así al importar ya hay módulos en Ocupat
INSERT INTO ocupaciones (id_modulo, id_usuario, fecha_inicio, fecha_fin) VALUES
(2,  5, DATE_SUB(NOW(), INTERVAL 45 MINUTE), NULL),   -- S1-DUO-1   (dani)
(17, 4, DATE_SUB(NOW(), INTERVAL 90 MINUTE), NULL),   -- S5-PARTY-1 (enric)
(33, 3, DATE_SUB(NOW(), INTERVAL 20 MINUTE), NULL);   -- S8-DUO-1   (hao)


-- ===== RESERVAS =====
-- Franjas en horas en punto dentro del horario del local (10:00 a 23:00)

-- Pasadas: para el histórico del gerent
INSERT INTO reservas (id_modulo, id_usuario, fecha, hora_inicio, hora_fin) VALUES
(1,  2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '17:00:00', '19:00:00'),
(7,  3, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '18:00:00', '21:00:00'),
(22, 5, DATE_SUB(CURDATE(), INTERVAL 4 DAY), '16:00:00', '18:00:00'),
(32, 4, DATE_SUB(CURDATE(), INTERVAL 3 DAY), '20:00:00', '23:00:00'),
(18, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '12:00:00', '13:00:00'),
(37, 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '19:00:00', '22:00:00');

-- Hoy a última hora: si se importa antes de las 22:00, el S3-SQUAD-1 sale como Reservat.
INSERT INTO reservas (id_modulo, id_usuario, fecha, hora_inicio, hora_fin) VALUES
(7, 2, CURDATE(), '22:00:00', '23:00:00');

-- Para el vídeo: se calculan con la hora a la que se importa el SQL
-- S3-DUO-1: empezó hace 15 minutos y acaba en 25, así sale Ocupat por reserva
-- S2-DUO-1: empieza dentro de 26 minutos y dura 16, así sale Reservat
-- S3-SOLO-1: mañana, y es su único puesto operativo (paso 43: no deja retirarlo)
INSERT INTO reservas (id_modulo, id_usuario, fecha, hora_inicio, hora_fin) VALUES
(8,  2, CURDATE(), SUBTIME(CURTIME(), '00:15:00'), ADDTIME(CURTIME(), '00:25:00')),
(5,  3, CURDATE(), ADDTIME(CURTIME(), '00:26:00'), ADDTIME(CURTIME(), '00:42:00')),
(10, 4, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00', '19:00:00');

-- Futuras: para probar solapes y la cancelación
INSERT INTO reservas (id_modulo, id_usuario, fecha, hora_inicio, hora_fin) VALUES
(1,  2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00', '20:00:00'),
(1,  4, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '20:00:00', '22:00:00'),   -- seguida de la anterior, sin solaparse
(17, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '17:00:00', '19:00:00'),
(32, 5, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '19:00:00', '23:00:00'),
(23, 4, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '11:00:00', '12:00:00'),
(4,  3, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '16:00:00', '18:00:00');   -- en el Squad incompleto
