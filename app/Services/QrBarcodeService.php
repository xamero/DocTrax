<?php

namespace App\Services;

use App\Models\Document;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Service for generating QR codes and barcodes for documents.
 * 
 * Requires packages:
 * - simplesoftwareio/simple-qrcode (for QR codes)
 * - picqer/php-barcode-generator (for barcodes)
 */
class QrBarcodeService
{
    /**
     * Generate QR code for a document.
     * 
     * QR code content: {base_url}/track/{tracking_number}
     * 
     * @param Document $document
     * @return string Storage path to QR code image
     */
    public function generateQrCode(Document $document): string
    {
        $trackingNumber = $document->tracking_number;
        $baseUrl = config('app.url');
        $trackingUrl = "{$baseUrl}/track/{$trackingNumber}";
        
        // Generate QR code using BaconQrCode v3.0.3
        // Use SVG renderer (no GD or Imagick required)
        $rendererStyle = new \BaconQrCode\Renderer\RendererStyle\RendererStyle(200);
        $imageBackEnd = new \BaconQrCode\Renderer\Image\SvgImageBackEnd();
        
        $renderer = new \BaconQrCode\Renderer\ImageRenderer($rendererStyle, $imageBackEnd);
        $writer = new \BaconQrCode\Writer($renderer);
        
        $qrCodeSvg = $writer->writeString(
            $trackingUrl,
            'UTF-8',
            \BaconQrCode\Common\ErrorCorrectionLevel::H() // High error correction
        );
        
        // Store QR code as SVG (can be converted to PNG later if needed)
        $fileName = "{$trackingNumber}.svg";
        $path = "qrcodes/{$fileName}";
        
        Storage::disk('public')->put($path, $qrCodeSvg);
        
        return $path;
    }

    /**
     * Generate barcode for a document.
     * 
     * Barcode content: tracking_number only (e.g., BAC-2024-001234)
     * 
     * @param Document $document
     * @return string Storage path to barcode image
     */
    public function generateBarcode(Document $document): string
    {
        $trackingNumber = $document->tracking_number;
        
        // Generate barcode using picqer/php-barcode-generator
        // Note: This package needs to be installed: composer require picqer/php-barcode-generator
        $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();
        
        // Code 128 format
        $barcode = $generator->getBarcode(
            $trackingNumber,
            $generator::TYPE_CODE_128,
            2, // width factor
            60, // height
            [0, 0, 0] // color (black)
        );
        
        // Store barcode
        $fileName = "{$trackingNumber}.png";
        $path = "barcodes/{$fileName}";
        
        Storage::disk('public')->put($path, $barcode);
        
        return $path;
    }

    /**
     * Generate both QR code and barcode for a document.
     * 
     * @param Document $document
     * @return array ['qr_code_path' => string, 'barcode_path' => string]
     */
    public function generateBoth(Document $document): array
    {
        return [
            'qr_code_path' => $this->generateQrCode($document),
            'barcode_path' => $this->generateBarcode($document),
        ];
    }

    /**
     * Get public URL for QR code.
     * 
     * @param string $path Storage path
     * @return string Public URL
     */
    public function getQrCodeUrl(string $path): string
    {
        return Storage::disk('public')->url($path);
    }

    /**
     * Get public URL for barcode.
     * 
     * @param string $path Storage path
     * @return string Public URL
     */
    public function getBarcodeUrl(string $path): string
    {
        return Storage::disk('public')->url($path);
    }

    /**
     * Delete QR code and barcode files.
     * 
     * @param Document $document
     * @return void
     */
    public function deleteCodes(Document $document): void
    {
        if ($document->qr_code_path) {
            Storage::disk('public')->delete($document->qr_code_path);
        }
        
        if ($document->barcode_path) {
            Storage::disk('public')->delete($document->barcode_path);
        }
    }
}
