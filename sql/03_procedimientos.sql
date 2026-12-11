-- ============================================================================
--  03_procedimientos.sql  -  PROCEDIMIENTOS ALMACENADOS de Distribuidora NIZAR  (6)
--  Importar DESPUÉS de 02_triggers.sql.
--
--  Un procedimiento almacenado es una "función" guardada dentro de la base de datos: PHP
--  la llama con CALL nombre(...). Ventaja: la regla de negocio vive en UN solo lugar y
--  PHP no puede saltársela armando el INSERT a mano.
--
--  Quién los llama (todos desde PHP, con PDO):
--     sp_crear_venta          ventas.php        al confirmar el carrito del punto de venta
--     sp_agregar_linea_venta  ventas.php        una vez por cada producto del carrito
--     sp_anular_venta         ventas.php        botón "Anular venta" (solo Administrador)
--     sp_crear_compra         compras.php       al guardar una compra a proveedor
--     sp_agregar_linea_compra compras.php       una vez por cada producto de la compra
--     sp_resumen_ventas       panel.php         tarjetas y tabla del panel del Administrador
--
--  Los errores de negocio se avisan con SIGNAL SQLSTATE '45000'. PHP los captura (PDOException)
--  y muestra el mensaje al usuario. Los mensajes miden menos de 128 caracteres (límite de MySQL).
-- ============================================================================
USE distribuidora_nizar;
SET NAMES utf8mb4;

DROP PROCEDURE IF EXISTS sp_crear_venta;
DROP PROCEDURE IF EXISTS sp_agregar_linea_venta;
DROP PROCEDURE IF EXISTS sp_anular_venta;
DROP PROCEDURE IF EXISTS sp_crear_compra;
DROP PROCEDURE IF EXISTS sp_agregar_linea_compra;
DROP PROCEDURE IF EXISTS sp_resumen_ventas;

DELIMITER $$

-- ----------------------------------------------------------------------------
--  sp_crear_venta: crea la cabecera de una venta (con total 0) y devuelve su id.
--  Valida cliente, documento y medio de pago. Regla del SII: una FACTURA exige un cliente
--  con RUT, así que no se puede emitir al "cliente mostrador" (RUT genérico 66.666.666-6).
--  p_fecha puede ir NULL (= ahora); solo la usa el script de datos demo para fechas pasadas.
-- ----------------------------------------------------------------------------
CREATE PROCEDURE sp_crear_venta(
    IN  p_id_cliente     INT,
    IN  p_id_empleado    INT,
    IN  p_id_medio_pago  INT,
    IN  p_tipo_documento VARCHAR(20),
    IN  p_fecha          DATETIME,
    OUT p_id_venta       INT
)
BEGIN
    DECLARE v_rut_cliente VARCHAR(12);

    SELECT rut INTO v_rut_cliente FROM clientes WHERE id_cliente = p_id_cliente;

    IF v_rut_cliente IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cliente elegido no existe.';
    ELSEIF NOT EXISTS (SELECT 1 FROM empleados WHERE id_empleado = p_id_empleado AND activo = 1) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El vendedor no existe o está desactivado.';
    ELSEIF NOT EXISTS (SELECT 1 FROM medios_pago WHERE id_medio_pago = p_id_medio_pago AND centro_negocio = 'NIZAR') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El medio de pago no es válido para NIZAR.';
    ELSEIF p_tipo_documento NOT IN ('Boleta', 'Factura', 'Sin documento') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo de documento no es válido.';
    ELSEIF p_tipo_documento = 'Factura' AND v_rut_cliente = '66.666.666-6' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Para emitir factura elige un cliente con RUT (no el cliente mostrador).';
    END IF;

    INSERT INTO ventas (id_cliente, id_empleado, id_medio_pago, fecha, tipo_documento)
    VALUES (p_id_cliente, p_id_empleado, p_id_medio_pago, COALESCE(p_fecha, NOW()), p_tipo_documento);

    SET p_id_venta = LAST_INSERT_ID();
