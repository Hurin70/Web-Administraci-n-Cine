USE cine20_db;

DELETE FROM sesiones WHERE id_pelicula > 0;
DELETE FROM peliculas WHERE id_pelicula > 0;

ALTER TABLE peliculas AUTO_INCREMENT = 1;
ALTER TABLE sesiones AUTO_INCREMENT = 1;

INSERT INTO peliculas (titulo, sinopsis, duracion, clasificacion, genero, director, anio, poster, banner, trailer_url, puntuacion, precio_base, estado, actores, fecha_estreno, audio_file) VALUES

('Batman', 
'Un tipo rico con una capa se lia a golpes contra todo lo que tiene pulso en una ciudad que se llama Gotham pero para mi que es Nueva York, donde todos los villanos son frikis estrafalarios que van vestidos de forma ridicula.',
189, 'R', 'Accion', 'Christopher Nolan', 2015,
'batman.jpg', 'BAN_BATMAN.webp', 'y2mate.com - THE BATMAN  Main Trailer_720pHF.mp4',
8.5, 9.50, 'cartelera',
'Christian Bale, Anne Hathaway, Gary Oldman, Heath Ledger, Tom Hardy', '2015-01-11', 'BATMAN.mp3'),

('La LEGO Pelicula', 
'Yo jugando a los legos',
200, 'G', 'Animacion', 'Yo mismo', 2025,
'LEGO.jpg', 'BAN_LEGO.webp', 'y2mate.com - The LEGO Movie  Official Main Trailer HD_v720P.mp4',
7.7, 8.50, 'cartelera',
'Los munecos', '2025-01-08', 'FABULOSO.mp3'),

('Nosferatu', 
'Pos una que echa sulfuro de potasio en una piscina y sin comerlo ni beberlo la lia parda y tiene que evacuar la piscina comunitaria porque la lia parda',
180, 'R', 'Terror', 'Bill Murray', 2025,
'Nosferatu.jpg', 'BAN_NOSFERATU.jpg', 'y2mate.com - NOSFERATU  Trailer Oficial Universal Studios  HD_720p.mp4',
8.2, 11.00, 'cartelera',
'El de It y la de la frente infinita', '2025-01-16', 'NOSFERATU.mp3'),

('The Room', 
'Tommy Wiseau haciendo de Tommy Wiseau en una pelicula dirigida por Tommy Wiseau, como el maravilloso actor Tommy Wiseau y el director de foto Tommy Wiseau, grabando las aventuras de Tommy Wiseau',
800, 'R', 'Documental', 'Tommy Wiseau', 2025,
'ROOM.jpg', 'BAN_THE_ROOM.jpg', 'y2mate.com - The Room 2003 Official Trailer  Original by TommyWiseau_360P.mp4',
3.7, 7.50, 'cartelera',
'Tommy Wiseau, Tommy Wiseau, Tommy Wiseau, Tommy Wiseau, Tommy Wiseau', '2025-01-07', 'THE ROOM.mp3'),

('007: GoldenEye', 
'Pierce Brosnan cargandose a Sean Bean',
189, 'PG-13', 'Suspense', 'Ian Fleming', 2025,
'GOLDENEYE.jpg', 'BAN_GOLDENEYE.jpg', 'y2mate.com - James Bond 007 GoldenEye  Official Trailer HD_360P.mp4',
7.2, 9.50, 'cartelera',
'Pierce Brosnan, Sean Bean', '2025-02-21', 'GOLDENEYE.mp3'),

('The Disaster Artist', 
'El documental de como se rodo la mejor pelicula de todos los tiempos con sorpresas finales',
189, 'R', 'Documental', 'James Franco', 2025,
'DISASTER.jpg', 'BAN_DISASTER.jpg', 'y2mate.com - The Disaster Artist  Official Teaser Trailer HD  A24_360p.mp4',
7.3, 8.50, 'cartelera',
'James Franco, Tommy Wiseau', '2025-02-21', 'DISASTER.mp3'),

('Regreso Al Futuro', 
'Un tipo que viaja al pasado para ligar con su madre pero se da cuenta de que si se la liga no existe',
189, 'PG', 'Ciencia Ficcion', 'Robert Zemeckis', 2025,
'FUTURE.jpeg', 'BAN_FUTURE.jpg', 'y2mate.com - Back to the Future 1985 Theatrical Trailer_360P.mp4',
8.5, 9.00, 'cartelera',
'Marty McFly, Doc Emmet Brown', '2025-02-21', 'FUTURE.mp3'),

