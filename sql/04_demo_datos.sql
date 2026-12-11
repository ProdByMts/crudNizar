-- ============================================================================
--  04_demo_datos.sql  -  DATOS DE DEMOSTRACIÓN  (TODO FICTICIO)  -  Distribuidora NIZAR
--  Importar DESPUÉS de 03_procedimientos.sql, solo para probar y para la demostración.
--
--  Qué hace:
--    1. Inventa un costo neto para cada producto (~68 % del precio neto de venta) y un stock
--       inicial. NO son los costos reales de NIZAR: el catálogo en PDF no los trae.
--    2. Registra dos compras y diez ventas LLAMANDO A LOS PROCEDIMIENTOS ALMACENADOS
--       (sp_crear_compra, sp_agregar_linea_compra, sp_crear_venta, sp_agregar_linea_venta).
--       Los triggers hacen solos el stock, el kardex y el total de cada venta.
--    3. Anula una venta con sp_anular_venta y registra un consumo interno hacia MIA.
--  Las fechas son relativas a HOY (hace 37 días, hace 1 día...), así el panel siempre
--  muestra datos recientes. Para partir limpio, vuelve a importar 01, 02 y 03.
-- ============================================================================
USE distribuidora_nizar;
SET NAMES utf8mb4;

-- 1. Costos y stock inventados -------------------------------------------------
UPDATE productos
   SET precio_costo = ROUND(precio_venta / 1.19 * 0.68),
       stock        = 20 + MOD(id_producto * 7, 35);

-- Unos pocos productos con poco stock, para que el panel muestre el aviso de "Stock bajo"
UPDATE productos SET stock = 2 + MOD(id_producto, 6) WHERE codigo IN ('PHI-005', 'DET-004', 'ASE-006', 'LAV-002');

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
SELECT id_producto, 6, DATE_SUB(NOW(), INTERVAL 45 DAY), 'Stock inicial', stock, precio_costo, 1, 'Conteo inicial (demo)'
  FROM productos;
INSERT INTO movimientos_inventario (id_producto, id_bodega, fecha, tipo, entrada, costo_unitario_neto, id_empleado, observacion)
SELECT sb.id_producto, sb.id_bodega, DATE_SUB(NOW(), INTERVAL 45 DAY), 'Stock inicial', sb.cantidad, p.precio_costo, 1, 'Conteo inicial (demo)'
  FROM stock_bodega sb JOIN productos p ON p.id_producto = sb.id_producto;

-- 3. Proveedores ---------------------------------------------------------------
INSERT INTO proveedores (rut, nombre, canal_compra, telefono, correo, direccion) VALUES
('76.111.222-3', 'Mayorista Papelera del Norte SpA (demo)', 'Proveedor local', '+56 51 2200011', 'ventas@papelnorte.example', 'La Serena'),
('77.333.444-5', 'Distribuidora Online Chile Ltda. (demo)', 'Internet',        NULL,              'contacto@distonline.example', NULL);

-- 4. Compras (trigger T2: suma stock, actualiza el costo y escribe el kardex) ------------

CALL sp_crear_compra(1, 1, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'Factura', '000451', 'Reposición de papelería, detergente y cloro (demo)', @c1);
CALL sp_agregar_linea_compra(@c1, 19, 10, 7423);   -- PHI-001 Papel higiénico pack 6 rollos 300 mt doble hoja industrial
CALL sp_agregar_linea_compra(@c1, 2, 12, 2572);   -- DET-002 Uniclean concentrado 3 lts
CALL sp_agregar_linea_compra(@c1, 10, 24, 1657);   -- CLO-001 Cloro líquido 5 lts

CALL sp_crear_compra(2, 1, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'Factura', '8812', 'Compra por internet: bolsas y desinfectante (demo)', @c2);
CALL sp_agregar_linea_compra(@c2, 119, 18, 972);   -- BEB-005 Red Bull energy drink
CALL sp_agregar_linea_compra(@c2, 110, 15, 857);   -- DSC-003 Agua de bidón 20 lts

-- 5. Ventas (trigger T3 valida; trigger T1 descuenta stock, escribe el kardex y suma el total) ------
CALL sp_crear_venta(2, 2, 1, 'Boleta', DATE_SUB(NOW(), INTERVAL 37 DAY), @v1);
CALL sp_agregar_linea_venta(@v1, 10, 2, 0);   -- CLO-001 Cloro líquido 5 lts
CALL sp_agregar_linea_venta(@v1, 115, 3, 0);   -- BEB-001 Monster energy o ultra 473 ml

CALL sp_crear_venta(3, 3, 2, 'Factura', DATE_SUB(NOW(), INTERVAL 34 DAY), @v2);
CALL sp_agregar_linea_venta(@v2, 19, 2, 0);   -- PHI-001 Papel higiénico pack 6 rollos 300 mt doble hoja industrial
CALL sp_agregar_linea_venta(@v2, 109, 5, 1000);   -- DSC-002 Vaso plástico rojo 500 cc 25 un

