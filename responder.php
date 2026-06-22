<?php

session_start();
require_once 'config.php';

// ---- 1. Capturar los parámetros que envía Payphone en la URL ----
$id                   = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$clientTransactionId  = isset($_GET['clientTransactionId']) ? $_GET['clientTransactionId'] : '';

$errorMensaje = null;
$resultado    = null;

if ($id === 0 || $clientTransactionId === '') {
    $errorMensaje = 'No se recibieron los parámetros id / clientTransactionId en la URL de respuesta.';
} else {

    // ---- 2. Armar el cuerpo de la solicitud (JSON) ----
    $payload = json_encode([
        'id'         => $id,
        'clientTxId' => $clientTransactionId,
    ]);

    // ---- 3. Petición POST servidor-servidor al API Confirm de Payphone ----
    $ch = curl_init(PAYPHONE_CONFIRM_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . PAYPHONE_TOKEN,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT        => 15,
    ]);

    $respuestaCruda = curl_exec($ch);
    $curlError       = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        $errorMensaje = 'Error de conexión con Payphone: ' . $curlError;
    } else {
        $resultado = json_decode($respuestaCruda, true);

        if ($resultado === null) {
            $errorMensaje = 'Payphone devolvió una respuesta no válida.';
        } elseif (isset($resultado['errorCode'])) {
            // Respuesta de error documentada por Payphone: {message, errorCode}
            $errorMensaje = $resultado['message'] ?? 'La transacción no pudo confirmarse.';
        }
    }
}

// ---- 4. (Opcional pero recomendado) Validar contra el pedido en sesión ----
$pedidoEsperado = $_SESSION['order'] ?? null;
$montosCoinciden = $pedidoEsperado && $resultado
    ? ((int)$pedidoEsperado['amount'] === (int)($resultado['amount'] ?? -1))
    : null;

$aprobado = $resultado && ($resultado['statusCode'] ?? null) == 3;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Resultado del pago · Práctica Payphone</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<div class="layout" style="max-width:560px;">

  <div class="brand"><span class="dot"></span><span>Distribuidos · Práctica Payphone</span></div>

  <div class="card">
  <?php if ($errorMensaje): ?>

    <div class="result-icon fail">✕</div>
    <p class="status-title fail">No se pudo confirmar el pago</p>
    <p class="subtitle"><?= htmlspecialchars($errorMensaje) ?></p>

  <?php elseif ($aprobado): ?>

    <div class="result-icon ok">✓</div>
    <p class="status-title ok">Pago aprobado</p>
    <p class="subtitle">La transacción fue confirmada correctamente con Payphone.</p>

    <table class="detail">
      <tr><td>Producto</td><td><?= htmlspecialchars($pedidoEsperado['producto'] ?? '—') ?></td></tr>
      <tr><td>Monto pagado</td><td>$<?= number_format(($resultado['amount'] ?? 0)/100, 2) ?></td></tr>
      <tr><td>Estado</td><td><?= htmlspecialchars($resultado['transactionStatus'] ?? '—') ?></td></tr>
      <tr><td>ID transacción Payphone</td><td><?= htmlspecialchars($resultado['transactionId'] ?? '—') ?></td></tr>
      <tr><td>clientTransactionId</td><td><?= htmlspecialchars($resultado['clientTransactionId'] ?? '—') ?></td></tr>
      <tr><td>Código de autorización</td><td><?= htmlspecialchars($resultado['authorizationCode'] ?? '—') ?></td></tr>
      <tr><td>Tarjeta</td><td><?= htmlspecialchars(($resultado['cardBrand'] ?? '—') . ' •••• ' . ($resultado['lastDigits'] ?? '')) ?></td></tr>
      <tr><td>Fecha</td><td><?= htmlspecialchars($resultado['date'] ?? '—') ?></td></tr>
    </table>

    <?php if ($montosCoinciden === false): ?>
      <p style="color:var(--error); font-size:13px; margin-top:14px;">
        ⚠ El monto confirmado no coincide con el pedido original registrado en sesión.
      </p>
    <?php endif; ?>

  <?php else: ?>

    <div class="result-icon fail">✕</div>
    <p class="status-title fail">Pago cancelado</p>
    <p class="subtitle">El cliente canceló el formulario o la transacción no fue aprobada.</p>

    <table class="detail">
      <tr><td>Estado</td><td><?= htmlspecialchars($resultado['transactionStatus'] ?? '—') ?></td></tr>
      <tr><td>clientTransactionId</td><td><?= htmlspecialchars($resultado['clientTransactionId'] ?? $clientTransactionId) ?></td></tr>
    </table>

  <?php endif; ?>

    <p class="raw-label">Respuesta cruda del API Confirm (JSON)</p>
    <div class="raw"><?= htmlspecialchars(json_encode($resultado ?? ['error' => $errorMensaje], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></div>

    <a class="btn-back" href="index.php">&larr; Realizar otro pago de prueba</a>
  </div>
</div>
</body>
</html>
<?php
// Limpiar el pedido de la sesión una vez procesado
unset($_SESSION['order']);
