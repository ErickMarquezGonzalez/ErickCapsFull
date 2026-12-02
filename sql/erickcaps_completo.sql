-- ===== Erick Cap's · Base completa con datos de prueba =====
-- Para importar en una base vacía (phpMyAdmin: elige la base y usa Importar).
-- Crea las tablas, la vista, los procedimientos, los disparadores y los datos.
--
-- Usuarios de prueba:
--   gerente@erickcaps.test   Gerente123!
--   vendedor@erickcaps.test  Vendedor123!
--   cliente@erickcaps.test   Cliente123!   (también cliente2@erickcaps.test)

SET NAMES utf8mb4;

-- ===== Tablas y vista =====

-- ===== 1 - Catalogos =====--
CREATE TABLE categorias (
    id_categoria  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(50)  NOT NULL UNIQUE,
    descripcion   VARCHAR(255) NULL,
    creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE marcas (
    id_marca   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(50) NOT NULL UNIQUE,
    creado_en  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE proveedores (
    id_proveedor     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    empresa          VARCHAR(100) NOT NULL,
    contacto         VARCHAR(150) NOT NULL,
    telefono         VARCHAR(15)  NOT NULL UNIQUE,
    correo           VARCHAR(254) NOT NULL UNIQUE,
    creado_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- ===== 2 - Personas =====--
CREATE TABLE empleados (
    id_empleado       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre            VARCHAR(100) NOT NULL,
    apellido_paterno  VARCHAR(50)  NOT NULL,
    apellido_materno  VARCHAR(50)  NULL,
    telefono          VARCHAR(15)  NOT NULL UNIQUE,
    correo            VARCHAR(254) NOT NULL UNIQUE,
    contrasena_hash   VARCHAR(255) NOT NULL,
    puesto            ENUM('Gerente','Vendedor','Almacenista') NOT NULL DEFAULT 'Vendedor',
    salario           DECIMAL(10,2) NOT NULL CHECK (salario >= 0),
    activo            TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE clientes (
    id_cliente        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre            VARCHAR(100) NOT NULL,
    apellido_paterno  VARCHAR(50)  NOT NULL,
    apellido_materno  VARCHAR(50)  NULL,
    correo            VARCHAR(254) NOT NULL UNIQUE,
    telefono          VARCHAR(15)  NOT NULL,
    contrasena_hash   VARCHAR(255) NOT NULL,
    direccion         VARCHAR(255) NULL,
    ciudad            VARCHAR(100) NULL,
    estado            VARCHAR(100) NULL,
    codigo_postal     VARCHAR(10)  NULL,
    creado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clientes_apellido (apellido_paterno)
) ENGINE=InnoDB;

-- ===== 3 - Productos =====--
CREATE TABLE productos (
    id_producto     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku             VARCHAR(30)   NOT NULL UNIQUE,
    nombre          VARCHAR(100)  NOT NULL,
    descripcion     TEXT          NULL,
    id_marca        INT UNSIGNED  NOT NULL,
    id_categoria    INT UNSIGNED  NOT NULL,
    id_proveedor    INT UNSIGNED  NOT NULL,
    color           VARCHAR(30)   NOT NULL,
    talla           VARCHAR(15)   NOT NULL DEFAULT 'Unitalla',
    precio          DECIMAL(10,2) NOT NULL CHECK (precio >= 0),
    existencias     INT UNSIGNED  NOT NULL DEFAULT 0,
    imagen          VARCHAR(255)  NOT NULL DEFAULT 'img/productos/generica.svg',
    destacado       TINYINT(1)    NOT NULL DEFAULT 0,
    exclusivo       TINYINT(1)    NOT NULL DEFAULT 0,
    activo          TINYINT(1)    NOT NULL DEFAULT 1,
    creado_en       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_productos_marca     FOREIGN KEY (id_marca)     REFERENCES marcas(id_marca),
    CONSTRAINT fk_productos_categoria FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria),
    CONSTRAINT fk_productos_proveedor FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor),
    INDEX idx_productos_nombre (nombre),
    INDEX idx_productos_activo (activo)
) ENGINE=InnoDB;

-- ===== 4 - Carrito =====--
CREATE TABLE carritos (
    id_carrito      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cliente      INT UNSIGNED NOT NULL UNIQUE,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_carritos_cliente FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carrito_detalles (
    id_carrito_detalle  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_carrito          INT UNSIGNED NOT NULL,
    id_producto         INT UNSIGNED NOT NULL,
    cantidad            INT UNSIGNED NOT NULL CHECK (cantidad > 0),
    agregado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_carrito_producto (id_carrito, id_producto),
    CONSTRAINT fk_cdetalles_carrito  FOREIGN KEY (id_carrito)  REFERENCES carritos(id_carrito) ON DELETE CASCADE,
    CONSTRAINT fk_cdetalles_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===== 5 - Ventas =====--

CREATE TABLE ventas (
    id_venta           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cliente         INT UNSIGNED NOT NULL,
    id_empleado        INT UNSIGNED NULL,
    estado             ENUM('pendiente','pagada','enviada','cancelada') NOT NULL DEFAULT 'pendiente',
    total              DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (total >= 0),
    direccion_envio    VARCHAR(255) NOT NULL,
    telefono_contacto  VARCHAR(15)  NOT NULL,
    creado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_ventas_cliente  FOREIGN KEY (id_cliente)  REFERENCES clientes(id_cliente),
    CONSTRAINT fk_ventas_empleado FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado) ON DELETE SET NULL,
    INDEX idx_ventas_estado (estado)
) ENGINE=InnoDB;

CREATE TABLE venta_detalles (
    id_venta_detalle  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_venta          INT UNSIGNED  NOT NULL,
    id_producto       INT UNSIGNED  NOT NULL,
    cantidad          INT UNSIGNED  NOT NULL CHECK (cantidad > 0),
    precio_unitario   DECIMAL(10,2) NOT NULL,
    subtotal          DECIMAL(10,2) AS (cantidad * precio_unitario) STORED,
    CONSTRAINT fk_vdetalles_venta    FOREIGN KEY (id_venta)    REFERENCES ventas(id_venta) ON DELETE CASCADE,
    CONSTRAINT fk_vdetalles_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
) ENGINE=InnoDB;

-- ===== 6 - Compras a proveedores =====--
CREATE TABLE compras (
    id_compra     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_proveedor  INT UNSIGNED NOT NULL,
    id_empleado   INT UNSIGNED NULL,
    total         DECIMAL(10,2) NOT NULL DEFAULT 0,
    creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_compras_proveedor FOREIGN KEY (id_proveedor) REFERENCES proveedores(id_proveedor),
    CONSTRAINT fk_compras_empleado  FOREIGN KEY (id_empleado)  REFERENCES empleados(id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE compra_detalles (
    id_compra_detalle  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_compra          INT UNSIGNED  NOT NULL,
    id_producto        INT UNSIGNED  NOT NULL,
    cantidad           INT UNSIGNED  NOT NULL CHECK (cantidad > 0),
    costo_unitario     DECIMAL(10,2) NOT NULL CHECK (costo_unitario >= 0),
    CONSTRAINT fk_cpdetalles_compra   FOREIGN KEY (id_compra)   REFERENCES compras(id_compra) ON DELETE CASCADE,
    CONSTRAINT fk_cpdetalles_producto FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
) ENGINE=InnoDB;

-- ===== 7 - Atención a clientes y bitácora =====--
CREATE TABLE mensajes (
    id_mensaje  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre      VARCHAR(100) NOT NULL,
    correo      VARCHAR(254) NOT NULL,
    id_venta    INT UNSIGNED NULL,
    mensaje     TEXT         NOT NULL,
    leido       TINYINT(1)   NOT NULL DEFAULT 0,
    creado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE suscriptores (
    id_suscriptor  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    correo         VARCHAR(254) NOT NULL UNIQUE,
    creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE bitacora_ventas (
    id_bitacora      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_venta         INT UNSIGNED NOT NULL,
    estado_anterior  VARCHAR(20)  NOT NULL,
    estado_nuevo     VARCHAR(20)  NOT NULL,
    id_empleado      INT UNSIGNED NULL,
    creado_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bitacora_venta    FOREIGN KEY (id_venta)    REFERENCES ventas(id_venta) ON DELETE CASCADE,
    CONSTRAINT fk_bitacora_empleado FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE configuracion (
    clave  VARCHAR(50) PRIMARY KEY,
    valor  TEXT        NOT NULL
) ENGINE=InnoDB;

-- ===== 8 - Vista del catálogo =====--
CREATE VIEW vista_catalogo AS
SELECT p.id_producto, p.sku, p.nombre, p.descripcion, p.color, p.talla,
       p.precio, p.existencias, p.imagen, p.destacado, p.exclusivo,
       p.id_marca, m.nombre AS marca,
       p.id_categoria, c.nombre AS categoria
FROM productos p
INNER JOIN marcas m     ON m.id_marca = p.id_marca
INNER JOIN categorias c ON c.id_categoria = p.id_categoria
WHERE p.activo = 1;

-- ===== Procedimientos almacenados =====

DELIMITER //

-- ===== INSERTAR REGISTROS =====--

-- ===== Registra un cliente nuevo =====--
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


-- ===== Registrar un producto =====--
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

-- ===== MOSTRAR REGISTROS =====--

-- ===== Mostrar un cliente =====--
CREATE PROCEDURE sp_obtener_cliente(IN p_id_cliente INT UNSIGNED)
BEGIN
    SELECT id_cliente, nombre, apellido_paterno, apellido_materno,correo, telefono, direccion, ciudad, estado, codigo_postal, creado_en
    FROM clientes
    WHERE id_cliente = p_id_cliente;
END //


-- ===== Filtro por marca del catálogo =====--
CREATE PROCEDURE sp_productos_por_marca(IN p_id_marca INT UNSIGNED)
BEGIN
    SELECT * FROM vista_catalogo
    WHERE id_marca = p_id_marca
    ORDER BY nombre, color;
END //


-- ===== ACTUALIZAR REGISTROS =====--

-- ===== Actualizar un precio =====-
CREATE PROCEDURE sp_actualizar_precio(
    IN p_id_producto INT UNSIGNED,
    IN p_precio DECIMAL(10,2))
BEGIN
    UPDATE productos SET precio = p_precio WHERE id_producto = p_id_producto;
END //

-- ===== Actualizar salario de un empleado =====--
CREATE PROCEDURE sp_actualizar_salario(
    IN p_id_empleado INT UNSIGNED,
    IN p_salario DECIMAL(10,2))
BEGIN
    UPDATE empleados SET salario = p_salario WHERE id_empleado = p_id_empleado;
END //

-- ===== ELIMINAR REGISTROS =====--

-- ===== Eliminar un producto o desactivar =====--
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

-- ===== USO LIKE =====---

-- ===== Buscar un producto =====--
CREATE PROCEDURE sp_buscar_productos(IN p_texto VARCHAR(100))
BEGIN
    SELECT * FROM vista_catalogo
    WHERE nombre LIKE CONCAT('%', p_texto, '%')
       OR marca LIKE CONCAT('%', p_texto, '%')
       OR color LIKE CONCAT('%', p_texto, '%')
       OR categoria LIKE CONCAT('%', p_texto, '%')
    ORDER BY nombre, color;
END //

-- ===== Buscar un cliente =====--
CREATE PROCEDURE sp_buscar_clientes(IN p_texto VARCHAR(50))
BEGIN
    SELECT id_cliente, nombre, apellido_paterno, apellido_materno, correo, telefono, creado_en
    FROM clientes
    WHERE apellido_paterno LIKE CONCAT('%', p_texto, '%')
       OR nombre LIKE CONCAT('%', p_texto, '%')
       OR correo LIKE CONCAT('%', p_texto, '%')
    ORDER BY apellido_paterno, nombre;
END //

-- ===== PROCESO DE COMPRA =====--

-- ===== Confirmar carrito =====--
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

-- ===== REPORTES =====--

-- ===== Ventas por producto =====--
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

-- ===== Disparadores =====

DELIMITER //

-- ===== Verificar existencia =====--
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

-- ===== Descontar existencia =====--
CREATE TRIGGER trg_venta_detalles_descontar
AFTER INSERT ON venta_detalles
FOR EACH ROW
BEGIN
    UPDATE productos
    SET existencias = existencias - NEW.cantidad
    WHERE id_producto = NEW.id_producto;
END //

-- ===== Agregar existencia =====--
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

-- ===== Validar estado =====--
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

-- ===== Datos de prueba =====


-- 1. Catálogos -----------------------------------------------------------
INSERT INTO categorias (nombre, descripcion) VALUES
('Deportivas', 'Gorras ligeras para entrenar y correr'),
('Urbanas',    'Snapbacks y gorras para el día a día'),
('Planas',     'Visera plana, estilo clásico'),
('Trucker',    'Malla trasera, frescas y ajustables'),
('Premium',    'Materiales de lujo y ediciones limitadas');

INSERT INTO marcas (nombre) VALUES
('Erick Cap''s'), ('Nike'), ('Adidas'), ('New Era'), ('Puma'), ('Jordan'), ('Under Armour'), ('Vans');

INSERT INTO proveedores (empresa, contacto, telefono, correo) VALUES
('Distribuidora Pérez',      'Roberto Pérez Díaz',      '6362000001', 'roberto.perez@proveedores.test'),
('Textiles Santos',          'Laura Santos Vega',       '6362000002', 'laura.santos@proveedores.test'),
('Importadora Ramírez',      'Miguel Ramírez Flores',   '6362000003', 'miguel.ramirez@proveedores.test'),
('Deportes Torres',          'Sofía Torres Méndez',     '6362000004', 'sofia.torres@proveedores.test'),
('Taller Castillo',          'Pedro Castillo Ruiz',     '6362000005', 'pedro.castillo@proveedores.test');

-- 2. Personas ------------------------------------------------------------
INSERT INTO empleados (nombre, apellido_paterno, apellido_materno, telefono, correo, contrasena_hash, puesto, salario) VALUES
('María', 'Hernández', 'Torres', '6361000002', 'gerente@erickcaps.test',
 '$2y$12$SzNqoSqHL4JmS5vyERsdb.n20wBxYUsfzZT/YwTgEX28v68WYR2Py', 'Gerente', 12000.00),
('Juan', 'García', 'López', '6361000001', 'vendedor@erickcaps.test',
 '$2y$12$8ochiZpU1KMLiD.7WDhoXe.Ac3TZNVH5fT8fyaC9zp4p6qUw8lIhK', 'Vendedor', 8500.00),
('Ana', 'Rodríguez', 'Sánchez', '6361000004', 'almacen@erickcaps.test',
 '$2y$12$8ochiZpU1KMLiD.7WDhoXe.Ac3TZNVH5fT8fyaC9zp4p6qUw8lIhK', 'Almacenista', 9000.00);

INSERT INTO clientes (nombre, apellido_paterno, apellido_materno, correo, telefono, contrasena_hash, direccion, ciudad, estado, codigo_postal) VALUES
('Erick', 'López', 'Martínez', 'cliente@erickcaps.test', '6363000001',
 '$2y$12$MmoyR8NRQ/7sNQdRAadksODbSgm.4H8K.gRQnTALO/XhCWxuDEDly', 'Av. Juárez 120', 'Nuevo Casas Grandes', 'Chihuahua', '31700'),
('Daniela', 'Gómez', 'Sánchez', 'cliente2@erickcaps.test', '6363000002',
 '$2y$12$MmoyR8NRQ/7sNQdRAadksODbSgm.4H8K.gRQnTALO/XhCWxuDEDly', 'Calle 5 de Mayo 45', 'Nuevo Casas Grandes', 'Chihuahua', '31700');

-- 3. Productos -----------------------------------------------------------
-- id_marca: 1 Erick Cap's, 2 Nike, 3 Adidas, 4 New Era, 5 Puma, 6 Jordan, 7 Under Armour, 8 Vans
-- id_categoria: 1 Deportivas, 2 Urbanas, 3 Planas, 4 Trucker, 5 Premium
INSERT INTO productos (sku, nombre, descripcion, id_marca, id_categoria, id_proveedor, color, talla, precio, existencias, imagen, destacado, exclusivo) VALUES
('EC-MID-NEG', 'Midnight Snapback', 'Snapback de corte clásico con visera curva y cierre ajustable. Tela resistente y un acabado limpio que combina con cualquier outfit.',
 1, 2, 5, 'Negro', 'Ajustable', 599.99, 25, 'img/productos/midnight-negro.webp', 1, 0),
('EC-MID-GRI', 'Midnight Snapback', 'Snapback de corte clásico con visera curva y cierre ajustable. Tela resistente y un acabado limpio que combina con cualquier outfit.',
 1, 2, 5, 'Gris', 'Ajustable', 599.99, 18, 'img/productos/midnight-gris.webp', 1, 0),
('EC-MID-AZU', 'Midnight Snapback', 'Snapback de corte clásico con visera curva y cierre ajustable. Tela resistente y un acabado limpio que combina con cualquier outfit.',
 1, 2, 5, 'Azul marino', 'Ajustable', 599.99, 12, 'img/productos/midnight-azul.webp', 1, 0),
('EC-CUE-NEG', 'Gorra de Cuero', 'Confeccionada con cuero genuino de alta calidad y detalles metálicos de precisión. Una pieza exclusiva y elegante para elevar tu estilo urbano.',
 1, 5, 5, 'Negro', 'Ajustable', 1299.99, 6, 'img/productos/cuero-negro.webp', 0, 1),
('NK-SPO-NEG', 'Nike Sport', 'Gorra deportiva de tela transpirable con banda que absorbe el sudor.',
 2, 1, 1, 'Negro', 'Unitalla', 649.99, 20, 'img/productos/nike-sport.webp', 0, 0),
('AD-CLA-BLA', 'Adidas Classic', 'Gorra de algodón con las tres franjas bordadas y correa ajustable.',
 3, 2, 2, 'Blanco', 'Unitalla', 579.99, 15, 'img/productos/adidas-classic.webp', 0, 0),
('NE-59F-ROJ', 'New Era 59Fifty', 'Visera plana y corona alta, la gorra cerrada más reconocida.',
 4, 3, 3, 'Rojo', 'Unitalla', 749.99, 10, 'img/productos/new-era.webp', 0, 0),
('PU-TRU-AZU', 'Puma Trucker', 'Malla trasera para mantenerte fresco y broche ajustable.',
 5, 4, 4, 'Azul', 'Unitalla', 499.99, 30, 'img/productos/puma-trucker.webp', 0, 0),
('JO-PRE-NEG', 'Jordan Premium', 'Edición premium con logo metálico y forro interior.',
 6, 5, 5, 'Negro', 'Unitalla', 999.99, 8, 'img/productos/jordan-premium.webp', 0, 0),
('UA-RUN-GRI', 'Under Armour Run', 'Ultraligera, de secado rápido, pensada para correr.',
 7, 1, 1, 'Gris', 'Unitalla', 549.99, 12, 'img/productos/under-armour-run.webp', 0, 0),
('VA-TRU-VER', 'Vans Trucker', 'Trucker de malla con parche bordado, estilo skate.',
 8, 4, 4, 'Verde', 'Unitalla', 449.99, 18, 'img/productos/vans-trucker.webp', 0, 0);

-- 4. Configuración de la tienda ------------------------------------------
INSERT INTO configuracion (clave, valor) VALUES
('promo',          'Suscríbete y obtén 10% de descuento en lanzamientos exclusivos'),
('correo_soporte', 'soporte@erickcaps.test'),
('telefono',       '636 100 0000'),
('instagram',      'https://www.instagram.com/'),
('tiktok',         'https://www.tiktok.com/');

INSERT INTO suscriptores (correo) VALUES ('fan@correo.test'), ('gorras@correo.test');

INSERT INTO mensajes (nombre, correo, id_venta, mensaje) VALUES
('Fernando Vega', 'fernando@correo.test', NULL, '¿Tienen la Midnight Snapback en color blanco?');

-- 5. Movimientos de muestra (pasan por los procedimientos y disparadores) --
-- Compra a proveedor: +10 Midnight negro, +5 Gorra de Cuero
INSERT INTO compras (id_proveedor, id_empleado) VALUES (5, 3);
INSERT INTO compra_detalles (id_compra, id_producto, cantidad, costo_unitario) VALUES
(1, 1, 10, 250.00),
(1, 4, 5, 600.00);

-- Ventas del cliente 1: se arma su carrito y se confirma, cuatro veces
INSERT INTO carritos (id_cliente) VALUES (1), (2);

INSERT INTO carrito_detalles (id_carrito, id_producto, cantidad) VALUES (1, 1, 2), (1, 5, 1);
CALL sp_confirmar_carrito(1, 'Av. Juárez 120, Nuevo Casas Grandes, Chihuahua, CP 31700', '6363000001', @venta);

INSERT INTO carrito_detalles (id_carrito, id_producto, cantidad) VALUES (1, 4, 1);
CALL sp_confirmar_carrito(1, 'Av. Juárez 120, Nuevo Casas Grandes, Chihuahua, CP 31700', '6363000001', @venta);

INSERT INTO carrito_detalles (id_carrito, id_producto, cantidad) VALUES (1, 8, 3);
CALL sp_confirmar_carrito(1, 'Av. Juárez 120, Nuevo Casas Grandes, Chihuahua, CP 31700', '6363000001', @venta);

INSERT INTO carrito_detalles (id_carrito, id_producto, cantidad) VALUES (2, 7, 1);
CALL sp_confirmar_carrito(2, 'Calle 5 de Mayo 45, Nuevo Casas Grandes, Chihuahua, CP 31700', '6363000002', @venta);

-- La gerente cambia estados (queda en la bitácora)
SET @id_empleado = 1;
UPDATE ventas SET estado = 'pagada',  id_empleado = 1 WHERE id_venta = 1;
UPDATE ventas SET estado = 'enviada', id_empleado = 1 WHERE id_venta = 1;
UPDATE ventas SET estado = 'pagada',  id_empleado = 1 WHERE id_venta = 2;
UPDATE ventas SET estado = 'cancelada', id_empleado = 1 WHERE id_venta = 4;
SET @id_empleado = NULL;