('Los Goonies', 
'Thanos y Sam cazando tesoros con el chino de todo a la vez en todas partes',
175, 'PG', 'Entretenimiento', 'Steven Spielberg', 2025,
'GOONIES.jpg', 'BAN_GOONIES.jpg', 'y2mate.com - The Goonies  4K Trailer  Warner Bros Entertainment_360P.mp4',
7.7, 8.00, 'cartelera',
'Thanos, Sam Sagaz, Data', '2025-02-21', 'GOONIES.mp3'),

('Joker', 
'Joaquin Phoenix muy estresado hasta que se le pira el cable y le pega un tiro en la mollera a DeNiro',
211, 'R', 'Suspense', 'Todd Phillips', 2025,
'JOKER.jpg', 'BAN_JOKER.jpg', 'y2mate.com - JOKER  Teaser Trailer  Now Playing In Theaters_360p.mp4',
8.4, 10.00, 'cartelera',
'Joaquin Phoenix, Robert DeNiro', '2025-02-21', 'JOKER.mp3'),

('El Retorno del Rey', 
'La mejor pelicula jamas rodada',
486, 'PG-13', 'Aventura', 'Peter Jackson', 2025,
'REY.jpg', 'BAN_REY.jpg', 'y2mate.com - The Lord of the Rings The Return of the King Official Trailer 1  2003 HD_360p.mp4',
9.0, 11.50, 'cartelera',
'Aragorn, Legolas, Gimli', '2025-02-21', 'REY.mp3'),

('Harry Potter y el Prisionero de Azkaban', 
'Harry se reencuentra con su padrino el malo que resulta ser el mejor personaje de toda la saga con amplia diferencia',
245, 'PG', 'Fantasia', 'Alfonso Cuaron', 2025,
'POTTER.jpg', 'BAN_POTTER.jpg', 'Harry Potter and the Prisoner of Azkaban - Warner Bros. UK.mp4',
7.9, 9.50, 'cartelera',
'Harry, Ron y Hermione', '2025-02-26', 'HARRY.mp3'),

('Spider-Man 2', 
'Cuando el mundo te quiere joder y te jode pero bien, te deja la novia, te despiden del trabajo, tu mejor amigo te odia, no tienes un duro, vives en un cuchitril, pero aun asi eres Spider-Man y tienes que salvar a un mundo que te da la espalda la pelicula',
255, 'PG-13', 'Accion', 'Sam Raimi', 2025,
'SPIDERMAN.jpg', 'BAN_SPIDERMAN.jpg', 'SPIDER-MAN 2 Trailer (2004).mp4',
7.4, 9.00, 'cartelera',
'Tobey Maguire, Kirsten Dunst, JK Simmons, Alfred Molina', '2025-02-27', 'SPIDERMAN.mp3');

INSERT INTO sesiones (id_pelicula, id_sala, fecha, hora_inicio, hora_fin, precio, asientos_disponibles, estado) VALUES
(1, 1, '2025-08-09', '16:00:00', '19:09:00', 9.50, 160, 'activa'),
(1, 1, '2025-08-09', '20:00:00', '23:09:00', 9.50, 160, 'activa'),
(2, 3, '2025-08-09', '16:00:00', '19:20:00', 8.50, 120, 'activa'),
(3, 2, '2025-08-09', '19:30:00', '22:30:00', 11.00, 140, 'activa'),
(4, 1, '2025-08-10', '08:00:00', '21:20:00', 7.50, 160, 'activa'),
(5, 3, '2025-08-10', '19:00:00', '22:09:00', 9.50, 120, 'activa'),
(9, 2, '2025-08-11', '19:30:00', '22:01:00', 10.00, 140, 'activa'),
(10, 1, '2025-08-11', '15:00:00', '23:06:00', 11.50, 160, 'activa'),
(12, 3, '2025-08-11', '16:30:00', '20:45:00', 9.00, 120, 'activa');

UPDATE cines SET peliculas_disponibles = (SELECT COUNT(*) FROM peliculas WHERE estado = 'cartelera') WHERE id_cine = 1;

SELECT 'MIGRACION COMPLETADA - Peliculas de CINE PHP integradas en CINE 2.0' AS mensaje;
SELECT CONCAT('Total peliculas migradas: ', COUNT(*)) AS total FROM peliculas;
SELECT CONCAT('Total sesiones creadas: ', COUNT(*)) AS total FROM sesiones;
