-- Base de Datos: SotilloNotas
-- Sistema de Administración Académica
-- Complejo Educativo "Antonio José Sotillo"

DROP DATABASE IF EXISTS sotillo_notas;
CREATE DATABASE sotillo_notas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sotillo_notas;

-- =============================================
-- TABLA: años_academicos
-- =============================================
CREATE TABLE años_academicos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero INT NOT NULL UNIQUE CHECK (numero BETWEEN 1 AND 6),
    nombre VARCHAR(50) NOT NULL,
    turno ENUM('mañana', 'tarde') NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TABLA: secciones
-- =============================================
CREATE TABLE secciones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(10) NOT NULL UNIQUE,
    descripcion VARCHAR(100),
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TABLA: alumnos
-- =============================================
CREATE TABLE alumnos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre_completo VARCHAR(100) NOT NULL,
    cedula VARCHAR(20) UNIQUE NOT NULL,
    cedula_escolar VARCHAR(20),
    año_id INT NOT NULL,
    seccion_id INT NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (año_id) REFERENCES años_academicos(id),
    FOREIGN KEY (seccion_id) REFERENCES secciones(id)
) ENGINE=InnoDB;

-- =============================================
-- TABLA: profesores
-- =============================================
CREATE TABLE profesores (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre_completo VARCHAR(100) NOT NULL,
    cedula VARCHAR(20) UNIQUE NOT NULL,
    telefono VARCHAR(20),
    email VARCHAR(100),
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TABLA: materias
-- =============================================
CREATE TABLE materias (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    año_id INT NOT NULL,
    descripcion TEXT,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (año_id) REFERENCES años_academicos(id),
    UNIQUE KEY (nombre, año_id)
) ENGINE=InnoDB;

-- =============================================
-- TABLA: usuarios
-- =============================================
CREATE TABLE usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'profesor', 'alumno') NOT NULL,
    referencia_id INT,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ultimo_acceso TIMESTAMP NULL
) ENGINE=InnoDB;

-- =============================================
-- TABLA: asignaciones
-- =============================================
CREATE TABLE asignaciones (
    id INT PRIMARY KEY AUTO_INCREMENT,
    profesor_id INT NOT NULL,
    materia_id INT NOT NULL,
    año_id INT NOT NULL,
    seccion_id INT NOT NULL,
    año_escolar VARCHAR(10) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (profesor_id) REFERENCES profesores(id) ON DELETE CASCADE,
    FOREIGN KEY (materia_id) REFERENCES materias(id) ON DELETE CASCADE,
    FOREIGN KEY (año_id) REFERENCES años_academicos(id),
    FOREIGN KEY (seccion_id) REFERENCES secciones(id),
    UNIQUE KEY (profesor_id, materia_id, año_id, seccion_id, año_escolar)
) ENGINE=InnoDB;

-- =============================================
-- TABLA: lapsos
-- =============================================
CREATE TABLE lapsos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero INT NOT NULL CHECK (numero BETWEEN 1 AND 3),
    año_escolar VARCHAR(10) NOT NULL,
    fecha_inicio DATE NOT NULL,
    fecha_fin DATE NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (numero, año_escolar)
) ENGINE=InnoDB;

-- =============================================
-- TABLA: notas
-- =============================================
CREATE TABLE notas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    alumno_id INT NOT NULL,
    materia_id INT NOT NULL,
    lapso_id INT NOT NULL,
    nota DECIMAL(4,2) CHECK (nota BETWEEN 1 AND 20),
    año_escolar VARCHAR(10) NOT NULL,
    profesor_id INT NOT NULL,
    observaciones TEXT,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (alumno_id) REFERENCES alumnos(id) ON DELETE CASCADE,
    FOREIGN KEY (materia_id) REFERENCES materias(id),
    FOREIGN KEY (lapso_id) REFERENCES lapsos(id),
    FOREIGN KEY (profesor_id) REFERENCES profesores(id),
    UNIQUE KEY (alumno_id, materia_id, lapso_id, año_escolar)
) ENGINE=InnoDB;

