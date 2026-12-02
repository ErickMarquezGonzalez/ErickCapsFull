USE erickcaps;

DELIMITER //

--===== Verificar existencia =====--
CREATE TRIGGER trg_venta_detalles_validar
BEFORE INSERT ON venta_detalles
FOR EACH ROW
BEGIN
    DECLARE v_existencias INT;
    DECLARE v_nombre VARCHAR(150);
    DECLARE v_mensaje VARCHAR(200);

    SELECT existencias, CONCAT(nombre, ' (', color, ')') INTO v_existencias, v_nombre
    FROM productos WHERE id_producto = NEW.id_producto
    FOR UPDATE;

    IF v_existencias < NEW.cantidad THEN
        SET v_mensaje = CONCAT('No hay suficientes existencias de ', v_nombre);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_mensaje;
    END IF;
END //

--===== Descontar existencia =====--
CREATE TRIGGER trg_venta_detalles_descontar
AFTER INSERT ON venta_detalles
FOR EACH ROW
BEGIN
    UPDATE productos
    SET existencias = existencias - NEW.cantidad
    WHERE id_producto = NEW.id_producto;
END //

--===== Agregar existencia =====--
CREATE TRIGGER trg_compra_detalles_sumar
AFTER INSERT ON compra_detalles
FOR EACH ROW
BEGIN
    UPDATE productos
    SET existencias = existencias + NEW.cantidad
    WHERE id_producto = NEW.id_producto;

    UPDATE compras
    SET total = total + (NEW.cantidad * NEW.costo_unitario)
    WHERE id_compra = NEW.id_compra;
END //

--===== Validar estado =====--
CREATE TRIGGER trg_ventas_validar_estado
BEFORE UPDATE ON ventas
FOR EACH ROW
BEGIN
    IF OLD.estado = 'cancelada' AND NEW.estado <> 'cancelada' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una venta cancelada no puede cambiar de estado';
    END IF;
END //


CREATE TRIGGER trg_ventas_cambio_estado
AFTER UPDATE ON ventas
FOR EACH ROW
BEGIN
    IF OLD.estado <> NEW.estado THEN
        INSERT INTO bitacora_ventas (id_venta, estado_anterior, estado_nuevo, id_empleado)
        VALUES (NEW.id_venta, OLD.estado, NEW.estado, @id_empleado);

        IF NEW.estado = 'cancelada' THEN
            UPDATE productos p
            INNER JOIN venta_detalles d ON d.id_producto = p.id_producto
            SET p.existencias = p.existencias + d.cantidad
            WHERE d.id_venta = NEW.id_venta;
        END IF;
    END IF;
END //

DELIMITER ;
