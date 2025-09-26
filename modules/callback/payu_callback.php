<?php
require_once '../../../init.php';
require_once '../../../includes/gatewayfunctions.php';
require_once '../../../includes/invoicefunctions.php';

$gatewayModuleName = "payu";
$gatewayParams = getGatewayVariables($gatewayModuleName);

if (!$gatewayParams['type']) {
    die("Módulo no activado");
}

// Datos recibidos de PayU //
$referenceCode = $_POST['reference_sale'] ?? '';
$transactionId = $_POST['transaction_id'] ?? '';
$statePol      = $_POST['state_pol'] ?? '';
$amount        = $_POST['value'] ?? 0;
$currency      = $_POST['currency'] ?? '';
$sign          = $_POST['sign'] ?? '';

// Normalizar monto según moneda
if (in_array($currency, ["COP", "CLP", "ARS"])) {
    $amount = number_format($amount, 0, '.', '');
} else {
    $amount = number_format($amount, 2, '.', '');
}

// Firma SHA-256 para validar callback //
$apiKey     = $gatewayParams['apiKey'];
$merchantId = $gatewayParams['merchantId'];
$signatureCheck = hash('sha256', "{$apiKey}~{$merchantId}~{$referenceCode}~{$amount}~{$currency}~{$statePol}");

// Extraer invoiceId de la referencia única //
if (preg_match("/INV([0-9]+)/", $referenceCode, $matches)) {
    $invoiceId = (int)$matches[1];
} else {
    logTransaction($gatewayModuleName, $_POST, "Error: invoiceId no válido en referencia");
    die("ERROR");
}

// Validar que la factura existe //
checkCbInvoiceID($invoiceId, $gatewayParams['name']);

// Prevenir duplicados //
checkCbTransID($transactionId);

// Validar firma y estado aprobado (4 = aprobado) //
if (hash_equals($signatureCheck, $sign) && $statePol == 4) {
    addInvoicePayment(
        $invoiceId,
        $transactionId,
        $amount,
        0,
        $gatewayModuleName
    );

    logTransaction($gatewayModuleName, $_POST, "Pago aprobado");
    echo "OK";
} else {
    logTransaction($gatewayModuleName, $_POST, "Firma inválida o estado no aprobado");
    echo "ERROR";
}
