-- ========================================
-- ACTUALIZACIÓN CON PELÍCULAS REALES 
-- Basado en las imágenes existentes de CINE PHP
-- ========================================

USE cine20_db;

-- Limpiar películas de ejemplo
DELETE FROM sesiones WHERE id_pelicula > 0;
DELETE FROM peliculas WHERE id_pelicula > 0;

-- Resetear AUTO_INCREMENT
ALTER TABLE peliculas AUTO_INCREMENT = 1;
ALTER TABLE sesiones AUTO_INCREMENT = 1;

-- Insertar películas reales con sus imágenes correspondientes
INSERT INTO peliculas (titulo, sinopsis, duracion, clasificacion, genero, director, año, poster, banner, trailer_url, puntuacion, precio_base, estado) VALUES

-- BATMAN (poster: batman.jpg, banner: BAN_BATMAN.webp)
('Batman', 
'Un vigilante enmascarado lucha contra el crimen en Gotham City. Bruce Wayne utiliza su riqueza y entrenamiento para combatir a los criminales más peligrosos de la ciudad como Batman.',
142, 'PG-13', 'Acción/Drama', 'Tim Burton', 1989,
'batman.jpg', 'BAN_BATMAN.webp', 'https://www.youtube.com/watch?v=dgC9Q0uhX70',
8.5, 9.50, 'cartelera'),

-- THE BATMAN (poster: the batman.jpg)
('The Batman', 
'Una nueva versión más oscura del Caballero de la Noche. Robert Pattinson interpreta a un Batman joven que debe enfrentarse al Enigma y descubrir la corrupción de Gotham.',
176, 'PG-13', 'Acción/Drama', 'Matt Reeves', 2022,
'the batman.jpg', 'BAN_BATMAN.webp', 'https://www.youtube.com/watch?v=mqqft2x_Aa4',
7.8, 10.50, 'cartelera'),

-- LEGO MOVIE (poster: LEGO.jpg, banner: BAN_LEGO.webp)
('The LEGO Movie', 
'Todo es increíble cuando eres parte de un equipo. Emmett, un constructor LEGO ordinario, es reclutado para salvar el universo LEGO del malvado Lord Business.',
100, 'PG', 'Animación/Comedia', 'Phil Lord, Christopher Miller', 2014,
'LEGO.jpg', 'BAN_LEGO.webp', 'https://www.youtube.com/watch?v=fZ_JOBCLF-I',
7.7, 8.50, 'cartelera'),

-- NOSFERATU (poster: Nosferatu.jpg, banner: BAN_NOSFERATU.jpg)
('Nosferatu', 
'Una nueva adaptación del clásico vampiro. Una historia gótica de horror sobre el conde Orlok y su obsesión con Ellen Hutter.',
132, 'R', 'Horror/Drama', 'Robert Eggers', 2024,
'Nosferatu.jpg', 'BAN_NOSFERATU.jpg', 'https://www.youtube.com/watch?v=Yumqn_cMdYY',
8.2, 11.00, 'cartelera'),

-- JOKER (poster: JOKER.jpg, banner: BAN_JOKER.jpg)
('Joker', 
'Joaquin Phoenix protagoniza esta historia de origen del icónico villano. Una mirada sombría a lo que convierte a un hombre común en el Príncipe Payaso del Crimen.',
122, 'R', 'Drama/Thriller', 'Todd Phillips', 2019,
'JOKER.jpg', 'BAN_JOKER.jpg', 'https://www.youtube.com/watch?v=zAGVQLHvwOY',
8.4, 10.00, 'cartelera'),

-- SPIDER-MAN 2 (poster: SPIDERMAN.jpg, banner: BAN_SPIDERMAN.jpg)
('Spider-Man 2', 
'Peter Parker lucha por equilibrar su vida como estudiante universitario con sus responsabilidades como Spider-Man, mientras enfrenta al Doctor Octopus.',
127, 'PG-13', 'Acción/Adventure', 'Sam Raimi', 2004,
'SPIDERMAN.jpg', 'BAN_SPIDERMAN.jpg', 'https://www.youtube.com/watch?v=rhSW_J_4jWM',
7.4, 9.00, 'cartelera'),

