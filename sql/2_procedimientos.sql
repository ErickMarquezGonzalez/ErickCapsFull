--===== Procedimientos almacenados =====--
USE erickcaps;

DELIMITER //

--===== INSERTAR REGISTROS =====--

--===== Registra un cliente nuevo =====--
CREATE PROCEDURE sp_registrar_cliente(
    IN p_nombre VARCHAR(100),
    IN p_apellido_paterno VARCHAR(50),
    IN p_apellido_materno VARCHAR(50),
    IN p_correo VARCHAR(254),
    IN p_telefono VARCHAR(15),
    IN p_contrasena_hash VARCHAR(255))
BEGIN
    INSERT INTO clientes (nombre, apellido_paterno, apellido_materno, correo, telefono, contrasena_hash)
    VALUES (p_nombre, p_apellido_paterno, NULLIF(p_apellido_materno, ''), LOWER(p_correo), p_telefono, p_contrasena_hash);
    SELECT LAST_INSERT_ID() AS id_cliente;
END //


--===== Registrar un producto =====--
CREATE PROCEDURE sp_registrar_producto(
    IN p_sku VARCHAR(30),
    IN p_nombre VARCHAR(100),
    IN p_descripcion TEXT,
    IN p_id_marca INT UNSIGNED,
    IN p_id_categoria INT UNSIGNED,
    IN p_id_proveedor INT UNSIGNED,
    IN p_color VARCHAR(30),
    IN p_talla VARCHAR(15),
    IN p_precio DECIMAL(10,2),
    IN p_existencias INT UNSIGNED,
    IN p_imagen VARCHAR(255))
BEGIN
    INSERT INTO productos (sku, nombre, descripcion, id_marca, id_categoria, id_proveedor,color, talla, precio, existencias, imagen)
    VALUES (p_sku, p_nombre, p_descripcion, p_id_marca, p_id_categoria, p_id_proveedor, p_color, p_talla, p_precio, p_existencias, p_imagen);
    SELECT LAST_INSERT_ID() AS id_producto;
END //

--===== MOSTRAR REGISTROS =====--

--===== Mostrar un cliente =====--
CREATE PROCEDURE sp_obtener_cliente(IN p_id_cliente INT UNSIGNED)
BEGIN
    SELECT id_cliente, nombre, apellido_paterno, apellido_materno,correo, telefono, direccion, ciudad, estado, codigo_postal, creado_en
    FROM clientes
    WHERE id_cliente = p_id_cliente;
END //


--===== Filtro por marca del catálogo =====--
CREATE PROCEDURE sp_productos_por_marca(IN p_id_marca INT UNSIGNED)
BEGIN
    SELECT * FROM vista_catalogo
    WHERE id_marca = p_id_marca
    ORDER BY nombre, color;
END //


--===== ACTUALIZAR REGISTROS =====--

--===== Actualizar un precio =====-
CREATE PROCEDURE sp_actualizar_precio(
    IN p_id_producto INT UNSIGNED,
    IN p_precio DECIMAL(10,2))
BEGIN
    UPDATE productos SET precio = p_precio WHERE id_producto = p_id_producto;
END //

--===== Actualizar salario de un empleado =====--
CREATE PROCEDURE sp_actualizar_salario(
    IN p_id_empleado INT UNSIGNED,
    IN p_salario DECIMAL(10,2))
BEGIN
    UPDATE empleados SET salario = p_salario WHERE id_empleado = p_id_empleado;
END //

--===== ELIMINAR REGISTROS =====--

--===== Eliminar un producto o desactivar =====--
CREATE PROCEDURE sp_eliminar_producto(
    IN p_id_producto INT UNSIGNED)
BEGIN
    IF EXISTS (SELECT 1 FROM venta_detalles  WHERE id_producto = p_id_producto)
       OR EXISTS (SELECT 1 FROM compra_detalles WHERE id_producto = p_id_producto) THEN
        UPDATE productos SET activo = 0, destacado = 0, exclusivo = 0 WHERE id_producto = p_id_producto;
        DELETE FROM carrito_detalles WHERE id_producto = p_id_producto;
        SELECT 'desactivado' AS resultado;
    ELSE
        DELETE FROM productos WHERE id_producto = p_id_producto;
        SELECT 'eliminado' AS resultado;
    END IF;
