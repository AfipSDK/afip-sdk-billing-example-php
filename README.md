# Afip SDK - Ejemplo de Facturación Electrónica (PHP)

Ejemplo simple de facturación electrónica con [Afip SDK](https://afipsdk.com/) usando **PHP nativo**.
Genera **Facturas B** y devuelve un PDF.

<img width="1283" height="840" alt="image" src="https://github.com/user-attachments/assets/4ccc86be-1a54-4bd2-8f20-36ee24b5b0bc" />

## Qué hace

- Endpoint `POST /bill` con datos de factura.
- Crea comprobante electrónico (Factura B).
- Genera PDF con template `invoice-b`.
- Frontend mínimo para disparar una factura de prueba.

## Requisitos

- PHP 8.1+
- Composer
- Access token de [Afip SDK](https://app.afipsdk.com/)
- CUIT emisor

## Instalación

```bash
composer install
cp .env.example .env
```

## Variables de entorno

```env
AFIP_ACCESS_TOKEN=tu_access_token
AFIP_CUIT=20409378472

# Opcional si no usás CUIT de testing
AFIP_KEY_PATH=./afip-keys/key.key
AFIP_CERT_PATH=./afip-keys/cert.crt
```

## Ejecutar

```bash
php -S localhost:4719 router.php
```

Abrí: `http://localhost:4719`

## Endpoint

**POST** `/bill`

```json
{
  "numero_de_documento": 12345678,
  "tipo_de_documento": 99,
  "importe_gravado": 100,
  "importe_exento_iva": 0,
  "importe_iva": 21,
  "punto_de_venta": 1,
  "concepto": 1,
  "condicion_iva_receptor": 5
}
```