-- HARRY POTTER (poster: POTTER.jpg, banner: BAN_POTTER.jpg)
('Harry Potter and the Prisoner of Azkaban', 
'El tercer año de Harry en Hogwarts está lleno de peligros. Sirius Black ha escapado de Azkaban y parece estar tras Harry Potter.',
142, 'PG', 'Fantasía/Adventure', 'Alfonso Cuarón', 2004,
'POTTER.jpg', 'BAN_POTTER.jpg', 'https://www.youtube.com/watch?v=lAxgztbYDbs',
7.9, 9.50, 'cartelera'),

-- THE DISASTER ARTIST (poster: DISASTER.jpg, banner: BAN_DISASTER.jpg)
('The Disaster Artist', 
'La historia real detrás de una de las peores películas jamás realizadas. James Franco dirige y protagoniza esta comedia sobre la creación de "The Room".',
104, 'R', 'Comedia/Drama', 'James Franco', 2017,
'DISASTER.jpg', 'BAN_DISASTER.jpg', 'https://www.youtube.com/watch?v=cMKX2tE5Luk',
7.3, 8.50, 'cartelera'),

-- BACK TO THE FUTURE (poster: FUTURE.jpeg, banner: BAN_FUTURE.jpg)
('Back to the Future', 
'Marty McFly viaja accidentalmente 30 años al pasado en la máquina del tiempo DeLorean del Doc Brown. Debe asegurarse de que sus padres se enamoren para poder regresar al futuro.',
116, 'PG', 'Ciencia Ficción/Comedia', 'Robert Zemeckis', 1985,
'FUTURE.jpeg', 'BAN_FUTURE.jpg', 'https://www.youtube.com/watch?v=qvsgGtivCgs',
8.5, 9.00, 'cartelera'),

-- GOLDENEYE (poster: GOLDENEYE.jpg, banner: BAN_GOLDENEYE.jpg)
('GoldenEye', 
'James Bond se enfrenta a su ex compañero Alec Trevelyan, quien ahora lidera una organización criminal. Pierce Brosnan debuta como 007 en esta emocionante aventura.',
130, 'PG-13', 'Acción/Thriller', 'Martin Campbell', 1995,
'GOLDENEYE.jpg', 'BAN_GOLDENEYE.jpg', 'https://www.youtube.com/watch?v=SffWCHGJ1ZM',
7.2, 9.50, 'cartelera'),

-- THE GOONIES (poster: GOONIES.jpg, banner: BAN_GOONIES.jpg)
('The Goonies', 
'Un grupo de niños de Oregon se embarca en una aventura para encontrar el tesoro perdido del pirata One-Eyed Willy y salvar sus casas de la demolición.',
114, 'PG', 'Adventure/Comedia', 'Richard Donner', 1985,
'GOONIES.jpg', 'BAN_GOONIES.jpg', 'https://www.youtube.com/watch?v=hJ2j4oWdQtU',
7.7, 8.00, 'cartelera'),

-- THE ROOM (poster: ROOM.jpg, banner: BAN_THE_ROOM.jpg)
('The Room', 
'Johnny es traicionado por su prometida Lisa, quien tiene una aventura con su mejor amigo Mark. Considerada una de las peores películas de todos los tiempos, pero también un culto.',
99, 'R', 'Drama', 'Tommy Wiseau', 2003,
'ROOM.jpg', 'BAN_THE_ROOM.jpg', 'https://www.youtube.com/watch?v=pKAwXLVxuZQ',
3.7, 7.50, 'cartelera'),

-- LORD OF THE RINGS (poster: REY.jpg, banner: BAN_REY.jpg)
('The Lord of the Rings: The Return of the King', 
'La conclusión épica de la trilogía. Aragorn debe reclamar su trono mientras Frodo y Sam se acercan al Monte del Destino para destruir el Anillo Único.',
201, 'PG-13', 'Fantasía/Adventure', 'Peter Jackson', 2003,
'REY.jpg', 'BAN_REY.jpg', 'https://www.youtube.com/watch?v=r5X-hFf6Bwo',
9.0, 11.50, 'cartelera');

