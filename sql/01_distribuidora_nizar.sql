-- ============================================================================
--  Distribuidora y Comercializadora NIZAR  -  Base de datos  (versión 3, Taller Integrador)
--  Motor: MySQL / MariaDB (XAMPP).  Importar desde phpMyAdmin > pestaña "Importar".
--  El script se puede ejecutar varias veces: borra y vuelve a crear todo.
--
--  ORDEN DE IMPORTACIÓN:  01 (este archivo)  ->  02_triggers  ->  03_procedimientos  ->  04_demo_datos (opcional)
--
--  PARTE A  Núcleo: clientes, empleados (con acceso al sistema), productos, ventas y detalle.
--  PARTE B  Módulo que sale de la entrevista: bodegas, kardex, compras, promociones,
--           servicios y comisiones de medios de pago.
--  PARTE C  Vistas (reportes de margen, utilidad real, kardex y compras con IVA).
--
--  Cambios de la versión 3 (normalización y requisitos del taller):
--    * empleados: usuario, password_hash y activo (login con contraseña cifrada).
--    * ventas: id_medio_pago (FK) reemplaza al ENUM metodo_pago; estado y datos de anulación.
--    * compras / detalle_compra: se eliminan neto, iva, total y total_neto (datos derivados:
--      dependencia transitiva, 3FN). Ahora salen de la vista v_compras.
--
--  Dato importante: el catálogo en PDF NO trae costos ni stock. Por eso precio_costo
--  y stock parten en 0 y los carga el administrador (o se prueba con sql/04_demo_datos.sql).
-- ============================================================================

CREATE DATABASE IF NOT EXISTS distribuidora_nizar
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE distribuidora_nizar;
SET NAMES utf8mb4;

-- Primero las vistas y luego las tablas "hijas" (las que tienen FK).
DROP VIEW  IF EXISTS v_compras;
DROP VIEW  IF EXISTS v_kardex;
DROP VIEW  IF EXISTS v_utilidad_ventas;
DROP VIEW  IF EXISTS v_productos_margen;
DROP TABLE IF EXISTS movimientos_inventario;
DROP TABLE IF EXISTS detalle_compra;
DROP TABLE IF EXISTS compras;
DROP TABLE IF EXISTS proveedores;
DROP TABLE IF EXISTS stock_bodega;
DROP TABLE IF EXISTS promociones;
DROP TABLE IF EXISTS servicios;
DROP TABLE IF EXISTS bodegas;
DROP TABLE IF EXISTS detalle_venta;
DROP TABLE IF EXISTS ventas;
DROP TABLE IF EXISTS medios_pago;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS empleados;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS categorias;

-- ============================================================================
--  PARTE A  -  NÚCLEO
-- ============================================================================

-- Tabla 1: categorias  (las secciones del catálogo en PDF)
CREATE TABLE categorias (
    id_categoria INT AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(60)  NOT NULL UNIQUE,
    descripcion  VARCHAR(200) NULL
) ENGINE=InnoDB;

-- Tabla 2: clientes
-- tipo_cliente sale de la portada del catálogo: Hogar, Empresas, Instituciones, Comercio.
CREATE TABLE clientes (
    id_cliente   INT AUTO_INCREMENT PRIMARY KEY,
    rut          VARCHAR(12)  NOT NULL UNIQUE,
    nombre       VARCHAR(120) NOT NULL,
    tipo_cliente ENUM('Hogar', 'Empresa', 'Institución', 'Comercio') NOT NULL,
    telefono     VARCHAR(20)  NULL,
    correo       VARCHAR(100) NULL,
    direccion    VARCHAR(150) NULL
) ENGINE=InnoDB;

-- Tabla 3: empleados
-- Login: solo los empleados con usuario y password_hash pueden entrar al sistema.
-- El ROL es el cargo: 'Administrador' (todo) y 'Vendedor' (vender y consultar). Los cargos
-- 'Bodeguero' y 'Repartidor' existen como personal, pero no tienen acceso (usuario NULL).
-- password_hash guarda el resultado de password_hash() de PHP (Argon2id o bcrypt, nunca la clave).
CREATE TABLE empleados (
    id_empleado   INT AUTO_INCREMENT PRIMARY KEY,
    rut           VARCHAR(12)  NOT NULL UNIQUE,
    nombre        VARCHAR(100) NOT NULL,
    cargo         ENUM('Administrador', 'Vendedor', 'Bodeguero', 'Repartidor') NOT NULL,
    correo        VARCHAR(100) NULL,
    telefono      VARCHAR(20)  NULL,
    usuario       VARCHAR(30)  NULL UNIQUE,
    password_hash VARCHAR(255) NULL,
    activo        TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT chk_acceso CHECK (usuario IS NULL OR password_hash IS NOT NULL)
) ENGINE=InnoDB;

-- Medios de pago con su comisión (entrevista D6). Va antes de ventas porque ventas la referencia.
-- Se usa para calcular la ganancia real: utilidad neta - comisión del medio de pago.
CREATE TABLE medios_pago (
    id_medio_pago  INT AUTO_INCREMENT PRIMARY KEY,
    centro_negocio ENUM('NIZAR', 'MIA') NOT NULL,
    nombre         VARCHAR(40)  NOT NULL,
    comision_pct   DECIMAL(4,2) NOT NULL DEFAULT 0,
    nota           VARCHAR(160) NULL,
    UNIQUE KEY uq_medio (centro_negocio, nombre)
) ENGINE=InnoDB;

-- Tabla 4: productos   (ESTA ES LA TABLA DEL CRUD)
--   precio_costo : valor NETO de compra (sin IVA)            -> entrevista D1 y D6
--   precio_venta : precio al público CON IVA (el del catálogo)
--   stock        : unidades en la SALA DE VENTA (bodega 6)    -> entrevista D2 y D3
--   vencimiento  : DATE y puede quedar vacío (antes era INT NOT NULL y rompía el INSERT)
CREATE TABLE productos (
    id_producto    INT AUTO_INCREMENT PRIMARY KEY,
    codigo         VARCHAR(20)  NOT NULL UNIQUE,
    codigo_barra   VARCHAR(20)  NULL UNIQUE,
    nombre         VARCHAR(120) NOT NULL,
    marca          VARCHAR(40)  NULL,
    descripcion    VARCHAR(200) NULL,
    precio_costo   INT NOT NULL DEFAULT 0,
    precio_venta   INT NOT NULL DEFAULT 0,
    stock          INT NOT NULL DEFAULT 0,
    id_categoria   INT NOT NULL,
    vencimiento    DATE NULL,
    imagen         VARCHAR(120) NULL,
    activo         TINYINT(1) NOT NULL DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_producto_valores CHECK (precio_costo >= 0 AND precio_venta >= 0 AND stock >= 0),
    CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria)
        REFERENCES categorias(id_categoria) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Tabla 5: ventas  (1 venta = 1 cliente atendido por 1 empleado, pagada con 1 medio de pago)