-- =============================================
-- ÍNDICES PARA OPTIMIZACIÓN
-- =============================================
CREATE INDEX idx_alumnos_año_seccion ON alumnos(año_id, seccion_id);
CREATE INDEX idx_notas_alumno ON notas(alumno_id);
CREATE INDEX idx_notas_materia ON notas(materia_id);
CREATE INDEX idx_asignaciones_profesor ON asignaciones(profesor_id);

-- =============================================
-- DATOS DE EJEMPLO
-- =============================================

-- Años Académicos
INSERT INTO años_academicos (numero, nombre, turno) VALUES
(1, 'Primer Año', 'mañana'),
(2, 'Segundo Año', 'mañana'),
(3, 'Tercer Año', 'tarde'),
(4, 'Cuarto Año', 'tarde'),
(5, 'Quinto Año', 'tarde'),
(6, 'Sexto Año', 'tarde');

-- Secciones
INSERT INTO secciones (nombre, descripcion) VALUES
('A', 'Sección A'),
('B', 'Sección B'),
('C', 'Sección C');

-- Materias para 1er y 2do año
INSERT INTO materias (nombre, año_id, descripcion) VALUES
-- 1er Año
('Matemática', 1, 'Matemática básica'),
('Lengua y Literatura', 1, 'Lengua española'),
('Ciencias Naturales', 1, 'Biología y Química básica'),
('Ciencias Sociales', 1, 'Historia y Geografía'),
('Educación Física', 1, 'Actividad física'),
('Inglés', 1, 'Idioma inglés básico'),
('Informática', 1, 'Computación básica'),

-- 2do Año
('Matemática', 2, 'Matemática intermedia'),
('Lengua y Literatura', 2, 'Lengua española'),
('Ciencias Naturales', 2, 'Biología y Química'),
('Ciencias Sociales', 2, 'Historia y Geografía'),
('Educación Física', 2, 'Actividad física'),
('Inglés', 2, 'Idioma inglés'),
('Informática', 2, 'Computación'),

-- 3er Año
('Matemática', 3, 'Álgebra y Geometría'),
('Física', 3, 'Física básica'),
('Química', 3, 'Química general'),
('Biología', 3, 'Biología general'),
('Castellano', 3, 'Lengua y Literatura'),
('Historia Universal', 3, 'Historia mundial'),
('Geografía General', 3, 'Geografía'),
('Inglés', 3, 'Idioma inglés'),
('Educación Física', 3, 'Actividad física'),

-- 4to Año
('Matemática', 4, 'Trigonometría'),
('Física', 4, 'Física mecánica'),
('Química', 4, 'Química orgánica'),
('Biología', 4, 'Biología celular'),
('Castellano', 4, 'Literatura venezolana'),
('Historia de Venezuela', 4, 'Historia nacional'),
('Geografía de Venezuela', 4, 'Geografía nacional'),
('Inglés', 4, 'Idioma inglés avanzado'),
('Educación Física', 4, 'Actividad física'),

-- 5to Año
('Matemática', 5, 'Cálculo'),
('Física', 5, 'Física moderna'),
('Química', 5, 'Química avanzada'),
('Biología', 5, 'Biología molecular'),
('Castellano', 5, 'Literatura universal'),
('Filosofía', 5, 'Introducción a la filosofía'),
('Psicología', 5, 'Psicología general'),
('Inglés', 5, 'Inglés técnico'),
('Educación Física', 5, 'Actividad física'),

-- 6to Año
('Matemática', 6, 'Matemática superior'),
('Física', 6, 'Física cuántica'),
('Química', 6, 'Bioquímica'),
('Biología', 6, 'Genética'),
('Castellano', 6, 'Análisis literario'),
('Filosofía', 6, 'Filosofía contemporánea'),
('Sociología', 6, 'Sociología general'),
('Inglés', 6, 'Inglés avanzado'),
('Educación Física', 6, 'Actividad física');

