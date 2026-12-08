CREATE DATABASE IF NOT EXISTS cemex_integral CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cemex_integral;

-- 1. Usuarios y Niveles de Acceso
CREATE TABLE IF NOT EXISTS usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(120),
    correo VARCHAR(120),
    password VARCHAR(100),
    rol ENUM('cliente', 'conductor', 'admin'),
    nivel_acceso VARCHAR(100) DEFAULT 'Edición de pedidos'
);

-- 2. Productos con Control de Stock y Umbral Mínimo
CREATE TABLE IF NOT EXISTS productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    categoria VARCHAR(50),
    nombre VARCHAR(120),
    descripcion VARCHAR(200),
    unidad VARCHAR(30),
    precio DECIMAL(10,2),
    stock INT DEFAULT 20,
    stock_minimo INT DEFAULT 5
);

-- 3. Pedidos y Nota de Reposición (5 días a 1 semana)
CREATE TABLE IF NOT EXISTS pedidos (
    id_pedido INT AUTO_INCREMENT PRIMARY KEY,
    cliente VARCHAR(120),
    detalle TEXT,
    total DECIMAL(10,2),
    estatus ENUM('En planta', 'En tránsito', 'Entregado') DEFAULT 'En planta',
    nota_reposicion VARCHAR(255) DEFAULT '',
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 4. Reportes de Calidad y Garantías
CREATE TABLE IF NOT EXISTS incidentes (
    id_incidente INT AUTO_INCREMENT PRIMARY KEY,
    cliente VARCHAR(120),
    tipo_falla VARCHAR(120),
    descripcion TEXT,
    resolucion_garantia VARCHAR(250) DEFAULT 'En revisión por laboratorio de planta',
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 5. Galería de Entregas Anteriores
CREATE TABLE IF NOT EXISTS galeria_entregas (
    id_foto INT AUTO_INCREMENT PRIMARY KEY,
    cliente VARCHAR(120),
    nombre_obra VARCHAR(120),
    url_imagen TEXT,
    observaciones TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 6. Registro de Llegadas del Chofer
CREATE TABLE IF NOT EXISTS llegadas_conductor (
    id_registro INT AUTO_INCREMENT PRIMARY KEY,
    conductor VARCHAR(120),
    hora_llegada VARCHAR(50),
    motivo_demora VARCHAR(150),
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 7. Favoritos
CREATE TABLE IF NOT EXISTS favoritos (
    id_fav INT AUTO_INCREMENT PRIMARY KEY,
    id_producto INT
);

-- 8. Reseñas y Estrellas
CREATE TABLE IF NOT EXISTS resenas (
    id_resena INT AUTO_INCREMENT PRIMARY KEY,
    cliente VARCHAR(120),
    estrellas INT,
    comentario TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 9. Notificaciones al Administrador
CREATE TABLE IF NOT EXISTS notificaciones (
    id_notif INT AUTO_INCREMENT PRIMARY KEY,
    tipo VARCHAR(50),
    titulo VARCHAR(150),
    mensaje TEXT,
    fecha VARCHAR(50),
    leida TINYINT(1) DEFAULT 0
);

-- Datos Iniciales de Prueba
INSERT INTO usuarios (nombre, correo, password, rol, nivel_acceso) VALUES 
('Constructora Bajío S.A.', 'cliente@obra.com', 'cliente123', 'cliente', 'Edición de pedidos'),
('Juan Pérez (Chofer Olla 04)', 'chofer@cemex.com', 'chofer123', 'conductor', 'Registro de llegadas'),
('Administrador Planta SJR', 'admin@cemex.com', 'admin123', 'admin', 'Control total');

INSERT INTO productos (categoria, nombre, descripcion, unidad, precio, stock, stock_minimo) VALUES 
('Cemento', 'Cemento CPC 30', 'Uso general en albañilería, castillos y estructuras convencionales.', 'Tonelada', 3850.00, 18, 5),
('Cemento', 'Cemento CPC 40', 'Alta resistencia inicial para elementos estructurales exigentes.', 'Tonelada', 4150.00, 4, 5),
('Concreto', 'Concreto Premezclado MR-42', 'Bombeable de alta resistencia con revenimiento controlado en planta.', 'm3', 2450.00, 25, 8),
('Agregados', 'Grava y Arena Hidráulica', 'Material triturado lavado de alta pureza granulométrica.', 'm3', 520.00, 6, 6);

INSERT INTO pedidos (cliente, detalle, total, estatus, nota_reposicion) VALUES 
('Constructora Bajío S.A.', '12 m3 Concreto Premezclado MR-42', 29400.00, 'En tránsito', ''),
('Constructora Bajío S.A.', '5 Tonelada Cemento CPC 40', 20750.00, 'Entregado', '');

INSERT INTO incidentes (cliente, tipo_falla, descripcion, resolucion_garantia) VALUES 
('Constructora Bajío S.A.', 'Consistencia / Revenimiento bajo', 'Mezcla llegó ligeramente seca en losa norte', 'Garantía aprobada: Se envió aditivo fluidificante sin costo');

INSERT INTO galeria_entregas (cliente, nombre_obra, url_imagen, observaciones) VALUES 
('Constructora Bajío S.A.', 'Cimentación Nave Industrial', 'https://images.unsplash.com/photo-1541888946425-d81bb19240f5?auto=format&fit=crop&w=600&q=80', 'Excelente consistencia y fraguado uniforme.');

INSERT INTO resenas (cliente, estrellas, comentario) VALUES 
('Constructora Bajío S.A.', 5, 'Excelente puntualidad de la olla y calidad del concreto MR-42.');

INSERT INTO notificaciones (tipo, titulo, mensaje, fecha, leida) VALUES 
('stock', '⚠️ Stock próximo a agotarse', 'Cemento CPC 40 tiene solo 4 Tonelada disponibles. Clientes notificados de entrega completa en 5 días a 1 semana.', 'Hoy, 10:15', 0);