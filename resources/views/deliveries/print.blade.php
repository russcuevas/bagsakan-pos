<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery Receipt - {{ $delivery->dr_number }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #15803d;
            --secondary: #0f172a;
            --text-main: #1e293b;
            --text-muted: #64748b;
            --border-color: #cbd5e1;
            --bg-light: #f8fafc;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: var(--text-main);
        }
        body {
            background: #e2e8f0;
            padding: 24px;
            display: flex;
            justify-content: center;
        }
        .sheet {
            background: #ffffff;
            width: 100%;
            max-width: 820px;
            padding: 40px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border-radius: 4px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid var(--primary);
            padding-bottom: 20px;
            margin-bottom: 24px;
        }
        .company-title {
            font-size: 22px;
            font-weight: 800;
            color: var(--primary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .company-sub {
            font-size: 11px;
            color: var(--text-muted);
            margin-top: 3px;
            line-height: 1.4;
        }
        .doc-title-box {
            text-align: right;
        }
        .doc-title {
            font-size: 24px;
            font-weight: 900;
            color: var(--secondary);
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .doc-number {
            font-size: 14px;
            font-weight: 800;
            color: var(--primary);
            margin-top: 3px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }
        .card-box {
            background: var(--bg-light);
            border: 1px solid var(--border-color);
            border-radius: 6px;
            padding: 14px;
        }
        .card-box-title {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
            font-weight: 700;
            margin-bottom: 8px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
        }
        .data-row {
            display: flex;
            justify-content: space-between;
            font-size: 12px;
            margin-bottom: 4px;
        }
        .data-label { color: var(--text-muted); }
        .data-val { font-weight: 600; text-align: right; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        th {
            background: #f1f5f9;
            color: var(--secondary);
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            padding: 10px 12px;
            border-top: 1px solid var(--border-color);
            border-bottom: 2px solid var(--border-color);
            text-align: left;
        }
        td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 24px;
            margin-top: 40px;
        }
        .sig-box { text-align: center; }
        .sig-line {
            border-bottom: 1px solid var(--secondary);
            height: 40px;
            margin-bottom: 6px;
        }
        .sig-name { font-size: 12px; font-weight: 700; }
        .sig-title { font-size: 10px; color: var(--text-muted); text-transform: uppercase; }
        .controls {
            position: fixed;
            bottom: 24px;
            right: 24px;
            background: #ffffff;
            padding: 12px;
            border-radius: 8px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.2);
            display: flex;
            gap: 10px;
            z-index: 1000;
        }
        .btn-print {
            background: var(--primary);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .btn-close-print {
            background: #e2e8f0;
            color: var(--text-main);
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-success { background: #dcfce7; color: #15803d; }
        .badge-warning { background: #fef3c7; color: #b45309; }

        @media print {
            body { background: white; padding: 0; }
            .sheet { box-shadow: none; padding: 0; max-width: 100%; }
            .controls { display: none; }
        }
    </style>
</head>
<body>
    <div class="controls">
        <button class="btn-print" onclick="window.print()"><i class="bi bi-printer"></i> Print / Save to PDF</button>
        <button class="btn-close-print" onclick="window.close()">Close</button>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <div class="company-title">MW PRIME VENTURES INC.</div>
                <div class="company-sub">
                    Direct Agricultural, Trading & Inventory Logistics POS<br>
                    Warehouse: {{ $delivery->warehouse->name ?? 'Main Warehouse' }}<br>
                    Dispatch Hotline: +63 (02) 8123-4567
                </div>
            </div>
            <div class="doc-title-box">
                <div class="doc-title">DELIVERY RECEIPT</div>
                <div class="doc-number">{{ $delivery->dr_number }}</div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">
                    Delivery Date: <strong>{{ $delivery->delivery_date ? $delivery->delivery_date->format('M d, Y') : now()->format('M d, Y') }}</strong>
                </div>
                <div style="margin-top: 5px;">
                    <span class="badge {{ $delivery->status === 'delivered' ? 'badge-success' : 'badge-warning' }}">
                        {{ strtoupper(str_replace('_', ' ', $delivery->status)) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="card-box">
                <div class="card-box-title">Customer / Consignee</div>
                <div class="data-row">
                    <span class="data-label">Customer Name:</span>
                    <span class="data-val" style="font-size: 13px; color: var(--primary);">{{ $delivery->recipient_name ?: ($delivery->customer->name ?? 'Walk-in Customer') }}</span>
                </div>
                @if($delivery->recipient_contact ?: $delivery->customer?->contact_number)
                    <div class="data-row">
                        <span class="data-label">Contact Number:</span>
                        <span class="data-val">{{ $delivery->recipient_contact ?: $delivery->customer->contact_number }}</span>
                    </div>
                @endif
                <div class="data-row">
                    <span class="data-label">Delivery Address:</span>
                    <span class="data-val" style="max-width: 220px; font-weight: normal;">{{ $delivery->delivery_address ?: ($delivery->customer?->address ?? 'On-site pickup') }}</span>
                </div>
            </div>

            <div class="card-box">
                <div class="card-box-title">Order & System References</div>
                @if($delivery->quotation)
                    <div class="data-row">
                        <span class="data-label">Quotation Ref:</span>
                        <span class="data-val" style="color: #1e3a8a;">{{ $delivery->quotation->quotation_number }}</span>
                    </div>
                @endif
                @if($delivery->purchase)
                    <div class="data-row">
                        <span class="data-label">Inbound PO Ref:</span>
                        <span class="data-val">{{ $delivery->purchase->purchase_number }}</span>
                    </div>
                @endif
                @if($delivery->sale)
                    <div class="data-row">
                        <span class="data-label">Sales Invoice #:</span>
                        <span class="data-val" style="color: var(--primary);">{{ $delivery->sale->sale_number }}</span>
                    </div>
                @endif
                <div class="data-row">
                    <span class="data-label">Dispatched From:</span>
                    <span class="data-val">{{ $delivery->warehouse->name ?? 'Warehouse' }}</span>
                </div>
                @if($delivery->deliveredBy)
                    <div class="data-row">
                        <span class="data-label">Delivered By:</span>
                        <span class="data-val">{{ $delivery->deliveredBy->name }}</span>
                    </div>
                @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 20%;">SKU</th>
                    <th style="width: 45%;">Item Description</th>
                    <th class="text-center" style="width: 15%;">Unit</th>
                    <th class="text-center" style="width: 15%;">Quantity Delivered</th>
                </tr>
            </thead>
            <tbody>
                @foreach($delivery->items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><strong>{{ $item->product->sku ?? 'N/A' }}</strong></td>
                        <td>
                            <div>{{ $item->product->name ?? 'Item' }}</div>
                            @if($item->notes)
                                <div style="font-size: 10px; color: var(--text-muted);">{{ $item->notes }}</div>
                            @endif
                        </td>
                        <td class="text-center">{{ $item->unit_name }}</td>
                        <td class="text-center font-bold">
                            <strong>{{ number_format($item->quantity, 2) }}</strong>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if($delivery->proof_of_delivery_image)
            <div style="margin-bottom: 24px; padding: 12px; background: var(--bg-light); border: 1px solid var(--border-color); border-radius: 6px;">
                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; color: var(--primary); margin-bottom: 8px;">
                    <i class="bi bi-camera-fill me-1"></i> Attached Proof of Delivery (POD)
                </div>
                <img src="{{ asset('storage/' . $delivery->proof_of_delivery_image) }}" alt="Proof of Delivery" style="max-height: 220px; border-radius: 4px; border: 1px solid #cbd5e1;">
            </div>
        @endif

        <div style="font-size: 11px; color: var(--text-muted); background: var(--bg-light); border: 1px solid var(--border-color); padding: 12px; border-radius: 6px; line-height: 1.5; margin-bottom: 30px;">
            <strong>RECEIVING ACKNOWLEDGMENT:</strong><br>
            Received the above goods in good order and condition. Any discrepancies or damages must be reported to the dispatch warehouse immediately upon handover.
            @if($delivery->notes)
                <div style="margin-top: 6px; padding-top: 4px; border-top: 1px dashed #cbd5e1;">
                    <strong>Delivery Remarks:</strong> {{ $delivery->notes }}
                </div>
            @endif
        </div>

        <div class="signatures">
            <div class="sig-box">
                <div class="sig-line"></div>
                @php
                    $delivName = $delivery->deliveredBy->name ?? '';
                    if (stripos($delivName, 'Worthy Acosta') !== false) {
                        $delivName = '';
                    }
                @endphp
                <div class="sig-name">{{ $delivName ?: 'Warehouse Dispatcher' }}</div>
                <div class="sig-title">Released / Delivered By</div>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-name">Authorized Driver / Courier</div>
                <div class="sig-title">Logistics Partner / Driver</div>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-name">{{ $delivery->recipient_name ?: ($delivery->customer->name ?? 'Customer Representative') }}</div>
                <div class="sig-title">Customer Received & Accepted By</div>
            </div>
        </div>
    </div>
</body>
</html>
