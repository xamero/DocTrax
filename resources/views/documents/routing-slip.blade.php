<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Routing Slip - {{ $document->tracking_number }}</title>
    <style>
        @media print {
            @page {
                size: A4;
                margin: 1cm;
            }
            body {
                margin: 0;
            }
            .no-print {
                display: none;
            }
        }
        
        body {
            font-family: 'Arial', sans-serif;
            max-width: 210mm;
            margin: 20px auto;
            padding: 20px;
            background: white;
            color: #000;
        }
        
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
            border-bottom: 3px solid #000;
            padding-bottom: 15px;
        }
        
        .header-left h1 {
            margin: 0;
            font-size: 24px;
            font-weight: bold;
        }
        
        .header-left h2 {
            margin: 5px 0 0 0;
            font-size: 18px;
            font-weight: normal;
        }
        
        .codes {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 10px;
        }
        
        .qr-code, .barcode {
            border: 1px solid #ddd;
            padding: 5px;
        }
        
        .qr-code img {
            display: block;
            max-width: 120px;
            width: 120px;
            height: auto;
        }
        
        .barcode img {
            display: block;
            max-width: 180px;
            width: 180px;
            height: auto;
        }
        
        .section {
            margin-bottom: 25px;
        }
        
        .section-title {
            font-size: 16px;
            font-weight: bold;
            margin-bottom: 10px;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 150px 1fr;
            gap: 10px 20px;
            margin-bottom: 15px;
        }
        
        .info-label {
            font-weight: bold;
        }
        
        .info-value {
            word-wrap: break-word;
        }
        
        .route-sequence {
            margin-top: 15px;
        }
        
        .route-step {
            display: flex;
            align-items: center;
            padding: 8px;
            margin-bottom: 8px;
            border-left: 3px solid #000;
            padding-left: 15px;
        }
        
        .route-number {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            background: #000;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            margin-right: 15px;
            flex-shrink: 0;
        }
        
        .attachments-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .attachments-list li {
            padding: 5px 0;
            border-bottom: 1px solid #eee;
        }
        
        .attachments-list li:last-child {
            border-bottom: none;
        }
        
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #000;
            font-size: 12px;
            text-align: center;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            z-index: 1000;
        }
        
        .print-button:hover {
            background: #0056b3;
        }
    </style>
</head>
<body>
    <button class="print-button no-print" onclick="window.print()">Print / Save as PDF</button>
    
    <div class="header">
        <div class="header-left">
            <h1>DOCUMENT ROUTING SLIP</h1>
            <h2>Online BAC Document Tracking System</h2>
        </div>
        <div class="codes">
            @if($document->qr_code_path)
                <div class="qr-code">
                    <img src="{{ asset('storage/' . $document->qr_code_path) }}" alt="QR Code" style="max-width: 120px; height: auto;">
                </div>
            @endif
            @if($document->barcode_path)
                <div class="barcode">
                    <img src="{{ asset('storage/' . $document->barcode_path) }}" alt="Barcode" style="max-width: 180px; height: auto;">
                </div>
            @endif
        </div>
    </div>
    
    <div class="section">
        <div class="section-title">DOCUMENT INFORMATION</div>
        <div class="info-grid">
            <div class="info-label">Tracking Number:</div>
            <div class="info-value"><strong>{{ $document->tracking_number }}</strong></div>
            
            <div class="info-label">Title:</div>
            <div class="info-value">{{ $document->title }}</div>
            
            @if($document->description)
                <div class="info-label">Description:</div>
                <div class="info-value">{{ $document->description }}</div>
            @endif
            
            <div class="info-label">Procurement Type:</div>
            <div class="info-value">{{ ucfirst(str_replace('_', ' ', $document->procurement_type)) }}</div>
            
            <div class="info-label">Amount:</div>
            <div class="info-value">₱{{ number_format($document->amount, 2) }}</div>
            
            <div class="info-label">Status:</div>
            <div class="info-value">{{ ucfirst(str_replace('_', ' ', $document->status)) }}</div>
            
            <div class="info-label">Registered Date:</div>
            <div class="info-value">{{ $document->registered_at ? $document->registered_at->format('F d, Y h:i A') : 'N/A' }}</div>
            
            @if($document->originOffice)
                <div class="info-label">Origin Office:</div>
                <div class="info-value">{{ $document->originOffice->name }}</div>
            @endif
        </div>
    </div>
    
    @if($document->attachments && $document->attachments->count() > 0)
        <div class="section">
            <div class="section-title">ATTACHMENTS</div>
            <ul class="attachments-list">
                @foreach($document->attachments as $attachment)
                    <li>
                        <strong>{{ $loop->iteration }}.</strong> {{ $attachment->original_name }}
                        @if($attachment->uploader)
                            <small style="color: #666;"> - Added by {{ $attachment->uploader->name }} on {{ $attachment->created_at->format('M d, Y h:i A') }}</small>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    
    @if($document->route && $document->route->routeOffices)
        <div class="section">
            <div class="section-title">ROUTE SEQUENCE</div>
            <div class="route-sequence">
                @foreach($document->route->routeOffices->sortBy('sequence') as $routeOffice)
                    <div class="route-step">
                        <div class="route-number">{{ $routeOffice->sequence }}</div>
                        <div>
                            <strong>{{ $routeOffice->office->name }}</strong>
                            @if($routeOffice->office->acronym)
                                <span style="color: #666;">({{ $routeOffice->office->acronym }})</span>
                            @endif
                            @if($routeOffice->estimated_days)
                                <span style="color: #666; margin-left: 10px;">Estimated: {{ $routeOffice->estimated_days }} day(s)</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
    
    <div class="footer">
        <p>Generated on {{ now()->format('F d, Y h:i A') }}</p>
        <p>For inquiries, contact the BAC Secretariat</p>
        <p>Track this document online at: {{ config('app.url') }}/track/{{ $document->tracking_number }}</p>
    </div>
    
    <script>
        // Auto-print when page loads (optional)
        // window.onload = function() {
        //     window.print();
        // };
    </script>
</body>
</html>