END$$

-- ----------------------------------------------------------------------------
--  sp_agregar_linea_venta: agrega UN producto a una venta. El PRECIO lo toma de la base
--  (productos.precio_venta), nunca del navegador: nadie puede venderse algo más barato
--  editando el formulario. El resto (stock, kardex, total, costo) lo hacen los triggers T3 y T1.
-- ----------------------------------------------------------------------------
CREATE PROCEDURE sp_agregar_linea_venta(
    IN p_id_venta    INT,
    IN p_id_producto INT,
    IN p_cantidad    INT,
    IN p_descuento   INT
)
BEGIN
    DECLARE v_precio INT;

    SELECT precio_venta INTO v_precio FROM productos WHERE id_producto = p_id_producto;

    IF v_precio IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Uno de los productos del carrito no existe.';
    ELSEIF p_cantidad IS NULL OR p_cantidad < 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad de cada producto debe ser al menos 1.';
    ELSEIF v_precio = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un producto no tiene precio de venta cargado.';
    ELSEIF COALESCE(p_descuento, 0) < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El descuento no puede ser negativo.';
    END IF;

    INSERT INTO detalle_venta (id_venta, id_producto, cantidad, precio_unitario, descuento, costo_unitario)
    VALUES (p_id_venta, p_id_producto, p_cantidad, v_precio, COALESCE(p_descuento, 0), 0);
END$$

-- ----------------------------------------------------------------------------
--  sp_anular_venta: anula una venta emitida. En una sola operación:
--    1) marca la venta como Anulada con su motivo (el trigger T4 valida el motivo y pone la fecha)
--    2) devuelve las unidades al stock de la sala de venta
--    3) deja la entrada "Anulación de venta" en el kardex
--  PHP la llama dentro de una transacción: si algo falla, no queda nada a medias.
-- ----------------------------------------------------------------------------
CREATE PROCEDURE sp_anular_venta(
    IN p_id_venta    INT,
    IN p_id_empleado INT,
    IN p_motivo      VARCHAR(200)
)
BEGIN
    DECLARE v_estado VARCHAR(10);

    SELECT estado INTO v_estado FROM ventas WHERE id_venta = p_id_venta FOR UPDATE;

    IF v_estado IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La venta que quieres anular no existe.';
    ELSEIF v_estado = 'Anulada' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Esa venta ya estaba anulada.';
    END IF;

    UPDATE ventas
       SET estado = 'Anulada', motivo_anulacion = TRIM(p_motivo)
     WHERE id_venta = p_id_venta;

    UPDATE productos p
      JOIN (SELECT id_producto, SUM(cantidad) AS cantidad
              FROM detalle_venta WHERE id_venta = p_id_venta GROUP BY id_producto) x
        ON x.id_producto = p.id_producto
       SET p.stock = p.stock + x.cantidad;

    INSERT INTO movimientos_inventario
           (id_producto, id_bodega, fecha, tipo, entrada, costo_unitario_neto, valor_unitario_venta,
            id_empleado, id_venta, observacion)
    SELECT d.id_producto, b.id_bodega, NOW(), 'Anulación de venta', d.cantidad, d.costo_unitario,
           d.precio_unitario, p_id_empleado, p_id_venta, CONCAT('Anulación de la venta #', p_id_venta)
      FROM detalle_venta d
      JOIN bodegas b ON b.centro_negocio = 'NIZAR' AND b.descuenta_en_venta = 1
     WHERE d.id_venta = p_id_venta;
END$$

