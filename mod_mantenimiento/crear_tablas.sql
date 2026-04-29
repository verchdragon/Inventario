-- ============================================================
--  MÓDULO DE MANTENIMIENTO — Script de creación de tablas
--  Ejecutar en phpMyAdmin sobre la base de datos 'inventario'
-- ============================================================

-- ------------------------------------------------------------
--  Tabla 1: Catálogo de tareas de mantenimiento
--  Guarda todas las tareas posibles.
--  es_base = 1 → se precarga automáticamente en cada visita
--  es_base = 0 → tarea opcional, se agrega manualmente
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mant_tareas_catalogo (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(200) NOT NULL,               -- Nombre de la tarea
    descripcion   TEXT,                                -- Descripción opcional
    es_base       TINYINT(1) DEFAULT 1,               -- 1=base, 0=opcional
    activo        TINYINT(1) DEFAULT 1,               -- 1=activa, 0=desactivada
    creado_por    VARCHAR(100),                        -- Usuario que la creó
    fecha_creacion DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
--  Tabla 2: Visitas de mantenimiento agendadas
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mant_visitas (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    sucursal_id     INT NOT NULL,                      -- FK a sucursales.id
    fecha           DATE NOT NULL,                     -- Fecha programada
    hora            TIME,                              -- Hora estimada de llegada
    tecnico         VARCHAR(150) NOT NULL,             -- Nombre del técnico
    estado          ENUM('programada','en_curso','completada','cancelada','reprogramada')
                    DEFAULT 'programada',
    motivo_cancel   TEXT,                              -- Razón si se cancela o reprograma
    observaciones   TEXT,                              -- Notas generales de la visita
    ticket_id       INT DEFAULT NULL,                  -- Ticket generado desde esta visita (opcional)
    creado_por      VARCHAR(100),
    fecha_creacion  DATETIME DEFAULT CURRENT_TIMESTAMP,
    fecha_inicio    DATETIME DEFAULT NULL,             -- Cuándo se marcó "en curso"
    fecha_cierre    DATETIME DEFAULT NULL,             -- Cuándo se completó
    FOREIGN KEY (sucursal_id) REFERENCES sucursales(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
--  Tabla 3: Tareas asignadas a cada visita (checklist)
--  Se crean al agendar la visita y se actualizan al ejecutarla
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mant_visita_tareas (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    visita_id   INT NOT NULL,                          -- FK a mant_visitas.id
    tarea_id    INT DEFAULT NULL,                      -- FK a mant_tareas_catalogo.id (NULL si es tarea libre)
    nombre      VARCHAR(200) NOT NULL,                 -- Nombre de la tarea (copia por si cambia el catálogo)
    estado      ENUM('pendiente','hecha','con_problema') DEFAULT 'pendiente',
    nota        TEXT,                                  -- Observación al marcarla
    FOREIGN KEY (visita_id) REFERENCES mant_visitas(id) ON DELETE CASCADE,
    FOREIGN KEY (tarea_id)  REFERENCES mant_tareas_catalogo(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
--  Tabla 4: Evidencias fotográficas por visita
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS mant_evidencias (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    visita_id   INT NOT NULL,                          -- FK a mant_visitas.id
    ruta        VARCHAR(500) NOT NULL,                 -- Ruta del archivo subido
    descripcion VARCHAR(200),                          -- Descripción opcional de la foto
    subido_por  VARCHAR(100),
    fecha       DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (visita_id) REFERENCES mant_visitas(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
--  Datos iniciales: tareas base del catálogo
-- ------------------------------------------------------------
INSERT INTO mant_tareas_catalogo (nombre, es_base, activo) VALUES
('Revisión de cámaras (drivers, logs, imagen)',   1, 1),
('Revisión de lector de huellas',                 1, 1),
('Revisión de red y conectividad',                1, 1),
('Revisión de equipos (PC, impresora, monitor)',  1, 1),
('Revisión de checador',                          1, 1),
('Actualización de software y antivirus',         1, 1),
('Formateo / reinstalación de equipo',            0, 1),
('Limpieza interna de equipo',                    0, 1),
('Cambio de contraseñas',                         0, 1),
('Instalación de refacción',                      0, 1),
('Revisión de UPS / No break',                    0, 1);