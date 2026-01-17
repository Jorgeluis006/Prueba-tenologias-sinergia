--
-- Migración de la estructura base de datos para la app de Pacientes.
-- La intención es que cualquiera que lea este archivo entienda
-- fácilmente el motivo de cada tabla, sin tener que suponer nada.
-- Se usa utf8mb4 para manejar acentos, caracteres especiales y emojis.
--

-- Creamos la base de datos si aún no existe y seleccionamos el esquema.
CREATE DATABASE IF NOT EXISTS pacientes_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE pacientes_db;

--
-- Catálogo de departamentos.
-- Cada departamento debe tener un nombre único para evitar duplicados.
--
CREATE TABLE IF NOT EXISTS departamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    UNIQUE KEY uk_departamento_nombre (nombre)
) ENGINE=InnoDB;

--
-- Catálogo de municipios.
-- Cada municipio pertenece a un departamento.
-- Si se elimina un departamento, todos sus municipios se eliminan también.
-- El nombre del municipio es único dentro de su departamento.
--
CREATE TABLE IF NOT EXISTS municipios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    departamento_id INT NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    CONSTRAINT fk_municipio_departamento
        FOREIGN KEY (departamento_id)
        REFERENCES departamentos(id)
        ON DELETE CASCADE,
    UNIQUE KEY uk_municipio_depto_nombre (departamento_id, nombre)
) ENGINE=InnoDB;

--
-- Tipos de documento (CC, CE, pasaporte, etc.).
-- Se fuerza unicidad para evitar registrar el mismo tipo más de una vez.
--
CREATE TABLE IF NOT EXISTS tipos_documento (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    UNIQUE KEY uk_tipo_doc_nombre (nombre)
) ENGINE=InnoDB;

--
-- Catálogo de género.
-- Incluye opciones como Femenino, Masculino, No binario, etc.
-- El nombre es único para mantener consistencia en los datos.
--
CREATE TABLE IF NOT EXISTS genero (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL,
    UNIQUE KEY uk_genero_nombre (nombre)
) ENGINE=InnoDB;

--
-- Usuarios del sistema.
-- Esta tabla se usa para autenticación y control de acceso.
-- Solo se guarda el hash de la contraseña, nunca la contraseña en texto plano.
--
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

--
-- Pacientes.
-- Es la entidad principal del CRUD.
-- Se relaciona con los catálogos anteriores y define índices
-- para facilitar búsquedas por nombre y correo.
-- El número de documento es único dentro de su tipo.
--