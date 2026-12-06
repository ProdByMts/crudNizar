-- ============================================================================
--  DATOS DEMO  (TODO FICTICIO)  -  Distribuidora NIZAR
--  Ejecutar DESPUÉS de distribuidora_nizar.sql, solo para probar y para la demostración.
--
--  Qué hace:
--    1. Inventa un costo neto para cada producto (~68 % del precio neto de venta).
--       NO son los costos reales de NIZAR: el catálogo en PDF no los trae.
--    2. Inventa un stock inicial en la sala de venta y en las bodegas 4 y 5.
--    3. Registra una compra, siete ventas y un consumo interno hacia MIA, con su kardex.
--  Para borrar estos datos y partir limpio, vuelve a importar distribuidora_nizar.sql.
-- ============================================================================
USE distribuidora_nizar;
SET NAMES utf8mb4;

-- 1. Costos y stock inventados -------------------------------------------------
UPDATE productos
   SET precio_costo = ROUND(precio_venta / 1.19 * 0.68),
       stock        = 20 + MOD(id_producto * 7, 35);

-- Stock de respaldo: papelería y desechables en la Azotea (bodega 4),
-- productos pesados de 5 lts en la Trasera (bodega 5).
INSERT INTO stock_bodega (id_producto, id_bodega, cantidad)
SELECT p.id_producto, 4, 20 + MOD(p.id_producto * 3, 25)
  FROM productos p JOIN categorias c ON c.id_categoria = p.id_categoria
 WHERE c.nombre IN ('Papel higiénico', 'Toallas de papel y afines', 'Bolsas de basura', 'Higiene y seguridad');

INSERT INTO stock_bodega (id_producto, id_bodega, cantidad)
SELECT p.id_producto, 5, 10 + MOD(p.id_producto * 5, 20)
  FROM productos p JOIN categorias c ON c.id_categoria = p.id_categoria
 WHERE c.nombre IN ('Detergentes', 'Cloros y quitamanchas', 'Lavalozas', 'Limpiadores', 'Jabones');

-- 2. Kardex: stock inicial de la sala de venta (bodega 6) y de las bodegas 4 y 5 -----
INSERT INTO movimientos_inventario (id_producto, id_bodega, fecha, tipo, entrada, costo_unitario_neto, id_empleado, observacion)
SELECT id_producto, 6, '2026-11-01 08:00:00', 'Stock inicial', stock, precio_costo, 1, 'Conteo inicial (demo)'
  FROM productos;
INSERT INTO movimientos_inventario (id_producto, id_bodega, fecha, tipo, entrada, costo_unitario_neto, id_empleado, observacion)
SELECT sb.id_producto, sb.id_bodega, '2026-11-01 08:00:00', 'Stock inicial', sb.cantidad, p.precio_costo, 1, 'Conteo inicial (demo)'
  FROM stock_bodega sb JOIN productos p ON p.id_producto = sb.id_producto;

-- 3. Proveedores y una compra --------------------------------------------------
INSERT INTO proveedores (rut, nombre, canal_compra, telefono, correo, direccion) VALUES
('76.111.222-3', 'Mayorista Papelera del Norte SpA (demo)', 'Proveedor local', '+56 51 2200011', 'ventas@papelnorte.example', 'La Serena'),
('77.333.444-5', 'Distribuidora Online Chile Ltda. (demo)', 'Internet',        NULL,              'contacto@distonline.example', NULL);

INSERT INTO compras (id_proveedor, id_empleado, fecha, tipo_documento, numero_documento, neto, iva, total, observacion)
VALUES (1, 1, '2026-11-12', 'Factura', '000451', 144862, 27524, 172386, 'Reposición de papelería, detergente y cloro (demo)');

INSERT INTO detalle_compra (id_compra, id_producto, cantidad, costo_unitario_neto, total_neto) VALUES
(1, 19, 10, 7423, 74230),  -- PHI-001
(1, 2, 12, 2572, 30864),  -- DET-002
(1, 10, 24, 1657, 39768);  -- CLO-001

INSERT INTO movimientos_inventario (id_producto, id_bodega, fecha, tipo, entrada, costo_unitario_neto, id_empleado, id_compra, observacion)
SELECT dc.id_producto, 6, '2026-11-12 11:00:00', 'Compra', dc.cantidad, dc.costo_unitario_neto, 1, dc.id_compra, 'Factura 000451 (demo)'
  FROM detalle_compra dc WHERE dc.id_compra = 1;
UPDATE productos p JOIN detalle_compra dc ON dc.id_producto = p.id_producto AND dc.id_compra = 1
   SET p.stock = p.stock + dc.cantidad;

