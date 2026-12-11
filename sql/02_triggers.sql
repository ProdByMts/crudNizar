-- ============================================================================
--  02_triggers.sql  -  TRIGGERS de Distribuidora NIZAR  (4 triggers)
--  Importar DESPUÉS de 01_distribuidora_nizar.sql.
--
--  Un trigger es código que la base de datos ejecuta SOLA cuando alguien inserta, modifica
--  o borra una fila. Sirven para que las reglas del negocio se cumplan siempre, sin importar
--  si el cambio viene de la página, de phpMyAdmin o de otro programa.
--
--  GRUPO 1  Escriben en OTRAS tablas (sin IF):
--     T1  trg_detalle_venta_ai   AFTER INSERT  detalle_venta  ->  productos + movimientos_inventario + ventas
--     T2  trg_detalle_compra_ai  AFTER INSERT  detalle_compra ->  productos + movimientos_inventario
--  GRUPO 2  Validan con IF / ELSEIF (solo leen; lo único que escriben es la fila NEW):
--     T3  trg_detalle_venta_bi   BEFORE INSERT detalle_venta  ->  stock, producto activo, descuento, costo
--     T4  trg_ventas_bu          BEFORE UPDATE ventas         ->  anulación con motivo y venta anulada inmutable
--
--  Ningún trigger cuenta en los dos grupos: los del grupo 1 no tienen IF y los del grupo 2
--  no escriben en otras tablas.
-- ============================================================================
USE distribuidora_nizar;
SET NAMES utf8mb4;

DROP TRIGGER IF EXISTS trg_detalle_venta_ai;
DROP TRIGGER IF EXISTS trg_detalle_compra_ai;
DROP TRIGGER IF EXISTS trg_detalle_venta_bi;
DROP TRIGGER IF EXISTS trg_ventas_bu;

DELIMITER $$

-- ----------------------------------------------------------------------------
--  T1  Al registrar una línea de venta:
--      (1) descuenta el stock de la SALA DE VENTA (productos.stock)         [tabla productos]
--      (2) deja la salida en el kardex, con su costo y precio                [tabla movimientos_inventario]
--      (3) suma la línea (cantidad x precio - descuento) al total de la venta [tabla ventas]
--  Por qué: el dueño pidió que "las ventas descuenten stock automáticamente solo de la
--  sala de venta" (entrevista D2) y llevar kardex (C3). Así nadie puede olvidarse de hacerlo.
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_detalle_venta_ai
AFTER INSERT ON detalle_venta
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock = stock - NEW.cantidad
     WHERE id_producto = NEW.id_producto;

    INSERT INTO movimientos_inventario
           (id_producto, id_bodega, fecha, tipo, salida, costo_unitario_neto, valor_unitario_venta,
            id_empleado, id_venta, observacion)
    SELECT NEW.id_producto, b.id_bodega, v.fecha, 'Venta', NEW.cantidad, NEW.costo_unitario,
           NEW.precio_unitario, v.id_empleado, NEW.id_venta, CONCAT('Venta #', NEW.id_venta)
      FROM ventas v
      JOIN bodegas b ON b.centro_negocio = 'NIZAR' AND b.descuenta_en_venta = 1
     WHERE v.id_venta = NEW.id_venta;

    UPDATE ventas
       SET total = total + (NEW.cantidad * NEW.precio_unitario - NEW.descuento)
     WHERE id_venta = NEW.id_venta;
END$$

