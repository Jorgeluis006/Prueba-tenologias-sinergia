USE pacientes_db;

-- Departamentos (5)
INSERT INTO departamentos (nombre) VALUES
('Antioquia'),
('Cundinamarca'),
('Valle del Cauca'),
('Santander'),
('Bolívar');

-- Municipios (2 por departamento)
INSERT INTO municipios (departamento_id, nombre) VALUES
(1, 'Medellín'), (1, 'Envigado'),
(2, 'Bogotá'), (2, 'Soacha'),
(3, 'Cali'), (3, 'Palmira'),
(4, 'Bucaramanga'), (4, 'Floridablanca'),
(5, 'Cartagena'), (5, 'Turbaco');

-- Tipos de documento (2)
INSERT INTO tipos_documento (nombre) VALUES ('CC'), ('CE');

-- Género (al menos 2)
INSERT INTO genero (nombre) VALUES ('Femenino'), ('Masculino'), ('No binario');

-- Usuario administrador (password 1234567890)
INSERT INTO users (nombre, email, password_hash)
VALUES ('Admin', 'admin@demo.com', '$2y$10$0Qe5X5mhtJFqgJekJeMgieN9fNWO4RSr8aXvxOggLPgAvFp8ZUBK6');
-- Hash generado con password_hash('1234567890', PASSWORD_DEFAULT)

-- Pacientes (5)
INSERT INTO paciente (
    tipo_documento_id, numero_documento, nombre1, nombre2, apellido1, apellido2,
    genero_id, departamento_id, municipio_id, correo, foto_url
) VALUES
(1, '1001', 'Laura', 'María', 'Gómez', 'Pérez', 1, 1, 1, 'laura.gomez@example.com', NULL),
(2, '2002', 'Carlos', NULL, 'Rodríguez', 'López', 2, 2, 3, 'carlos.rod@example.com', NULL),
(1, '3003', 'Ana', 'Lucía', 'Martínez', NULL, 1, 3, 5, 'ana.martinez@example.com', NULL),
(1, '4004', 'Julián', NULL, 'Castro', 'Suárez', 2, 4, 7, 'julian.castro@example.com', NULL),
(2, '5005', 'Sofía', 'Elena', 'Torres', 'Mejía', 1, 5, 9, 'sofia.torres@example.com', NULL);