-- 4. Ventas de ejemplo ---------------------------------------------------------
INSERT INTO ventas (id_cliente, id_empleado, fecha, metodo_pago, tipo_documento, total) VALUES
(2, 2, '2026-11-02 10:15:00', 'Efectivo', 'Boleta', 11170),
(3, 3, '2026-11-05 12:30:00', 'Transferencia', 'Factura', 44430),
(4, 2, '2026-11-10 09:40:00', 'Crédito', 'Factura', 30970),
(5, 3, '2026-11-15 17:05:00', 'Débito', 'Boleta', 8480),
(6, 2, '2026-11-20 11:20:00', 'Link de pago', 'Factura', 24290),
(1, 3, '2026-11-24 13:10:00', 'Débito', 'Boleta', 6700),
(7, 2, '2026-12-01 16:45:00', 'Efectivo', 'Sin documento', 4600);

INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario, descuento, costo_unitario) VALUES
(1, 10, 2, 2900, 0, 0),  -- CLO-001 Cloro líquido 5 lts
(1, 115, 3, 1790, 0, 0),  -- BEB-001 Monster energy o ultra 473 ml
(2, 19, 2, 12990, 0, 0),  -- PHI-001 Papel higiénico pack 6 rollos 300 mt doble hoja industrial
(2, 109, 5, 3890, 1000, 0),  -- DSC-002 Vaso plástico rojo 500 cc 25 un
(3, 110, 10, 1500, 0, 0),  -- DSC-003 Agua de bidón 20 lts
(3, 113, 4, 1000, 0, 0),  -- DSC-006 Hielo 1 kg
(3, 44, 3, 3990, 0, 0),  -- LAV-001 Lavalozas 5 lts
(4, 2, 1, 4500, 0, 0),  -- DET-002 Uniclean concentrado 3 lts
(4, 70, 2, 1990, 0, 0),  -- ASE-002 Escobillón colores universal
(5, 102, 3, 3980, 0, 0),  -- HYS-001 Guantes nitrilo blanco talla L 100 unid
(5, 58, 1, 5990, 0, 0),  -- JAB-001 Jabón líquido 5 lts manzana / almendra / glicerina
(5, 25, 4, 1590, 0, 0),  -- PHI-007 Papel higiénico 6 unid 22 mt doble hoja
(6, 119, 2, 1700, 0, 0),  -- BEB-005 Red Bull energy drink
(6, 117, 4, 450, 0, 0),  -- BEB-003 Jugo sabores 252 ml
(6, 32, 3, 300, 0, 0),  -- TPA-006 Pañuelos desechables 10 unid
(6, 146, 2, 300, 0, 0),  -- BAZ-001 Lapicera azul o negra (unidad)
(7, 60, 2, 1700, 0, 0),  -- PLI-001 Trapero húmedo floral o lavanda 10 unid
(7, 72, 3, 400, 0, 0);  -- ASE-004 Esponja clásica abrasiva

-- El costo de cada línea se congela con el costo vigente del producto (así la ganancia histórica no cambia si luego sube el costo)
UPDATE detalle_venta d JOIN productos p ON p.id_producto = d.id_producto SET d.costo_unitario = p.precio_costo;

-- Cada venta descuenta stock SOLO de la sala de venta (bodega 6), según la entrevista (D2)
INSERT INTO movimientos_inventario (id_producto, id_bodega, fecha, tipo, salida, costo_unitario_neto, valor_unitario_venta, id_empleado, id_venta, observacion)
SELECT d.id_producto, 6, v.fecha, 'Venta', d.cantidad, d.costo_unitario, d.precio_unitario, v.id_empleado, v.id_venta, CONCAT('Venta #', v.id_venta)
  FROM detalle_venta d JOIN ventas v ON v.id_venta = d.id_venta;
UPDATE productos p
  JOIN (SELECT id_producto, SUM(cantidad) q FROM detalle_venta GROUP BY id_producto) x ON x.id_producto = p.id_producto
   SET p.stock = p.stock - x.q;

-- 5. Consumo interno: NIZAR entrega productos a MIA (entrevista C5, M1 a M3 y T1)
--    Se valoriza al PRECIO de venta (no solo al costo), como pidió el dueño en T1.
INSERT INTO movimientos_inventario (id_producto, id_bodega, fecha, tipo, salida, centro_destino, costo_unitario_neto, valor_unitario_venta, id_empleado, observacion)
SELECT p.id_producto, 6, '2026-11-28 10:00:00', 'Consumo interno', 2, 'MIA', p.precio_costo, ROUND(p.precio_venta / 1.19), 1, 'Abastecimiento mensual de MIA (demo)'
  FROM productos p WHERE p.codigo IN ('JAB-001', 'HYS-001', 'HYS-003', 'TPA-006');
UPDATE productos SET stock = stock - 2 WHERE codigo IN ('JAB-001', 'HYS-001', 'HYS-003', 'TPA-006');
