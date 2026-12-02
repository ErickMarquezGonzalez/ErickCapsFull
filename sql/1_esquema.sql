--===== Creacion de la base de datos =====--
CREATE DATABASE IF NOT EXISTS erickcaps CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE erickcaps;

SET NAMES utf8mb4;

--===== 1 - Catalogos =====--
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


--===== 2 - Personas =====--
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

--===== 3 - Productos =====--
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

--===== 4 - Carrito =====--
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

--===== 5 - Ventas =====--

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

--===== 6 - Compras a proveedores =====--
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

--===== 7 - Atención a clientes y bitácora =====--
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

--===== 8 - Vista del catálogo =====--
CREATE VIEW vista_catalogo AS
SELECT p.id_producto, p.sku, p.nombre, p.descripcion, p.color, p.talla,
       p.precio, p.existencias, p.imagen, p.destacado, p.exclusivo,
       p.id_marca, m.nombre AS marca,
       p.id_categoria, c.nombre AS categoria
FROM productos p
INNER JOIN marcas m     ON m.id_marca = p.id_marca
INNER JOIN categorias c ON c.id_categoria = p.id_categoria
WHERE p.activo = 1;