-- Profesores
INSERT INTO profesores (nombre_completo, cedula, telefono, email) VALUES
('María González', 'V-12345678', '0414-1234567', 'maria.gonzalez@sotillo.edu.ve'),
('Carlos Rodríguez', 'V-23456789', '0424-2345678', 'carlos.rodriguez@sotillo.edu.ve'),
('Ana Martínez', 'V-34567890', '0412-3456789', 'ana.martinez@sotillo.edu.ve'),
('Luis Pérez', 'V-45678901', '0416-4567890', 'luis.perez@sotillo.edu.ve'),
('Carmen Silva', 'V-56789012', '0414-5678901', 'carmen.silva@sotillo.edu.ve'),
('José Hernández', 'V-67890123', '0424-6789012', 'jose.hernandez@sotillo.edu.ve'),
('Laura Díaz', 'V-78901234', '0412-7890123', 'laura.diaz@sotillo.edu.ve'),
('Pedro Ramírez', 'V-89012345', '0416-8901234', 'pedro.ramirez@sotillo.edu.ve');

-- Alumnos de ejemplo
INSERT INTO alumnos (nombre_completo, cedula, cedula_escolar, año_id, seccion_id) VALUES
-- 1er Año A
('Juan Pérez López', 'V-30123456', 'E-1001', 1, 1),
('María García Ruiz', 'V-30234567', 'E-1002', 1, 1),
('Carlos Martínez Silva', 'V-30345678', 'E-1003', 1, 1),
('Ana Rodríguez Torres', 'V-30456789', 'E-1004', 1, 1),
('Luis González Méndez', 'V-30567890', 'E-1005', 1, 1),

-- 1er Año B
('Carmen Díaz Flores', 'V-30678901', 'E-1006', 1, 2),
('José Hernández Castro', 'V-30789012', 'E-1007', 1, 2),
('Laura Ramírez Ortiz', 'V-30890123', 'E-1008', 1, 2),
('Pedro Sánchez Morales', 'V-30901234', 'E-1009', 1, 2),
('Sofia Vargas Rojas', 'V-31012345', 'E-1010', 1, 2),

-- 2do Año A
('Miguel Ángel Ramos', 'V-29123456', 'E-2001', 2, 1),
('Valentina Cruz Pérez', 'V-29234567', 'E-2002', 2, 1),
('Diego Moreno López', 'V-29345678', 'E-2003', 2, 1),
('Isabella Jiménez Ruiz', 'V-29456789', 'E-2004', 2, 1),
('Sebastián Torres Gil', 'V-29567890', 'E-2005', 2, 1),

-- 3er Año A
('Camila Fernández Vega', 'V-28123456', 'E-3001', 3, 1),
('Mateo Castillo Reyes', 'V-28234567', 'E-3002', 3, 1),
('Lucía Romero Navarro', 'V-28345678', 'E-3003', 3, 1),
('Andrés Molina Herrera', 'V-28456789', 'E-3004', 3, 1),
('Gabriela Ortiz Campos', 'V-28567890', 'E-3005', 3, 1);

-- Usuarios del sistema
-- Password para todos: "sotillo2024" (hasheado con password_hash)
INSERT INTO usuarios (username, password, rol, referencia_id) VALUES
-- Administrador
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', NULL),

-- Profesores (referencia_id = id del profesor)
('maria.gonzalez', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'profesor', 1),
('carlos.rodriguez', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'profesor', 2),
('ana.martinez', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'profesor', 3),

-- Alumnos (referencia_id = id del alumno)
('juan.perez', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'alumno', 1),
('maria.garcia', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'alumno', 2);

-- Lapsos del año escolar 2024-2025
INSERT INTO lapsos (numero, año_escolar, fecha_inicio, fecha_fin, activo) VALUES
(1, '2024-2025', '2024-09-16', '2024-12-20', TRUE),
(2, '2024-2025', '2025-01-07', '2025-04-11', TRUE),
(3, '2024-2025', '2025-04-21', '2025-07-18', FALSE);

