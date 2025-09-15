-- ========================================
-- CINE 2.0 - BASE DE DATOS COMPLETA Y DEFINITIVA
-- ========================================
-- ARCHIVO ÚNICO - Copiar y pegar en phpMyAdmin
-- Incluye: Estructura + Datos + Lógica Automática de Butacas

-- ========================================
-- 1. CREAR BASE DE DATOS
-- ========================================
DROP DATABASE IF EXISTS cine20_db;
CREATE DATABASE cine20_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cine20_db;

-- ========================================
-- 2. CREAR ESTRUCTURA DE TABLAS
-- ========================================

-- TABLA CINES
CREATE TABLE cines (
    id_cine INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    direccion TEXT,
    telefono VARCHAR(20),
    email VARCHAR(100),
    ciudad VARCHAR(50),
    codigo_postal VARCHAR(10),
    capacidad_total INT DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    activo ENUM('S', 'N') DEFAULT 'S'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABLA SALAS
CREATE TABLE salas (
    id_sala INT PRIMARY KEY AUTO_INCREMENT,
    id_cine INT NOT NULL,
    nombre_sala VARCHAR(50) NOT NULL,
    tipo_sala ENUM('2D', '3D', 'IMAX', 'VIP', '4DX') DEFAULT '2D',
    filas_total INT NOT NULL,
    asientos_por_fila INT NOT NULL,
    capacidad_total INT NOT NULL,
    precio_base DECIMAL(5,2) DEFAULT 7.80,
    activo ENUM('S', 'N') DEFAULT 'S',
    FOREIGN KEY (id_cine) REFERENCES cines(id_cine) ON DELETE CASCADE,
    INDEX idx_sala_cine (id_cine)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABLA PELÍCULAS
CREATE TABLE peliculas (
    id_pelicula INT PRIMARY KEY AUTO_INCREMENT,
    titulo VARCHAR(200) NOT NULL,
    titulo_original VARCHAR(200),
    sinopsis TEXT,
    genero VARCHAR(100),
    duracion_minutos INT NOT NULL,
    año_estreno YEAR,
    director VARCHAR(150),
    reparto TEXT,
    clasificacion ENUM('APTA', '+7', '+12', '+16', '+18') DEFAULT 'APTA',
    idioma_original VARCHAR(50) DEFAULT 'Español',
    subtitulos VARCHAR(100),
    trailer_url VARCHAR(500),
    poster_url VARCHAR(500),
    banner_url VARCHAR(500),
    audio_url VARCHAR(500),
    puntuacion DECIMAL(3,1) DEFAULT 0.0,
    precio_entrada DECIMAL(5,2) DEFAULT 8.50,
    fecha_estreno DATE,
    fecha_fin DATE,
    destacada ENUM('S', 'N') DEFAULT 'N',
    activo ENUM('S', 'N') DEFAULT 'S',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_pelicula_activo (activo),
    INDEX idx_pelicula_destacada (destacada),
    INDEX idx_pelicula_fecha (fecha_estreno, fecha_fin)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABLA BUTACAS
CREATE TABLE butacas (
    id_butaca INT PRIMARY KEY AUTO_INCREMENT,
    id_sala INT NOT NULL,
    fila INT NOT NULL,
    asiento INT NOT NULL,
    letra_fila CHAR(1) NOT NULL,
    tipo_butaca ENUM('NOR', 'VIP', 'DIS', 'PAR') DEFAULT 'NOR',
    precio_extra DECIMAL(5,2) DEFAULT 0.00,
    estado ENUM('DISPONIBLE', 'MANTENIMIENTO', 'BLOQUEADA') DEFAULT 'DISPONIBLE',
    coordenada_x INT,
    coordenada_y INT,
    activo ENUM('S', 'N') DEFAULT 'S',
    FOREIGN KEY (id_sala) REFERENCES salas(id_sala) ON DELETE CASCADE,
    UNIQUE KEY unique_butaca_sala (id_sala, fila, asiento),
    INDEX idx_butaca_sala (id_sala),
    INDEX idx_butaca_estado (estado),
    INDEX idx_butaca_tipo (tipo_butaca)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABLA SESIONES
CREATE TABLE sesiones (
    id_sesion INT PRIMARY KEY AUTO_INCREMENT,
    id_pelicula INT NOT NULL,
    id_sala INT NOT NULL,
    fecha_sesion DATE NOT NULL,
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    precio_sesion DECIMAL(5,2) NOT NULL,
    butacas_disponibles INT,
    butacas_vendidas INT DEFAULT 0,
    idioma ENUM('ESP', 'VOSE', 'VOEN', 'DOBLADA') DEFAULT 'ESP',
    formato ENUM('2D', '3D', 'IMAX', '4DX') DEFAULT '2D',
    estado_sesion ENUM('PROGRAMADA', 'EN_CURSO', 'FINALIZADA', 'CANCELADA') DEFAULT 'PROGRAMADA',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pelicula) REFERENCES peliculas(id_pelicula) ON DELETE CASCADE,
    FOREIGN KEY (id_sala) REFERENCES salas(id_sala) ON DELETE CASCADE,
    UNIQUE KEY unique_sesion (id_sala, fecha_sesion, hora_inicio),
    INDEX idx_sesion_fecha (fecha_sesion, hora_inicio),
    INDEX idx_sesion_pelicula (id_pelicula),
    INDEX idx_sesion_estado (estado_sesion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABLA USUARIOS
CREATE TABLE usuarios (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(150),
    email VARCHAR(150) UNIQUE NOT NULL,
    telefono VARCHAR(20),
    fecha_nacimiento DATE,
    password_hash VARCHAR(255) NOT NULL,
    tipo_usuario ENUM('CLIENTE', 'EMPLEADO', 'ADMIN') DEFAULT 'CLIENTE',
    puntos_fidelidad INT DEFAULT 0,
    descuento_porcentaje DECIMAL(4,2) DEFAULT 0.00,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL,
    activo ENUM('S', 'N') DEFAULT 'S',
    INDEX idx_usuario_email (email),
    INDEX idx_usuario_tipo (tipo_usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABLA RESERVAS
CREATE TABLE reservas (
    id_reserva INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    id_sesion INT NOT NULL,
    codigo_reserva VARCHAR(20) UNIQUE NOT NULL,
    fecha_reserva TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    total_butacas INT NOT NULL,
    precio_total DECIMAL(8,2) NOT NULL,
    descuento_aplicado DECIMAL(8,2) DEFAULT 0.00,
    precio_final DECIMAL(8,2) NOT NULL,
    estado_reserva ENUM('PENDIENTE', 'CONFIRMADA', 'PAGADA', 'CANCELADA', 'EXPIRADA') DEFAULT 'PENDIENTE',
    metodo_pago ENUM('EFECTIVO', 'TARJETA', 'ONLINE', 'PUNTOS') DEFAULT 'EFECTIVO',
    fecha_expiracion TIMESTAMP NULL,
    observaciones TEXT,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    FOREIGN KEY (id_sesion) REFERENCES sesiones(id_sesion) ON DELETE CASCADE,
    INDEX idx_reserva_codigo (codigo_reserva),
    INDEX idx_reserva_usuario (id_usuario),
    INDEX idx_reserva_sesion (id_sesion),
    INDEX idx_reserva_estado (estado_reserva),
    INDEX idx_reserva_fecha (fecha_reserva)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABLA DETALLE RESERVAS
CREATE TABLE detalle_reservas (
    id_detalle INT PRIMARY KEY AUTO_INCREMENT,
    id_reserva INT NOT NULL,
    id_butaca INT NOT NULL,
    precio_butaca DECIMAL(5,2) NOT NULL,
    estado_butaca ENUM('RESERVADA', 'PAGADA', 'LIBERADA') DEFAULT 'RESERVADA',
    fecha_reserva_butaca TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_reserva) REFERENCES reservas(id_reserva) ON DELETE CASCADE,
    FOREIGN KEY (id_butaca) REFERENCES butacas(id_butaca) ON DELETE CASCADE,
    UNIQUE KEY unique_reserva_butaca (id_reserva, id_butaca),
    INDEX idx_detalle_reserva (id_reserva),
    INDEX idx_detalle_butaca (id_butaca)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABLA OFERTAS
CREATE TABLE ofertas (
    id_oferta INT PRIMARY KEY AUTO_INCREMENT,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT,
    tipo_descuento ENUM('PORCENTAJE', 'FIJO', 'PUNTOS') NOT NULL,
    valor_descuento DECIMAL(8,2) NOT NULL,
    codigo_promocional VARCHAR(50) UNIQUE,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    limite_usos INT DEFAULT NULL,
    usos_actuales INT DEFAULT 0,
    dia_semana SET('LUN','MAR','MIE','JUE','VIE','SAB','DOM') NULL,
    hora_inicio TIME NULL,
    hora_fin TIME NULL,
    imagen_oferta VARCHAR(500),
    activo ENUM('S', 'N') DEFAULT 'S',
    INDEX idx_oferta_codigo (codigo_promocional),
    INDEX idx_oferta_fechas (fecha_inicio, fecha_fin),
    INDEX idx_oferta_activo (activo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TABLA OFERTAS APLICADAS
CREATE TABLE ofertas_aplicadas (
    id_aplicacion INT PRIMARY KEY AUTO_INCREMENT,
    id_oferta INT NOT NULL,
    id_reserva INT NOT NULL,
    descuento_aplicado DECIMAL(8,2) NOT NULL,
    fecha_aplicacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_oferta) REFERENCES ofertas(id_oferta) ON DELETE CASCADE,
    FOREIGN KEY (id_reserva) REFERENCES reservas(id_reserva) ON DELETE CASCADE,
    INDEX idx_aplicacion_oferta (id_oferta),
    INDEX idx_aplicacion_reserva (id_reserva)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================
-- 3. CREAR PROCEDIMIENTOS Y FUNCIONES
-- ========================================

DELIMITER //

-- Procedimiento para generar butacas automáticamente para cualquier sala
CREATE PROCEDURE GenerarButacasSala(IN p_id_sala INT)
BEGIN
    DECLARE v_filas_total INT;
    DECLARE v_asientos_por_fila INT;
    DECLARE v_fila_actual INT DEFAULT 1;
    DECLARE v_asiento_actual INT DEFAULT 1;
    DECLARE v_letra_fila CHAR(1);
    DECLARE v_tipo_butaca VARCHAR(3);
    DECLARE v_precio_extra DECIMAL(5,2);
    
    -- Obtener dimensiones de la sala
    SELECT filas_total, asientos_por_fila 
    INTO v_filas_total, v_asientos_por_fila
    FROM salas 
    WHERE id_sala = p_id_sala;
    
    -- Verificar que la sala existe
    IF v_filas_total IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La sala no existe';
    END IF;
    
    -- Limpiar butacas anteriores de la sala (si existen)
    DELETE FROM butacas WHERE id_sala = p_id_sala;
    
    -- Bucle para generar todas las butacas
    WHILE v_fila_actual <= v_filas_total DO
        SET v_letra_fila = CHAR(64 + v_fila_actual);
        SET v_asiento_actual = 1;
        
        WHILE v_asiento_actual <= v_asientos_por_fila DO
            
            -- LÓGICA AUTOMÁTICA INTELIGENTE
            SET v_tipo_butaca = CASE 
                -- VIP: 20% frontales (primeras filas)
                WHEN v_fila_actual <= CEIL(v_filas_total * 0.2) THEN 'VIP'
                
                -- VIP: 20% traseras (últimas filas)  
                WHEN v_fila_actual > FLOOR(v_filas_total * 0.8) THEN 'VIP'
                
                -- DISCAPACITADOS: Siempre los 2 primeros y 2 últimos asientos de cada fila
                WHEN v_asiento_actual <= 2 OR v_asiento_actual > (v_asientos_por_fila - 2) THEN 'DIS'
                
                -- PAREJAS: Centro dulce (40%-60% de filas, 30%-70% de asientos)
                WHEN v_fila_actual BETWEEN CEIL(v_filas_total * 0.4) AND CEIL(v_filas_total * 0.6)
                 AND v_asiento_actual BETWEEN CEIL(v_asientos_por_fila * 0.3) AND CEIL(v_asientos_por_fila * 0.7) THEN 'PAR'
                
                -- NORMAL: Todo el resto
                ELSE 'NOR'
            END;
            
            -- Determinar precio extra según tipo
            SET v_precio_extra = CASE v_tipo_butaca
                WHEN 'VIP' THEN 3.00
                WHEN 'PAR' THEN 1.50
                ELSE 0.00
            END;
            
            -- Insertar la butaca
            INSERT INTO butacas (
                id_sala, fila, asiento, letra_fila, tipo_butaca, precio_extra,
                coordenada_x, coordenada_y, estado, activo
            ) VALUES (
                p_id_sala, v_fila_actual, v_asiento_actual, v_letra_fila, v_tipo_butaca, v_precio_extra,
                v_asiento_actual, v_fila_actual, 'DISPONIBLE', 'S'
            );
            
            SET v_asiento_actual = v_asiento_actual + 1;
        END WHILE;
        
        SET v_fila_actual = v_fila_actual + 1;
    END WHILE;
    
    -- Actualizar contador en la tabla salas
    UPDATE salas 
    SET capacidad_total = v_filas_total * v_asientos_por_fila 
    WHERE id_sala = p_id_sala;
    
END//

-- Procedimiento para generar butacas de TODAS las salas
CREATE PROCEDURE GenerarTodasLasButacas()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE v_id_sala INT;
    DECLARE cur_salas CURSOR FOR SELECT id_sala FROM salas WHERE activo = 'S';
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    
    OPEN cur_salas;
    
    read_loop: LOOP
        FETCH cur_salas INTO v_id_sala;
        IF done THEN
            LEAVE read_loop;
        END IF;
        
        CALL GenerarButacasSala(v_id_sala);
    END LOOP;
    
    CLOSE cur_salas;
    
END//

-- Función para contar butacas disponibles en una sesión
CREATE FUNCTION ButacasDisponiblesSesion(p_id_sesion INT) 
RETURNS INT 
READS SQL DATA
DETERMINISTIC
BEGIN
    DECLARE v_disponibles INT;
    
    SELECT COUNT(*) INTO v_disponibles
    FROM butacas b
    JOIN sesiones s ON b.id_sala = s.id_sala
    WHERE s.id_sesion = p_id_sesion
    AND b.estado = 'DISPONIBLE'
    AND b.id_butaca NOT IN (
        SELECT dr.id_butaca 
        FROM detalle_reservas dr 
        JOIN reservas r ON dr.id_reserva = r.id_reserva 
        WHERE r.id_sesion = p_id_sesion 
        AND r.estado_reserva IN ('CONFIRMADA', 'PAGADA')
    );
    
    RETURN v_disponibles;
END//

DELIMITER ;

-- ========================================
-- 4. INSERTAR DATOS DE EJEMPLO
-- ========================================

-- CINES
INSERT INTO cines (nombre, direccion, telefono, email, ciudad, codigo_postal, capacidad_total) VALUES
('Cine Yelmo Luxe', 'Av. Principal 123, Centro Comercial Plaza', '91-555-0123', 'info@yelmo.es', 'Madrid', '28001', 1036),
('Cineplex VIP Experience', 'C/ Gran Vía 456, Edificio Skyline', '93-444-5678', 'reservas@cineplex.es', 'Barcelona', '08002', 876),
('Autocine Drive-In Premium', 'Carretera M-40 Km 15, Zona Industrial', '91-333-9876', 'contacto@autodrive.es', 'Madrid', '28108', 200);

-- SALAS
INSERT INTO salas (id_cine, nombre_sala, tipo_sala, filas_total, asientos_por_fila, capacidad_total, precio_base) VALUES
-- Cine Yelmo Luxe (4 salas)
(1, 'Sala IMAX 1', 'IMAX', 15, 24, 360, 12.50),
(1, 'Sala VIP 2', 'VIP', 8, 16, 128, 15.80),
(1, 'Sala 3D Premium', '3D', 12, 20, 240, 10.80),
(1, 'Sala Clásica 4', '2D', 14, 22, 308, 7.80),

-- Cineplex VIP Experience (4 salas)
(2, 'Experience IMAX', 'IMAX', 12, 20, 240, 13.80),
(2, 'VIP Lounge', 'VIP', 6, 12, 72, 18.50),
(2, '4DX Adventure', '4DX', 10, 18, 180, 16.80),
(2, 'Classic Cinema', '2D', 16, 24, 384, 8.50),

-- Autocine Drive-In Premium (1 sala)
(3, 'Pantalla Norte', '2D', 10, 20, 200, 12.00);

-- PELÍCULAS (Del CINE PHP original)
INSERT INTO peliculas (titulo, titulo_original, sinopsis, genero, duracion_minutos, año_estreno, director, reparto, clasificacion, idioma_original, subtitulos, trailer_url, poster_url, banner_url, audio_url, puntuacion, precio_entrada, fecha_estreno, fecha_fin, destacada) VALUES
('The Batman', 'The Batman', 'El detective más grande del mundo se enfrenta a su prueba más retorcida cuando el Acertijo comienza a asesinar a figuras políticas clave en Gotham.', 'Acción, Drama, Crimen', 176, 2022, 'Matt Reeves', 'Robert Pattinson, Zoë Kravitz, Paul Dano', '+13', 'Inglés', 'Español, Inglés', 'VIDEO/BATMAN.mp4', 'IMG/batman.jpg', 'IMG/batman-banner.jpg', 'AUDIO/batman.mp3', 8.2, 9.50, '2024-03-15', '2024-05-15', 'S'),

('Spider-Man: No Way Home', 'Spider-Man: No Way Home', 'Peter Parker busca la ayuda del Doctor Strange para restaurar su identidad secreta. Cuando un hechizo sale mal, enemigos peligrosos de otros mundos aparecen.', 'Acción, Aventura, Fantasía', 148, 2021, 'Jon Watts', 'Tom Holland, Zendaya, Benedict Cumberbatch', 'ATP', 'Inglés', 'Español, Inglés', 'VIDEO/SPIDERMAN.mp4', 'IMG/spiderman.jpg', 'IMG/spiderman-banner.jpg', 'AUDIO/spiderman.mp3', 8.5, 10.80, '2024-03-01', '2024-05-30', 'S'),

('Harry Potter y la Piedra Filosofal', 'Harry Potter and the Philosopher\'s Stone', 'Un niño huérfano descubre que es un mago y es invitado a estudiar en una escuela de magia, donde descubre la verdad sobre sus padres y su destino.', 'Fantasía, Aventura, Familia', 152, 2001, 'Chris Columbus', 'Daniel Radcliffe, Emma Watson, Rupert Grint', 'ATP', 'Inglés', 'Español, Inglés', 'VIDEO/HARRYPOTTER.mp4', 'IMG/harrypotter.jpg', 'IMG/harry-banner.jpg', 'AUDIO/harrypotter.mp3', 7.6, 8.50, '2024-02-10', '2024-06-10', 'N'),

('Top Gun: Maverick', 'Top Gun: Maverick', 'Después de más de 30 años de servicio, Pete "Maverick" Mitchell sigue siendo un piloto de pruebas valiente, evitando el ascenso que lo mantendría en tierra.', 'Acción, Drama', 130, 2022, 'Joseph Kosinski', 'Tom Cruise, Miles Teller, Jennifer Connelly', '+13', 'Inglés', 'Español, Inglés', 'VIDEO/topgun.mp4', 'IMG/topgun.jpg', 'IMG/topgun-banner.jpg', 'AUDIO/topgun.mp3', 8.3, 9.80, '2024-03-20', '2024-06-20', 'S'),

('Encanto', 'Encanto', 'Una niña colombiana puede ser la última esperanza de su familia cuando descubre que la magia que rodea su hogar está en peligro.', 'Animación, Familia, Comedia', 102, 2021, 'Jared Bush, Byron Howard', 'Stephanie Beatriz, María Cecilia Botero, John Leguizamo', 'ATP', 'Inglés', 'Español, Inglés', 'VIDEO/encanto.mp4', 'IMG/encanto.jpg', 'IMG/encanto-banner.jpg', 'AUDIO/encanto.mp3', 7.2, 7.50, '2024-01-15', '2024-04-15', 'N'),

('Dune', 'Dune', 'Paul Atreides, un joven brillante y talentoso nacido con un gran destino que está más allá de su comprensión, debe viajar al planeta más peligroso del universo.', 'Ciencia Ficción, Aventura', 155, 2021, 'Denis Villeneuve', 'Timothée Chalamet, Rebecca Ferguson, Oscar Isaac', '+13', 'Inglés', 'Español, Inglés', 'VIDEO/dune.mp4', 'IMG/dune.jpg', 'IMG/dune-banner.jpg', 'AUDIO/dune.mp3', 8.0, 11.50, '2024-04-01', '2024-07-01', 'S'),

('Avatar: The Way of Water', 'Avatar: The Way of Water', 'Jake Sully vive con su nueva familia formada en el planeta Pandora. Cuando una amenaza familiar regresa para terminar lo que empezó, Jake debe trabajar con Neytiri y el ejército de la raza Navi.', 'Acción, Aventura, Ciencia Ficción', 192, 2022, 'James Cameron', 'Sam Worthington, Zoe Saldana, Sigourney Weaver', 'ATP', 'Inglés', 'Español, Inglés', 'VIDEO/avatar.mp4', 'IMG/avatar.jpg', 'IMG/avatar-banner.jpg', 'AUDIO/avatar.mp3', 7.6, 12.80, '2024-04-20', '2024-08-20', 'S'),

('Fast & Furious 9', 'F9: The Fast Saga', 'Dom Toretto lleva una vida tranquila con Letty y su hijo, pero saben que el peligro siempre acecha. Esta vez, esa amenaza obligará a Dom a enfrentarse a los pecados de su pasado.', 'Acción, Aventura, Crimen', 143, 2021, 'Justin Lin', 'Vin Diesel, Michelle Rodriguez, Jordana Brewster', '+13', 'Inglés', 'Español, Inglés', 'VIDEO/fastfurious.mp4', 'IMG/fast9.jpg', 'IMG/fast9-banner.jpg', 'AUDIO/fast9.mp3', 5.2, 9.00, '2024-02-01', '2024-05-01', 'N'),

('No Time to Die', 'No Time to Die', 'James Bond ha dejado el servicio activo. Su paz se ve interrumpida cuando su viejo amigo Felix Leiter de la CIA aparece pidiendo ayuda.', 'Acción, Aventura, Suspense', 163, 2021, 'Cary Joji Fukunaga', 'Daniel Craig, Rami Malek, Léa Seydoux', '+13', 'Inglés', 'Español, Inglés', 'VIDEO/bond.mp4', 'IMG/bond.jpg', 'IMG/bond-banner.jpg', 'AUDIO/bond.mp3', 7.3, 10.50, '2024-03-10', '2024-06-10', 'N'),

('Eternals', 'Eternals', 'Los Eternos, una raza de seres inmortales con poderes sobrehumanos que han vivido en secreto en la Tierra durante miles de años, se reúnen para luchar contra sus enemigos más antiguos.', 'Acción, Aventura, Drama', 156, 2021, 'Chloé Zhao', 'Gemma Chan, Richard Madden, Angelina Jolie', '+13', 'Inglés', 'Español, Inglés', 'VIDEO/eternals.mp4', 'IMG/eternals.jpg', 'IMG/eternals-banner.jpg', 'AUDIO/eternals.mp3', 6.3, 9.80, '2024-02-20', '2024-05-20', 'N');

-- USUARIOS
INSERT INTO usuarios (nombre, apellidos, email, telefono, fecha_nacimiento, password_hash, tipo_usuario, puntos_fidelidad, descuento_porcentaje) VALUES
('Juan Carlos', 'Pérez García', 'juan.perez@email.com', '666-111-222', '1985-03-15', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CLIENTE', 250, 5.00),
('María José', 'López Martín', 'maria.lopez@email.com', '666-333-444', '1990-07-22', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CLIENTE', 580, 10.00),
('Carlos', 'González Ruiz', 'carlos.gonzalez@email.com', '666-555-777', '1982-11-08', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'EMPLEADO', 0, 0.00),
('Laura', 'Fernández Silva', 'laura.fernandez@email.com', '666-888-999', '1995-04-12', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CLIENTE', 125, 0.00),
('Admin', 'Sistema', 'admin@cine20.com', '666-000-000', '1980-01-01', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'ADMIN', 0, 0.00);

-- OFERTAS
INSERT INTO ofertas (titulo, descripcion, tipo_descuento, valor_descuento, codigo_promocional, fecha_inicio, fecha_fin, limite_usos, dia_semana, hora_inicio, hora_fin, imagen_oferta) VALUES
('Martes de Cine 50%', 'Todos los martes 50% de descuento en todas las sesiones hasta las 18:00', 'PORCENTAJE', 50.00, 'MARTES50', '2024-08-01', '2024-12-31', NULL, 'MAR', '10:00:00', '18:00:00', 'IMG/oferta-martes.jpg'),
('Estudiantes 30%', 'Descuento especial para estudiantes con carnet universitario', 'PORCENTAJE', 30.00, 'ESTUDIANTE30', '2024-08-01', '2024-08-31', 500, NULL, NULL, NULL, 'IMG/oferta-estudiantes.jpg'),
('Noche VIP 3€ Descuento', 'Sesiones VIP después de las 20:00 con 3€ de descuento', 'FIJO', 3.00, 'VIPNOCHE', '2024-08-01', '2024-09-30', NULL, NULL, '20:00:00', '23:59:59', 'IMG/oferta-vip.jpg'),
('Familia Numerosa', 'Entradas gratis con puntos de fidelidad', 'PUNTOS', 100.00, 'FAMILIA100', '2024-08-01', '2024-12-31', NULL, NULL, NULL, NULL, 'IMG/oferta-familia.jpg');

-- ========================================
-- 5. GENERAR BUTACAS AUTOMÁTICAMENTE
-- ========================================

-- Generar butacas para todas las salas
CALL GenerarTodasLasButacas();

-- ========================================
-- 6. INSERTAR SESIONES
-- ========================================

INSERT INTO sesiones (id_pelicula, id_sala, fecha_sesion, hora_inicio, hora_fin, precio_sesion, butacas_disponibles, idioma, formato) VALUES
-- The Batman (Película destacada - múltiples sesiones)
(1, 1, '2024-08-09', '16:00:00', '19:00:00', 12.50, 360, 'VOSE', 'IMAX'),
(1, 1, '2024-08-09', '20:00:00', '23:00:00', 14.50, 360, 'ESP', 'IMAX'),
(1, 3, '2024-08-10', '18:30:00', '21:30:00', 10.80, 240, 'ESP', '3D'),
(1, 4, '2024-08-11', '15:30:00', '18:30:00', 7.80, 308, 'VOSE', '2D'),

-- Spider-Man (Película destacada)
(2, 2, '2024-08-09', '17:00:00', '19:30:00', 18.50, 128, 'ESP', 'VIP'),
(2, 5, '2024-08-10', '19:00:00', '21:30:00', 13.80, 240, 'VOSE', 'IMAX'),
(2, 7, '2024-08-11', '16:30:00', '19:00:00', 16.80, 180, 'ESP', '4DX'),

-- Top Gun: Maverick (Película destacada)  
(4, 1, '2024-08-12', '21:00:00', '23:10:00', 12.50, 360, 'VOSE', 'IMAX'),
(4, 6, '2024-08-13', '20:30:00', '22:40:00', 18.50, 72, 'ESP', 'VIP'),

-- Dune (Película destacada)
(6, 5, '2024-08-14', '18:00:00', '20:35:00', 13.80, 240, 'VOSE', 'IMAX'),
(6, 3, '2024-08-15', '21:30:00', '00:05:00', 10.80, 240, 'ESP', '3D'),

-- Avatar: The Way of Water (Película destacada)
(7, 1, '2024-08-16', '17:30:00', '20:45:00', 14.50, 360, 'ESP', 'IMAX'),
(7, 7, '2024-08-17', '19:45:00', '23:00:00', 18.80, 180, 'VOSE', '4DX'),

-- Otras películas (sesiones regulares)
(3, 4, '2024-08-09', '14:00:00', '16:30:00', 7.80, 308, 'ESP', '2D'), -- Harry Potter
(5, 8, '2024-08-10', '15:00:00', '16:45:00', 8.50, 384, 'ESP', '2D'), -- Encanto
(8, 9, '2024-08-11', '22:00:00', '00:25:00', 12.00, 200, 'ESP', '2D'), -- Fast & Furious 9
(9, 2, '2024-08-12', '19:15:00', '22:00:00', 18.50, 128, 'VOSE', 'VIP'), -- No Time to Die
(10, 4, '2024-08-13', '16:45:00', '19:20:00', 7.80, 308, 'ESP', '2D'), -- Eternals
(6, 8, '2024-08-14', '21:00:00', '23:35:00', 8.50, 384, 'VOSE', '2D'), -- Dune sesión adicional
(7, 9, '2024-08-15', '20:15:00', '23:30:00', 12.00, 200, 'ESP', '2D'); -- Avatar sesión adicional

-- ========================================
-- 7. CREAR VISTAS ÚTILES
-- ========================================

-- Vista para cartelera completa
CREATE VIEW v_cartelera AS
SELECT 
    p.id_pelicula,
    p.titulo,
    p.sinopsis,
    p.genero,
    p.duracion_minutos,
    p.clasificacion,
    p.director,
    p.puntuacion,
    p.poster_url,
    p.banner_url,
    p.trailer_url,
    p.audio_url,
    p.precio_entrada,
    p.destacada,
    MIN(s.fecha_sesion) AS proxima_sesion,
    COUNT(DISTINCT s.id_sesion) AS total_sesiones
FROM peliculas p
LEFT JOIN sesiones s ON p.id_pelicula = s.id_pelicula 
    AND s.fecha_sesion >= CURDATE() 
    AND s.estado_sesion = 'PROGRAMADA'
WHERE p.activo = 'S'
GROUP BY p.id_pelicula
ORDER BY p.destacada DESC, p.fecha_estreno DESC;

-- Vista para sesiones disponibles
CREATE VIEW v_sesiones_disponibles AS
SELECT 
    s.id_sesion,
    p.titulo,
    p.poster_url,
    sa.nombre_sala,
    c.nombre AS nombre_cine,
    s.fecha_sesion,
    s.hora_inicio,
    s.hora_fin,
    s.precio_sesion,
    s.idioma,
    s.formato,
    s.butacas_disponibles,
    (sa.capacidad_total - s.butacas_vendidas) AS butacas_libres
FROM sesiones s
JOIN peliculas p ON s.id_pelicula = p.id_pelicula
JOIN salas sa ON s.id_sala = sa.id_sala
JOIN cines c ON sa.id_cine = c.id_cine
WHERE s.fecha_sesion >= CURDATE()
AND s.estado_sesion = 'PROGRAMADA'
AND p.activo = 'S'
ORDER BY s.fecha_sesion, s.hora_inicio;

-- Vista de estadísticas de butacas por sala
CREATE VIEW v_estadisticas_butacas AS
SELECT 
    s.id_sala,
    s.nombre_sala,
    c.nombre as nombre_cine,
    s.filas_total,
    s.asientos_por_fila,
    s.capacidad_total,
    COUNT(b.id_butaca) as butacas_generadas,
    COUNT(CASE WHEN b.tipo_butaca = 'VIP' THEN 1 END) as butacas_vip,
    COUNT(CASE WHEN b.tipo_butaca = 'PAR' THEN 1 END) as butacas_parejas,
    COUNT(CASE WHEN b.tipo_butaca = 'DIS' THEN 1 END) as butacas_discapacitados,
    COUNT(CASE WHEN b.tipo_butaca = 'NOR' THEN 1 END) as butacas_normales,
    ROUND((COUNT(CASE WHEN b.tipo_butaca = 'VIP' THEN 1 END) / COUNT(b.id_butaca)) * 100, 1) as porcentaje_vip,
    ROUND((COUNT(CASE WHEN b.tipo_butaca = 'PAR' THEN 1 END) / COUNT(b.id_butaca)) * 100, 1) as porcentaje_parejas
FROM salas s
JOIN cines c ON s.id_cine = c.id_cine
LEFT JOIN butacas b ON s.id_sala = b.id_sala
WHERE s.activo = 'S'
GROUP BY s.id_sala
ORDER BY c.nombre, s.nombre_sala;

-- ========================================
-- 8. VERIFICACIÓN FINAL Y ESTADÍSTICAS
-- ========================================

-- Actualizar contadores de butacas disponibles en sesiones
UPDATE sesiones s 
JOIN salas sa ON s.id_sala = sa.id_sala 
SET s.butacas_disponibles = sa.capacidad_total;

-- Estadísticas finales
SELECT 'CINE 2.0 - INSTALACIÓN COMPLETADA EXITOSAMENTE' as mensaje;

SELECT 
    (SELECT COUNT(*) FROM cines) as total_cines,
    (SELECT COUNT(*) FROM salas) as total_salas,
    (SELECT COUNT(*) FROM peliculas) as total_peliculas,
    (SELECT COUNT(*) FROM butacas) as total_butacas,
    (SELECT COUNT(*) FROM sesiones) as total_sesiones,
    (SELECT COUNT(*) FROM usuarios) as total_usuarios,
    (SELECT COUNT(*) FROM reservas) as total_reservas,
    (SELECT COUNT(*) FROM ofertas) as total_ofertas;

-- Mostrar distribución de butacas por tipo
SELECT 
    tipo_butaca,
    COUNT(*) as cantidad,
    ROUND(COUNT(*) * 100.0 / (SELECT COUNT(*) FROM butacas), 2) as porcentaje
FROM butacas 
GROUP BY tipo_butaca 
ORDER BY cantidad DESC;

-- Mostrar próximas sesiones como prueba
SELECT 
    p.titulo,
    s.fecha_sesion,
    s.hora_inicio,
    sa.nombre_sala,
    c.nombre as cine,
    s.precio_sesion,
    s.butacas_disponibles
FROM sesiones s 
JOIN peliculas p ON s.id_pelicula = p.id_pelicula
JOIN salas sa ON s.id_sala = sa.id_sala
JOIN cines c ON sa.id_cine = c.id_cine
WHERE s.fecha_sesion >= CURDATE()
ORDER BY s.fecha_sesion, s.hora_inicio
LIMIT 10;
