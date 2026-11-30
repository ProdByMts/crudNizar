-- ============================================================
--  Distribuidora y Comercializadora NIZAR  -  Script de base de datos
--  Motor: MySQL / MariaDB (XAMPP)
--  Importar desde phpMyAdmin (pestaña "Importar") o ejecutar completo.
--  6 tablas, con al menos 5 registros por tabla.
-- ============================================================

CREATE DATABASE IF NOT EXISTS distribuidora_nizar
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE distribuidora_nizar;

-- Para poder volver a ejecutar el script sin errores.
-- El orden importa: primero se borran las tablas "hijas" (las que tienen FK).
DROP TABLE IF EXISTS detalle_venta;
DROP TABLE IF EXISTS ventas;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS empleados;
DROP TABLE IF EXISTS clientes;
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
-- tipo_cliente usa ENUM, igual que tipo_contrato en la clase.
-- ------------------------------------------------------------
CREATE TABLE clientes (
    id_cliente   INT AUTO_INCREMENT PRIMARY KEY,
    rut          VARCHAR(12)  NOT NULL UNIQUE,
    nombre       VARCHAR(100) NOT NULL,
    tipo_cliente ENUM('Persona', 'Empresa') NOT NULL,
    telefono     VARCHAR(20)  NULL,
    correo       VARCHAR(100) NULL,
    direccion    VARCHAR(150) NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla 3: empleados  (quienes atienden y despachan las ventas)
-- ------------------------------------------------------------
CREATE TABLE empleados (
    id_empleado INT AUTO_INCREMENT PRIMARY KEY,
    rut         VARCHAR(12)  NOT NULL UNIQUE,
    nombre      VARCHAR(100) NOT NULL,
    cargo       ENUM('Administrador', 'Vendedor', 'Bodeguero', 'Repartidor') NOT NULL,
    correo      VARCHAR(100) NULL,
    telefono    VARCHAR(20)  NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla 4: productos  (cada producto pertenece a 1 categoría)
-- ESTA ES LA TABLA DEL CRUD.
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
    vencimiento INT NOT NULL,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria)
        REFERENCES categorias(id_categoria) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla 5: ventas  (una venta = 1 cliente atendido por 1 empleado)
-- ------------------------------------------------------------
CREATE TABLE ventas (
    id_venta    INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente  INT NOT NULL,
    id_empleado INT NOT NULL,
    fecha       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    metodo_pago ENUM('Efectivo', 'Débito', 'Crédito', 'Transferencia') NOT NULL,
    total       INT NOT NULL DEFAULT 0,         -- CLP
    CONSTRAINT fk_venta_cliente  FOREIGN KEY (id_cliente)
        REFERENCES clientes(id_cliente)   ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_venta_empleado FOREIGN KEY (id_empleado)
        REFERENCES empleados(id_empleado) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla 6: detalle_venta  (las líneas de cada venta: qué producto y cuántos)
-- Resuelve la relación muchos-a-muchos entre ventas y productos.
-- ------------------------------------------------------------
CREATE TABLE detalle_venta (
    id_detalle      INT AUTO_INCREMENT PRIMARY KEY,
    id_venta        INT NOT NULL,
    id_producto     INT NOT NULL,
    cantidad        INT NOT NULL,
    precio_unitario INT NOT NULL,               -- precio al momento de la venta
    CONSTRAINT fk_detalle_venta    FOREIGN KEY (id_venta)
        REFERENCES ventas(id_venta)       ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
--  DATOS DE EJEMPLO (todos ficticios)
-- ============================================================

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

INSERT INTO clientes (rut, nombre, tipo_cliente, telefono, correo, direccion) VALUES
('12.345.678-9', 'María González Rojas',      'Persona', '+56 9 81112222', 'maria.gonzalez@correo.cl', 'Av. Francisco de Aguirre 100, La Serena'),
('15.678.901-2', 'Minimarket El Vecino',      'Empresa', '+56 9 83334444', 'elvecino@correo.cl',       'Calle Cordovez 450, La Serena'),
('76.543.210-K', 'Restaurante Mar y Sol SpA', 'Empresa', '+56 51 2556677', 'compras@marysol.cl',       'Av. del Mar 2300, La Serena'),
('18.234.567-8', 'Juan Pérez Soto',           'Persona', '+56 9 85556666', 'juan.perez@correo.cl',     'Los Carrera 820, Coquimbo'),
('77.123.456-0', 'Hostal Las Palmas Ltda.',   'Empresa', '+56 51 2441122', 'reservas@laspalmas.cl',    'Calle Brasil 310, La Serena'),
('9.876.543-2',  'Camila Rojas Díaz',         'Persona', '+56 9 87778888', 'camila.rojas@correo.cl',   'Pasaje Los Olivos 55, La Serena');

INSERT INTO empleados (rut, nombre, cargo, correo, telefono) VALUES
('11.111.111-1', 'Pedro Alvarado Núñez',  'Administrador', 'pedro@nizar.cl',   '+56 9 70001111'),
('12.222.222-2', 'Carolina Muñoz Vega',   'Vendedor',      'carolina@nizar.cl', '+56 9 70002222'),
('13.333.333-3', 'Luis Herrera Castro',   'Vendedor',      'luis@nizar.cl',     '+56 9 70003333'),
('14.444.444-4', 'Sofía Araya Pizarro',   'Bodeguero',     'sofia@nizar.cl',    '+56 9 70004444'),
('15.555.555-5', 'Diego Contreras Rivas', 'Repartidor',    'diego@nizar.cl',    '+56 9 70005555');

INSERT INTO productos (codigo, nombre, descripcion, precio_costo, precio_venta, stock, id_categoria) VALUES
('LIM-001', 'Cloro 5 L',                 'Cloro tradicional bidón 5 litros',   2200,  3200,  40, 1),
('DET-001', 'Detergente en polvo 3 kg',  'Detergente multiuso 3 kg',           5500,  7490,  25, 2),
('PAP-001', 'Papel higiénico 48 rollos', 'Pack institucional 48 rollos',      12500, 16990,  15, 3),
('DES-001', 'Vasos plásticos 7 oz x100', 'Pack de 100 vasos desechables',      1100,  1790,  60, 5),
('AGU-001', 'Agua purificada bidón 20 L','Recarga bidón 20 litros',            1200,  2500,  80, 9),
('BEB-001', 'Bebida energética 473 ml',  'Lata individual',                     900,  1490, 120, 11),
('ACC-001', 'Escoba multiuso',           'Escoba de cerdas sintéticas',        1800,  2990,  30, 4),
('SNK-001', 'Papas fritas 150 g',        'Bolsa de papas fritas clásicas',      700,  1190,  90, 10),
('HIE-001', 'Bolsa de hielo 5 kg',       'Hielo en cubos, bolsa de 5 kg',       800,  1500,  50, 12),
('SEG-001', 'Guantes de nitrilo x100',   'Caja de 100 guantes talla M',        5200,  7990,  20, 6);

INSERT INTO ventas (id_cliente, id_empleado, fecha, metodo_pago, total) VALUES
(1, 2, '2026-11-02 10:15:00', 'Efectivo',      10870),
(2, 3, '2026-11-05 12:30:00', 'Transferencia', 42930),
(3, 2, '2026-11-10 09:40:00', 'Crédito',       38140),
(4, 3, '2026-11-15 17:05:00', 'Débito',        13470),
(5, 2, '2026-11-20 11:20:00', 'Efectivo',      23970);

INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario) VALUES
(1, 1,  2,  3200),
(1, 6,  3,  1490),
(2, 3,  2, 16990),
(2, 4,  5,  1790),
(3, 5, 10,  2500),
(3, 9,  4,  1500),
(3, 8,  6,  1190),
(4, 2,  1,  7490),
(4, 7,  2,  2990),
(5, 10, 3,  7990);
