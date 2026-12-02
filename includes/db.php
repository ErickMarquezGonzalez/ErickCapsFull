<?php
// Conexión única a MySQL con PDO.
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . BD_HOST . ';dbname=' . BD_NOMBRE . ';charset=utf8mb4',
            BD_USUARIO,
            BD_CLAVE,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
    return $pdo;
}

//Consulta
function consulta(string $sql, array $parametros = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($parametros);
    return $st;
}

//Llamar
function llamar(string $procedimiento, array $parametros = []): array
{
    $marcas = implode(', ', array_fill(0, count($parametros), '?'));
    $st = db()->prepare("CALL $procedimiento($marcas)");
    $st->execute(array_values($parametros));
    $filas = $st->columnCount() > 0 ? $st->fetchAll() : [];
    while ($st->nextRowset()) {
        // Limpiar
    }
    $st->closeCursor();
    return $filas;
}

//Mensajes
function mensaje_signal(PDOException $e): ?string
{
    // SQLSTATE 45000 = error lanzado por nosotros con SIGNAL en un procedimiento o disparador
    if (($e->errorInfo[0] ?? '') === '45000') {
        return $e->errorInfo[2] ?? null;
    }
    return null;
}
