<?php

declare(strict_types=1);

use Dotenv\Dotenv;

require __DIR__ . '/vendor/autoload.php';

$dotenv = Dotenv::createImmutable(__DIR__);
$dotenv->safeLoad();

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function today_as_number(): int
{
    return (int) date('Ymd');
}

function format_date_number(?int $value): ?string
{
    if (!$value) {
        return null;
    }

    $string = (string) $value;

    if (strlen($string) !== 8) {
        return $string;
    }

    return substr($string, 6, 2) . '/' . substr($string, 4, 2) . '/' . substr($string, 0, 4);
}

function get_value(array|object|null $source, string $key, mixed $default = null): mixed
{
    if (is_array($source)) {
        return $source[$key] ?? $default;
    }

    if (is_object($source)) {
        return $source->{$key} ?? $default;
    }

    return $default;
}

function to_array(mixed $value): array
{
    return json_decode(json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), true) ?? [];
}

try {
    if (!isset($_ENV['AFIP_CUIT'], $_ENV['AFIP_ACCESS_TOKEN'])) {
        throw new RuntimeException('Falta configurar AFIP_CUIT o AFIP_ACCESS_TOKEN. Revisá el README.');
    }

    $body = json_decode(file_get_contents('php://input'), true) ?? [];

    $numero_de_documento = (int) ($body['numero_de_documento'] ?? 0);
    $tipo_de_documento = (int) ($body['tipo_de_documento'] ?? 99);
    $importe_gravado = (float) ($body['importe_gravado'] ?? 100);
    $importe_exento_iva = (float) ($body['importe_exento_iva'] ?? 0);
    $importe_iva = (float) ($body['importe_iva'] ?? 21);
    $punto_de_venta = (int) ($body['punto_de_venta'] ?? 1);
    $concepto = (int) ($body['concepto'] ?? 1);
    $condicion_iva_receptor = (int) ($body['condicion_iva_receptor'] ?? 5);

    $fecha_servicio_desde = isset($body['fecha_servicio_desde']) ? (int) $body['fecha_servicio_desde'] : null;
    $fecha_servicio_hasta = isset($body['fecha_servicio_hasta']) ? (int) $body['fecha_servicio_hasta'] : null;
    $fecha_vencimiento_pago = isset($body['fecha_vencimiento_pago']) ? (int) $body['fecha_vencimiento_pago'] : null;

    $afipOptions = [
        'CUIT' => (int) $_ENV['AFIP_CUIT'],
        'access_token' => $_ENV['AFIP_ACCESS_TOKEN'],
    ];

    if (!empty($_ENV['AFIP_CERT_PATH']) && !empty($_ENV['AFIP_KEY_PATH'])) {
        $afipOptions['cert'] = file_get_contents($_ENV['AFIP_CERT_PATH']);
        $afipOptions['key'] = file_get_contents($_ENV['AFIP_KEY_PATH']);
    }

    $afip = new Afip($afipOptions);

    $tipo_de_factura = 6; // Factura B
    $lastVoucher = $afip->ElectronicBilling->GetLastVoucher($punto_de_venta, $tipo_de_factura);
    $voucherInfo = $afip->ElectronicBilling->GetVoucherInfo($lastVoucher, $punto_de_venta, $tipo_de_factura);

    $numero_de_factura = (int) $lastVoucher + 1;
    $importe_total = $importe_gravado + $importe_iva + $importe_exento_iva;
    $fecha = max((int) get_value($voucherInfo, 'CbteFch', today_as_number()), today_as_number());

    $data = [
        'CantReg' => 1,
        'PtoVta' => $punto_de_venta,
        'CbteTipo' => $tipo_de_factura,
        'Concepto' => $concepto,
        'DocTipo' => $tipo_de_documento,
        'DocNro' => $numero_de_documento,
        'CbteDesde' => $numero_de_factura,
        'CbteHasta' => $numero_de_factura,
        'CbteFch' => $fecha,
        'FchServDesde' => $fecha_servicio_desde,
        'FchServHasta' => $fecha_servicio_hasta,
        'FchVtoPago' => $fecha_vencimiento_pago,
        'ImpTotal' => $importe_total,
        'ImpTotConc' => 0,
        'ImpNeto' => $importe_gravado,
        'ImpOpEx' => $importe_exento_iva,
        'ImpIVA' => $importe_iva,
        'ImpTrib' => 0,
        'MonId' => 'PES',
        'MonCotiz' => 1,
        'CondicionIVAReceptorId' => $condicion_iva_receptor,
        'Iva' => [
            [
                'Id' => 5,
                'BaseImp' => $importe_gravado,
                'Importe' => $importe_iva,
            ],
        ],
    ];

    $billResponse = $afip->ElectronicBilling->CreateVoucher($data);

    $caeDue = (string) get_value($billResponse, 'CAEFchVto', '');
    if (str_contains($caeDue, '-')) {
        [$year, $month, $day] = explode('-', $caeDue);
        $caeDue = "$day/$month/$year";
    }

    $templateParams = [
        'voucher_number' => $numero_de_factura,
        'sales_point' => $punto_de_venta,
        'issue_date' => format_date_number($fecha),
        'cae_due_date' => $caeDue,
        'issuer_cuit' => (int) $_ENV['AFIP_CUIT'],
        'cae' => (string) get_value($billResponse, 'CAE', ''),
        'issuer_business_name' => 'Empresa imaginaria S.A.',
        'issuer_address' => 'Calle falsa 123',
        'issuer_iva_condition' => 'Responsable inscripto',
        'issuer_gross_income' => (string) $_ENV['AFIP_CUIT'],
        'issuer_activity_start_date' => format_date_number($fecha),
        'receiver_name' => 'Consumidor Final',
        'receiver_address' => '-',
        'receiver_document_type' => 99,
        'receiver_document_number' => $numero_de_documento,
        'receiver_iva_condition' => (string) $condicion_iva_receptor,
        'sale_condition' => 'Contado',
        'currency_id' => 'ARS',
        'currency_rate' => 1,
        'concept' => 1,
        'items' => [
            [
                'code' => '001',
                'description' => 'Servicio',
                'quantity' => 1,
                'unit_price' => $importe_total,
                'subtotal' => $importe_total,
            ],
        ],
        'vat_amount' => $importe_iva,
        'tributes_amount' => 0,
        'total_amount' => $importe_total,
    ];

    if ($fecha_servicio_desde) {
        $templateParams['billing_from'] = format_date_number($fecha_servicio_desde);
    }
    if ($fecha_servicio_hasta) {
        $templateParams['billing_to'] = format_date_number($fecha_servicio_hasta);
    }
    if ($fecha_vencimiento_pago) {
        $templateParams['payment_due_date'] = format_date_number($fecha_vencimiento_pago);
    }

    $pdfResponse = $afip->ElectronicBilling->CreatePDF([
        'file_name' => 'factura-b-' . str_pad((string) $numero_de_factura, 8, '0', STR_PAD_LEFT) . '.pdf',
        'template' => [
            'name' => 'invoice-b',
            'params' => $templateParams,
        ],
    ]);

    json_response(to_array($pdfResponse), 200);
} catch (Throwable $e) {
    json_response(['message' => $e->getMessage()], 400);
}