-- ----------------------------------------------------------------------------
--  sp_crear_compra: crea la cabecera de una compra a proveedor y devuelve su id.
--  Valida proveedor, fecha (no futura) y que el documento no esté repetido
--  (el mismo proveedor no puede tener dos facturas con el mismo número).
-- ----------------------------------------------------------------------------
CREATE PROCEDURE sp_crear_compra(
    IN  p_id_proveedor     INT,
    IN  p_id_empleado      INT,
    IN  p_fecha            DATE,
    IN  p_tipo_documento   VARCHAR(20),
    IN  p_numero_documento VARCHAR(20),
    IN  p_observacion      VARCHAR(200),
    OUT p_id_compra        INT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM proveedores WHERE id_proveedor = p_id_proveedor) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El proveedor elegido no existe.';
    ELSEIF p_fecha IS NULL OR p_fecha > CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La fecha de la compra no puede estar vacía ni ser futura.';
    ELSEIF p_tipo_documento NOT IN ('Factura', 'Boleta', 'Guía de despacho') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo de documento no es válido.';
    ELSEIF EXISTS (SELECT 1 FROM compras
                    WHERE id_proveedor = p_id_proveedor AND tipo_documento = p_tipo_documento
                      AND numero_documento = p_numero_documento) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ese proveedor ya tiene registrado un documento con ese número.';
    END IF;

    INSERT INTO compras (id_proveedor, id_empleado, fecha, tipo_documento, numero_documento, observacion)
    VALUES (p_id_proveedor, p_id_empleado, p_fecha, p_tipo_documento, p_numero_documento, NULLIF(TRIM(p_observacion), ''));

    SET p_id_compra = LAST_INSERT_ID();
END$$

-- ----------------------------------------------------------------------------
--  sp_agregar_linea_compra: agrega UN producto a una compra. El trigger T2 suma el stock,
--  actualiza el costo del producto y deja la entrada en el kardex.
-- ----------------------------------------------------------------------------
CREATE PROCEDURE sp_agregar_linea_compra(
    IN p_id_compra   INT,
    IN p_id_producto INT,
    IN p_cantidad    INT,
    IN p_costo_neto  INT
)
BEGIN
    IF NOT EXISTS (SELECT 1 FROM productos WHERE id_producto = p_id_producto) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Uno de los productos de la compra no existe.';
    ELSEIF p_cantidad IS NULL OR p_cantidad < 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad de cada producto debe ser al menos 1.';
    ELSEIF p_costo_neto IS NULL OR p_costo_neto < 1 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El costo neto de cada producto debe ser mayor que 0.';
    END IF;

    INSERT INTO detalle_compra (id_compra, id_producto, cantidad, costo_unitario_neto)
    VALUES (p_id_compra, p_id_producto, p_cantidad, p_costo_neto);
END$$

-- ----------------------------------------------------------------------------
--  sp_resumen_ventas: reporte del dueño (entrevista D6): por medio de pago, cuántas ventas,
--  cuánto se vendió, cuánto costó, la utilidad neta y la UTILIDAD REAL (descontando la
--  comisión que cobra el medio de pago). Solo cuenta ventas Emitidas del rango de fechas.
--  Devuelve una tabla de resultados; PHP la lee con fetchAll().
-- ----------------------------------------------------------------------------
CREATE PROCEDURE sp_resumen_ventas(IN p_desde DATE, IN p_hasta DATE)
BEGIN
    SELECT m.nombre                                              AS medio_pago,
           COUNT(DISTINCT u.id_venta)                            AS ventas,
           SUM(u.venta_bruta)                                    AS total_bruto,
           SUM(u.venta_neta)                                     AS venta_neta,
           SUM(u.costo_neto)                                     AS costo_neto,
           SUM(u.utilidad_neta)                                  AS utilidad_neta,
           ROUND(SUM(u.venta_bruta) * m.comision_pct / 100)      AS comision,
           SUM(u.utilidad_neta) - ROUND(SUM(u.venta_bruta) * m.comision_pct / 100) AS utilidad_real
      FROM v_utilidad_ventas u
      JOIN medios_pago m ON m.id_medio_pago = u.id_medio_pago
     WHERE u.fecha >= p_desde AND u.fecha < DATE_ADD(p_hasta, INTERVAL 1 DAY)
     GROUP BY m.id_medio_pago, m.nombre, m.comision_pct
     ORDER BY total_bruto DESC;
END$$

DELIMITER ;