-- ----------------------------------------------------------------------------
--  T2  Al registrar una línea de compra:
--      (1) suma las unidades al stock de la sala de venta y deja el último costo neto
--          como precio_costo del producto                                   [tabla productos]
--      (2) deja la entrada en el kardex, con el N° de documento             [tabla movimientos_inventario]
--  Por qué: el costo de cada producto sale de la factura de compra (entrevista D6), y el
--  margen de ganancia depende de que ese costo esté al día.
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_detalle_compra_ai
AFTER INSERT ON detalle_compra
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock        = stock + NEW.cantidad,
           precio_costo = NEW.costo_unitario_neto
     WHERE id_producto = NEW.id_producto;

    INSERT INTO movimientos_inventario
           (id_producto, id_bodega, fecha, tipo, entrada, costo_unitario_neto,
            id_empleado, id_compra, observacion)
    SELECT NEW.id_producto, b.id_bodega, TIMESTAMP(c.fecha, CURTIME()), 'Compra', NEW.cantidad,
           NEW.costo_unitario_neto, c.id_empleado, NEW.id_compra,
           CONCAT(c.tipo_documento, ' ', c.numero_documento)
      FROM compras c
      JOIN bodegas b ON b.centro_negocio = 'NIZAR' AND b.descuenta_en_venta = 1
     WHERE c.id_compra = NEW.id_compra;
END$$

-- ----------------------------------------------------------------------------
--  T3  ANTES de insertar una línea de venta, valida con IF / ELSEIF:
--        - la venta no esté anulada
--        - el producto esté visible (activo)
--        - haya stock suficiente en la sala de venta
--        - el descuento no supere el valor de la línea
--      y congela el costo neto vigente del producto en la línea (costo_unitario),
--      para que la ganancia histórica no cambie si después sube el costo (entrevista D6).
--  Por qué: es el último filtro. Aunque alguien se salte la página, la base no deja vender
--  lo que no hay ni dar descuentos mayores al producto.
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_detalle_venta_bi
BEFORE INSERT ON detalle_venta
FOR EACH ROW
BEGIN
    DECLARE v_stock  INT;
    DECLARE v_activo TINYINT;
    DECLARE v_costo  INT;
    DECLARE v_estado VARCHAR(10);
    DECLARE v_mensaje VARCHAR(128);

    SELECT stock, activo, precio_costo INTO v_stock, v_activo, v_costo
      FROM productos WHERE id_producto = NEW.id_producto;
    SELECT estado INTO v_estado FROM ventas WHERE id_venta = NEW.id_venta;

    IF v_estado = 'Anulada' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No se pueden agregar productos a una venta anulada.';
    ELSEIF v_activo = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto está oculto del catálogo y no se puede vender.';
    ELSEIF NEW.cantidad > v_stock THEN
        SET v_mensaje = CONCAT('Stock insuficiente en sala de venta: quedan ', v_stock, ' unidad(es).');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_mensaje;   -- MariaDB exige una variable (no CONCAT) aquí
    ELSEIF NEW.descuento > NEW.cantidad * NEW.precio_unitario THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El descuento no puede ser mayor al valor de la línea.';
    END IF;

    IF NEW.costo_unitario = 0 THEN
        SET NEW.costo_unitario = v_costo;
    END IF;
END$$

-- ----------------------------------------------------------------------------
--  T4  ANTES de modificar una venta, valida con IF / ELSEIF:
--        - una venta ya anulada no se puede volver a tocar
--        - para anularla hay que escribir un motivo (mínimo 5 letras)
--        - al anular, registra la fecha y hora exactas de la anulación
--  Por qué: las ventas no se borran (se perdería el historial y el kardex). Anularlas
--  deja huella: quién, cuándo y por qué. El resto lo hace sp_anular_venta.
-- ----------------------------------------------------------------------------
CREATE TRIGGER trg_ventas_bu
BEFORE UPDATE ON ventas
FOR EACH ROW
BEGIN
    IF OLD.estado = 'Anulada' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una venta anulada no se puede modificar.';
    ELSEIF NEW.estado = 'Anulada'
           AND (NEW.motivo_anulacion IS NULL OR CHAR_LENGTH(TRIM(NEW.motivo_anulacion)) < 5) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Debes escribir el motivo de la anulación (mínimo 5 letras).';
    ELSEIF NEW.estado = 'Anulada' THEN
        SET NEW.fecha_anulacion = NOW();
    END IF;
END$$

DELIMITER ;