--   tipo_documento: 'Sin documento' es el registro interno de la entrevista (C1 y C2).
--   total: CLP con IVA, ya con descuentos. Es la ÚNICA redundancia controlada del modelo:
--          la mantiene el trigger trg_detalle_venta_ai al insertar cada línea.
--   estado: una venta no se borra, se ANULA (queda el historial y el stock vuelve a la sala).
CREATE TABLE ventas (
    id_venta         INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente       INT NOT NULL,
    id_empleado      INT NOT NULL,
    id_medio_pago    INT NOT NULL,
    fecha            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tipo_documento   ENUM('Boleta', 'Factura', 'Sin documento') NOT NULL DEFAULT 'Boleta',
    total            INT NOT NULL DEFAULT 0,
    estado           ENUM('Emitida', 'Anulada') NOT NULL DEFAULT 'Emitida',
    fecha_anulacion  DATETIME NULL,
    motivo_anulacion VARCHAR(200) NULL,
    CONSTRAINT chk_venta_total CHECK (total >= 0),
    CONSTRAINT fk_venta_cliente  FOREIGN KEY (id_cliente)
        REFERENCES clientes(id_cliente)     ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_venta_empleado FOREIGN KEY (id_empleado)
        REFERENCES empleados(id_empleado)   ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_venta_medio    FOREIGN KEY (id_medio_pago)
        REFERENCES medios_pago(id_medio_pago) ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_venta_fecha (fecha)
) ENGINE=InnoDB;

