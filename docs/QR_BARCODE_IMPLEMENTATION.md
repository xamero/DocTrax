# BAC Document Tracking System - QR Code & Barcode Implementation

## Overview

The system generates QR codes and barcodes for each document to enable easy tracking via scanning. QR codes link directly to the public tracking page, while barcodes contain the tracking number for office barcode scanners.

## QR Code Implementation

### 1. QR Code Content

**Format**: `{base_url}/track/{tracking_number}`

**Example**: 
```
https://bactracking.gov.ph/track/BAC-2024-001234
```

When scanned, users are redirected to the public tracking page for that document.

### 2. QR Code Specifications

- **Format**: PNG image
- **Size**: 200x200 pixels (minimum)
- **Error Correction**: Level H (High) - 30% error correction
- **Encoding**: UTF-8
- **Storage**: `storage/app/public/qrcodes/{tracking_number}.png`

### 3. QR Code Generation

**Package**: `simplesoftwareio/simple-qrcode`

**Installation**:
```bash
composer require simplesoftwareio/simple-qrcode
```

**Usage**:
```php
use SimpleSoftwareIO\QrCode\Facades\QrCode;

$qrCode = QrCode::format('png')
    ->size(200)
    ->errorCorrection('H')
    ->generate($trackingUrl);

Storage::disk('public')->put("qrcodes/{$trackingNumber}.png", $qrCode);
```

### 4. QR Code Display

**Routing Slip**: Top right corner, 200x200px
**Public Tracking Page**: Large, scannable display
**Document Details**: Thumbnail preview with download link

## Barcode Implementation

### 1. Barcode Content

**Format**: Tracking number only

**Example**: 
```
BAC-2024-001234
```

Barcode scanners decode the tracking number, which can then be used to access the tracking page.

### 2. Barcode Specifications

- **Format**: Code 128
- **Image Format**: PNG
- **Height**: 60 pixels
- **Width**: Variable (based on content)
- **Width Factor**: 2 pixels per bar
- **Resolution**: 300 DPI (for printing)
- **Storage**: `storage/app/public/barcodes/{tracking_number}.png`

### 3. Barcode Generation

**Package**: `picqer/php-barcode-generator`

**Installation**:
```bash
composer require picqer/php-barcode-generator
```

**Usage**:
```php
use Picqer\Barcode\BarcodeGeneratorPNG;

$generator = new BarcodeGeneratorPNG();

$barcode = $generator->getBarcode(
    $trackingNumber,
    BarcodeGeneratorPNG::TYPE_CODE_128,
    2, // width factor
    60, // height
    [0, 0, 0] // color (black)
);

Storage::disk('public')->put("barcodes/{$trackingNumber}.png", $barcode);
```

### 4. Barcode Display

**Routing Slip**: Below QR code, suitable for printing
**Document Labels**: Printed labels with barcode for physical tracking
**Office Scanners**: Compatible with standard barcode scanners

## Routing Slip Generation

### 1. Routing Slip Content

**PDF Document Contains**:

1. **Header**:
   - Agency logo
   - "BIDS AND AWARDS COMMITTEE"
   - "DOCUMENT ROUTING SLIP"

2. **Document Information**:
   - Tracking Number (large, prominent)
   - Document Title
   - Procurement Type
   - Amount
   - Registration Date

3. **Visual Codes**:
   - QR Code (top right, 200x200px)
   - Barcode (below QR code)

4. **Route Timeline**:
   - Visual timeline showing office sequence
   - Current office highlighted
   - Office checkboxes (for tracking)

5. **Tracking Instructions**:
   - "Scan QR code to track this document online"
   - Public tracking URL
   - Instructions for offices

### 2. Routing Slip Generation

**Package**: `barryvdh/laravel-dompdf` or `dompdf/dompdf`

**Installation**:
```bash
composer require barryvdh/laravel-dompdf
```

**Implementation**:
```php
use Barryvdh\DomPDF\Facade\Pdf;

$pdf = Pdf::loadView('routing-slip', [
    'document' => $document,
    'qrCodeUrl' => $qrCodeUrl,
    'barcodeUrl' => $barcodeUrl,
    'route' => $document->route,
]);

$path = "routing-slips/{$document->tracking_number}.pdf";
Storage::disk('public')->put($path, $pdf->output());

return $path;
```

### 3. Routing Slip View

**Blade Template**: `resources/views/routing-slip.blade.php`

Includes:
- Document details
- QR code image (embedded)
- Barcode image (embedded)
- Route timeline
- Office list with checkboxes

