<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #2563eb;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            background-color: #f9fafb;
            padding: 20px;
            border: 1px solid #e5e7eb;
        }
        .document-info {
            background-color: white;
            padding: 15px;
            border-radius: 5px;
            margin: 15px 0;
            border-left: 4px solid #2563eb;
        }
        .document-info h3 {
            margin-top: 0;
            color: #1f2937;
        }
        .document-info p {
            margin: 5px 0;
        }
        .tracking-number {
            font-weight: bold;
            color: #2563eb;
            font-size: 1.1em;
        }
        .footer {
            text-align: center;
            padding: 20px;
            color: #6b7280;
            font-size: 0.9em;
        }
        .button {
            display: inline-block;
            padding: 10px 20px;
            background-color: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 15px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ config('app.name') }}</h1>
    </div>
    <div class="content">
        <h2>{{ $title }}</h2>
        <p>{{ $message }}</p>
        
        <div class="document-info">
            <h3>Document Details</h3>
            <p><strong>Tracking Number:</strong> <span class="tracking-number">{{ $document->tracking_number }}</span></p>
            <p><strong>Title:</strong> {{ $document->title }}</p>
            @if($document->description)
                <p><strong>Description:</strong> {{ $document->description }}</p>
            @endif
            <p><strong>Status:</strong> {{ ucfirst(str_replace('_', ' ', $document->status)) }}</p>
            @if($document->currentOffice)
                <p><strong>Current Office:</strong> {{ $document->currentOffice->name }}</p>
            @endif
            <p><strong>Route:</strong> {{ $document->route->name }}</p>
        </div>

        @if(isset($notificationMetadata) && !empty($notificationMetadata))
            <div class="document-info">
                <h3>Additional Information</h3>
                @if(isset($notificationMetadata['from_office_name']))
                    <p><strong>From:</strong> {{ $notificationMetadata['from_office_name'] }}</p>
                @endif
                @if(isset($notificationMetadata['to_office_name']))
                    <p><strong>To:</strong> {{ $notificationMetadata['to_office_name'] }}</p>
                @endif
                @if(isset($notificationMetadata['reason']))
                    <p><strong>Reason:</strong> {{ $notificationMetadata['reason'] }}</p>
                @endif
            </div>
        @endif

        <p>
            <a href="{{ url("/documents/{$document->id}") }}" class="button">View Document</a>
        </p>
    </div>
    <div class="footer">
        <p>This is an automated notification from {{ config('app.name') }}.</p>
        <p>Please do not reply to this email.</p>
    </div>
</body>
</html>