-- Asignaciones de ejemplo (Profesores a Materias)
INSERT INTO asignaciones (profesor_id, materia_id, año_id, seccion_id, año_escolar) VALUES
-- María González - Matemática 1er Año A y B
(1, 1, 1, 1, '2024-2025'),
(1, 1, 1, 2, '2024-2025'),

-- Carlos Rodríguez - Lengua y Literatura 1er Año A
(2, 2, 1, 1, '2024-2025'),

-- Ana Martínez - Ciencias Naturales 1er Año A
(3, 3, 1, 1, '2024-2025');

-- Notas de ejemplo
INSERT INTO notas (alumno_id, materia_id, lapso_id, nota, año_escolar, profesor_id) VALUES
-- Juan Pérez (alumno 1) - 1er Año A
(1, 1, 1, 15.50, '2024-2025', 1),  -- Matemática Lapso 1
(1, 2, 1, 14.00, '2024-2025', 2),  -- Lengua Lapso 1
(1, 3, 1, 16.00, '2024-2025', 3),  -- Ciencias Lapso 1

-- María García (alumno 2) - 1er Año A
(2, 1, 1, 18.00, '2024-2025', 1),  -- Matemática Lapso 1
(2, 2, 1, 17.50, '2024-2025', 2),  -- Lengua Lapso 1
(2, 3, 1, 19.00, '2024-2025', 3);  -- Ciencias Lapso 1

-- =============================================
-- VISTAS ÚTILES
-- =============================================

-- Vista: Promedio por alumno y materia
CREATE VIEW vista_promedios_alumno_materia AS
SELECT 
    a.id AS alumno_id,
    a.nombre_completo AS alumno,
    m.id AS materia_id,
    m.nombre AS materia,
    año.numero AS año,
    s.nombre AS seccion,
    n.año_escolar,
    AVG(n.nota) AS promedio,
    COUNT(n.id) AS lapsos_registrados,
    MIN(n.nota) AS nota_minima,
    CASE 
        WHEN MIN(n.nota) >= 10 AND COUNT(n.id) = 3 THEN 'Aprobado'
        WHEN COUNT(n.id) < 3 THEN 'Pendiente'
        ELSE 'Reprobado'
    END AS estado
FROM alumnos a
LEFT JOIN notas n ON a.id = n.alumno_id
LEFT JOIN materias m ON n.materia_id = m.id
LEFT JOIN años_academicos año ON a.año_id = año.id
LEFT JOIN secciones s ON a.seccion_id = s.id
GROUP BY a.id, m.id, n.año_escolar;

-- Vista: Alumnos con información completa
CREATE VIEW vista_alumnos_completa AS
SELECT 
    a.id,
    a.nombre_completo,
    a.cedula,
    a.cedula_escolar,
    año.numero AS año,
    año.nombre AS año_nombre,
    año.turno,
    s.nombre AS seccion,
    a.activo,
    a.created_at
FROM alumnos a
JOIN años_academicos año ON a.año_id = año.id
JOIN secciones s ON a.seccion_id = s.id;

-- =============================================
-- PROCEDIMIENTOS ALMACENADOS
-- =============================================

DELIMITER //

-- Procedimiento: Calcular promedio general de un alumno
CREATE PROCEDURE sp_promedio_general_alumno(
    IN p_alumno_id INT,
    IN p_año_escolar VARCHAR(10)
)
BEGIN
    SELECT 
        a.nombre_completo,
        COUNT(DISTINCT m.id) AS total_materias,
        ROUND(AVG(n.nota), 2) AS promedio_general,
        SUM(CASE WHEN n.nota < 10 THEN 1 ELSE 0 END) AS materias_reprobadas
    FROM alumnos a
    LEFT JOIN notas n ON a.id = n.alumno_id AND n.año_escolar = p_año_escolar
    LEFT JOIN materias m ON n.materia_id = m.id
    WHERE a.id = p_alumno_id
    GROUP BY a.id;
END //

DELIMITER ;

-- =============================================
-- FINALIZACIÓN
-- =============================================
SELECT 'Base de datos creada exitosamente' AS mensaje;
