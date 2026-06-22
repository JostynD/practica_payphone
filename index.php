<?php

session_start();
require_once 'config.php';

// ---- 1. Detalle del "pedido" (esto normalmente vendría de un carrito) ----
$producto    = "2X16 RAM DDR5 PREDATOR VESTA II 6000MHZ CL32";
$descripcion = "Memoria RAM para computador de escritorio";

$amountWithoutTax = 0;     // valores no gravados con IVA
$amountWithTax     = 20000; // 10.00 USD gravado con IVA (en centavos)
$tax                = 150;  // 15% de IVA sobre amountWithTax (en centavos)
$amount             = $amountWithoutTax + $amountWithTax + $tax; // total = 1150 (11.50 USD)

// ---- 2. Identificador único de transacción (lo genera el comercio) ----
$clientTransactionId = 'ULEAM-' . date('YmdHis') . '-' . substr(uniqid(), -5);

// ---- 3. Se guarda el "pedido esperado" en sesión para validarlo luego ----
$_SESSION['order'] = [
    'clientTransactionId' => $clientTransactionId,
    'amount'              => $amount,
    'producto'            => $producto,
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Checkout · Práctica Payphone</title>
<link rel="stylesheet" href="style.css">

<!-- Dependencias oficiales de la Cajita de Pagos Payphone -->
<link rel="stylesheet" href="https://cdn.payphonetodoesposible.com/box/v2.0/payphone-payment-box.css">
<script type="module" src="https://cdn.payphonetodoesposible.com/box/v2.0/payphone-payment-box.js"></script>
</head>
<body>
<div class="layout">

  <div class="brand"><span class="dot"></span><span>Práctica Payphone</span></div>

  <div class="grid">

    <!-- Resumen del pedido -->
    <div class="card">
      <span class="badge">Modo prueba</span>
      <h1>Resumen del pedido</h1>
      <p class="subtitle">Verifica el detalle antes de pagar.</p>

      <div class="order-row">
        <div>
          <div class="label"><?= htmlspecialchars($producto) ?></div>
          <div class="desc"><?= htmlspecialchars($descripcion) ?></div>
        </div>
        <div>$<?= number_format($amountWithTax/100, 2) ?></div>
      </div>

      <div class="totals">
        <div class="line"><span>Subtotal</span><span>$<?= number_format($amountWithTax/100, 2) ?></span></div>
        <div class="line"><span>IVA (15%)</span><span>$<?= number_format($tax/100, 2) ?></span></div>
        <div class="line total"><span>Total</span><span>$<?= number_format($amount/100, 2) ?></span></div>
      </div>

      <div class="meta-id">clientTransactionId: <?= htmlspecialchars($clientTransactionId) ?></div>
    </div>

    <!-- Cajita de Pagos -->
    <div class="card">
      <h1>Pagar con Payphone</h1>
      <p class="subtitle">Tarjeta de crédito/débito o saldo Payphone.</p>
      <div id="pp-button"></div>
    </div>

  </div>
</div>

<script>
  window.addEventListener('DOMContentLoaded', () => {
    new PPaymentButtonBox({
      token: '<?= PAYPHONE_TOKEN ?>',
      storeId: '<?= PAYPHONE_STOREID ?>',
      clientTransactionId: '<?= $clientTransactionId ?>',
      amount: <?= $amount ?>,
      amountWithoutTax: <?= $amountWithoutTax ?>,
      amountWithTax: <?= $amountWithTax ?>,
      tax: <?= $tax ?>,
      currency: 'USD',
      reference: '<?= htmlspecialchars($producto) ?>',
      lang: 'es',
      defaultMethod: 'card'
    }).render('pp-button');
  });
</script>
</body>
</html>
