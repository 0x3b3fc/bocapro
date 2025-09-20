<!DOCTYPE html>
<html lang="en">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        @page {
            margin: 2cm;
            size: A4;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 12px;
            color: #333;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }

        .header {
            border-bottom: 2px solid #2563eb;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .company-info {
            float: left;
            width: 50%;
        }

        .company-info h1 {
            color: #2563eb;
            font-size: 24px;
            margin: 0 0 10px 0;
            font-weight: bold;
        }

        .company-info p {
            margin: 2px 0;
            color: #666;
        }

        .invoice-info {
            float: right;
            width: 45%;
            text-align: right;
        }

        .invoice-info h2 {
            color: #2563eb;
            font-size: 28px;
            margin: 0 0 10px 0;
            font-weight: bold;
        }

        .invoice-details {
            background: #f8fafc;
            padding: 15px;
            border-radius: 5px;
            margin-top: 10px;
        }

        .invoice-details table {
            width: 100%;
        }

        .invoice-details td {
            padding: 3px 0;
        }

        .invoice-details .label {
            font-weight: bold;
            color: #374151;
            width: 40%;
        }

        .clearfix::after {
            content: "";
            display: table;
            clear: both;
        }

        .billing-section {
            margin: 30px 0;
        }

        .billing-info {
            float: left;
            width: 48%;
        }

        .payment-info {
            float: right;
            width: 48%;
        }

        .section-title {
            font-size: 14px;
            font-weight: bold;
            color: #374151;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 1px solid #e5e7eb;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 30px 0;
        }

        .items-table th {
            background: #2563eb;
            color: white;
            padding: 12px 8px;
            text-align: left;
            font-weight: bold;
            border: none;
        }

        .items-table td {
            padding: 10px 8px;
            border-bottom: 1px solid #e5e7eb;
        }

        .items-table tr:nth-child(even) {
            background: #f9fafb;
        }

        .text-right {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .totals-section {
            float: right;
            width: 300px;
            margin-top: 20px;
        }

        .totals-table {
            width: 100%;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 8px 12px;
            border-bottom: 1px solid #e5e7eb;
        }

        .totals-table .label {
            font-weight: bold;
            color: #374151;
        }

        .totals-table .total-row {
            background: #2563eb;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-paid {
            background: #10b981;
            color: white;
        }

        .status-pending {
            background: #f59e0b;
            color: white;
        }

        .status-overdue {
            background: #ef4444;
            color: white;
        }

        .status-draft {
            background: #6b7280;
            color: white;
        }

        .status-sent {
            background: #3b82f6;
            color: white;
        }

        .notes-section {
            margin-top: 40px;
            clear: both;
        }

        .notes-content {
            background: #f8fafc;
            padding: 15px;
            border-radius: 5px;
            border-left: 4px solid #2563eb;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            text-align: center;
            color: #6b7280;
            font-size: 11px;
        }

        .amount {
            font-weight: bold;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header clearfix">
        <div class="company-info">
            <h1>BocaPro</h1>
            <p><strong>SmartShop E-commerce Platform</strong></p>
            <p>123 Business Street</p>
            <p>Miami, FL 33101</p>
            <p>Phone: (555) 123-4567</p>
            <p>Email: sales@bocapro.test</p>
            <p>Website: www.bocapro.test</p>
        </div>

        <div class="invoice-info">
            <h2>INVOICE</h2>
            <div class="invoice-details">
                <table>
                    <tr>
                        <td class="label">Invoice #:</td>
                        <td><strong>{{ $invoice->invoice_number }}</strong></td>
                    </tr>
                    <tr>
                        <td class="label">Issue Date:</td>
                        <td>{{ $invoice->issue_date->format('F j, Y') }}</td>
                    </tr>
                    <tr>
                        <td class="label">Due Date:</td>
                        <td>{{ $invoice->due_date->format('F j, Y') }}</td>
                    </tr>
                    @if($invoice->paid_date)
                    <tr>
                        <td class="label">Paid Date:</td>
                        <td>{{ $invoice->paid_date->format('F j, Y') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td class="label">Status:</td>
                        <td>
                            <span class="status-badge status-{{ $invoice->status }}">
                                {{ ucfirst($invoice->status) }}
                            </span>
                        </td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Billing Information -->
    <div class="billing-section clearfix">
        <div class="billing-info">
            <div class="section-title">Bill To:</div>
            <strong>{{ $invoice->user->name }}</strong><br>
            @if($invoice->user->email)
                {{ $invoice->user->email }}<br>
            @endif
            @if($invoice->billing_address)
                @php
                    // billing_address can be an array (cast) or string (JSON)
                    $billingData = is_array($invoice->billing_address)
                        ? $invoice->billing_address
                        : (is_string($invoice->billing_address) ? json_decode($invoice->billing_address, true) : null);
                @endphp

                @if($billingData && is_array($billingData))
                    @if(!empty($billingData['name']) && $billingData['name'] !== $invoice->user->name)
                        <strong>{{ $billingData['name'] }}</strong><br>
                    @endif
                    @if(!empty($billingData['email']) && $billingData['email'] !== $invoice->user->email)
                        {{ $billingData['email'] }}<br>
                    @endif
                    @if(!empty($billingData['phone']))
                        {{ $billingData['phone'] }}<br>
                    @endif
                    @if(!empty($billingData['address']))
                        {{ $billingData['address'] }}<br>
                    @endif
                    @if(!empty($billingData['city']) || !empty($billingData['state']) || !empty($billingData['zip']))
                        {{ $billingData['city'] ?? '' }}@if(!empty($billingData['city']) && (!empty($billingData['state']) || !empty($billingData['zip']))), @endif{{ $billingData['state'] ?? '' }} {{ $billingData['zip'] ?? '' }}<br>
                    @endif
                    @if(!empty($billingData['country']) && $billingData['country'] !== 'US')
                        {{ $billingData['country'] }}
                    @endif
                @else
                    {!! nl2br(e($invoice->billing_address)) !!}
                @endif
            @elseif($invoice->order)
                {{ $invoice->order->shipping_name }}<br>
                {{ $invoice->order->shipping_address }}<br>
                {{ $invoice->order->shipping_city }}, {{ $invoice->order->shipping_state }} {{ $invoice->order->shipping_zip }}<br>
                @if($invoice->order->shipping_country && $invoice->order->shipping_country !== 'US')
                    {{ $invoice->order->shipping_country }}
                @endif
            @endif
        </div>

        <div class="payment-info">
            <div class="section-title">Payment Information:</div>
            <strong>Total Amount:</strong> ${{ number_format($invoice->total_amount, 2) }}<br>
            <strong>Currency:</strong> {{ strtoupper($invoice->currency ?? 'USD') }}<br>
            @if($invoice->order && $invoice->order->order_number)
                <strong>Order #:</strong> {{ $invoice->order->order_number }}<br>
            @endif
            @if($invoice->order && $invoice->order->stripe_payment_intent_id)
                <strong>Payment ID:</strong> {{ substr($invoice->order->stripe_payment_intent_id, -8) }}<br>
            @endif
        </div>
    </div>

    <!-- Items Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 50%;">Description</th>
                <th style="width: 15%;" class="text-center">Quantity</th>
                <th style="width: 17.5%;" class="text-right">Unit Price</th>
                <th style="width: 17.5%;" class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            @if($invoice->order && $invoice->order->items->count() > 0)
                @foreach($invoice->order->items as $item)
                <tr>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if($item->product && $item->product->description)
                            <br><small style="color: #6b7280;">{{ Str::limit($item->product->description, 80) }}</small>
                        @endif
                    </td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-right amount">${{ number_format($item->product_price, 2) }}</td>
                    <td class="text-right amount">${{ number_format($item->total, 2) }}</td>
                </tr>
                @endforeach
            @elseif($invoice->line_items)
                @php
                    $lineItems = is_array($invoice->line_items) ? $invoice->line_items : json_decode($invoice->line_items, true);
                @endphp
                @if($lineItems && is_array($lineItems))
                    @foreach($lineItems as $item)
                    <tr>
                        <td>
                            <strong>{{ $item['name'] ?? 'Item' }}</strong>
                            @if(isset($item['description']) && $item['description'])
                                <br><small style="color: #6b7280;">{{ $item['description'] }}</small>
                            @endif
                        </td>
                        <td class="text-center">{{ $item['quantity'] ?? 1 }}</td>
                        <td class="text-right amount">${{ number_format($item['price'] ?? 0, 2) }}</td>
                        <td class="text-right amount">${{ number_format(($item['quantity'] ?? 1) * ($item['price'] ?? 0), 2) }}</td>
                    </tr>
                    @endforeach
                @endif
            @else
                <tr>
                    <td colspan="4" class="text-center" style="padding: 30px; color: #6b7280;">
                        No items found for this invoice.
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    <!-- Totals -->
    <div class="totals-section">
        <table class="totals-table">
            <tr>
                <td class="label">Subtotal:</td>
                <td class="text-right amount">${{ number_format($invoice->subtotal, 2) }}</td>
            </tr>
            @if($invoice->discount_amount > 0)
            <tr>
                <td class="label">Discount:</td>
                <td class="text-right amount">-${{ number_format($invoice->discount_amount, 2) }}</td>
            </tr>
            @endif
            @if($invoice->tax_amount > 0)
            <tr>
                <td class="label">Tax:</td>
                <td class="text-right amount">${{ number_format($invoice->tax_amount, 2) }}</td>
            </tr>
            @endif
            <tr class="total-row">
                <td class="label" style="color: white;">Total:</td>
                <td class="text-right amount">${{ number_format($invoice->total_amount, 2) }}</td>
            </tr>
        </table>
    </div>

    <div style="clear: both;"></div>

    <!-- Notes and Terms -->
    @if($invoice->notes || $invoice->terms)
    <div class="notes-section">
        @if($invoice->notes)
        <div class="section-title">Notes:</div>
        <div class="notes-content">
            {!! nl2br(e($invoice->notes)) !!}
        </div>
        @endif

        @if($invoice->terms)
        <div class="section-title" style="margin-top: 20px;">Terms & Conditions:</div>
        <div class="notes-content">
            {!! nl2br(e($invoice->terms)) !!}
        </div>
        @endif
    </div>
    @endif

    <!-- Footer -->
    <div class="footer">
        <p>Thank you for your business!</p>
        <p>Generated on {{ now()->format('F j, Y \a\t g:i A') }} | Invoice {{ $invoice->invoice_number }}</p>
        <p>BocaPro SmartShop - Professional E-commerce Solution</p>
    </div>
</body>
</html>