-- Crear sesiones para las películas
INSERT INTO sesiones (id_pelicula, id_sala, fecha, hora_inicio, hora_fin, precio, asientos_disponibles, estado) VALUES
-- Batman (Sala 1 - 160 asientos)
(1, 1, '2025-08-09', '16:00:00', '18:22:00', 9.50, 160, 'activa'),
(1, 1, '2025-08-09', '19:00:00', '21:22:00', 9.50, 160, 'activa'),
(1, 1, '2025-08-09', '22:00:00', '00:22:00', 9.50, 160, 'activa'),
(1, 1, '2025-08-10', '16:00:00', '18:22:00', 9.50, 160, 'activa'),

-- The Batman (Sala 2 - 140 asientos)
(2, 2, '2025-08-09', '15:30:00', '18:26:00', 10.50, 140, 'activa'),
(2, 2, '2025-08-09', '19:00:00', '21:56:00', 10.50, 140, 'activa'),
(2, 2, '2025-08-10', '15:30:00', '18:26:00', 10.50, 140, 'activa'),

-- LEGO Movie (Sala 3 - 120 asientos)
(3, 3, '2025-08-09', '16:00:00', '17:40:00', 8.50, 120, 'activa'),
(3, 3, '2025-08-09', '18:30:00', '20:10:00', 8.50, 120, 'activa'),
(3, 3, '2025-08-09', '21:00:00', '22:40:00', 8.50, 120, 'activa'),

-- Nosferatu (Sala 1)
(4, 1, '2025-08-10', '19:30:00', '21:42:00', 11.00, 160, 'activa'),
(4, 1, '2025-08-10', '22:15:00', '00:27:00', 11.00, 160, 'activa'),

-- Joker (Sala 2)
(5, 2, '2025-08-10', '19:30:00', '21:32:00', 10.00, 140, 'activa'),
(5, 2, '2025-08-10', '22:00:00', '00:02:00', 10.00, 140, 'activa'),

-- Spider-Man 2 (Sala 3)
(6, 3, '2025-08-10', '16:30:00', '18:37:00', 9.00, 120, 'activa'),
(6, 3, '2025-08-10', '19:30:00', '21:37:00', 9.00, 120, 'activa'),

-- Harry Potter (Sala 1)
(7, 1, '2025-08-11', '15:00:00', '17:22:00', 9.50, 160, 'activa'),
(7, 1, '2025-08-11', '18:00:00', '20:22:00', 9.50, 160, 'activa'),

-- Back to the Future (Sala 2)
(8, 2, '2025-08-11', '16:00:00', '17:56:00', 9.00, 140, 'activa'),
(8, 2, '2025-08-11', '18:30:00', '20:26:00', 9.00, 140, 'activa'),

-- GoldenEye (Sala 3)
(9, 3, '2025-08-11', '19:00:00', '21:10:00', 9.50, 120, 'activa'),
(9, 3, '2025-08-11', '21:45:00', '23:55:00', 9.50, 120, 'activa'),

-- The Goonies (Sala 1)
(10, 1, '2025-08-12', '16:00:00', '17:54:00', 8.00, 160, 'activa'),
(10, 1, '2025-08-12', '18:30:00', '20:24:00', 8.00, 160, 'activa'),

-- LOTR Return of the King (Sala 2)
(11, 2, '2025-08-12', '15:00:00', '18:21:00', 11.50, 140, 'activa'),
(11, 2, '2025-08-12', '19:00:00', '22:21:00', 11.50, 140, 'activa');

-- Actualizar estadísticas
UPDATE cines SET peliculas_disponibles = (SELECT COUNT(*) FROM peliculas WHERE estado = 'cartelera') WHERE id_cine = 1;

SELECT 'Base de datos actualizada con películas reales y sus imágenes correspondientes' AS mensaje;
SELECT CONCAT('Total películas insertadas: ', COUNT(*)) AS total FROM peliculas;
SELECT CONCAT('Total sesiones creadas: ', COUNT(*)) AS total FROM sesiones;
