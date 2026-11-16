@extends('layouts.app')

@section('title', 'Transaction History - Supplier, Customer & Item')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="bi bi-clock-history text-primary me-2"></i> Master Transaction History</h1>
            <p class="page-subtitle">Comprehensive ledger and activity records per Supplier, Customer, and Item</p>
        </div>
        <div>
            <button type="button" class="btn btn-outline-primary btn-sm" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Print / Save Report
            </button>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="tabs-container mb-4" style="border-bottom: 2px solid #e2e8f0; display: flex; gap: 8px;">
        <a href="{{ route('reports.transactions', ['tab' => 'supplier']) }}"
            class="tab-item {{ $activeTab === 'supplier' ? 'active font-bold' : '' }}"
            style="padding: 10px 18px; text-decoration: none; border-bottom: 3px solid {{ $activeTab === 'supplier' ? 'var(--color-primary-blue)' : 'transparent' }}; color: {{ $activeTab === 'supplier' ? 'var(--color-primary-blue)' : 'var(--text-muted)' }};">
            <i class="bi bi-truck me-1"></i> Per Supplier History
        </a>
        <a href="{{ route('reports.transactions', ['tab' => 'customer']) }}"
            class="tab-item {{ $activeTab === 'customer' ? 'active font-bold' : '' }}"
            style="padding: 10px 18px; text-decoration: none; border-bottom: 3px solid {{ $activeTab === 'customer' ? 'var(--color-primary-blue)' : 'transparent' }}; color: {{ $activeTab === 'customer' ? 'var(--color-primary-blue)' : 'var(--text-muted)' }};">
            <i class="bi bi-people me-1"></i> Per Customer History
        </a>
        <a href="{{ route('reports.transactions', ['tab' => 'item']) }}"
            class="tab-item {{ $activeTab === 'item' ? 'active font-bold' : '' }}"
            style="padding: 10px 18px; text-decoration: none; border-bottom: 3px solid {{ $activeTab === 'item' ? 'var(--color-primary-blue)' : 'transparent' }}; color: {{ $activeTab === 'item' ? 'var(--color-primary-blue)' : 'var(--text-muted)' }};">
            <i class="bi bi-box-seam me-1"></i> Per Item (Product) History
        </a>
    </div>

    <!-- Filter Card -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.transactions') }}" style="display: flex; gap: 14px; align-items: flex-end; flex-wrap: wrap;">
                <input type="hidden" name="tab" value="{{ $activeTab }}">

                @if($activeTab === 'supplier')
                    <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                        <label class="form-label" style="font-size: 0.78rem;">Select Target Supplier <span class="text-danger">*</span></label>
                        <select name="supplier_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- Choose Supplier to View Ledger --</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" {{ $selectedSupplierId == $s->id ? 'selected' : '' }}>
                                    {{ $s->name }} (AP Balance: ₱{{ number_format($s->outstanding_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @elseif($activeTab === 'customer')
                    <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                        <label class="form-label" style="font-size: 0.78rem;">Select Target Customer <span class="text-danger">*</span></label>
                        <select name="customer_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- Choose Customer to View Ledger --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" {{ $selectedCustomerId == $c->id ? 'selected' : '' }}>
                                    {{ $c->name }} {{ $c->business_name ? "({$c->business_name})" : '' }} (AR Balance: ₱{{ number_format($c->outstanding_balance, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @elseif($activeTab === 'item')
                    <div class="form-group" style="flex: 1; min-width: 250px; margin-bottom: 0;">
                        <label class="form-label" style="font-size: 0.78rem;">Select Product / SKU <span class="text-danger">*</span></label>
                        <select name="product_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">-- Choose Product to View Ledger --</option>
                            @foreach($products as $p)
                                <option value="{{ $p->id }}" {{ $selectedProductId == $p->id ? 'selected' : '' }}>
                                    {{ $p->sku }} - {{ $p->name }} (Available: {{ number_format($p->available_stock, 1) }} {{ $p->base_unit }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="form-group" style="min-width: 130px; margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.78rem;">Date From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ $dateFrom }}">
                </div>

                <div class="form-group" style="min-width: 130px; margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.78rem;">Date To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ $dateTo }}">
                </div>

                <div style="display: flex; gap: 6px;">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-filter me-1"></i> Apply</button>
                    <a href="{{ route('reports.transactions', ['tab' => $activeTab]) }}" class="btn btn-sm btn-outline">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- TAB 1: PER SUPPLIER -->
    @if($activeTab === 'supplier')
        @if($supplierData && $supplierData['supplier'])
            @php $sup = $supplierData['supplier']; @endphp
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 24px;">
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: var(--text-muted); text-transform: uppercase;">Total PO Purchases</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: var(--color-deep-navy); margin-top: 4px;">
                            ₱{{ number_format($supplierData['total_purchases'], 2) }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-light);">{{ $sup->purchases->count() }} Purchase Orders</div>
                    </div>
                </div>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: #15803d; text-transform: uppercase;">Total Payments Settled</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #15803d; margin-top: 4px;">
                            ₱{{ number_format($supplierData['total_payments'], 2) }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-light);">Direct payments to vendor</div>
                    </div>
                </div>
                <div class="card" style="margin-bottom: 0; background: #fffbeb; border: 1px solid #fde68a;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: #b45309; text-transform: uppercase; font-weight: 700;">Outstanding AP Balance</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #b45309; margin-top: 4px;">
                            ₱{{ number_format($supplierData['outstanding_balance'], 2) }}
                        </div>
                        <div style="font-size: 0.72rem; color: #92400e;">Current Accounts Payable</div>
                    </div>
                </div>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: var(--text-muted); text-transform: uppercase;">Inbound Shipments</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #1e40af; margin-top: 4px;">
                            {{ $sup->receivingBatches->count() }} Batches
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-light);">Logged to warehouse inventory</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-journal-text text-primary me-2"></i> Vendor Activity & Transaction Ledger: {{ $sup->name }}</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Transaction Type</th>
                                    <th>Reference #</th>
                                    <th>Items / Description</th>
                                    <th>Payment Terms</th>
                                    <th style="text-align: right;">Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($supplierData['transactions'] as $tx)
                                    <tr>
                                        <td>{{ $tx['date'] }}</td>
                                        <td><span class="badge {{ $tx['type_badge'] }}">{{ $tx['type'] }}</span></td>
                                        <td>
                                            @if($tx['reference_url'])
                                                <a href="{{ $tx['reference_url'] }}" target="_blank" style="font-weight: 700; color: var(--color-primary-blue);">{{ $tx['reference'] }}</a>
                                            @else
                                                <strong>{{ $tx['reference'] }}</strong>
                                            @endif
                                        </td>
                                        <td style="max-width: 320px;">
                                            <div>{{ $tx['items_summary'] }}</div>
                                            @if($tx['notes'])
                                                <div style="font-size: 0.72rem; color: var(--text-muted);"><i class="bi bi-chat-left-text me-1"></i> {{ $tx['notes'] }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $tx['payment_terms'] }}</td>
                                        <td style="text-align: right; font-weight: 800; color: {{ $tx['amount'] < 0 ? '#15803d' : '#1e293b' }};">
                                            ₱{{ number_format(abs($tx['amount']), 2) }} {{ $tx['amount'] < 0 ? '(Paid)' : '' }}
                                        </td>
                                        <td><span class="badge badge-navy">{{ $tx['status'] }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" style="text-align: center; padding: 30px;">No transactions recorded for this supplier.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @else
            <div class="card" style="text-align: center; padding: 48px;">
                <i class="bi bi-truck text-muted" style="font-size: 3rem; display: block; margin-bottom: 12px;"></i>
                <h3 style="color: var(--color-deep-navy); margin-bottom: 6px;">Select a Supplier</h3>
                <p style="color: var(--text-muted); font-size: 0.88rem;">Please pick a supplier from the dropdown above to display their complete purchase orders, receiving logs, and payment ledger.</p>
            </div>
        @endif
    @endif

    <!-- TAB 2: PER CUSTOMER -->
    @if($activeTab === 'customer')
        @if($customerData && $customerData['customer'])
            @php $cust = $customerData['customer']; @endphp
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 24px;">
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: var(--text-muted); text-transform: uppercase;">Total Quotations</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #1e40af; margin-top: 4px;">
                            ₱{{ number_format($customerData['total_quotations'], 2) }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-light);">{{ $cust->quotations->count() }} Quotations generated</div>
                    </div>
                </div>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: #15803d; text-transform: uppercase;">Total Finalized Sales</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #15803d; margin-top: 4px;">
                            ₱{{ number_format($customerData['total_sales'], 2) }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-light);">{{ $cust->sales->count() }} Invoices / Orders</div>
                    </div>
                </div>
                <div class="card" style="margin-bottom: 0; background: #fef2f2; border: 1px solid #fecaca;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: #dc2626; text-transform: uppercase; font-weight: 700;">Outstanding AR Balance</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #dc2626; margin-top: 4px;">
                            ₱{{ number_format($customerData['outstanding_balance'], 2) }}
                        </div>
                        <div style="font-size: 0.72rem; color: #991b1b;">Credit / Uncollected balance</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-person-lines-fill text-primary me-2"></i> Customer Lifecycle & Transaction Ledger: {{ $cust->name }} {{ $cust->business_name ? "({$cust->business_name})" : '' }}</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Type</th>
                                    <th>Reference #</th>
                                    <th>Items Ordered / Delivered</th>
                                    <th>Payment Mode</th>
                                    <th style="text-align: right;">Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($customerData['transactions'] as $tx)
                                    <tr>
                                        <td>{{ $tx['date'] }}</td>
                                        <td><span class="badge {{ $tx['type_badge'] }}">{{ $tx['type'] }}</span></td>
                                        <td>
                                            @if($tx['reference_url'])
                                                <a href="{{ $tx['reference_url'] }}" target="_blank" style="font-weight: 700; color: var(--color-primary-blue);">{{ $tx['reference'] }}</a>
                                            @else
                                                <strong>{{ $tx['reference'] }}</strong>
                                            @endif
                                        </td>
                                        <td style="max-width: 320px;">
                                            <div>{{ $tx['items_summary'] }}</div>
                                            @if($tx['notes'])
                                                <div style="font-size: 0.72rem; color: var(--text-muted);"><i class="bi bi-chat-left-text me-1"></i> {{ $tx['notes'] }}</div>
                                            @endif
                                        </td>
                                        <td>{{ $tx['payment_method'] ?? 'N/A' }}</td>
                                        <td style="text-align: right; font-weight: 800; color: var(--color-deep-navy);">
                                            ₱{{ number_format($tx['amount'], 2) }}
                                        </td>
                                        <td><span class="badge badge-navy">{{ $tx['status'] }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" style="text-align: center; padding: 30px;">No transaction records found for this customer.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @else
            <div class="card" style="text-align: center; padding: 48px;">
                <i class="bi bi-people text-muted" style="font-size: 3rem; display: block; margin-bottom: 12px;"></i>
                <h3 style="color: var(--color-deep-navy); margin-bottom: 6px;">Select a Customer</h3>
                <p style="color: var(--text-muted); font-size: 0.88rem;">Please select a registered customer to view their quotations, deliveries, and payment records.</p>
            </div>
        @endif
    @endif

    <!-- TAB 3: PER ITEM (PRODUCT) -->
    @if($activeTab === 'item')
        @if($productData && $productData['product'])
            @php $prod = $productData['product']; @endphp
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 24px;">
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: var(--text-muted); text-transform: uppercase;">Available Inventory Stock</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #15803d; margin-top: 4px;">
                            {{ number_format($productData['available_stock'], 2) }} {{ $prod->base_unit }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-light);">On-hand across all warehouses</div>
                    </div>
                </div>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: var(--text-muted); text-transform: uppercase;">Average Buying Capital (COGS)</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #1e40af; margin-top: 4px;">
                            ₱{{ number_format($productData['average_cost'], 2) }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-light);">Derived from PR/PO batches</div>
                    </div>
                </div>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: var(--text-muted); text-transform: uppercase;">Standard Selling Price</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: var(--color-deep-navy); margin-top: 4px;">
                            ₱{{ number_format($productData['selling_price'], 2) }}
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-light);">Base selling unit price</div>
                    </div>
                </div>
                <div class="card" style="margin-bottom: 0;">
                    <div class="card-body" style="padding: 16px;">
                        <div style="font-size: 0.74rem; color: var(--text-muted); text-transform: uppercase;">Linked Suppliers</div>
                        <div style="font-size: 1.5rem; font-weight: 800; color: #b45309; margin-top: 4px;">
                            {{ $prod->suppliers->count() }} Vendors
                        </div>
                        <div style="font-size: 0.72rem; color: var(--text-light);">Associated suppliers in masterfile</div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3 class="card-title"><i class="bi bi-boxes text-primary me-2"></i> Inbound & Outbound Stock Ledger: {{ $prod->sku }} - {{ $prod->name }}</h3>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="custom-table">
                            <thead>
                                <tr>
                                    <th>Date & Time</th>
                                    <th>Activity / Movement</th>
                                    <th>Ref Type & ID</th>
                                    <th>Warehouse</th>
                                    <th style="text-align: center;">Qty In / Out</th>
                                    <th style="text-align: right;">Unit Capital</th>
                                    <th style="text-align: center;">Stock After</th>
                                    <th>Notes / Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($productData['movements'] as $m)
                                    <tr>
                                        <td>{{ $m['date'] }}</td>
                                        <td><span class="badge {{ $m['type_badge'] }}">{{ $m['movement_type'] }}</span></td>
                                        <td><strong>{{ $m['reference_type'] }} #{{ $m['reference_id'] }}</strong></td>
                                        <td>{{ $m['warehouse'] }}</td>
                                        <td style="text-align: center; font-weight: 800; color: {{ $m['qty_change'] > 0 ? '#15803d' : '#dc2626' }};">
                                            {{ $m['qty_change'] > 0 ? '+' : '' }}{{ number_format($m['qty_change'], 2) }}
                                        </td>
                                        <td style="text-align: right;">₱{{ number_format($m['unit_cost'], 2) }}</td>
                                        <td style="text-align: center; font-weight: 700;">{{ number_format($m['stock_after'], 2) }}</td>
                                        <td style="max-width: 250px; font-size: 0.78rem; color: var(--text-muted);">
                                            {{ $m['notes'] ?: '-' }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="8" style="text-align: center; padding: 30px;">No inventory stock movements recorded for this item yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @else
            <div class="card" style="text-align: center; padding: 48px;">
                <i class="bi bi-box-seam text-muted" style="font-size: 3rem; display: block; margin-bottom: 12px;"></i>
                <h3 style="color: var(--color-deep-navy); margin-bottom: 6px;">Select an Item (Product)</h3>
                <p style="color: var(--text-muted); font-size: 0.88rem;">Please select a product/SKU from the dropdown above to view all inbound receipts, deliveries, and stock ledger history.</p>
            </div>
        @endif
    @endif
</div>
@endsection