-- Tabla 6: detalle_venta  (qué producto y cuántos; resuelve ventas N:M productos)
--   descuento      : rebaja TOTAL de la línea en CLP (descuento por mayor, entrevista D7)
--   precio_unitario y costo_unitario: se "congelan" al vender. No son dependencias
--   transitivas de productos: son hechos históricos que no deben cambiar si luego sube el precio.
CREATE TABLE detalle_venta (
    id_detalle      INT AUTO_INCREMENT PRIMARY KEY,
    id_venta        INT NOT NULL,
    id_producto     INT NOT NULL,
    cantidad        INT NOT NULL,
    precio_unitario INT NOT NULL,
    descuento       INT NOT NULL DEFAULT 0,
    costo_unitario  INT NOT NULL DEFAULT 0,
    CONSTRAINT chk_detalle_valores CHECK (cantidad > 0 AND precio_unitario >= 0 AND descuento >= 0),
    CONSTRAINT fk_detalle_venta    FOREIGN KEY (id_venta)
        REFERENCES ventas(id_venta)       ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================================
--  PARTE B  -  MÓDULO DE LA ENTREVISTA
-- ============================================================================

-- Las 6 bodegas (entrevista D2 y R7). Solo las que tienen descuenta_en_venta = 1
-- rebajan stock al procesar una venta. Las demás rebajan al hacer un traspaso.
CREATE TABLE bodegas (
    id_bodega          INT AUTO_INCREMENT PRIMARY KEY,
    nombre             VARCHAR(60)  NOT NULL UNIQUE,
    centro_negocio     ENUM('NIZAR', 'MIA') NOT NULL,
    descripcion        VARCHAR(300) NULL,
    descuenta_en_venta TINYINT(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Stock en las bodegas de respaldo (4 Azotea, 5 Trasera y las de MIA).
-- OJO: el stock de la Sala de venta (bodega 6) vive en productos.stock, no aquí.
-- Un traspaso 4 -> 6 resta aquí y suma en productos.stock.
CREATE TABLE stock_bodega (
    id_producto INT NOT NULL,
    id_bodega   INT NOT NULL,
    cantidad    INT NOT NULL DEFAULT 0,
    PRIMARY KEY (id_producto, id_bodega),
    CONSTRAINT chk_stock_bodega CHECK (cantidad >= 0),
    CONSTRAINT fk_sb_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_sb_bodega   FOREIGN KEY (id_bodega)
        REFERENCES bodegas(id_bodega)     ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE proveedores (
    id_proveedor INT AUTO_INCREMENT PRIMARY KEY,
    rut          VARCHAR(12)  NOT NULL UNIQUE,
    nombre       VARCHAR(120) NOT NULL,
    canal_compra ENUM('Internet', 'Proveedor local') NULL,
    telefono     VARCHAR(20)  NULL,
    correo       VARCHAR(100) NULL,
    direccion    VARCHAR(150) NULL
) ENGINE=InnoDB;

-- Compras: se registran los datos que pide la entrevista (D6): fecha, proveedor y RUT,
-- N° de factura, producto, cantidad y valor unitario neto. El total neto, el IVA y el total
-- pagado NO se guardan: son datos derivados (3FN) y los calcula la vista v_compras.
CREATE TABLE compras (
    id_compra        INT AUTO_INCREMENT PRIMARY KEY,
    id_proveedor     INT NOT NULL,
    id_empleado      INT NOT NULL,
    fecha            DATE NOT NULL,
    tipo_documento   ENUM('Factura', 'Boleta', 'Guía de despacho') NOT NULL DEFAULT 'Factura',
    numero_documento VARCHAR(20) NOT NULL,
    observacion      VARCHAR(200) NULL,
    UNIQUE KEY uq_documento (id_proveedor, tipo_documento, numero_documento),
    CONSTRAINT fk_compra_proveedor FOREIGN KEY (id_proveedor)
        REFERENCES proveedores(id_proveedor) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_compra_empleado  FOREIGN KEY (id_empleado)
        REFERENCES empleados(id_empleado)    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE detalle_compra (
    id_detalle_compra   INT AUTO_INCREMENT PRIMARY KEY,
    id_compra           INT NOT NULL,
    id_producto         INT NOT NULL,
    cantidad            INT NOT NULL,
    costo_unitario_neto INT NOT NULL,
    CONSTRAINT chk_detalle_compra CHECK (cantidad > 0 AND costo_unitario_neto >= 0),
    CONSTRAINT fk_dc_compra   FOREIGN KEY (id_compra)
        REFERENCES compras(id_compra)     ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_dc_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Kardex = ficha de movimientos por producto (entrevista C3). Cada fila es UN movimiento
-- en UNA bodega: entrada o salida. Un traspaso son dos filas (sale de una, entra a otra).
-- 'Consumo interno' con centro_destino = 'MIA' es lo que NIZAR entrega a MIA (C5, M1-M3);
-- valor_unitario_venta permite valorizarlo a precio y no solo al costo (T1).
CREATE TABLE movimientos_inventario (
    id_movimiento        INT AUTO_INCREMENT PRIMARY KEY,
    id_producto          INT NOT NULL,
    id_bodega            INT NOT NULL,
    fecha                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    tipo                 ENUM('Stock inicial', 'Compra', 'Venta', 'Traspaso entre bodegas',
                              'Consumo interno', 'Uso en servicio', 'Obsequio o promoción',
                              'Vencido o deteriorado', 'Merma o pérdida',
                              'Devolución a proveedor', 'Ajuste de inventario',
                              'Anulación de venta') NOT NULL,
    entrada              INT NOT NULL DEFAULT 0,
    salida               INT NOT NULL DEFAULT 0,
    centro_destino       ENUM('NIZAR', 'MIA') NULL,
    costo_unitario_neto  INT NOT NULL DEFAULT 0,
    valor_unitario_venta INT NOT NULL DEFAULT 0,
    id_empleado          INT NULL,
    id_venta             INT NULL,
    id_compra            INT NULL,
    observacion          VARCHAR(200) NULL,
    CONSTRAINT chk_movimiento CHECK (entrada >= 0 AND salida >= 0 AND (entrada > 0 OR salida > 0)),
    CONSTRAINT fk_mov_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mov_bodega   FOREIGN KEY (id_bodega)
        REFERENCES bodegas(id_bodega)     ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mov_empleado FOREIGN KEY (id_empleado)
        REFERENCES empleados(id_empleado) ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_mov_venta    FOREIGN KEY (id_venta)
        REFERENCES ventas(id_venta)       ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_mov_compra   FOREIGN KEY (id_compra)
        REFERENCES compras(id_compra)     ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_mov_producto_fecha (id_producto, fecha)
) ENGINE=InnoDB;

-- Promociones (entrevista D9: las define el administrador y cambian poco).
--   modo 'Pack'       : llevando `cantidad` unidades pagas `precio_promo` en total (2 x $2.000).
--   modo 'Por unidad' : desde `cantidad` unidades, cada una sale a `precio_promo`.
--   destacada = 1 las muestra en la sección "Promociones" de la página.
CREATE TABLE promociones (
    id_promocion INT AUTO_INCREMENT PRIMARY KEY,
    titulo       VARCHAR(120) NOT NULL,
    descripcion  VARCHAR(200) NULL,
    cantidad     INT NOT NULL,
    precio_promo INT NOT NULL,
    modo         ENUM('Pack', 'Por unidad') NOT NULL DEFAULT 'Pack',
    id_producto  INT NULL,
    imagen       VARCHAR(120) NULL,
    destacada    TINYINT(1) NOT NULL DEFAULT 0,
    activa       TINYINT(1) NOT NULL DEFAULT 1,
    fecha_inicio DATE NULL,
    fecha_fin    DATE NULL,
    CONSTRAINT chk_promo CHECK (cantidad > 0 AND precio_promo >= 0),
    CONSTRAINT fk_promo_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

-- Servicios (impresión, fotocopias, escáner, plastificado). Van aparte de los productos
-- porque no tienen stock (entrevista D8: se manejan por separado).
CREATE TABLE servicios (
    id_servicio INT AUTO_INCREMENT PRIMARY KEY,
    tipo        ENUM('Impresión', 'Fotocopia', 'Escáner', 'Plastificado') NOT NULL,
    nombre      VARCHAR(100) NOT NULL,
    detalle     VARCHAR(160) NULL,
    precio      INT NOT NULL,
    unidad      VARCHAR(30) NOT NULL,
    activo      TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- ============================================================================
--  DATOS  -  Parte A
-- ============================================================================


-- Categorías = secciones del catálogo en PDF (mismo orden)
INSERT INTO categorias (nombre, descripcion) VALUES
('Detergentes', 'Detergentes y suavizantes para ropa'),
('Cloros y quitamanchas', 'Cloros líquidos y en gel, quitamanchas'),
('Papel higiénico', 'Papel higiénico doméstico e industrial'),
('Toallas de papel y afines', 'Toallas de papel, servilletas, pañuelos, toallas húmedas y protección femenina'),
('Bolsas de basura', 'Bolsas de basura pequeñas, medianas y grandes'),
('Lavalozas', 'Lavalozas de 450 ml a 5 litros'),
('Limpiadores', 'Cremas, limpia vidrios, desengrasantes y limpia pisos'),
('Jabones', 'Jabón líquido de 1 y 5 litros'),
('Productos de limpieza', 'Traperos húmedos, silicona, insecticidas y aromatizantes'),
('Artículos de aseo', 'Traperos, escobillones, esponjas, paños y guantes'),
('Aseo personal', 'Desodorantes, shampoo, pañales, pasta y cepillos dentales'),
('Higiene y seguridad', 'Guantes, mascarillas, sabanilla y toallas de papel profesionales'),
('Desechables', 'Vasos, envases, film, aluminio, agua de bidón, hielo y carbón'),
('Bebestible', 'Bebidas energéticas, isotónicas y jugos'),
('Regalos', 'Regalos y artículos de colección'),
('Bazar', 'Librería y artículos varios');

-- Clientes de ejemplo (ficticios). El id 1 es el 'cliente mostrador': el RUT 66.666.666-6 es el genérico del SII para boletas sin datos.
INSERT INTO clientes (rut, nombre, tipo_cliente, telefono, correo, direccion) VALUES
('66.666.666-6', 'Cliente mostrador (sin datos)', 'Hogar', NULL, NULL, NULL),
('12.345.678-9', 'María González Rojas', 'Hogar', '+56 9 81112222', 'maria.gonzalez@correo.cl', 'Av. Francisco de Aguirre 100, La Serena'),
('15.678.901-2', 'Minimarket El Vecino', 'Comercio', '+56 9 83334444', 'elvecino@correo.cl', 'Calle Cordovez 450, La Serena'),
('76.543.210-K', 'Restaurante Mar y Sol SpA', 'Empresa', '+56 51 2556677', 'compras@marysol.cl', 'Av. del Mar 2300, La Serena'),
('18.234.567-8', 'Juan Pérez Soto', 'Hogar', '+56 9 85556666', 'juan.perez@correo.cl', 'Los Carrera 820, Coquimbo'),
('77.123.456-0', 'Hostal Las Palmas Ltda.', 'Empresa', '+56 51 2441122', 'reservas@laspalmas.cl', 'Calle Brasil 310, La Serena'),
('9.876.543-2', 'Camila Rojas Díaz', 'Hogar', '+56 9 87778888', 'camila.rojas@correo.cl', 'Pasaje Los Olivos 55, La Serena');

-- Empleados de ejemplo (ficticios). Demo: pedro / Admin2026! (Administrador); carolina y luis / Vende2026! (Vendedor). CÁMBIALAS.
INSERT INTO empleados (rut, nombre, cargo, correo, telefono, usuario, password_hash) VALUES
('11.111.111-1', 'Pedro Alvarado Núñez', 'Administrador', 'pedro@nizar.cl', '+56 9 70001111', 'pedro', '$2y$10$zJAc8MdPyMf.QFdIQKSLiu4cVM24RdELiB.XaL.fGE5mdQ95k79N6'),
('12.222.222-2', 'Carolina Muñoz Vega', 'Vendedor', 'carolina@nizar.cl', '+56 9 70002222', 'carolina', '$2y$10$WvHOhNyVdvtiBhrP9H6OCuKUF9FKb.lOW1bUVudpkQN5ZyeC45FHK'),
('13.333.333-3', 'Luis Herrera Castro', 'Vendedor', 'luis@nizar.cl', '+56 9 70003333', 'luis', '$2y$10$f5EGpFXJIcFPiWzbLrviteMVJulA2T0tnOYzHRvKediS6tHEZTM7e'),
('14.444.444-4', 'Sofía Araya Pizarro', 'Bodeguero', 'sofia@nizar.cl', '+56 9 70004444', NULL, NULL),
('15.555.555-5', 'Diego Contreras Rivas', 'Repartidor', 'diego@nizar.cl', '+56 9 70005555', NULL, NULL);

-- 147 productos del catálogo PDF. precio_venta = precio del catálogo. Costo y stock en 0 (no vienen en el PDF).
INSERT INTO productos (codigo, nombre, marca, descripcion, precio_costo, precio_venta, stock, id_categoria, imagen) VALUES
('DET-001', 'Omo concentrado para diluir original o aloe vera 500 ml', 'Omo', 'Disponible en versión original y aloe vera.', 0, 5100, 0, 1, 'assets/img/productos/det-001.webp'),
('DET-002', 'Uniclean concentrado 3 lts', 'Uniclean', NULL, 0, 4500, 0, 1, 'assets/img/productos/det-002.webp'),
('DET-003', 'Ais matic aroma tradicional 5 lts', 'Ais', NULL, 0, 3500, 0, 1, 'assets/img/productos/det-003.webp'),
('DET-004', 'Ais matic con suavizante 5 lts', 'Ais', NULL, 0, 3200, 0, 1, 'assets/img/productos/det-004.webp'),
('DET-005', 'Biopower ultra concentrado + suavizante 5 lts', 'Biopower', NULL, 0, 2600, 0, 1, 'assets/img/productos/det-005.webp'),
('DET-006', 'Biopower 5 lts', 'Biopower', NULL, 0, 2000, 0, 1, 'assets/img/productos/det-006.webp'),
('DET-007', 'Eco matic 5 lts', 'Eco matic', NULL, 0, 1700, 0, 1, 'assets/img/productos/det-007.webp'),
('DET-008', 'Omo ultrapower concentrado 400 ml', 'Omo', NULL, 0, 1000, 0, 1, 'assets/img/productos/det-008.webp'),
('DET-009', 'Suavizante Soft classic 1 lts', 'Soft', NULL, 0, 2300, 0, 1, 'assets/img/productos/det-009.webp'),
('CLO-001', 'Cloro líquido 5 lts', 'Ais', NULL, 0, 2900, 0, 2, 'assets/img/productos/clo-001.webp'),
('CLO-002', 'Cloro concentrado 5 lts', 'Biopower', NULL, 0, 2000, 0, 2, 'assets/img/productos/clo-002.webp'),
('CLO-003', 'Cloro gel original 900 ml', 'Clorinda', NULL, 0, 1790, 0, 2, 'assets/img/productos/clo-003.webp'),
('CLO-004', 'Cloro gel menta 900 ml', 'Clorinda', NULL, 0, 1790, 0, 2, 'assets/img/productos/clo-004.webp'),
('CLO-005', 'Cloro gel tradicional 900 ml', 'Impeke', NULL, 0, 1690, 0, 2, 'assets/img/productos/clo-005.webp'),
('CLO-006', 'Cloro gel limón 900 ml', 'Impeke', NULL, 0, 1690, 0, 2, 'assets/img/productos/clo-006.webp'),
('CLO-007', 'Cloro gel tradicional o lavanda 900 ml', 'JJ', 'Disponible en versión tradicional y lavanda.', 0, 1190, 0, 2, 'assets/img/productos/clo-007.webp'),
('CLO-008', 'Quitamanchas líquido color 450 ml', 'Vanish', NULL, 0, 1990, 0, 2, 'assets/img/productos/clo-008.webp'),
('CLO-009', 'Quitamanchas líquido blanco 450 ml', 'Vanish', NULL, 0, 1990, 0, 2, 'assets/img/productos/clo-009.webp'),
('PHI-001', 'Papel higiénico pack 6 rollos 300 mt doble hoja industrial', NULL, 'Pack institucional: 6 rollos de 300 metros.', 0, 12990, 0, 3, 'assets/img/productos/phi-001.webp'),
('PHI-002', 'Papel higiénico 4 unid 50 mt ultra suave', 'Elite', NULL, 0, 3190, 0, 3, 'assets/img/productos/phi-002.webp'),
('PHI-003', 'Papel higiénico 4 unid 22 mt doble hoja', 'Confort', NULL, 0, 1290, 0, 3, 'assets/img/productos/phi-003.webp'),
('PHI-004', 'Papel higiénico 4 unid 25 mt', 'Elite', NULL, 0, 1890, 0, 3, 'assets/img/productos/phi-004.webp'),
('PHI-005', 'Papel higiénico 4 unid 22 mt', 'Ovella', NULL, 0, 1190, 0, 3, 'assets/img/productos/phi-005.webp'),
('PHI-006', 'Papel higiénico 4 unid 23 mt', 'Noble', NULL, 0, 1200, 0, 3, 'assets/img/productos/phi-006.webp'),
('PHI-007', 'Papel higiénico 6 unid 22 mt doble hoja', 'Noble', NULL, 0, 1590, 0, 3, 'assets/img/productos/phi-007.webp'),
('PHI-008', 'Papel higiénico 4 unid 18 mt doble hoja', 'Florax', NULL, 0, 1000, 0, 3, 'assets/img/productos/phi-008.webp'),
('TPA-001', 'Toalla de papel pack 2 x 250 mt (500 mt) doble hoja', NULL, NULL, 0, 8990, 0, 4, 'assets/img/productos/tpa-001.webp'),
('TPA-002', 'Toalla de papel clásica gigante 70 mt', 'Nova', NULL, 0, 2790, 0, 4, 'assets/img/productos/tpa-002.webp'),
('TPA-003', 'Toalla de papel clásica 12 mt 60 hojas', 'Nova', NULL, 0, 790, 0, 4, 'assets/img/productos/tpa-003.webp'),
('TPA-004', 'Servilleta cocktail 300 unid', 'Smart Price', NULL, 0, 1390, 0, 4, 'assets/img/productos/tpa-004.webp'),
('TPA-005', 'Toalla húmeda 100 unid', 'Emubaby', NULL, 0, 1190, 0, 4, 'assets/img/productos/tpa-005.webp'),
('TPA-006', 'Pañuelos desechables 10 unid', 'Elite', NULL, 0, 300, 0, 4, 'assets/img/productos/tpa-006.webp'),
('TPA-007', 'Servilleta cocktail 40 unid', 'Abolengo', NULL, 0, 350, 0, 4, 'assets/img/productos/tpa-007.webp'),
('TPA-008', 'Toallas higiénicas básica 8 unid', 'Ladysoft', NULL, 0, 690, 0, 4, 'assets/img/productos/tpa-008.webp'),
('TPA-009', 'Protector diario 20 unid', 'Care Up', NULL, 0, 750, 0, 4, 'assets/img/productos/tpa-009.webp'),
('BAS-001', 'Bolsa de basura 50 x 70 10 unid', 'Smart Price', 'Tamaño pequeño.', 0, 550, 0, 5, 'assets/img/productos/bas-001.webp'),
('BAS-002', 'Bolsa de basura 50 x 70 10 unid', 'Superior', 'Tamaño pequeño.', 0, 690, 0, 5, 'assets/img/productos/bas-002.webp'),
('BAS-003', 'Bolsa de basura 50 x 70 10 unid', 'Tío Jota', 'Tamaño pequeño.', 0, 550, 0, 5, 'assets/img/productos/bas-003.webp'),
('BAS-004', 'Bolsa de basura 70 x 90 10 unid', 'Smart Price', 'Tamaño mediano.', 0, 900, 0, 5, 'assets/img/productos/bas-004.webp'),
('BAS-005', 'Bolsa de basura 70 x 90 10 unid', 'Superior', 'Tamaño mediano.', 0, 950, 0, 5, 'assets/img/productos/bas-005.webp'),
('BAS-006', 'Bolsa de basura 80 x 110 10 unid', 'Smart Price', 'Tamaño grande.', 0, 1250, 0, 5, 'assets/img/productos/bas-006.webp'),
('BAS-007', 'Bolsa de basura 80 x 110 10 unid', 'Superior', 'Tamaño grande.', 0, 1350, 0, 5, 'assets/img/productos/bas-007.webp'),
('BAS-008', 'Bolsa de basura 80 x 120 10 unid', 'Superior', 'Tamaño grande.', 0, 2690, 0, 5, 'assets/img/productos/bas-008.webp'),
('LAV-001', 'Lavalozas 5 lts', 'Ais', NULL, 0, 3990, 0, 6, 'assets/img/productos/lav-001.webp'),
('LAV-002', 'Lavalozas premium 2 lts', 'Uniclean', NULL, 0, 2990, 0, 6, 'assets/img/productos/lav-002.webp'),
('LAV-003', 'Lavalozas ultra concentrado 450 ml', 'Quix', NULL, 0, 2390, 0, 6, 'assets/img/productos/lav-003.webp'),
('LAV-004', 'Lavalozas concentrado 750 ml', 'Wyn', NULL, 0, 1990, 0, 6, 'assets/img/productos/lav-004.webp'),
('LAV-005', 'Lavalozas 750 ml', 'Virginia', NULL, 0, 1890, 0, 6, 'assets/img/productos/lav-005.webp'),
('LAV-006', 'Lavalozas Ultrabot 500 ml', 'JYJ', NULL, 0, 1290, 0, 6, 'assets/img/productos/lav-006.webp'),
('LMP-001', 'Crema limón o original 500 grs', 'Cif', 'Disponible en limón y original.', 0, 2490, 0, 7, 'assets/img/productos/lmp-001.webp'),
('LMP-002', 'Crema limón 375 grs', 'Cif', NULL, 0, 1290, 0, 7, 'assets/img/productos/lmp-002.webp'),
('LMP-003', 'Multi limpiador baño eucalipto 500 ml', 'JJ', NULL, 0, 1690, 0, 7, 'assets/img/productos/lmp-003.webp'),
('LMP-004', 'Desengrasante ultraconcentrado 500 ml', 'JJ', NULL, 0, 1690, 0, 7, 'assets/img/productos/lmp-004.webp'),
('LMP-005', 'Limpia vidrios 500 ml', 'JJ', NULL, 0, 1690, 0, 7, 'assets/img/productos/lmp-005.webp'),
('LMP-006', 'Desengrasante 5 lts', 'Ais', NULL, 0, 4200, 0, 7, 'assets/img/productos/lmp-006.webp'),
('LMP-007', 'Limpia piso floral o lavanda c/silicona 5 lts', 'Ais', 'Disponible en floral y lavanda.', 0, 3500, 0, 7, 'assets/img/productos/lmp-007.webp'),
('LMP-008', 'Limpia piso floral 5 lts', 'Biopower', NULL, 0, 2500, 0, 7, 'assets/img/productos/lmp-008.webp'),
('JAB-001', 'Jabón líquido 5 lts manzana / almendra / glicerina', NULL, 'Variedades: manzana, almendra y glicerina.', 0, 5990, 0, 8, 'assets/img/productos/jab-001.webp'),
('JAB-002', 'Jabón líquido 1 lt', 'JJ', 'Variedades: manzana, manzanilla, floral, glicerina y almendra.', 0, 1690, 0, 8, 'assets/img/productos/jab-002.webp'),
('PLI-001', 'Trapero húmedo floral o lavanda 10 unid', 'La Oferta', 'Disponible en floral y lavanda.', 0, 1700, 0, 9, 'assets/img/productos/pli-001.webp'),
('PLI-002', 'Trapero húmedo limón 10 unid', 'Impeke', NULL, 0, 2000, 0, 9, 'assets/img/productos/pli-002.webp'),
('PLI-003', 'Trapero húmedo desinfectante 12 unid', 'Fibro', NULL, 0, 3000, 0, 9, 'assets/img/productos/pli-003.webp'),
('PLI-004', 'Silicona 500 ml', 'JJ', NULL, 0, 2990, 0, 9, 'assets/img/productos/pli-004.webp'),
('PLI-005', 'Eliminador de garrapatas 500 ml', 'JJ', NULL, 0, 2990, 0, 9, 'assets/img/productos/pli-005.webp'),
('PLI-006', 'Lavado en seco vehículos 500 ml', 'JJ', NULL, 0, 3990, 0, 9, 'assets/img/productos/pli-006.webp'),
('PLI-007', 'Mata moscas 235 cc', 'Raid', NULL, 0, 2990, 0, 9, 'assets/img/productos/pli-007.webp'),
('PLI-008', 'Mata arañas 235 cc', 'Raid', NULL, 0, 2990, 0, 9, 'assets/img/productos/pli-008.webp'),
('PLI-009', 'Aromatizante 500 ml', 'Deosol', 'Aroma red.', 0, 2990, 0, 9, 'assets/img/productos/pli-009.webp'),
('ASE-001', 'Trapero doble c/ojal', 'Virutex', NULL, 0, 3890, 0, 10, 'assets/img/productos/ase-001.webp'),
('ASE-002', 'Escobillón colores universal', NULL, NULL, 0, 1990, 0, 10, 'assets/img/productos/ase-002.webp'),
('ASE-003', 'Pala plástica ancha negra', 'JJ', NULL, 0, 1500, 0, 10, 'assets/img/productos/ase-003.webp'),
('ASE-004', 'Esponja clásica abrasiva', NULL, NULL, 0, 400, 0, 10, 'assets/img/productos/ase-004.webp'),
('ASE-005', 'Paño multiuso amarillo 38x38', 'JJ', NULL, 0, 450, 0, 10, 'assets/img/productos/ase-005.webp'),
('ASE-006', 'Desodorante ambiental 300 ml', 'Deosol', NULL, 0, 1700, 0, 10, 'assets/img/productos/ase-006.webp'),
('ASE-007', 'Guantes multiuso talla M', 'Impeke', NULL, 0, 2000, 0, 10, 'assets/img/productos/ase-007.webp'),
('ASE-008', 'Guantes multiuso talla S', 'Impeke', NULL, 0, 2000, 0, 10, 'assets/img/productos/ase-008.webp'),
('ASE-009', 'Fósforo 250 unid', 'Copihue', NULL, 0, 1790, 0, 10, 'assets/img/productos/ase-009.webp'),
('APE-001', 'Desodorante Marine 150 ml', 'Axe', NULL, 0, 2890, 0, 11, 'assets/img/productos/ape-001.webp'),
('APE-002', 'Desodorante Apollo 150 ml', 'Axe', NULL, 0, 2990, 0, 11, 'assets/img/productos/ape-002.webp'),
('APE-003', 'Desodorante Black 150 ml', 'Axe', NULL, 0, 2990, 0, 11, 'assets/img/productos/ape-003.webp'),
('APE-004', 'Desodorante spray Men Care 150 ml', 'Dove', NULL, 0, 3390, 0, 11, 'assets/img/productos/ape-004.webp'),
('APE-005', 'Desodorante spray invisible 150 ml', 'Rexona', NULL, 0, 3580, 0, 11, 'assets/img/productos/ape-005.webp'),
('APE-006', 'Shampoo bambú 400 ml', 'Pantene', NULL, 0, 3300, 0, 11, 'assets/img/productos/ape-006.webp'),
('APE-007', 'Máquina de afeitar', 'Venus', NULL, 0, 2000, 0, 11, 'assets/img/productos/ape-007.webp'),
('APE-008', 'Máquina de afeitar doble hoja', 'Gillette', NULL, 0, 1600, 0, 11, 'assets/img/productos/ape-008.webp'),
('APE-009', 'Crema de peinar Luminous 300 ml', 'Sedal', NULL, 0, 2490, 0, 11, 'assets/img/productos/ape-009.webp'),
('APE-010', 'Desodorante spray Speed Stick 150 ml', 'Speed Stick', NULL, 0, 4390, 0, 11, 'assets/img/productos/ape-010.webp'),
('APE-011', 'Pañales clásicos XXG 16 unid', 'Smart Price', NULL, 0, 3490, 0, 11, 'assets/img/productos/ape-011.webp'),
('APE-012', 'Pañales clásicos XG 16 unid', 'Smart Price', NULL, 0, 3490, 0, 11, 'assets/img/productos/ape-012.webp'),
('APE-013', 'Shampoo Luminous UV 340 ml', 'Sedal', NULL, 0, 2590, 0, 11, 'assets/img/productos/ape-013.webp'),
('APE-014', 'Acondicionador Luminous UV 340 ml', 'Sedal', NULL, 0, 2590, 0, 11, 'assets/img/productos/ape-014.webp'),
('APE-015', 'Toalla higiénica delgada suave nocturna 7 unid', 'Ladysoft', NULL, 0, 1290, 0, 11, 'assets/img/productos/ape-015.webp'),
('APE-016', 'Shampoo colágeno 340 ml', 'Sedal', NULL, 0, 2590, 0, 11, 'assets/img/productos/ape-016.webp'),
('APE-017', 'Acondicionador colágeno 340 ml', 'Sedal', NULL, 0, 2590, 0, 11, 'assets/img/productos/ape-017.webp'),
('APE-018', 'Pasta dental Xtra Whitening 130 grs', 'Pepsodent', NULL, 0, 1590, 0, 11, 'assets/img/productos/ape-018.webp'),
('APE-019', 'Pasta dental 90 grs', 'Colgate', NULL, 0, 1490, 0, 11, 'assets/img/productos/ape-019.webp'),
('APE-020', 'Pasta dental triple acción 75 ml', 'Colgate', NULL, 0, 1390, 0, 11, 'assets/img/productos/ape-020.webp'),
('APE-021', 'Pasta dental triple 90 grs', 'Pepsodent', NULL, 0, 1190, 0, 11, 'assets/img/productos/ape-021.webp'),
('APE-022', 'Pasta dental gel kids 50 grs', 'Colgate', NULL, 0, 1590, 0, 11, 'assets/img/productos/ape-022.webp'),
('APE-023', 'Cepillo dental Premier Clean', 'Colgate', NULL, 0, 790, 0, 11, 'assets/img/productos/ape-023.webp'),
('APE-024', 'Cepillo dental Rabbit infantil', 'Colgate', NULL, 0, 990, 0, 11, 'assets/img/productos/ape-024.webp'),
('HYS-001', 'Guantes nitrilo blanco talla L 100 unid', NULL, NULL, 0, 3980, 0, 12, 'assets/img/productos/hys-001.webp'),
('HYS-002', 'Mascarilla 3 pliegues celeste 50 unid', NULL, NULL, 0, 1890, 0, 12, 'assets/img/productos/hys-002.webp'),
('HYS-003', 'Sabanilla prepicada 48 mt 2 unid', 'Tork', NULL, 0, 7290, 0, 12, 'assets/img/productos/hys-003.webp'),
('HYS-004', 'Sabanilla prepicada alternativa 48 mt 2 unid', NULL, 'El catálogo indica además «$4.990 sobre 2».', 0, 5100, 0, 12, 'assets/img/productos/hys-004.webp'),
('HYS-005', 'Pétalos de algodón 100 unid', NULL, NULL, 0, 1200, 0, 12, 'assets/img/productos/hys-005.webp'),
('HYS-006', 'Toallas de papel dobladas doble hoja 200 un', 'Elite', 'Desde 3 unidades: $1.800 c/u.', 0, 1990, 0, 12, 'assets/img/productos/hys-006.webp'),
('DSC-001', 'Porta hotdog cartón 50 unid', NULL, 'El catálogo indica además «100 c/u».', 0, 2690, 0, 13, 'assets/img/productos/dsc-001.webp'),
('DSC-002', 'Vaso plástico rojo 500 cc 25 un', NULL, 'El catálogo indica además «250 c/u».', 0, 3890, 0, 13, 'assets/img/productos/dsc-002.webp'),
('DSC-003', 'Agua de bidón 20 lts', NULL, NULL, 0, 1500, 0, 13, 'assets/img/productos/dsc-003.webp'),
('DSC-004', 'Papel alusa 15 mt c/prepicado', 'Aluplast', NULL, 0, 990, 0, 13, 'assets/img/productos/dsc-004.webp'),
('DSC-005', 'Papel aluminio 4 mts', 'Alufoil', NULL, 0, 990, 0, 13, 'assets/img/productos/dsc-005.webp'),
('DSC-006', 'Hielo 1 kg', 'Premier', NULL, 0, 1000, 0, 13, 'assets/img/productos/dsc-006.webp'),
('DSC-007', 'Carbón premium 2.5 kg', 'Patagonia', NULL, 0, 3200, 0, 13, 'assets/img/productos/dsc-007.webp'),
('BEB-001', 'Monster energy o ultra 473 ml', 'Monster', 'Disponible en energy y ultra.', 0, 1790, 0, 14, 'assets/img/productos/beb-001.webp'),
('BEB-002', 'Score gorilla zero 473 ml', 'Score', NULL, 0, 1550, 0, 14, 'assets/img/productos/beb-002.webp'),
('BEB-003', 'Jugo sabores 252 ml', 'Kapo', NULL, 0, 450, 0, 14, 'assets/img/productos/beb-003.webp'),
('BEB-004', 'Score original o gorilla 473 ml', 'Score', 'Disponible en original y gorilla.', 0, 1500, 0, 14, 'assets/img/productos/beb-004.webp'),
('BEB-005', 'Red Bull energy drink', 'Red Bull', NULL, 0, 1700, 0, 14, 'assets/img/productos/beb-005.webp'),
('BEB-006', 'Red Bull sugar free', 'Red Bull', NULL, 0, 1800, 0, 14, 'assets/img/productos/beb-006.webp'),
('BEB-007', 'Powerade 600 ml', 'Powerade', NULL, 0, 1100, 0, 14, 'assets/img/productos/beb-007.webp'),
('BEB-008', 'Gatorade cool blue o frutas tropicales 750 ml', 'Gatorade', 'Disponible en cool blue y frutas tropicales.', 0, 1200, 0, 14, 'assets/img/productos/beb-008.webp'),
('REG-001', 'Billetera eco cuero Universidad de Chile', NULL, NULL, 0, 14500, 0, 15, 'assets/img/productos/reg-001.webp'),
('REG-002', 'Billetera eco cuero Colo Colo', NULL, NULL, 0, 14500, 0, 15, 'assets/img/productos/reg-002.webp'),
('REG-003', 'Bandana cuello azul Universidad de Chile', NULL, NULL, 0, 6900, 0, 15, 'assets/img/productos/reg-003.webp'),
('REG-004', 'Llavero abridor grande Colo Colo', NULL, NULL, 0, 5500, 0, 15, 'assets/img/productos/reg-004.webp'),
('REG-005', 'Set de cartas U de Chile', NULL, NULL, 0, 9500, 0, 15, 'assets/img/productos/reg-005.webp'),
('REG-006', 'Llavero abridor grande Universidad de Chile', NULL, NULL, 0, 5500, 0, 15, 'assets/img/productos/reg-006.webp'),
('REG-007', 'Caja de pañuelos desechables Hello Kitty / Kuromi', NULL, NULL, 0, 3200, 0, 15, 'assets/img/productos/reg-007.webp'),
('REG-008', 'Toallas húmedas Hello Kitty / Kuromi 25 unid (cartera)', NULL, NULL, 0, 1500, 0, 15, 'assets/img/productos/reg-008.webp'),
('REG-009', 'Pack 10 pañuelos desechables Hello Kitty / Kuromi', NULL, 'Pack de 10. Suelto: $800 c/u o 2 por $1.500.', 0, 4900, 0, 15, 'assets/img/productos/reg-009.webp'),
('REG-010', 'Set 10 pinches Sanrio', NULL, 'Set de 10. Suelto: $800 c/u o 2 por $1.500.', 0, 6900, 0, 15, 'assets/img/productos/reg-010.webp'),
('REG-011', 'Set de 3 limas Hello Kitty / Kuromi', NULL, NULL, 0, 1500, 0, 15, 'assets/img/productos/reg-011.webp'),
('REG-012', 'Set 4 pinches Sanrio', NULL, NULL, 0, 4900, 0, 15, 'assets/img/productos/reg-012.webp'),
('REG-013', 'Cepillo de pelo Sanrio / Hello Kitty / Kuromi', NULL, NULL, 0, 5900, 0, 15, 'assets/img/productos/reg-013.webp'),
('REG-014', 'Cosmetiquero Hello Kitty', NULL, NULL, 0, 7900, 0, 15, 'assets/img/productos/reg-014.webp'),
('REG-015', 'Espejo glitter redondo Hello Kitty', NULL, NULL, 0, 3900, 0, 15, 'assets/img/productos/reg-015.webp'),
('REG-016', 'Espejo con pedestal Hello Kitty', NULL, NULL, 0, 5900, 0, 15, 'assets/img/productos/reg-016.webp'),
('REG-017', 'Gorro pescador Sanrio niña', NULL, NULL, 0, 6900, 0, 15, 'assets/img/productos/reg-017.webp'),
('REG-018', 'Mouse pad Sanrio', NULL, NULL, 0, 9500, 0, 15, 'assets/img/productos/reg-018.webp'),
('REG-019', 'Organizador de vaso Sanrio', NULL, NULL, 0, 4500, 0, 15, 'assets/img/productos/reg-019.webp'),
('REG-020', 'Set 12 plumones delgados Disney', NULL, NULL, 0, 2900, 0, 15, 'assets/img/productos/reg-020.webp'),
('REG-021', 'Cosmetiquero redondo Hello Kitty / Kuromi pequeño', NULL, 'Oferta: set de los 3 tamaños a $28.500.', 0, 7800, 0, 15, 'assets/img/productos/reg-021.webp'),
('REG-022', 'Cosmetiquero redondo Hello Kitty / Kuromi mediano', NULL, 'Oferta: set de los 3 tamaños a $28.500.', 0, 9800, 0, 15, 'assets/img/productos/reg-021.webp'),
('REG-023', 'Cosmetiquero redondo Hello Kitty / Kuromi grande', NULL, 'Oferta: set de los 3 tamaños a $28.500.', 0, 11800, 0, 15, 'assets/img/productos/reg-021.webp'),
('BAZ-001', 'Lapicera azul o negra (unidad)', 'BIC', 'Disponible en azul y negra.', 0, 300, 0, 16, 'assets/img/productos/baz-001.webp'),
('BAZ-002', 'Pilas 2A o 3A pack 2 unidades', 'Duracell', NULL, 0, 1990, 0, 16, 'assets/img/productos/baz-002.webp');


-- ============================================================================
--  DATOS  -  Parte B
-- ============================================================================

-- Las 6 bodegas descritas en la entrevista (D2 y R7)
INSERT INTO bodegas (nombre, centro_negocio, descripcion, descuenta_en_venta) VALUES
('Bodega 1 MIA', 'MIA', 'Insumos y productos para prestación de servicios y venta en MIA: insumos corporales, faciales, capilares y desechables. No rebaja stock al vender; sí al hacer salida de consumo interno o traspaso a la bodega 3.', 0),
('Bodega 2 MIA', 'MIA', 'Insumos y productos de aseo e higiene de MIA: agua destilada, jabón enzimático, jabón líquido, detergente, confort y nova. Rebaja stock al hacer salida de consumo interno.', 0),
('Bodega 3 Exhibidor MIA', 'MIA', 'Productos en exhibidor para venta al público: aceites capilares, máscara de pestaña, shampoo y acondicionador. SÍ rebaja stock al procesar una venta.', 1),
('Bodega 4 NIZAR Azotea', 'NIZAR', 'Papelería y desechables, ubicada en el entretecho: papel higiénico, toalla de papel, papel interfoliado, sabanilla prepicada, palos de escoba. Rebaja stock al hacer traspaso a Sala de venta.', 0),
('Bodega 5 NIZAR Trasera', 'NIZAR', 'Productos de mayor peso, cerrada detrás de la sala de venta: detergentes, antigrasa, limpia piso, quix, lavalozas, todo de 5 lts. Rebaja stock al hacer traspaso a Sala de venta.', 0),
('Bodega 6 NIZAR Sala de venta', 'NIZAR', 'Donde están los productos en exhibición para vender, en todos los tamaños. Las ventas descuentan stock automáticamente solo de esta bodega (su stock está en productos.stock).', 1);

-- Comisiones por medio de pago (entrevista D6)
INSERT INTO medios_pago (centro_negocio, nombre, comision_pct, nota) VALUES
('NIZAR', 'Efectivo', 0.0, NULL),
('NIZAR', 'Transferencia', 0.0, NULL),
('NIZAR', 'Débito', 1.49, 'Máquina Redcompra: comisión fija de 1,49% sobre la venta total (entrevista D6)'),
('NIZAR', 'Crédito', 1.49, 'Máquina Redcompra: comisión fija de 1,49% sobre la venta total (entrevista D6)'),
('NIZAR', 'Link de pago', 3.19, 'POR CONFIRMAR con el dueño: la entrevista solo entrega esta tasa para MIA'),
('MIA', 'Efectivo', 0.0, NULL),
('MIA', 'Transferencia', 0.0, NULL),
('MIA', 'Débito (Point Transbank)', 2.19, NULL),
('MIA', 'Crédito (Point Transbank)', 2.69, NULL),
('MIA', 'Tarjeta prepago (Point Transbank)', 2.19, NULL),
('MIA', 'Link de pago crédito', 3.19, NULL),
('MIA', 'Link de pago débito', 3.19, NULL),
('MIA', 'Dinero en Mercado Pago', 3.19, NULL);

-- Promociones y precios por cantidad que aparecen en el catálogo (páginas 2, 16, 20 y 22)
INSERT INTO promociones (titulo, descripcion, cantidad, precio_promo, modo, id_producto, imagen, destacada) VALUES
('Cloro gel tradicional o lavanda 900 ml JJ', '2 unidades por $2.000', 2, 2000, 'Pack', 16, 'assets/img/productos/clo-007.webp', 1),
('Pack shampoo y acondicionador Luminous 340 ml Sedal', 'Shampoo + acondicionador por $5.000', 2, 5000, 'Pack', NULL, 'assets/img/productos/promo-02.webp', 1),
('Trapero húmedo 10 unid La Oferta', '2 unidades por $3.000', 2, 3000, 'Pack', 60, 'assets/img/productos/pli-001.webp', 1),
('Paños multiuso amarillo 38x38', '3 unidades por $1.000', 3, 1000, 'Pack', 73, 'assets/img/productos/ase-005.webp', 1),
('Toallas húmedas 100 unid Emubaby', '2 unidades por $2.000', 2, 2000, 'Pack', 31, 'assets/img/productos/tpa-005.webp', 1),
('Toallas de papel dobladas Elite 200 un', 'Desde 3 unidades, $1.800 cada una', 3, 1800, 'Por unidad', 107, 'assets/img/productos/hys-006.webp', 0),
('Pack 10 pañuelos Hello Kitty / Kuromi', 'Suelto $800 c/u o 2 por $1.500', 2, 1500, 'Pack', 131, 'assets/img/productos/reg-009.webp', 0),
('Set 10 pinches Sanrio', 'Suelto $800 c/u o 2 por $1.500', 2, 1500, 'Pack', 132, 'assets/img/productos/reg-010.webp', 0),
('Set de 3 cosmetiqueros Hello Kitty / Kuromi', 'Los 3 tamaños (pequeño, mediano y grande) por $28.500', 3, 28500, 'Pack', NULL, 'assets/img/productos/reg-021.webp', 1);

-- Servicios de impresión, fotocopias, escáner y plastificado (página 23)
INSERT INTO servicios (tipo, nombre, detalle, precio, unidad) VALUES
('Impresión', 'Impresión blanco y negro (texto)', NULL, 200, 'por hoja'),
('Impresión', 'Impresión a color (texto)', NULL, 300, 'por hoja'),
('Impresión', 'Impresión a color (imágenes)', NULL, 500, 'por hoja'),
('Impresión', 'Impresión foto brillo A4', 'Con o sin adhesivo.', 1500, 'por hoja A4'),
('Impresión', 'Impresión adhesivo sin brillo A4', NULL, 1000, 'por hoja A4'),
('Fotocopia', 'Fotocopia blanco y negro', NULL, 200, 'por hoja'),
('Fotocopia', 'Fotocopia a color', NULL, 300, 'por hoja'),
('Escáner', 'Escáner', NULL, 500, 'por archivo'),
('Plastificado', 'Plastificado tamaño carnet', NULL, 500, 'por unidad'),
('Plastificado', 'Plastificado 1/2 carta', NULL, 700, 'por unidad'),
('Plastificado', 'Plastificado carta', NULL, 1000, 'por unidad'),
('Plastificado', 'Plastificado oficio', NULL, 1200, 'por unidad');


-- ============================================================================
--  PARTE C  -  VISTAS (reportes que pidió el dueño en la entrevista D5 y D6)
--  Todas usan IVA 19 %: neto = precio con IVA / 1,19
-- ============================================================================

-- Margen por producto: neto de venta - costo neto (D6)
CREATE VIEW v_productos_margen AS
SELECT p.id_producto, p.codigo, p.nombre, c.nombre AS categoria,
       p.precio_costo,
       p.precio_venta,
       ROUND(p.precio_venta / 1.19)                      AS precio_neto,
       ROUND(p.precio_venta / 1.19) - p.precio_costo     AS margen_neto,
       CASE WHEN p.precio_costo > 0 AND p.precio_venta > 0
            THEN ROUND((ROUND(p.precio_venta / 1.19) - p.precio_costo) * 100
                       / ROUND(p.precio_venta / 1.19), 1) END AS margen_pct,
       p.stock, p.activo
FROM productos p
JOIN categorias c ON c.id_categoria = p.id_categoria;

-- Una fila por línea de venta EMITIDA (las anuladas no cuentan) con venta neta, costo neto y utilidad (sin comisión)
CREATE VIEW v_utilidad_ventas AS
SELECT v.id_venta, v.fecha, DATE_FORMAT(v.fecha, '%Y-%m') AS periodo, m.nombre AS metodo_pago, v.id_medio_pago,
       d.id_detalle, d.id_producto, p.nombre AS producto, d.cantidad,
       d.cantidad * d.precio_unitario - d.descuento                    AS venta_bruta,
       ROUND((d.cantidad * d.precio_unitario - d.descuento) / 1.19)     AS venta_neta,
       d.cantidad * d.costo_unitario                                   AS costo_neto,
       ROUND((d.cantidad * d.precio_unitario - d.descuento) / 1.19)
           - d.cantidad * d.costo_unitario                             AS utilidad_neta
FROM detalle_venta d
JOIN ventas      v ON v.id_venta       = d.id_venta AND v.estado = 'Emitida'
JOIN medios_pago m ON m.id_medio_pago  = v.id_medio_pago
JOIN productos   p ON p.id_producto    = d.id_producto;

-- Kardex con saldo acumulado por producto y bodega (entrevista C3, punto 5)
CREATE VIEW v_kardex AS
SELECT m.id_movimiento, m.id_producto, p.codigo, p.nombre AS producto,
       b.nombre AS bodega, m.fecha, m.tipo, m.entrada, m.salida,
       SUM(m.entrada - m.salida) OVER (PARTITION BY m.id_producto, m.id_bodega
                                       ORDER BY m.fecha, m.id_movimiento) AS saldo,
       m.costo_unitario_neto, m.valor_unitario_venta, m.centro_destino, m.observacion
FROM movimientos_inventario m
JOIN productos p ON p.id_producto = m.id_producto
JOIN bodegas   b ON b.id_bodega   = m.id_bodega;

-- Compras con su total neto, IVA (19 %) y total pagado, calculados desde las líneas
CREATE VIEW v_compras AS
SELECT c.id_compra, c.fecha, c.tipo_documento, c.numero_documento,
       pr.id_proveedor, pr.nombre AS proveedor, pr.rut AS rut_proveedor,
       e.nombre AS empleado, c.observacion,
       COUNT(d.id_detalle_compra)                                   AS lineas,
       COALESCE(SUM(d.cantidad * d.costo_unitario_neto), 0)         AS neto,
       ROUND(COALESCE(SUM(d.cantidad * d.costo_unitario_neto), 0) * 0.19)  AS iva,
       COALESCE(SUM(d.cantidad * d.costo_unitario_neto), 0)
         + ROUND(COALESCE(SUM(d.cantidad * d.costo_unitario_neto), 0) * 0.19) AS total
FROM compras c
JOIN proveedores pr ON pr.id_proveedor = c.id_proveedor
JOIN empleados   e  ON e.id_empleado   = c.id_empleado
LEFT JOIN detalle_compra d ON d.id_compra = c.id_compra
GROUP BY c.id_compra, c.fecha, c.tipo_documento, c.numero_documento,
         pr.id_proveedor, pr.nombre, pr.rut, e.nombre, c.observacion;
