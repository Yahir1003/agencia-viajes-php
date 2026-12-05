<?php
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

// Configuración de conexión para XAMPP / MariaDB
$host = 'localhost';
$db   = 'agencia';
$user = 'root';
$pass = ''; // En XAMPP por defecto suele ir vacío
$charset = 'utf8mb4';

$tipoItem        = trim($_POST['tipo_item'] ?? 'destino');
$itemNombre      = trim($_POST['item_nombre'] ?? '');
$duracion        = trim($_POST['duracion'] ?? '');
$precioUnitario  = (float) ($_POST['precio_unitario'] ?? 0);
$numViajeros     = (int) ($_POST['num_viajeros'] ?? 1);
$nombreViajero   = trim($_POST['nombre_viajero'] ?? '');
$correoViajero   = trim($_POST['correo_viajero'] ?? '');
$fechaSalida     = trim($_POST['fecha_salida'] ?? '');
$metodoPago      = trim($_POST['metodo_pago'] ?? 'Tarjeta de crédito/débito');
$numeroTarjeta   = preg_replace('/\D/', '', $_POST['numero_tarjeta'] ?? '');

if (
    $itemNombre === '' ||
    $precioUnitario <= 0 ||
    $numViajeros < 1 ||
    $nombreViajero === '' ||
    !filter_var($correoViajero, FILTER_VALIDATE_EMAIL) ||
    $fechaSalida === ''
) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Por favor completa todos los campos correctamente.']);
    exit;
}

if ($metodoPago === 'Tarjeta de crédito/débito' && strlen($numeroTarjeta) < 4) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'mensaje' => 'Ingresa un número de tarjeta válido para la simulación.']);
    exit;
}

$totalPagado = round($precioUnitario * $numViajeros, 2);
$folio = 'VC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
$terminacion = $metodoPago === 'Tarjeta de crédito/débito' ? substr($numeroTarjeta, -4) : null;
$estadoPago = 'PAGADO (SIMULADO)';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);

    $sql = "INSERT INTO compras_viajes (
                folio, tipo_item, item_nombre, duracion, precio_unitario,
                num_viajeros, total_pagado, nombre_viajero, correo_viajero,
                fecha_salida, metodo_pago, terminacion_tarjeta, estado_pago
            ) VALUES (
                :folio, :tipo_item, :item_nombre, :duracion, :precio_unitario,
                :num_viajeros, :total_pagado, :nombre_viajero, :correo_viajero,
                :fecha_salida, :metodo_pago, :terminacion_tarjeta, :estado_pago
            )";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':folio'               => $folio,
        ':tipo_item'           => $tipoItem,
        ':item_nombre'         => $itemNombre,
        ':duracion'            => $duracion,
        ':precio_unitario'     => $precioUnitario,
        ':num_viajeros'        => $numViajeros,
        ':total_pagado'        => $totalPagado,
        ':nombre_viajero'      => $nombreViajero,
        ':correo_viajero'      => $correoViajero,
        ':fecha_salida'        => $fechaSalida,
        ':metodo_pago'         => $metodoPago,
        ':terminacion_tarjeta' => $terminacion,
        ':estado_pago'         => $estadoPago,
    ]);

    echo json_encode([
        'ok' => true,
        'folio' => $folio,
        'estado_pago' => $estadoPago,
        'total_pagado' => $totalPagado,
        'mensaje' => 'Pago simulado aprobado y compra guardada en la base de datos.'
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'mensaje' => 'Error al guardar en la base de datos: ' . $e->getMessage()
    ]);
}