END //

--===== USO LIKE =====---

--===== Buscar un producto =====--
CREATE PROCEDURE sp_buscar_productos(IN p_texto VARCHAR(100))
BEGIN
    SELECT * FROM vista_catalogo
    WHERE nombre LIKE CONCAT('%', p_texto, '%')
       OR marca LIKE CONCAT('%', p_texto, '%')
       OR color LIKE CONCAT('%', p_texto, '%')
       OR categoria LIKE CONCAT('%', p_texto, '%')
    ORDER BY nombre, color;
END //

--===== Buscar un cliente =====--
CREATE PROCEDURE sp_buscar_clientes(IN p_texto VARCHAR(50))
BEGIN
    SELECT id_cliente, nombre, apellido_paterno, apellido_materno, correo, telefono, creado_en
    FROM clientes
    WHERE apellido_paterno LIKE CONCAT('%', p_texto, '%')
       OR nombre LIKE CONCAT('%', p_texto, '%')
       OR correo LIKE CONCAT('%', p_texto, '%')
    ORDER BY apellido_paterno, nombre;
END //

--===== PROCESO DE COMPRA =====--

--===== Confirmar carrito =====--
CREATE PROCEDURE sp_confirmar_carrito(
    IN p_id_cliente INT UNSIGNED,
    IN p_direccion VARCHAR(255),
    IN p_telefono VARCHAR(15),
    OUT p_id_venta INT UNSIGNED)
BEGIN
    DECLARE v_id_carrito INT UNSIGNED;
    DECLARE v_articulos INT DEFAULT 0;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SELECT c.id_carrito, COUNT(d.id_carrito_detalle) INTO v_id_carrito, v_articulos
    FROM carritos c
    LEFT JOIN carrito_detalles d ON d.id_carrito = c.id_carrito
    WHERE c.id_cliente = p_id_cliente
    GROUP BY c.id_carrito;

    IF v_articulos IS NULL OR v_articulos = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El carrito está vacío';
    END IF;

    START TRANSACTION;

    INSERT INTO ventas (id_cliente, direccion_envio, telefono_contacto)
    VALUES (p_id_cliente, p_direccion, p_telefono);
    SET p_id_venta = LAST_INSERT_ID();

    DROP TEMPORARY TABLE IF EXISTS tmp_carrito;
    CREATE TEMPORARY TABLE tmp_carrito AS
    SELECT d.id_producto, d.cantidad, p.precio
    FROM carrito_detalles d
    INNER JOIN productos p ON p.id_producto = d.id_producto
    WHERE d.id_carrito = v_id_carrito;

    INSERT INTO venta_detalles (id_venta, id_producto, cantidad, precio_unitario)
    SELECT p_id_venta, id_producto, cantidad, precio FROM tmp_carrito;

    DROP TEMPORARY TABLE tmp_carrito;

    UPDATE ventas
    SET total = (SELECT SUM(subtotal) FROM venta_detalles WHERE id_venta = p_id_venta)
    WHERE id_venta = p_id_venta;

    DELETE FROM carrito_detalles WHERE id_carrito = v_id_carrito;

    COMMIT;
END //

--===== REPORTES =====--

--===== Ventas por producto =====--
CREATE PROCEDURE sp_reporte_ventas_producto()
BEGIN
    SELECT p.nombre AS producto, p.color, m.nombre AS marca,
           SUM(d.cantidad) AS unidades,
           SUM(d.subtotal) AS total
    FROM venta_detalles d
    INNER JOIN ventas v    ON v.id_venta = d.id_venta
    INNER JOIN productos p ON p.id_producto = d.id_producto
    INNER JOIN marcas m    ON m.id_marca = p.id_marca
    WHERE v.estado <> 'cancelada'
    GROUP BY p.id_producto, p.nombre, p.color, m.nombre
    ORDER BY total DESC;
END //

-- Número de ventas y monto por estado.
CREATE PROCEDURE sp_reporte_ventas_estado()
BEGIN
    SELECT estado, COUNT(*) AS ventas, SUM(total) AS total
    FROM ventas
    GROUP BY estado
    ORDER BY FIELD(estado, 'pendiente', 'pagada', 'enviada', 'cancelada');
END //

DELIMITER ;