CALL sp_crear_venta(4, 2, 4, 'Factura', DATE_SUB(NOW(), INTERVAL 29 DAY), @v3);
CALL sp_agregar_linea_venta(@v3, 110, 10, 0);   -- DSC-003 Agua de bidón 20 lts
CALL sp_agregar_linea_venta(@v3, 113, 4, 0);   -- DSC-006 Hielo 1 kg
CALL sp_agregar_linea_venta(@v3, 44, 3, 0);   -- LAV-001 Lavalozas 5 lts

CALL sp_crear_venta(5, 3, 3, 'Boleta', DATE_SUB(NOW(), INTERVAL 24 DAY), @v4);
CALL sp_agregar_linea_venta(@v4, 2, 1, 0);   -- DET-002 Uniclean concentrado 3 lts
CALL sp_agregar_linea_venta(@v4, 70, 2, 0);   -- ASE-002 Escobillón colores universal

CALL sp_crear_venta(6, 2, 5, 'Factura', DATE_SUB(NOW(), INTERVAL 19 DAY), @v5);
CALL sp_agregar_linea_venta(@v5, 102, 3, 0);   -- HYS-001 Guantes nitrilo blanco talla L 100 unid
CALL sp_agregar_linea_venta(@v5, 58, 1, 0);   -- JAB-001 Jabón líquido 5 lts manzana / almendra / glicerina
CALL sp_agregar_linea_venta(@v5, 25, 4, 0);   -- PHI-007 Papel higiénico 6 unid 22 mt doble hoja

CALL sp_crear_venta(1, 3, 3, 'Boleta', DATE_SUB(NOW(), INTERVAL 15 DAY), @v6);
CALL sp_agregar_linea_venta(@v6, 119, 2, 0);   -- BEB-005 Red Bull energy drink
CALL sp_agregar_linea_venta(@v6, 117, 4, 0);   -- BEB-003 Jugo sabores 252 ml
CALL sp_agregar_linea_venta(@v6, 32, 3, 0);   -- TPA-006 Pañuelos desechables 10 unid
CALL sp_agregar_linea_venta(@v6, 146, 2, 0);   -- BAZ-001 Lapicera azul o negra (unidad)

CALL sp_crear_venta(7, 2, 1, 'Sin documento', DATE_SUB(NOW(), INTERVAL 8 DAY), @v7);
CALL sp_agregar_linea_venta(@v7, 60, 2, 0);   -- PLI-001 Trapero húmedo floral o lavanda 10 unid
CALL sp_agregar_linea_venta(@v7, 72, 3, 0);   -- ASE-004 Esponja clásica abrasiva

CALL sp_crear_venta(1, 2, 1, 'Boleta', DATE_SUB(NOW(), INTERVAL 5 DAY), @v8);
CALL sp_agregar_linea_venta(@v8, 10, 1, 0);   -- CLO-001 Cloro líquido 5 lts
CALL sp_agregar_linea_venta(@v8, 2, 2, 0);   -- DET-002 Uniclean concentrado 3 lts

CALL sp_crear_venta(2, 3, 3, 'Boleta', DATE_SUB(NOW(), INTERVAL 2 DAY), @v9);
CALL sp_agregar_linea_venta(@v9, 19, 3, 0);   -- PHI-001 Papel higiénico pack 6 rollos 300 mt doble hoja industrial
CALL sp_agregar_linea_venta(@v9, 119, 2, 0);   -- BEB-005 Red Bull energy drink
CALL sp_agregar_linea_venta(@v9, 70, 1, 0);   -- ASE-002 Escobillón colores universal

CALL sp_crear_venta(3, 2, 2, 'Factura', DATE_SUB(NOW(), INTERVAL 1 DAY), @v10);
CALL sp_agregar_linea_venta(@v10, 110, 6, 500);   -- DSC-003 Agua de bidón 20 lts
CALL sp_agregar_linea_venta(@v10, 44, 2, 0);   -- LAV-001 Lavalozas 5 lts

-- 6. Anulación de ejemplo (la venta 8): devuelve el stock y deja la huella en el kardex ------
CALL sp_anular_venta(@v8, 1, 'Cliente se arrepintió antes de retirar los productos (demo)');

-- 7. Consumo interno: NIZAR entrega productos a MIA (entrevista C5, M1 a M3 y T1)
--    Se valoriza al PRECIO de venta (no solo al costo), como pidió el dueño en T1.
INSERT INTO movimientos_inventario (id_producto, id_bodega, fecha, tipo, salida, centro_destino, costo_unitario_neto, valor_unitario_venta, id_empleado, observacion)
SELECT p.id_producto, 6, DATE_SUB(NOW(), INTERVAL 10 DAY), 'Consumo interno', 2, 'MIA', p.precio_costo, ROUND(p.precio_venta / 1.19), 1, 'Abastecimiento mensual de MIA (demo)'
  FROM productos p WHERE p.codigo IN ('JAB-001', 'HYS-001', 'HYS-003', 'TPA-006');
UPDATE productos SET stock = stock - 2 WHERE codigo IN ('JAB-001', 'HYS-001', 'HYS-003', 'TPA-006');
