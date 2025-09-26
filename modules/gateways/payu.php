<?php
if (!defined("WHMCS")) {
    die("Este archivo no puede ejecutarse directamente");
}

function payu_MetaData()
{
    return [
        'DisplayName' => 'PayU Latam',
        'APIVersion' => '1.1',
    ];
}

function payu_config()
{
    return [
        'FriendlyName' => [
            'Type' => 'System',
            'Value' => 'PayU Latam',
        ],
        'merchantId' => [
            'FriendlyName' => 'Merchant ID',
            'Type' => 'text',
            'Size' => '25',
        ],
        'accountId' => [
            'FriendlyName' => 'Account ID',
            'Type' => 'text',
            'Size' => '25',
        ],
        'apiKey' => [
            'FriendlyName' => 'API Key',
            'Type' => 'password',
            'Size' => '40',
        ],
        'testMode' => [
            'FriendlyName' => 'Modo Pruebas',
            'Type' => 'yesno',
        ],
    ];
}

function payu_link($params)
{
    $merchantId = $params['merchantId'];
    $accountId  = $params['accountId'];
    $apiKey     = $params['apiKey'];
    $testMode   = $params['testMode'];

    $currency = "USD";
    $amount   = number_format($params['amount'], 2, '.', '');

    $invoiceId = $params['invoiceid'];
    $description = "Pago Factura #" . $invoiceId;

    // Generar referencia única //
    $referenceCode = "INV" . $invoiceId . "-" . time();
    $buyerEmail = $params['clientdetails']['email'];

    $responseUrl = rtrim($params['systemurl'], '/') . '/viewinvoice.php?id=' . $invoiceId;
    $confirmationUrl = rtrim($params['systemurl'], '/') . '/modules/gateways/callback/payu.php';

    // Firma MD5 para Web Checkout //
    $signature = md5("$apiKey~$merchantId~$referenceCode~$amount~$currency");

    $actionUrl = $testMode
        ? "https://sandbox.checkout.payulatam.com/ppp-web-gateway-payu/"
        : "https://checkout.payulatam.com/ppp-web-gateway-payu/";

    $html = '<form method="post" action="' . htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') . '" style="text-align:center;">';
    $html .= '<input type="hidden" name="merchantId" value="' . htmlspecialchars($merchantId, ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<input type="hidden" name="accountId" value="' . htmlspecialchars($accountId, ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<input type="hidden" name="description" value="' . htmlspecialchars($description, ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<input type="hidden" name="referenceCode" value="' . htmlspecialchars($referenceCode, ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<input type="hidden" name="amount" value="' . $amount . '">';
    $html .= '<input type="hidden" name="tax" value="0">';
    $html .= '<input type="hidden" name="taxReturnBase" value="0">';
    $html .= '<input type="hidden" name="currency" value="' . $currency . '">';
    $html .= '<input type="hidden" name="signature" value="' . $signature . '">';
    $html .= '<input type="hidden" name="test" value="' . ($testMode ? "1" : "0") . '">';
    $html .= '<input type="hidden" name="buyerEmail" value="' . htmlspecialchars($buyerEmail, ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<input type="hidden" name="responseUrl" value="' . htmlspecialchars($responseUrl, ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<input type="hidden" name="confirmationUrl" value="' . htmlspecialchars($confirmationUrl, ENT_QUOTES, 'UTF-8') . '">';
    $html .= '<button type="submit" style="
        display:inline-flex; 
        align-items:center; 
        gap:8px;
        background-color:#d4edda; 
        border:1px solid #28a745; 
        border-radius:6px; 
        padding:4px 8px; 
        cursor:pointer;
        font-family:Arial, sans-serif;
        font-size:14px;
    ">
        <img src="https://upload.wikimedia.org/wikipedia/commons/c/cd/PayU.svg" 
             alt="PayU" 
             style="height:24px; width:auto;">
        <span style="color:#155724; font-weight:bold;">Pagar con PayU</span>
    </button>';
    $html .= '</form>';

    return $html;
}
