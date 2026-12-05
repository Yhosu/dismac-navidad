<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Intento de Participación Inválido</title>
</head>
<body style="font-family: Arial, sans-serif; background-color: #f8fafc; color: #1e293b; padding: 20px; margin: 0;">
    <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden;">
        <div style="background-color: #dc2626; color: #ffffff; padding: 14px 20px;">
            <h2 style="margin: 0; font-size: 16px;">🚫 Registro Inválido Bloqueado (Dismac Navidad)</h2>
        </div>

        <div style="padding: 18px 20px; font-size: 14px; line-height: 1.5;">
            <p style="margin-top: 0;">
                Se detectó un intento de participación de un documento incluido en <strong>invalid_participants</strong>.
                <strong>Este registro es inválido y no puede participar en la promoción.</strong>
            </p>

            <table style="width: 100%; border-collapse: collapse; margin-top: 12px; font-size: 13px;">
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold; width: 38%;">Nombre:</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0;">{{ $payload['name'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold;">CI:</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0;">{{ $payload['ci_number'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold;">Celular:</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0;">{{ $payload['cellphone'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold;">Ciudad / Agencia:</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0;">{{ ($payload['city'] ?? '-') . (! empty($payload['city_agency']) ? ' — ' . $payload['city_agency'] : '') }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold;">Canal / Tipo:</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0;">{{ ($payload['business_unit'] ?? '-') . ' (' . ($payload['sale_type'] ?? '-') . ')' }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold;">Cód. Control:</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0;">{{ $payload['control_code'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold;">Nro. Factura:</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0;">{{ $payload['invoice_number'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold;">Monto Total:</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0;">Bs. {{ number_format((float) ($payload['total_amount'] ?? 0), 2) }}</td>
                </tr>
                <tr>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0; font-weight: bold;">Fecha de Venta:</td>
                    <td style="padding: 6px 8px; border-bottom: 1px solid #e2e8f0;">{{ $payload['sale_date'] ?? '-' }}</td>
                </tr>
                @if (! empty($payload['invoice_url']))
                <tr>
                    <td style="padding: 6px 8px; font-weight: bold;">Factura SIAT / Link:</td>
                    <td style="padding: 6px 8px;"><a href="{{ $payload['invoice_url'] }}" target="_blank" style="color: #2563eb;">Ver factura</a></td>
                </tr>
                @endif
            </table>
        </div>
    </div>
</body>
</html>
