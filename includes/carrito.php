<?php
//crear el carrito
function carrito_id(int $id_cliente): int
{
    $id = consulta('SELECT id_carrito FROM carritos WHERE id_cliente = ?', [$id_cliente])->fetchColumn();
    if ($id !== false) {
        return (int) $id;
    }
    consulta('INSERT IGNORE INTO carritos (id_cliente) VALUES (?)', [$id_cliente]);
    return (int) consulta('SELECT id_carrito FROM carritos WHERE id_cliente = ?', [$id_cliente])->fetchColumn();
}

//nombre (color)
function carrito_nombre_producto(array $producto): string
{
    return $producto['nombre'] . ' (' . $producto['color'] . ')';
}

//agregar
function carrito_agregar(int $id_cliente, int $id_producto, int $cantidad): ?string
{
    if ($cantidad < 1) {
        return 'Elige una cantidad válida.';
    }
    $producto = consulta(
        'SELECT nombre, color, existencias, activo FROM productos WHERE id_producto = ?',
        [$id_producto]
    )->fetch();
    if (!$producto || (int) $producto['activo'] !== 1) {
        return 'Ese producto ya no está disponible.';
    }
    $existencias = (int) $producto['existencias'];
    if ($existencias === 0) {
        return 'Por ahora ' . carrito_nombre_producto($producto) . ' está agotado.';
    }

    $id_carrito = carrito_id($id_cliente);
    $en_carrito = (int) consulta(
        'SELECT cantidad FROM carrito_detalles WHERE id_carrito = ? AND id_producto = ?',
        [$id_carrito, $id_producto]
    )->fetchColumn();

    if ($en_carrito + $cantidad > $existencias) {
        $mensaje = 'Solo quedan ' . $existencias . ' piezas de ' . carrito_nombre_producto($producto);
        return $mensaje . ($en_carrito > 0 ? " y ya tienes $en_carrito en tu carrito." : '.');
    }

    consulta(
        'INSERT INTO carrito_detalles (id_carrito, id_producto, cantidad) VALUES (?, ?, ?)
         ON DUPLICATE KEY UPDATE cantidad = cantidad + VALUES(cantidad)',
        [$id_carrito, $id_producto, $cantidad]
    );
    return null;
}

//editar carrito
function carrito_actualizar(int $id_cliente, int $id_carrito_detalle, int $cantidad): ?string
{
    if ($cantidad <= 0) {
        carrito_quitar($id_cliente, $id_carrito_detalle);
        return null;
    }
    $id_carrito = carrito_id($id_cliente);
    $detalle = consulta(
        'SELECT p.nombre, p.color, p.existencias
         FROM carrito_detalles d
         INNER JOIN productos p ON p.id_producto = d.id_producto
         WHERE d.id_carrito_detalle = ? AND d.id_carrito = ?',
        [$id_carrito_detalle, $id_carrito]
    )->fetch();
    if (!$detalle) {
        return 'Ese artículo ya no está en tu carrito.';
    }
    if ($cantidad > (int) $detalle['existencias']) {
        return 'Solo quedan ' . (int) $detalle['existencias'] . ' piezas de ' . carrito_nombre_producto($detalle) . '.';
    }
    consulta(
        'UPDATE carrito_detalles SET cantidad = ? WHERE id_carrito_detalle = ? AND id_carrito = ?',
        [$cantidad, $id_carrito_detalle, $id_carrito]
    );
    return null;
}

//quitar articulos
function carrito_quitar(int $id_cliente, int $id_carrito_detalle): void
{
    consulta(
        'DELETE FROM carrito_detalles WHERE id_carrito_detalle = ? AND id_carrito = ?',
        [$id_carrito_detalle, carrito_id($id_cliente)]
    );
}

//carrito contenio
function carrito_contenido(int $id_cliente): array
{
    return consulta(
        'SELECT d.id_carrito_detalle, p.id_producto, p.nombre, m.nombre AS marca, p.color, p.imagen,
                p.precio, p.existencias, d.cantidad, (p.precio * d.cantidad) AS subtotal
         FROM carritos c
         INNER JOIN carrito_detalles d ON d.id_carrito = c.id_carrito
         INNER JOIN productos p        ON p.id_producto = d.id_producto
         INNER JOIN marcas m           ON m.id_marca = p.id_marca
         WHERE c.id_cliente = ?
         ORDER BY d.agregado_en, d.id_carrito_detalle',
        [$id_cliente]
    )->fetchAll();
}

//resumen para JavaScript
function carrito_resumen(int $id_cliente): array
{
    $articulos = carrito_contenido($id_cliente);
    $filas = [];
    foreach ($articulos as $a) {
        $filas[(int) $a['id_carrito_detalle']] = ['cantidad' => (int) $a['cantidad'], 'subtotal' => dinero($a['subtotal'])];
    }
    return [
        'articulos' => array_sum(array_map(fn($a) => (int) $a['cantidad'], $articulos)),
        'total' => dinero(carrito_total($articulos)),
        'filas' => $filas,
    ];
}

//carrito total
function carrito_total(array $contenido): float
{
    return array_sum(array_map(fn($a) => (float) $a['subtotal'], $contenido));
}

// Pedidos del cliente
//venta cliente
function venta_del_cliente(int $id_venta, int $id_cliente): ?array
{
    $venta = consulta(
        'SELECT id_venta, estado, total, direccion_envio, telefono_contacto, creado_en
         FROM ventas WHERE id_venta = ? AND id_cliente = ?',
        [$id_venta, $id_cliente]
    )->fetch();
    return $venta ?: null;
}

//articulos de una venta
function venta_articulos(int $id_venta): array
{
    return consulta(
        'SELECT d.id_producto, p.nombre, m.nombre AS marca, p.color, p.imagen,
                d.cantidad, d.precio_unitario, d.subtotal
         FROM venta_detalles d
         INNER JOIN productos p ON p.id_producto = d.id_producto
         INNER JOIN marcas m    ON m.id_marca = p.id_marca
         WHERE d.id_venta = ?
         ORDER BY d.id_venta_detalle',
        [$id_venta]
    )->fetchAll();
}
