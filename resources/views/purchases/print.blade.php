<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Order - {{ $purchase->purchase_number }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        :root {
            --primary: #1e3a8a;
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
            font-size: 13px;
            font-weight: 700;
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
        .data-label {
            color: var(--text-muted);
        }
        .data-val {
            font-weight: 600;
            text-align: right;
        }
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
        .totals-section {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 30px;
            gap: 20px;
        }
        .terms-notes {
            flex: 1;
            font-size: 11px;
            color: var(--text-muted);
            background: var(--bg-light);
            border: 1px solid var(--border-color);
            padding: 12px;
            border-radius: 6px;
            line-height: 1.5;
        }
        .totals-table {
            width: 280px;
            margin-bottom: 0;
        }
        .totals-table td {
            padding: 6px 10px;
            border: none;
        }
        .grand-total-row {
            border-top: 2px solid var(--primary) !important;
            font-size: 15px;
            font-weight: 800;
            color: var(--primary);
        }
        .signatures {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 24px;
            margin-top: 36px;
            padding-top: 10px;
        }
        .sig-box {
            text-align: center;
        }
        .sig-line {
            border-bottom: 1px solid var(--secondary);
            height: 40px;
            margin-bottom: 6px;
        }
        .sig-name {
            font-size: 12px;
            font-weight: 700;
        }
        .sig-title {
            font-size: 10px;
            color: var(--text-muted);
            text-transform: uppercase;
        }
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
        .badge-navy { background: #e0e7ff; color: #3730a3; }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            .sheet {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
            }
            .controls {
                display: none;
            }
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
                    Warehouse Hub: {{ $purchase->warehouse->name ?? 'Main Central Warehouse' }}<br>
                    Contact: +63 (02) 8123-4567 | support@bagsakanpos.local
                </div>
            </div>
            <div class="doc-title-box">
                <div class="doc-title">PURCHASE ORDER</div>
                <div class="doc-number">PO #: {{ $purchase->purchase_number }}</div>
                <div style="font-size: 11px; color: var(--text-muted); margin-top: 4px;">
                    Date: <strong>{{ $purchase->purchase_date ? $purchase->purchase_date->format('M d, Y') : now()->format('M d, Y') }}</strong>
                </div>
                <div style="margin-top: 5px;">
                    <span class="badge {{ $purchase->status === 'received' ? 'badge-success' : ($purchase->status === 'partial' ? 'badge-warning' : 'badge-navy') }}">
                        Status: {{ strtoupper($purchase->status) }}
                    </span>
                </div>
            </div>
        </div>

        <div class="meta-grid">
            <div class="card-box">
                <div class="card-box-title">Vendor / Supplier Details</div>
                <div class="data-row">
                    <span class="data-label">Supplier Name:</span>
                    <span class="data-val" style="font-size: 13px; color: var(--primary);">{{ $purchase->supplier->name ?? 'N/A' }}</span>
                </div>
                @if($purchase->supplier?->contact_person)
                    <div class="data-row">
                        <span class="data-label">Contact Person:</span>
                        <span class="data-val">{{ $purchase->supplier->contact_person }}</span>
                    </div>
                @endif
                @if($purchase->supplier?->phone)
                    <div class="data-row">
                        <span class="data-label">Phone / Mobile:</span>
                        <span class="data-val">{{ $purchase->supplier->phone }}</span>
                    </div>
                @endif
                @if($purchase->supplier?->address)
                    <div class="data-row">
                        <span class="data-label">Address:</span>
                        <span class="data-val" style="max-width: 220px; font-weight: normal;">{{ $purchase->supplier->address }}</span>
                    </div>
                @endif
                <div class="data-row" style="margin-top: 6px; border-top: 1px dashed #cbd5e1; padding-top: 4px;">
                    <span class="data-label">Payment Terms:</span>
                    <span class="data-val" style="color: #b45309;">{{ $purchase->payment_terms ?? $purchase->supplier?->payment_terms ?? 'Cash' }}</span>
                </div>
            </div>

            <div class="card-box">
                <div class="card-box-title">Order References & Destination</div>
                <div class="data-row">
                    <span class="data-label">Delivery Destination:</span>
                    <span class="data-val">{{ $purchase->warehouse->name ?? 'Main Warehouse' }}</span>
                </div>
                <div class="data-row">
                    <span class="data-label">Warehouse Address:</span>
                    <span class="data-val" style="max-width: 220px; font-weight: normal;">{{ $purchase->warehouse->address ?? 'Warehouse Compound' }}</span>
                </div>
                @if($purchase->purchaseRequest)
                    <div class="data-row">
                        <span class="data-label">PR Reference:</span>
                        <span class="data-val">{{ $purchase->purchaseRequest->pr_number }}</span>
                    </div>
                @endif
                @if($purchase->quotation || $purchase->purchaseRequest?->quotation)
                    @php $qtn = $purchase->quotation ?: $purchase->purchaseRequest->quotation; @endphp
                    <div class="data-row">
                        <span class="data-label">Quotation Ref:</span>
                        <span class="data-val" style="color: var(--primary);">{{ $qtn->quotation_number }} ({{ $qtn->customer_display_name ?: 'Customer Order' }})</span>
                    </div>
                @endif
                @if($purchase->invoice_dr_number)
                    <div class="data-row">
                        <span class="data-label">Supplier Invoice / DR:</span>
                        <span class="data-val">{{ $purchase->invoice_dr_number }}</span>
                    </div>
                @endif
                <div class="data-row" style="margin-top: 6px; border-top: 1px dashed #cbd5e1; padding-top: 4px;">
                    <span class="data-label">Created By:</span>
                    <span class="data-val">{{ $purchase->creator->name ?? 'System Staff' }}</span>
                </div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 20%;">SKU</th>
                    <th style="width: 35%;">Product Description</th>
                    <th class="text-center" style="width: 12%;">Qty Ordered</th>
                    <th class="text-end" style="width: 14%;">Unit Cost</th>
                    <th class="text-end" style="width: 14%;">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($purchase->lines as $idx => $line)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><strong>{{ $line->product->sku ?? 'N/A' }}</strong></td>
                        <td>
                            <div>{{ $line->product->name ?? 'Product' }}</div>
                            <div style="font-size: 10px; color: var(--text-muted);">Unit: {{ $line->unit_name }} (Conv: {{ (float)$line->conversion_factor }})</div>
                        </td>
                        <td class="text-center font-bold">
                            <strong>{{ number_format($line->quantity_ordered, 2) }}</strong> {{ $line->unit_name }}
                        </td>
                        <td class="text-end">₱{{ number_format($line->unit_cost, 2) }}</td>
                        <td class="text-end font-bold"><strong>₱{{ number_format($line->subtotal, 2) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals-section">
            <div class="terms-notes">
                <strong style="color: var(--secondary); font-size: 11px;">PURCHASE TERMS & CONDITIONS:</strong>
                <ul style="padding-left: 16px; margin-top: 6px; line-height: 1.4;">
                    <li>Please deliver goods strictly to the designated warehouse facility specified above.</li>
                    <li>Items must be accompanied by the Original Sales Invoice / Delivery Receipt referencing this PO #.</li>
                    <li>All inbound stocks are subject to quality inspection (damaged, rejected, and missing quantities will be noted upon warehouse receiving).</li>
                    <li>Payment terms: <strong>{{ $purchase->payment_terms ?? 'Cash / Approved Terms' }}</strong>.
                        @if(in_array(strtolower($purchase->payment_terms ?? ''), ['terms', 'credit', '30 days', '60 days', '15 days']))
                            Recorded to Accounts Payable upon delivery.
                        @endif
                    </li>
                </ul>
                @if($purchase->notes)
                    <div style="margin-top: 8px; padding-top: 6px; border-top: 1px dashed var(--border-color);">
                        <strong>Order Notes:</strong> {{ $purchase->notes }}
                    </div>
                @endif
            </div>

            <table class="totals-table">
                <tr>
                    <td class="data-label">Total Ordered Lines:</td>
                    <td class="data-val">{{ $purchase->lines->count() }} item(s)</td>
                </tr>
                <tr>
                    <td class="data-label">Payment Terms:</td>
                    <td class="data-val" style="color: #b45309;">{{ $purchase->payment_terms ?? 'Cash' }}</td>
                </tr>
                <tr>
                    <td class="data-label">Payment Status:</td>
                    <td class="data-val">
                        <span class="badge {{ $purchase->payment_status === 'paid' ? 'badge-success' : 'badge-warning' }}">
                            {{ strtoupper($purchase->payment_status) }}
                        </span>
                    </td>
                </tr>
                <tr class="grand-total-row">
                    <td>TOTAL AMOUNT:</td>
                    <td class="text-end">₱{{ number_format($purchase->total_amount, 2) }}</td>
                </tr>
            </table>
        </div>

        <div class="signatures">
            <div class="sig-box">
                <div class="sig-line"></div>
                @php
                    $poCreator = $purchase->creator->name ?? '';
                    if (stripos($poCreator, 'Worthy Acosta') !== false) {
                        $poCreator = '';
                    }
                @endphp
                <div class="sig-name">{{ $poCreator ?: 'Purchasing Staff' }}</div>
                <div class="sig-title">Prepared By</div>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-name">Authorized Management</div>
                <div class="sig-title">Approved & Released</div>
            </div>
            <div class="sig-box">
                <div class="sig-line"></div>
                <div class="sig-name">{{ $purchase->supplier->contact_person ?? $purchase->supplier->name ?? 'Supplier Representative' }}</div>
                <div class="sig-title">Supplier Conforme / Received By</div>
            </div>
        </div>
    </div>
</body>
</html>