## Public Tracking Page

### 1. Access via QR Code

**URL Pattern**: `/track/{tracking_number}`

**QR Code Redirect**:
- Scan QR code → Redirect to tracking page
- No authentication required
- Read-only access

### 2. Access via Barcode

**Process**:
1. Scan barcode → Extract tracking number
2. Navigate to `/track/{tracking_number}`
3. Display document status

**Alternative**: Direct API endpoint for barcode scanners:
```
GET /api/public/track/{tracking_number}
```

Returns JSON response with document status.

### 3. Tracking Page Content

**Displayed Information**:
- Tracking Number (prominent)
- Document Title
- Current Status
- Current Office
- Timeline (office sequence with dates)
- Last Updated

**Hidden Information**:
- Internal remarks
- User names
- Office-specific notes
- Sensitive procurement details

## Implementation Service

### QrBarcodeService

Located at: `app/Services/QrBarcodeService.php`

**Methods**:
- `generateQrCode(Document $document): string` - Generate QR code
- `generateBarcode(Document $document): string` - Generate barcode
- `generateBoth(Document $document): array` - Generate both
- `getQrCodeUrl(string $path): string` - Get public URL
- `getBarcodeUrl(string $path): string` - Get public URL
- `deleteCodes(Document $document): void` - Delete codes

**Usage**:
```php
use App\Services\QrBarcodeService;

$service = new QrBarcodeService();

// Generate codes during document registration
$codes = $service->generateBoth($document);

$document->update([
    'qr_code_path' => $codes['qr_code_path'],
    'barcode_path' => $codes['barcode_path'],
]);
```

## Document Registration Flow

```php
// 1. Create document
$document = Document::create([...]);

// 2. Generate tracking number
$document->tracking_number = $this->generateTrackingNumber();

// 3. Generate QR code and barcode
$qrBarcodeService = new QrBarcodeService();
$codes = $qrBarcodeService->generateBoth($document);

// 4. Generate routing slip PDF
$routingSlipService = new RoutingSlipService();
$routingSlipPath = $routingSlipService->generate($document);

// 5. Update document with paths
$document->update([
    'qr_code_path' => $codes['qr_code_path'],
    'barcode_path' => $codes['barcode_path'],
    'routing_slip_path' => $routingSlipPath,
]);
```

## File Storage

### Storage Structure

```
storage/app/public/
├── qrcodes/
│   ├── BAC-2024-001234.png
│   ├── BAC-2024-001235.png
│   └── ...
├── barcodes/
│   ├── BAC-2024-001234.png
│   ├── BAC-2024-001235.png
│   └── ...
└── routing-slips/
    ├── BAC-2024-001234.pdf
    ├── BAC-2024-001235.pdf
    └── ...
```

### Storage Disk

**Local Development**: `public` disk (Laravel storage)
**Production**: `s3` disk (AWS S3 or compatible)

### Public URLs

All files accessible via:
- QR Code: `{app_url}/storage/qrcodes/{tracking_number}.png`
- Barcode: `{app_url}/storage/barcodes/{tracking_number}.png`
- Routing Slip: `{app_url}/storage/routing-slips/{tracking_number}.pdf`

## Testing

### QR Code Testing

1. Generate QR code for test document
2. Scan with mobile device QR scanner
3. Verify redirect to tracking page
4. Verify tracking page displays correct document

### Barcode Testing

1. Generate barcode for test document
2. Scan with barcode scanner
3. Verify tracking number extracted correctly
4. Navigate to tracking page manually
5. Verify document displayed

### Routing Slip Testing

1. Generate routing slip PDF
2. Verify all information present
3. Verify QR code and barcode readable
4. Print test page
5. Scan printed codes to verify

## Performance Considerations

### Caching

- QR codes and barcodes generated once (on registration)
- Stored in filesystem (not regenerated on each request)
- Public URLs cached (CDN in production)

### Generation Time

- QR Code: ~50-100ms
- Barcode: ~20-50ms
- Routing Slip PDF: ~200-500ms

### Optimization

- Generate codes asynchronously (queued job for high volume)
- Use image optimization (reduce file size)
- CDN for public file serving

## Future Enhancements

1. **QR Code Analytics**: Track QR code scans (analytics)
2. **Dynamic QR Codes**: Update content without regeneration
3. **Batch Generation**: Generate codes for multiple documents
4. **Custom QR Code Design**: Branded QR codes with logo
5. **Barcode Variations**: Support multiple barcode formats
