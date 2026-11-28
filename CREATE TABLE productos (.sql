-- ============================================================
--  Distribuidora y Comercializadora NIZAR  -  Script de base de datos
--  Motor: MySQL / MariaDB (XAMPP)
--  Importar desde phpMyAdmin (pestaña "Importar") o ejecutar completo.
-- ============================================================

CREATE DATABASE IF NOT EXISTS distribuidora_nizar
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE distribuidora_nizar;

-- Para poder volver a ejecutar el script sin errores
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS proveedores;   -- tabla antigua, ya no se usa
DROP TABLE IF EXISTS categorias;

-- ------------------------------------------------------------
-- Tabla 1: categorias  (rubros del catálogo)
-- ------------------------------------------------------------
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(60)  NOT NULL UNIQUE,
    descripcion  VARCHAR(200) NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla 2: clientes  (quienes compran en la distribuidora)
-- ------------------------------------------------------------
CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    rut        VARCHAR(12)  NOT NULL UNIQUE,
    nombre     VARCHAR(100) NOT NULL,
    telefono   VARCHAR(20)  NULL,
    correo     VARCHAR(100) NULL,
    direccion  VARCHAR(150) NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla 3: productos  (pertenece a 1 categoría)
-- ------------------------------------------------------------
CREATE TABLE productos (
    id_producto    INT AUTO_INCREMENT PRIMARY KEY,
    codigo         VARCHAR(20)  NOT NULL UNIQUE,
    nombre         VARCHAR(100) NOT NULL,
    descripcion    VARCHAR(200) NULL,
    precio_costo   INT NOT NULL DEFAULT 0,      -- CLP, sin decimales
    precio_venta   INT NOT NULL DEFAULT 0,      -- CLP, sin decimales
    stock          INT NOT NULL DEFAULT 0,
    id_categoria   INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria)
        REFERENCES categorias(id_categoria) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Datos de ejemplo (categorías tomadas del catálogo de NIZAR)
-- ------------------------------------------------------------
INSERT INTO categorias (nombre, descripcion) VALUES
('Productos de limpieza',  'Limpiadores, desinfectantes y cloro'),
('Detergentes',            'Detergentes y lavalozas'),
('Papel higiénico y toalla de papel', 'Papel higiénico, toalla nova, servilletas'),
('Accesorios de limpieza', 'Escobas, traperos, paños y esponjas'),
('Productos desechables',  'Vasos, platos, bolsas y envases desechables'),
('Higiene y seguridad',    'Guantes, mascarillas y artículos de protección'),
('Artículos de bazar y hogar', 'Menaje y artículos para el hogar'),
('Impresión y fotocopias', 'Resmas de papel y servicio de impresión'),
('Agua de bidón',          'Bidones de agua purificada'),
('Snacks',                 'Papas fritas, galletas y golosinas'),
('Bebidas y energéticas',  'Bebidas, jugos y energéticas'),
('Hielo y carbón',         'Bolsas de hielo y carbón');

INSERT INTO clientes (rut, nombre, telefono, correo, direccion) VALUES
('12.345.678-9', 'María González Rojas',      '+56 9 81112222', 'maria.gonzalez@correo.cl', 'Av. Francisco de Aguirre 100, La Serena'),
('15.678.901-2', 'Minimarket El Vecino',      '+56 9 83334444', 'elvecino@correo.cl',       'Calle Cordovez 450, La Serena'),
('76.543.210-K', 'Restaurante Mar y Sol SpA', '+56 51 2556677', 'compras@marysol.cl',       'Av. del Mar 2300, La Serena');

INSERT INTO productos (codigo, nombre, descripcion, precio_costo, precio_venta, stock, id_categoria) VALUES
('LIM-001', 'Cloro 5 L',                'Cloro tradicional bidón 5 litros',  2200,  3200,  40, 1),
('DET-001', 'Detergente en polvo 3 kg', 'Detergente multiuso 3 kg',          5500,  7490,  25, 2),
('PAP-001', 'Papel higiénico 48 rollos','Pack institucional 48 rollos',     12500, 16990,  15, 3),
('DES-001', 'Vasos plásticos 7 oz x100','Pack de 100 vasos desechables',     1100,  1790,  60, 5),
('AGU-001', 'Agua purificada bidón 20 L','Recarga bidón 20 litros',          1200,  2500,  80, 9),
('BEB-001', 'Bebida energética 473 ml', 'Lata individual',                    900,  1490, 120, 11);
