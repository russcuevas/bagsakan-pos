@extends('layouts.app')

@section('title', 'Purchases & Inbound Deliveries')
@section('page_title', 'Purchases & Supplier Invoices')

@section('content')
<!-- Tabs Header: POs vs Delivered Items (Warehouse Portal) -->
<div style="display: flex; gap: 8px; border-bottom: 2px solid #e2e8f0; margin-bottom: 20px; background: #fff; padding: 6px 16px; border-radius: 8px 8px 0 0;">
    <button type="button" class="btn btn-link tab-btn active" id="tabBtnPO" onclick="switchAdminPOTab('po')"
        style="text-decoration: none; font-weight: 700; color: #1e40af; border-bottom: 3px solid #1e40af; border-radius: 0; padding: 10px 16px; display: inline-flex; align-items: center; gap: 6px;">
        <i class="bi bi-cart-check-fill"></i> Purchase Orders (PO)
        <span class="badge badge-navy ms-1">{{ $purchases->count() }}</span>
    </button>
    <button type="button" class="btn btn-link tab-btn" id="tabBtnDelivered" onclick="switchAdminPOTab('delivered')"
        style="text-decoration: none; font-weight: 600; color: #64748b; border-bottom: 3px solid transparent; border-radius: 0; padding: 10px 16px; display: inline-flex; align-items: center; gap: 6px;">
        <i class="bi bi-truck"></i> Delivered Items (Warehouse Portal)
        <span class="badge badge-success ms-1">{{ $deliveredBatches->count() }}</span>
    </button>
</div>

<!-- Tab Pane 1: Purchase Orders (PO) -->
<div id="poTabPane" class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Purchases & Inbound Receipts</h2>
            <p class="card-description">Track purchase orders, multi-supplier POs, supplier delivery receipts (DR), and batch receiving</p>
        </div>
        <button type="button" class="btn btn-primary" onclick="openModal('addPurchaseModal')">
            <i class="bi bi-cart-plus me-1"></i> New Purchase Entry / PO
        </button>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="custom-table datatable-init">
                <thead>
                    <tr>
                        <th>PO Number</th>
                        <th>Supplier</th>
                        <th>DR / Invoice #</th>
                        <th>Warehouse</th>
                        <th>Purchase Date</th>
                        <th>Ordered / Received</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th style="text-align: right; min-width: 230px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchases as $p)
                        @php
                            $totalOrdered = $p->total_ordered_quantity;
                            $totalReceived = $p->total_received_quantity;
                            $deficit = $p->deficit_quantity;
                            $isPartial = $p->is_partial;
                        @endphp
                        <tr>
                            <td><strong>{{ $p->purchase_number }}</strong></td>
                            <td>
                                @if($p->is_multi_supplier)
                                    <span class="badge badge-navy" title="{{ $p->supplier_display }}">
                                        <i class="bi bi-people-fill me-1"></i> Multi-Supplier ({{ $p->lines->pluck('supplier_id')->filter()->unique()->count() }})
                                    </span>
                                @else
                                    <span style="font-weight: 600;">{{ $p->supplier->name ?? (method_exists($p->lines->first() ?? null, 'supplier') ? $p->lines->first()?->supplier?->name : 'N/A') }}</span>
                                @endif
                            </td>
                            <td>{{ $p->invoice_dr_number ?? 'Pending DR' }}</td>
                            <td>{{ $p->warehouse->name ?? 'Main' }}</td>
                            <td style="font-size: 0.8rem; color: var(--text-light);">{{ $p->purchase_date->format('M d, Y') }}</td>
                            <td>
                                <div style="font-size: 0.82rem;">
                                    <span>Ordered: <strong>{{ number_format($totalOrdered, 1) }}</strong></span>
                                </div>
                                <div style="font-size: 0.82rem;">
                                    <span>Received: <strong class="{{ $totalReceived > 0 ? 'text-success' : 'text-muted' }}">{{ number_format($totalReceived, 1) }}</strong></span>
                                </div>
                                @if($deficit > 0 && $totalReceived > 0)
                                    <div style="font-size: 0.75rem; color: #dc2626; font-weight: 700;">
                                        Deficit: {{ number_format($deficit, 1) }} to follow
                                    </div>
                                @endif
                            </td>
                            <td style="font-weight: 800; color: var(--color-deep-navy);">₱{{ number_format($p->total_amount, 2) }}</td>
                            <td>
                                @if($p->status === 'received' && $deficit <= 0)
                                    <span class="badge badge-success"><i class="bi bi-check-circle me-1"></i> Received & Stocked</span>
                                @elseif($isPartial || ($p->status === 'partial') || ($totalReceived > 0 && $deficit > 0))
                                    <span class="badge badge-warning" style="background: #f59e0b; color: #fff;">
                                        <i class="bi bi-hourglass-split me-1"></i> Received Partial
                                    </span>
                                    <div style="font-size: 0.72rem; margin-top: 3px; font-weight: 700; color: #b45309;">
                                        Deficit: {{ number_format($deficit, 1) }} left
                                    </div>
                                @elseif($p->status === 'ordered')
                                    <span class="badge badge-navy"><i class="bi bi-hourglass-split me-1"></i> Awaiting Delivery</span>
                                @else
                                    <span class="badge badge-navy">{{ ucfirst($p->status) }}</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <div style="display: inline-flex; gap: 4px; align-items: center; justify-content: flex-end; flex-wrap: wrap;">
                                    @if($p->status !== 'received' || $deficit > 0)
                                        <button type="button" class="btn btn-sm btn-success" onclick="openReceiveModal({{ $p->id }})" title="Receive Goods & Stock">
                                            <i class="bi bi-box-arrow-in-down me-1"></i> {{ $totalReceived > 0 ? 'Receive More' : 'Receive' }}
                                        </button>
                                    @endif
                                    @if($totalReceived > 0)
                                        <button type="button" class="btn btn-sm btn-info text-white" onclick="viewReceivingHistory({{ $p->id }}, 'admin')" title="View Receiving History & Breakdown">
                                            <i class="bi bi-clock-history me-1"></i> History
                                        </button>
                                    @endif
                                    @if($p->status !== 'received' || $deficit > 0)
                                        <button type="button" class="btn btn-sm btn-warning" onclick="openEditPurchaseModal({{ $p->id }})" title="Edit PO Details & Items">
                                            <i class="bi bi-pencil me-1"></i> Edit
                                        </button>
                                    @endif
                                    <a href="{{ route('admin.purchases.print', $p->id) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Print / Save to PDF">
                                        <i class="bi bi-printer"></i> PDF
                                    </a>
                                    <button type="button" class="btn btn-sm btn-secondary" onclick="viewPurchase({{ $p->id }})" title="View PO Details">
                                        <i class="bi bi-eye"></i> View
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Tab Pane 2: Delivered Items (Warehouse Portal) -->
<div id="deliveredItemsTabPane" class="card" style="display: none;">
    <div class="card-header" style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
        <div>
            <h2 class="card-title"><i class="bi bi-truck text-success me-2"></i> Delivered Items & Batch Intake (Warehouse Portal)</h2>
            <p class="card-description">Live stream of delivered inventory batches, supplier delivery receipts (DR), discrepancies, and invoice payment statuses straight from the warehouse portal</p>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="custom-table datatable-init">
                <thead>
                    <tr>
                        <th>Batch Code</th>
                        <th>PO Ref #</th>
                        <th>Supplier DR / Inv #</th>
                        <th>Product & SKU</th>
                        <th>Supplier</th>
                        <th>Warehouse</th>
                        <th>Delivered Qty</th>
                        <th>Discrepancy (Damaged/Rejected/Missing)</th>
                        <th>Invoice Status</th>
                        <th>Receipt Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($deliveredBatches as $b)
                        <tr>
                            <td><strong>{{ $b->batch_code }}</strong></td>
                            <td>
                                @if($b->purchase)
                                    <a href="javascript:void(0)" onclick="viewPurchase({{ $b->purchase_id }})" class="badge badge-navy text-decoration-none" title="View parent PO">
                                        {{ $b->purchase->purchase_number }}
                                    </a>
                                @else
                                    <span class="text-muted">Direct Batch</span>
                                @endif
                            </td>
                            <td>{{ $b->invoice_dr_number ?? 'Pending DR' }}</td>
                            <td>
                                <strong>{{ $b->product->name ?? 'N/A' }}</strong>
                                <div style="font-size: 0.74rem; color: var(--text-light);">{{ $b->product->sku ?? '' }}</div>
                            </td>
                            <td>{{ $b->supplier->name ?? 'N/A' }}</td>
                            <td><span class="badge badge-navy">{{ $b->warehouse->name ?? 'Main' }}</span></td>
                            <td style="font-weight: 800; color: #065F46;">
                                {{ number_format($b->initial_quantity, 2) }} {{ $b->product->base_unit ?? '' }}
                            </td>
                            <td>
                                @php
                                    $hasDiscrepancy = ($b->quantity_damaged > 0 || $b->quantity_rejected > 0 || $b->quantity_missing > 0);
                                @endphp
                                @if($hasDiscrepancy)
                                    <div style="font-size: 0.74rem;">
                                        @if($b->quantity_damaged > 0)
                                            <span class="text-danger"><i class="bi bi-x-circle me-1"></i>Damaged: <strong>{{ number_format($b->quantity_damaged, 1) }}</strong></span><br>
                                        @endif
                                        @if($b->quantity_rejected > 0)
                                            <span style="color: #b45309;"><i class="bi bi-slash-circle me-1"></i>Rejected: <strong>{{ number_format($b->quantity_rejected, 1) }}</strong></span><br>
                                        @endif
                                        @if($b->quantity_missing > 0)
                                            <span class="text-secondary"><i class="bi bi-dash-circle me-1"></i>Missing: <strong>{{ number_format($b->quantity_missing, 1) }}</strong></span><br>
                                        @endif
                                        @if($b->damage_notes)
                                            <small class="text-muted fst-italic">{{ $b->damage_notes }}</small>
                                        @endif
                                    </div>
                                @else
                                    <span class="badge badge-success"><i class="bi bi-check-circle me-1"></i> Clean Delivery</span>
                                @endif
                            </td>
                            <td>
                                @if($b->is_invoice_paid)
                                    <span class="badge badge-success"><i class="bi bi-check-circle-fill me-1"></i> Paid</span>
                                @else
                                    <span class="badge badge-warning" style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a;">
                                        <i class="bi bi-clock-history me-1"></i> On Terms / AP
                                    </span>
                                @endif
                            </td>
                            <td style="font-size: 0.8rem; color: var(--text-light);">{{ $b->receipt_date ? $b->receipt_date->format('M d, Y') : 'N/A' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Purchase Modal -->
<div id="addPurchaseModal" class="modal-overlay">
    <div class="modal-dialog modal-xl">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-cart-plus text-primary me-2"></i> Create Inbound Purchase Order (Single or Multi-Supplier)</h3>
            <button type="button" class="modal-close-btn" data-close-modal="addPurchaseModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <form action="{{ route('admin.purchases.store') }}" method="POST" class="ajax-form">
            @csrf
            <div class="modal-body">
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div class="form-group">
                        <label class="form-label" for="po_sup">Primary / Default Supplier <span style="font-size: 0.75rem; color: var(--text-muted);">(Optional / Applies to rows)</span></label>
                        <select id="po_sup" name="supplier_id" class="form-select select2-init" onchange="syncHeaderSupplier(this.value)">
                            <option value="">-- Multi-Supplier (Select Per Line Item) --</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" data-terms="{{ $s->payment_terms }}">{{ $s->name }} ({{ $s->payment_terms }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="po_wh">Destination Warehouse <span class="text-danger">*</span></label>
                        <select id="po_wh" name="warehouse_id" class="form-select select2-init" required>
                            @foreach($warehouses as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="po_date">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" id="po_date" name="purchase_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label class="form-label" for="po_dr">Supplier Invoice / DR Number</label>
                        <input type="text" id="po_dr" name="invoice_dr_number" class="form-control" placeholder="e.g. DR 10558 or SI 88910">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="po_terms">Payment Terms</label>
                        <input type="text" id="po_terms" name="payment_terms" class="form-control" placeholder="e.g. 15 Days, Cash, 30 Days" value="Cash">
                    </div>
                </div>

                <!-- Line items table -->
                <div style="margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <label class="form-label" style="margin-bottom: 0; font-size: 0.95rem;">
                            <i class="bi bi-list-check text-primary me-1"></i> Line Items (Supports Different Suppliers per Item)
                        </label>
                        <button type="button" class="btn btn-sm btn-outline" onclick="addPurchaseLineRow()">
                            <i class="bi bi-plus-lg me-1"></i> Add Item Line
                        </button>
                    </div>

                    <table class="custom-table" style="font-size: 0.84rem;">
                        <thead>
                            <tr>
                                <th style="width: 28%;">Product SKU</th>
                                <th style="width: 22%;">Supplier <span class="text-primary">*</span></th>
                                <th style="width: 14%;">Purchase Unit</th>
                                <th style="width: 11%;">Quantity</th>
                                <th style="width: 11%;">Unit Cost (₱)</th>
                                <th style="width: 10%;">Subtotal (₱)</th>
                                <th style="width: 4%;"></th>
                            </tr>
                        </thead>
                        <tbody id="poLineItemsBody">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" style="text-align: right; font-weight: 800; font-size: 1rem;">Total Order Amount:</td>
                                <td style="font-weight: 800; font-size: 1.1rem; color: var(--color-primary-blue);" id="poTotalAmountDisplay">₱0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="background: var(--color-mist-blue); border: 1.5px solid #d2eaf8; border-radius: var(--radius-sm); padding: 14px 18px; margin-bottom: 16px; display: flex; align-items: center; gap: 12px;">
                    <input type="checkbox" id="auto_receive" name="auto_receive" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                    <label for="auto_receive" style="cursor: pointer; margin-bottom: 0; font-size: 0.88rem; font-weight: 600; color: var(--color-deep-navy);">
                        Confirm and Post Goods Immediately to Warehouse Inventory (Generates supplier lots/batches & updates weighted average cost)
                    </label>
                </div>

                <div class="form-group">
                    <label class="form-label" for="po_notes">Notes</label>
                    <textarea id="po_notes" name="notes" class="form-control" rows="2" placeholder="Driver name, plate number, inspection remarks..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="addPurchaseModal">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Submit Purchase Entry</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Purchase Modal -->
<div id="editPurchaseModal" class="modal-overlay">
    <div class="modal-dialog modal-xl">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-pencil text-warning me-2"></i> Edit Purchase Order: <span id="editPoNumberText"></span></h3>
            <button type="button" class="modal-close-btn" data-close-modal="editPurchaseModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="editPurchaseForm" onsubmit="submitEditPurchase(event)">
            @csrf
            <input type="hidden" id="edit_po_id">
            <div class="modal-body">
                <div style="display: grid; grid-template-columns: 2fr 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div class="form-group">
                        <label class="form-label" for="edit_po_sup">Primary / Default Supplier</label>
                        <select id="edit_po_sup" name="supplier_id" class="form-select">
                            <option value="">-- Multi-Supplier (Select Per Line Item) --</option>
                            @foreach($suppliers as $s)
                                <option value="{{ $s->id }}" data-terms="{{ $s->payment_terms }}">{{ $s->name }} ({{ $s->payment_terms }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_po_wh">Destination Warehouse <span class="text-danger">*</span></label>
                        <select id="edit_po_wh" name="warehouse_id" class="form-select" required>
                            @foreach($warehouses as $w)
                                <option value="{{ $w->id }}">{{ $w->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_po_date">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" id="edit_po_date" name="purchase_date" class="form-control" required>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 20px;">
                    <div class="form-group">
                        <label class="form-label" for="edit_po_dr">Supplier Invoice / DR Number</label>
                        <input type="text" id="edit_po_dr" name="invoice_dr_number" class="form-control" placeholder="e.g. DR 10558 or SI 88910">
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="edit_po_terms">Payment Terms</label>
                        <input type="text" id="edit_po_terms" name="payment_terms" class="form-control" placeholder="e.g. 15 Days, Cash, 30 Days">
                    </div>
                </div>

                <!-- Line items table -->
                <div style="margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <label class="form-label" style="margin-bottom: 0; font-size: 0.95rem;">
                            <i class="bi bi-list-check text-primary me-1"></i> Line Items (Fully Editable)
                        </label>
                        <button type="button" class="btn btn-sm btn-outline" onclick="addEditPurchaseLineRow()">
                            <i class="bi bi-plus-lg me-1"></i> Add Item Line
                        </button>
                    </div>

                    <table class="custom-table" style="font-size: 0.84rem;">
                        <thead>
                            <tr>
                                <th style="width: 28%;">Product SKU</th>
                                <th style="width: 22%;">Supplier <span class="text-primary">*</span></th>
                                <th style="width: 14%;">Purchase Unit</th>
                                <th style="width: 11%;">Quantity Ordered</th>
                                <th style="width: 11%;">Unit Cost (₱)</th>
                                <th style="width: 10%;">Subtotal (₱)</th>
                                <th style="width: 4%;"></th>
                            </tr>
                        </thead>
                        <tbody id="editPoLineItemsBody">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="5" style="text-align: right; font-weight: 800; font-size: 1rem;">Total Order Amount:</td>
                                <td style="font-weight: 800; font-size: 1.1rem; color: var(--color-primary-blue);" id="editPoTotalAmountDisplay">₱0.00</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="form-group">
                    <label class="form-label" for="edit_po_notes">Order Notes / Delivery Remarks</label>
                    <textarea id="edit_po_notes" name="notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-close-modal="editPurchaseModal">Cancel</button>
                <button type="submit" class="btn btn-warning" id="submitEditPoBtn">
                    <i class="bi bi-check2-circle me-1"></i> Save Changes to PO
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Receive Goods Modal -->
<div id="receiveGoodsModal" class="modal-overlay">
    <div class="modal-dialog modal-xl">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-box-arrow-in-down text-success me-2"></i> Receive Inbound Delivery (Multi-Supplier Lot Tracking)</h3>
            <button type="button" class="modal-close-btn" data-close-modal="receiveGoodsModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="receiveGoodsForm" method="POST" class="ajax-form">
            @csrf
            <div class="modal-body" id="receiveGoodsBody">
                <div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="receiveGoodsModal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Confirm & Post to Inventory</button>
            </div>
        </form>
    </div>
</div>

<!-- View Purchase Details Modal -->
<div id="viewPurchaseModal" class="modal-overlay">
    <div class="modal-dialog modal-xl">
        <div class="modal-header">
            <h3 class="modal-title" id="viewPoTitle"><i class="bi bi-file-earmark-text text-primary me-2"></i> Purchase Order Details</h3>
            <button type="button" class="modal-close-btn" data-close-modal="viewPurchaseModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="modal-body" id="viewPurchaseBody">
            <div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>
        </div>
        <div class="modal-footer" id="viewPurchaseFooter">
            <a id="viewPoPrintBtn" href="#" target="_blank" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i> Print / Save to PDF</a>
            <button type="button" class="btn btn-secondary" data-close-modal="viewPurchaseModal">Close</button>
        </div>
    </div>
</div>
<!-- Receiving History & Delivery Breakdown Modal -->
<div id="receivingHistoryModal" class="modal-overlay">
    <div class="modal-dialog modal-xl" style="max-width: 950px;">
        <div class="modal-header">
            <h3 class="modal-title" id="historyModalTitle"><i class="bi bi-clock-history text-info me-2"></i> Delivery & Receiving History Breakdown</h3>
            <button type="button" class="modal-close-btn" data-close-modal="receivingHistoryModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="modal-body" id="receivingHistoryBody">
            <div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-close-modal="receivingHistoryModal">Close</button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const availableProducts = {!! json_encode($products) !!};
    const availableSuppliers = {!! json_encode($suppliers) !!};
    let poLineIdx = 0;

    function syncHeaderSupplier(supId) {
        if (!supId) return;
        const selectedSupplier = availableSuppliers.find(s => s.id == supId);
        if (selectedSupplier && selectedSupplier.payment_terms) {
            document.getElementById('po_terms').value = selectedSupplier.payment_terms;
        }

        // Update rows that have no supplier selected yet
        document.querySelectorAll('[id^="poSup_"]').forEach(selectEl => {
            if (!selectEl.value) {
                selectEl.value = supId;
            }
        });
    }

    function addPurchaseLineRow() {
        poLineIdx++;
        const tr = document.createElement('tr');
        tr.id = `poRow_${poLineIdx}`;

        const headerSup = document.getElementById('po_sup')?.value || '';

        tr.innerHTML = `
            <td>
                <select name="items[${poLineIdx}][product_id]" class="form-select form-select-sm" required onchange="onProductSelect(${poLineIdx}, this.value)">
                    <option value="">Select Product...</option>
                    ${availableProducts.map(p => `<option value="${p.id}">${p.sku} - ${p.name}</option>`).join('')}
                </select>
            </td>
            <td>
                <select id="poSup_${poLineIdx}" name="items[${poLineIdx}][supplier_id]" class="form-select form-select-sm" required>
                    <option value="">Select Supplier...</option>
                    ${availableSuppliers.map(s => `<option value="${s.id}" ${s.id == headerSup ? 'selected' : ''}>${s.name}</option>`).join('')}
                </select>
            </td>
            <td>
                <select id="poUnit_${poLineIdx}" name="items[${poLineIdx}][unit_name]" class="form-select form-select-sm" required onchange="onUnitSelect(${poLineIdx})">
                    <option value="kg">kg</option>
                </select>
                <input type="hidden" id="poFactor_${poLineIdx}" name="items[${poLineIdx}][conversion_factor]" value="1">
            </td>
            <td>
                <input type="number" step="0.01" id="poQty_${poLineIdx}" name="items[${poLineIdx}][quantity]" class="form-control form-control-sm" placeholder="Qty" required oninput="calcPoRow(${poLineIdx})">
            </td>
            <td>
                <input type="number" step="0.01" id="poCost_${poLineIdx}" name="items[${poLineIdx}][unit_cost]" class="form-control form-control-sm" placeholder="Cost ₱" required oninput="calcPoRow(${poLineIdx})">
            </td>
            <td style="font-weight: 700; color: var(--color-deep-navy);" id="poSubtotal_${poLineIdx}">₱0.00</td>
            <td>
                <button type="button" class="btn btn-sm btn-danger" onclick="document.getElementById('poRow_${poLineIdx}').remove(); calcPoTotal();">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        document.getElementById('poLineItemsBody').appendChild(tr);
    }

    function onProductSelect(idx, productId) {
        const prod = availableProducts.find(x => x.id == productId);
        const unitSelect = document.getElementById(`poUnit_${idx}`);
        unitSelect.innerHTML = '';

        if (prod && prod.units && prod.units.length > 0) {
            prod.units.forEach(u => {
                const opt = document.createElement('option');
                opt.value = u.unit_name;
                opt.innerText = u.unit_name;
                opt.dataset.factor = u.conversion_factor;
                unitSelect.appendChild(opt);
            });
            document.getElementById(`poFactor_${idx}`).value = prod.units[0].conversion_factor;
        } else if (prod) {
            const opt = document.createElement('option');
            opt.value = prod.base_unit;
            opt.innerText = prod.base_unit;
            opt.dataset.factor = 1;
            unitSelect.appendChild(opt);
            document.getElementById(`poFactor_${idx}`).value = 1;
        }

        // Auto-select preferred supplier for this product if row supplier not set
        const supSelect = document.getElementById(`poSup_${idx}`);
        if (prod && prod.suppliers && prod.suppliers.length > 0 && (!supSelect.value || supSelect.value === '')) {
            supSelect.value = prod.suppliers[0].id;
        }

        calcPoRow(idx);
    }

    function onUnitSelect(idx) {
        const unitSelect = document.getElementById(`poUnit_${idx}`);
        const selectedOpt = unitSelect.options[unitSelect.selectedIndex];
        document.getElementById(`poFactor_${idx}`).value = selectedOpt.dataset.factor || 1;
        calcPoRow(idx);
    }

    function calcPoRow(idx) {
        const qty = parseFloat(document.getElementById(`poQty_${idx}`)?.value) || 0;
        const cost = parseFloat(document.getElementById(`poCost_${idx}`)?.value) || 0;
        const subtotal = qty * cost;
        const el = document.getElementById(`poSubtotal_${idx}`);
        if (el) el.innerText = '₱' + subtotal.toFixed(2);
        calcPoTotal();
    }

    function calcPoTotal() {
        let total = 0;
        document.querySelectorAll('[id^="poSubtotal_"]').forEach(el => {
            const val = parseFloat(el.innerText.replace('₱', '')) || 0;
            total += val;
        });
        document.getElementById('poTotalAmountDisplay').innerText = '₱' + total.toFixed(2);
    }

    function viewPurchase(id) {
        openModal('viewPurchaseModal');
        document.getElementById('viewPurchaseBody').innerHTML = '<div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>';

        fetch(`/admin/purchases/${id}`, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(res => {
                const p = res.data;
                document.getElementById('viewPoTitle').innerText = `Purchase Order ${p.purchase_number}`;
                const footer = document.getElementById('viewPurchaseFooter');
                if (footer) {
                    let editBtnHtml = '';
                    if (p.status !== 'received' || (p.deficit_quantity && p.deficit_quantity > 0)) {
                        editBtnHtml = `<button type="button" class="btn btn-warning" onclick="closeModal('viewPurchaseModal'); openEditPurchaseModal(${p.id})"><i class="bi bi-pencil me-1"></i> Edit PO</button>`;
                    }
                    footer.innerHTML = `
                        ${editBtnHtml}
                        <a id="viewPoPrintBtn" href="/admin/purchases/${p.id}/print" target="_blank" class="btn btn-outline-primary"><i class="bi bi-printer me-1"></i> Print / Save to PDF</a>
                        <button type="button" class="btn btn-secondary" data-close-modal="viewPurchaseModal">Close</button>
                    `;
                }

                document.getElementById('viewPurchaseBody').innerHTML = `
                    <div style="display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 16px; background: var(--body-bg); padding: 14px; border-radius: var(--radius-sm); margin-bottom: 16px;">
                        <div>
                            <div style="font-size: 0.74rem; color: var(--text-light);">Supplier / Type</div>
                            <div style="font-weight: 700; color: var(--color-deep-navy);">
                                ${p.is_multi_supplier ? '<span class="badge badge-navy"><i class="bi bi-people-fill me-1"></i> Multi-Supplier PO</span>' : (p.supplier ? p.supplier.name : 'N/A')}
                            </div>
                        </div>
                        <div>
                            <div style="font-size: 0.74rem; color: var(--text-light);">DR / Invoice #</div>
                            <div style="font-weight: 700;">${p.invoice_dr_number || 'N/A'}</div>
                        </div>
                        <div>
                            <div style="font-size: 0.74rem; color: var(--text-light);">Purchase Date</div>
                            <div style="font-weight: 700;">${p.formatted_purchase_date || p.purchase_date}</div>
                        </div>
                    </div>

                    <h4 style="font-size: 0.9rem; font-weight: 700; margin-bottom: 8px;">Ordered Items</h4>
                    <table class="custom-table" style="font-size: 0.84rem;">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Supplier</th>
                                <th>Unit</th>
                                <th>Qty Ordered</th>
                                <th>Qty Received</th>
                                <th>Unit Cost</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${p.lines.map(l => `
                                <tr>
                                    <td><strong>${l.product ? l.product.name : 'N/A'}</strong> <span style="font-size: 0.75rem; color: var(--text-muted);">(${l.product ? l.product.sku : ''})</span></td>
                                    <td>
                                        <span class="badge badge-navy" style="font-size: 0.78rem;">
                                            <i class="bi bi-truck me-1"></i>${l.supplier ? l.supplier.name : (p.supplier ? p.supplier.name : 'N/A')}
                                        </span>
                                    </td>
                                    <td>${l.unit_name}</td>
                                    <td>${parseFloat(l.quantity_ordered).toFixed(2)}</td>
                                    <td><span class="badge ${parseFloat(l.quantity_received) >= parseFloat(l.quantity_ordered) ? 'badge-success' : 'badge-warning'}">${parseFloat(l.quantity_received).toFixed(2)}</span></td>
                                    <td>₱${parseFloat(l.unit_cost).toFixed(2)}</td>
                                    <td style="font-weight: 700;">₱${parseFloat(l.subtotal).toFixed(2)}</td>
                                </tr>
                            `).join('')}
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="6" style="text-align: right; font-weight: 800;">Total:</td>
                                <td style="font-weight: 800; font-size: 1.05rem; color: var(--color-primary-blue);">₱${parseFloat(p.total_amount).toFixed(2)}</td>
                            </tr>
                        </tfoot>
                    </table>
                `;
            });
    }

    function openReceiveModal(id) {
        openModal('receiveGoodsModal');
        document.getElementById('receiveGoodsBody').innerHTML = '<div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>';
        document.getElementById('receiveGoodsForm').action = `/admin/purchases/${id}/receive`;

        fetch(`/admin/purchases/${id}`, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(res => {
                const p = res.data;
                let rowsHtml = '';

                p.lines.forEach((l, i) => {
                    const ordered = parseFloat(l.quantity_ordered) || 0;
                    const prevReceived = parseFloat(l.quantity_received) || 0;
                    const deficit = Math.max(0, ordered - prevReceived);

                    rowsHtml += `
                        <tr>
                            <td style="padding: 10px 8px;">
                                <strong>${l.product ? l.product.name : 'N/A'}</strong>
                                <div style="font-size: 0.74rem; color: var(--text-muted);">${l.product ? l.product.sku : ''}</div>
                                <input type="hidden" name="items[${i}][line_id]" value="${l.id}">
                            </td>
                            <td style="padding: 10px 8px;"><span class="badge badge-navy">${l.unit_name}</span></td>
                            <td style="padding: 10px 8px; text-align: center; font-weight: 700;">${ordered.toFixed(2)}</td>
                            <td style="padding: 10px 8px; text-align: center; color: var(--color-deep-navy); font-weight: 600;">${prevReceived.toFixed(2)}</td>
                            <td style="padding: 10px 8px; width: 110px;">
                                <input type="number" step="0.01" min="0" max="${deficit > 0 ? deficit : ordered}" 
                                    name="items[${i}][quantity_received]" id="admin_receive_qty_${i}" 
                                    class="form-control form-control-sm text-center fw-bold text-success" 
                                    value="${deficit.toFixed(2)}" 
                                    oninput="checkAdminReceiveDeficits(${p.lines.length})" title="Good quantity" required>
                                <div id="admin_deficit_hint_${i}" style="font-size: 0.70rem; color: var(--text-muted); margin-top: 2px; text-align: center;">
                                    Rem: 0.00
                                </div>
                            </td>
                            <td style="padding: 10px 8px; width: 80px;">
                                <input type="number" step="0.01" min="0" name="items[${i}][quantity_damaged]" class="form-control form-control-sm text-center" value="0" placeholder="0" title="Damaged">
                            </td>
                            <td style="padding: 10px 8px; width: 80px;">
                                <input type="number" step="0.01" min="0" name="items[${i}][quantity_rejected]" class="form-control form-control-sm text-center" value="0" placeholder="0" title="Rejected">
                            </td>
                            <td style="padding: 10px 8px; width: 80px;">
                                <input type="number" step="0.01" min="0" name="items[${i}][quantity_missing]" class="form-control form-control-sm text-center" value="0" placeholder="0" title="Missing">
                            </td>
                            <td style="padding: 10px 8px; width: 140px;">
                                <input type="text" name="items[${i}][damage_notes]" class="form-control form-control-sm" placeholder="Notes (if any)">
                            </td>
                        </tr>
                    `;
                });

                document.getElementById('receiveGoodsBody').innerHTML = `
                    <div style="background: var(--color-mist-blue); border: 1px solid #bfdbfe; padding: 14px 18px; border-radius: 8px; margin-bottom: 16px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
                            <div>
                                <div style="font-weight: 800; font-size: 1rem; color: var(--color-deep-navy);">Receiving for PO: ${p.purchase_number} ${p.is_multi_supplier ? '(Multi-Supplier)' : (p.supplier ? '(' + p.supplier.name + ')' : '')}</div>
                                <div style="font-size: 0.8rem; color: var(--text-muted);">Confirm actual quantities delivered into ${p.warehouse ? p.warehouse.name : 'Warehouse'}. Inventory batches will be created per line item supplier.</div>
                            </div>
                            <div id="adminReceiveStatusBadge">
                                <span class="badge badge-success"><i class="bi bi-check-circle me-1"></i> Full Delivery</span>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1.2fr; gap: 16px; margin-bottom: 16px; align-items: flex-end;">
                        <div class="form-group">
                            <label class="form-label">Delivery Receipt (DR) / Invoice # <span class="text-danger">*</span></label>
                            <input type="text" name="invoice_dr_number" class="form-control" placeholder="e.g. DR-10558 or SI-8891" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Receipt Date <span class="text-danger">*</span></label>
                            <input type="date" name="receipt_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                        </div>
                        <div class="form-group">
                            <label class="form-check" style="display: flex; align-items: center; gap: 8px; cursor: pointer; background: #f0fdf4; border: 1px solid #bbf7d0; padding: 8px 12px; border-radius: 6px; margin-bottom: 0;">
                                <input type="checkbox" name="is_invoice_paid" value="1" style="width: 18px; height: 18px; accent-color: #16a34a;">
                                <div>
                                    <strong style="color: #15803d; font-size: 0.82rem;"><i class="bi bi-check2-circle me-1"></i> Invoice Paid (Nabayaran)?</strong>
                                    <div style="font-size: 0.70rem; color: #64748b;">Uncheck if terms/credit (adds to AP)</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                        <h4 style="font-size: 0.9rem; font-weight: 700; margin-bottom: 0;">Line Quantities Received & Discrepancies:</h4>
                        <span style="font-size: 0.76rem; color: var(--text-muted);">Deficit will auto-update based on good quantity entered.</span>
                    </div>

                    <div class="table-responsive" style="border: 1px solid var(--card-border); border-radius: 8px; margin-bottom: 16px;">
                        <table class="table mb-0" style="font-size: 0.82rem; width: 100%;">
                            <thead style="background: var(--color-mist-blue);">
                                <tr>
                                    <th>Product SKU</th>
                                    <th>Unit</th>
                                    <th style="text-align: center;">Ordered</th>
                                    <th style="text-align: center;">Prev Received</th>
                                    <th style="text-align: center;">Good / Receive Now <span class="text-success">*</span></th>
                                    <th style="text-align: center; color: #b45309;">Damaged</th>
                                    <th style="text-align: center; color: #dc2626;">Rejected</th>
                                    <th style="text-align: center; color: #64748b;">Missing</th>
                                    <th style="text-align: center;">Notes / Remarks</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${rowsHtml}
                            </tbody>
                        </table>
                    </div>

                    <div id="adminReceiveDeficitNotice" style="display: none; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 10px 14px; border-radius: 6px; font-size: 0.82rem; margin-bottom: 10px;">
                        <i class="bi bi-info-circle-fill me-1"></i>
                        <strong>Partial Delivery Notice:</strong> Quantity receiving now is less than remaining ordered quantity. 
                        PO status will be <span class="badge badge-warning" style="background: #f59e0b; color: #fff;">Received Partial</span> and unreceived items will remain as deficit to follow.
                    </div>
                `;

                window.currentAdminPoLines = p.lines;
                checkAdminReceiveDeficits(p.lines.length);
            });
    }

    function checkAdminReceiveDeficits(linesCount) {
        if (!window.currentAdminPoLines) return;
        let hasDeficitLeft = false;

        window.currentAdminPoLines.forEach((l, i) => {
            const ordered = parseFloat(l.quantity_ordered) || 0;
            const prevReceived = parseFloat(l.quantity_received) || 0;
            const nowReceive = parseFloat(document.getElementById(`admin_receive_qty_${i}`)?.value) || 0;
            const remaining = Math.max(0, ordered - (prevReceived + nowReceive));

            const hint = document.getElementById(`admin_deficit_hint_${i}`);
            if (hint) {
                if (remaining > 0) {
                    hasDeficitLeft = true;
                    hint.innerHTML = `<span style="color: #dc2626; font-weight: 700;">Deficit: ${remaining.toFixed(2)} to follow</span>`;
                } else {
                    hint.innerHTML = `<span style="color: #16a34a; font-weight: 700;">Fully Received</span>`;
                }
            }
        });

        const notice = document.getElementById('adminReceiveDeficitNotice');
        const badge = document.getElementById('adminReceiveStatusBadge');
        if (notice) notice.style.display = hasDeficitLeft ? 'block' : 'none';
        if (badge) {
            if (hasDeficitLeft) {
                badge.innerHTML = `<span class="badge badge-warning" style="background: #f59e0b; color: #fff;"><i class="bi bi-hourglass-split me-1"></i> Will Be: Received Partial</span>`;
            } else {
                badge.innerHTML = `<span class="badge badge-success"><i class="bi bi-check-circle me-1"></i> Will Be: Fully Received</span>`;
            }
        }
    }

    function viewReceivingHistory(id, routePrefix = 'admin') {
        openModal('receivingHistoryModal');
        document.getElementById('receivingHistoryBody').innerHTML = '<div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>';

        fetch(`/${routePrefix}/purchases/${id}/receiving-history`, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(res => {
                const p = res.purchase;
                const lines = res.lines;
                const batches = res.batches;

                document.getElementById('historyModalTitle').innerHTML = `<i class="bi bi-clock-history text-info me-2"></i> Delivery Breakdown & Receiving History: <strong>${p.purchase_number}</strong>`;

                let batchesHtml = '';
                if (batches && batches.length > 0) {
                    batchesHtml = batches.map((b, idx) => `
                        <tr>
                            <td style="font-weight: 700;">#${idx + 1} - ${b.batch_code}</td>
                            <td>${b.receipt_date} <div style="font-size: 0.72rem; color: var(--text-muted);">${b.created_at}</div></td>
                            <td><strong>${b.invoice_dr_number || 'N/A'}</strong></td>
                            <td>
                                <strong>${b.product_name}</strong>
                                <div style="font-size: 0.72rem; color: var(--text-muted);">${b.product_sku}</div>
                            </td>
                            <td><span class="badge badge-navy">${b.supplier_name}</span></td>
                            <td style="text-align: center; font-weight: 800; color: #16a34a; font-size: 0.95rem;">
                                +${b.quantity_received.toFixed(2)}
                            </td>
                            <td>${b.warehouse_name}</td>
                            <td style="font-size: 0.8rem;">${b.received_by}</td>
                        </tr>
                    `).join('');
                } else {
                    batchesHtml = `<tr><td colspan="8" class="text-center py-4 text-muted">No receiving batches logged yet.</td></tr>`;
                }

                let linesSummaryHtml = lines.map(l => {
                    const pct = l.quantity_ordered > 0 ? Math.min(100, Math.round((l.quantity_received / l.quantity_ordered) * 100)) : 100;
                    let badgeClass = (l.deficit <= 0) ? 'badge-success' : (l.quantity_received > 0 ? 'badge-warning' : 'badge-navy');
                    let badgeText = (l.deficit <= 0) ? 'Fully Received' : (l.quantity_received > 0 ? `Partial (${l.deficit.toFixed(2)} deficit)` : 'Pending');

                    return `
                        <tr>
                            <td><strong>${l.product_name}</strong> (${l.product_sku})</td>
                            <td>${l.unit_name}</td>
                            <td style="text-align: center; font-weight: 700;">${l.quantity_ordered.toFixed(2)}</td>
                            <td style="text-align: center; font-weight: 700; color: #16a34a;">${l.quantity_received.toFixed(2)}</td>
                            <td style="text-align: center; font-weight: 700; color: ${l.deficit > 0 ? '#dc2626' : '#16a34a'};">
                                ${l.deficit.toFixed(2)}
                            </td>
                            <td>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <div style="flex-grow: 1; background: #e2e8f0; height: 8px; border-radius: 4px; overflow: hidden;">
                                        <div style="width: ${pct}%; background: ${pct >= 100 ? '#16a34a' : '#f59e0b'}; height: 100%;"></div>
                                    </div>
                                    <span style="font-size: 0.74rem; font-weight: 700;">${pct}%</span>
                                </div>
                            </td>
                            <td style="text-align: center;"><span class="badge ${badgeClass}">${badgeText}</span></td>
                        </tr>
                    `;
                }).join('');

                document.getElementById('receivingHistoryBody').innerHTML = `
                    <div class="stats-grid" style="grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 18px;">
                        <div style="background: #f1f5f9; padding: 12px; border-radius: 8px; text-align: center; border: 1px solid #cbd5e1;">
                            <div style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">Total Ordered</div>
                            <div style="font-size: 1.25rem; font-weight: 800; color: var(--color-deep-navy);">${p.total_ordered.toFixed(2)}</div>
                        </div>
                        <div style="background: #f0fdf4; padding: 12px; border-radius: 8px; text-align: center; border: 1px solid #bbf7d0;">
                            <div style="font-size: 0.75rem; color: #15803d; text-transform: uppercase;">Total Received to Date</div>
                            <div style="font-size: 1.25rem; font-weight: 800; color: #16a34a;">${p.total_received.toFixed(2)}</div>
                        </div>
                        <div style="background: ${p.total_deficit > 0 ? '#fef2f2' : '#f8fafc'}; padding: 12px; border-radius: 8px; text-align: center; border: 1px solid ${p.total_deficit > 0 ? '#fecaca' : '#e2e8f0'};">
                            <div style="font-size: 0.75rem; color: ${p.total_deficit > 0 ? '#b91c1c' : '#64748b'}; text-transform: uppercase;">Current Deficit (To Follow)</div>
                            <div style="font-size: 1.25rem; font-weight: 800; color: ${p.total_deficit > 0 ? '#dc2626' : '#64748b'};">${p.total_deficit.toFixed(2)}</div>
                        </div>
                        <div style="background: #f8fafc; padding: 12px; border-radius: 8px; text-align: center; border: 1px solid #cbd5e1;">
                            <div style="font-size: 0.75rem; color: var(--text-muted); text-transform: uppercase;">PO Status</div>
                            <div style="margin-top: 4px;">
                                <span class="badge ${p.status === 'received' && p.total_deficit <= 0 ? 'badge-success' : 'badge-warning'}" style="font-size: 0.85rem;">
                                    ${p.status_label}
                                </span>
                            </div>
                        </div>
                    </div>

                    <h4 style="font-size: 0.9rem; font-weight: 700; margin-bottom: 8px;"><i class="bi bi-list-check me-1 text-primary"></i> Line Item Completion Summary</h4>
                    <div class="table-responsive" style="border: 1px solid var(--card-border); border-radius: 8px; margin-bottom: 20px;">
                        <table class="table mb-0" style="font-size: 0.82rem; width: 100%;">
                            <thead style="background: var(--color-mist-blue);">
                                <tr>
                                    <th>Product SKU</th>
                                    <th>Unit</th>
                                    <th style="text-align: center;">Ordered</th>
                                    <th style="text-align: center;">Received</th>
                                    <th style="text-align: center;">Deficit</th>
                                    <th style="width: 140px;">Delivery Progress</th>
                                    <th style="text-align: center;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${linesSummaryHtml}
                            </tbody>
                        </table>
                    </div>

                    <h4 style="font-size: 0.9rem; font-weight: 700; margin-bottom: 8px;"><i class="bi bi-truck me-1 text-success"></i> Recorded Inbound Delivery Batches (${batches.length} deliveries)</h4>
                    <div class="table-responsive" style="border: 1px solid var(--card-border); border-radius: 8px;">
                        <table class="table mb-0" style="font-size: 0.82rem; width: 100%;">
                            <thead style="background: var(--color-mist-blue);">
                                <tr>
                                    <th>Batch Code</th>
                                    <th>Delivery Date</th>
                                    <th>DR / Invoice #</th>
                                    <th>Product</th>
                                    <th>Supplier</th>
                                    <th style="text-align: center;">Quantity Delivered</th>
                                    <th>Warehouse</th>
                                    <th>Received By</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${batchesHtml}
                            </tbody>
                        </table>
                    </div>
                `;
            });
    }

    // Switch between PO list tab and Delivered Items tab
    function switchAdminPOTab(tab) {
        if (tab === 'po') {
            document.getElementById('poTabPane').style.display = 'block';
            document.getElementById('deliveredItemsTabPane').style.display = 'none';
            document.getElementById('tabBtnPO').classList.add('active');
            document.getElementById('tabBtnPO').style.color = '#1e40af';
            document.getElementById('tabBtnPO').style.borderBottom = '3px solid #1e40af';
            document.getElementById('tabBtnDelivered').classList.remove('active');
            document.getElementById('tabBtnDelivered').style.color = '#64748b';
            document.getElementById('tabBtnDelivered').style.borderBottom = '3px solid transparent';
        } else {
            document.getElementById('poTabPane').style.display = 'none';
            document.getElementById('deliveredItemsTabPane').style.display = 'block';
            document.getElementById('tabBtnDelivered').classList.add('active');
            document.getElementById('tabBtnDelivered').style.color = '#16a34a';
            document.getElementById('tabBtnDelivered').style.borderBottom = '3px solid #16a34a';
            document.getElementById('tabBtnPO').classList.remove('active');
            document.getElementById('tabBtnPO').style.color = '#64748b';
            document.getElementById('tabBtnPO').style.borderBottom = '3px solid transparent';
        }
    }

    let editPoLineIdx = 0;

    async function openEditPurchaseModal(id) {
        try {
            const res = await fetch(`/admin/purchases/${id}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            const po = json.data;

            document.getElementById('edit_po_id').value = po.id;
            document.getElementById('editPoNumberText').innerText = po.purchase_number;
            document.getElementById('edit_po_sup').value = po.supplier_id || '';
            document.getElementById('edit_po_wh').value = po.warehouse_id;
            document.getElementById('edit_po_date').value = po.purchase_date ? po.purchase_date.split('T')[0] : '';
            document.getElementById('edit_po_dr').value = po.invoice_dr_number || '';
            document.getElementById('edit_po_terms').value = po.payment_terms || 'Cash';
            document.getElementById('edit_po_notes').value = po.notes || '';

            const tbody = document.getElementById('editPoLineItemsBody');
            tbody.innerHTML = '';
            editPoLineIdx = 0;

            if (po.lines && po.lines.length > 0) {
                po.lines.forEach(line => {
                    addEditPurchaseLineRow(line);
                });
            } else {
                addEditPurchaseLineRow();
            }

            calculateEditPurchaseTotal();
            openModal('editPurchaseModal');
        } catch (e) {
            alert('Failed to load Purchase Order: ' + e.message);
        }
    }

    function addEditPurchaseLineRow(line = null) {
        const i = editPoLineIdx++;
        const tbody = document.getElementById('editPoLineItemsBody');
        const tr = document.createElement('tr');
        tr.id = `edit_po_row_${i}`;

        const prodId = line ? line.product_id : '';
        const suppId = line ? (line.supplier_id || '') : (document.getElementById('edit_po_sup').value || '');
        const unitName = line ? line.unit_name : 'kg';
        const conv = line ? line.conversion_factor : 1;
        const qty = line ? parseFloat(line.quantity_ordered) : 1;
        const cost = line ? parseFloat(line.unit_cost) : 0;
        const lineId = line ? line.id : '';

        tr.innerHTML = `
            <td>
                <select name="items[${i}][product_id]" class="form-select form-select-sm" onchange="onEditProductChange(${i}, this.value)" required>
                    <option value="">-- Choose Product --</option>
                    @foreach($products as $prod)
                        <option value="{{ $prod->id }}" data-baseunit="{{ $prod->base_unit }}" ${prodId == '{{ $prod->id }}' ? 'selected' : ''}>
                            {{ $prod->sku }} - {{ $prod->name }}
                        </option>
                    @endforeach
                </select>
                <input type="hidden" name="items[${i}][id]" value="${lineId}">
                <input type="hidden" name="items[${i}][conversion_factor]" id="edit_conv_${i}" value="${conv}">
            </td>
            <td>
                <select name="items[${i}][supplier_id]" id="edit_supp_${i}" class="form-select form-select-sm" required>
                    <option value="">-- Choose Supplier --</option>
                    @foreach($suppliers as $sup)
                        <option value="{{ $sup->id }}" ${suppId == '{{ $sup->id }}' ? 'selected' : ''}>{{ $sup->name }}</option>
                    @endforeach
                </select>
            </td>
            <td>
                <input type="text" name="items[${i}][unit_name]" id="edit_unit_${i}" class="form-control form-control-sm" value="${unitName}" required>
            </td>
            <td>
                <input type="number" step="any" min="0.01" name="items[${i}][quantity]" id="edit_qty_${i}" class="form-control form-control-sm text-center" value="${qty}" oninput="calculateEditPurchaseRow(${i})" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${i}][unit_cost]" id="edit_cost_${i}" class="form-control form-control-sm text-end" value="${cost.toFixed(2)}" oninput="calculateEditPurchaseRow(${i})" required>
            </td>
            <td>
                <strong class="d-block text-end" id="edit_subtotal_${i}">₱${(qty * cost).toFixed(2)}</strong>
            </td>
            <td style="text-align: center;">
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="document.getElementById('edit_po_row_${i}').remove(); calculateEditPurchaseTotal();">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        tbody.appendChild(tr);
        calculateEditPurchaseRow(i);
    }

    function onEditProductChange(i, prodId) {
        const prod = productsData.find(p => p.id == prodId);
        if (prod) {
            document.getElementById(`edit_unit_${i}`).value = prod.base_unit || 'kg';
            document.getElementById(`edit_conv_${i}`).value = 1;
        }
        calculateEditPurchaseRow(i);
    }

    function calculateEditPurchaseRow(i) {
        const qtyEl = document.getElementById(`edit_qty_${i}`);
        const costEl = document.getElementById(`edit_cost_${i}`);
        const subEl = document.getElementById(`edit_subtotal_${i}`);
        if (!qtyEl || !costEl || !subEl) return;

        const qty = parseFloat(qtyEl.value) || 0;
        const cost = parseFloat(costEl.value) || 0;
        const sub = qty * cost;
        subEl.innerText = '₱' + sub.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        calculateEditPurchaseTotal();
    }

    function calculateEditPurchaseTotal() {
        let total = 0;
        const tbody = document.getElementById('editPoLineItemsBody');
        const rows = tbody.querySelectorAll('tr');
        rows.forEach(tr => {
            const qtyIn = tr.querySelector('input[name*="[quantity]"]');
            const costIn = tr.querySelector('input[name*="[unit_cost]"]');
            if (qtyIn && costIn) {
                total += (parseFloat(qtyIn.value) || 0) * (parseFloat(costIn.value) || 0);
            }
        });
        document.getElementById('editPoTotalAmountDisplay').innerText = '₱' + total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    async function submitEditPurchase(e) {
        e.preventDefault();
        const poId = document.getElementById('edit_po_id').value;
        const form = document.getElementById('editPurchaseForm');
        const btn = document.getElementById('submitEditPoBtn');

        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        const formData = new FormData(form);
        formData.append('_method', 'PUT');

        try {
            const res = await fetch(`/admin/purchases/${poId}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await res.json();
            if (res.ok && data.success) {
                alert(data.message || 'Purchase Order updated successfully!');
                window.location.reload();
            } else {
                alert(data.message || 'Error updating purchase order.');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Save Changes to PO';
            }
        } catch (err) {
            alert('Failed to save PO changes: ' + err.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Save Changes to PO';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        addPurchaseLineRow();
    });
</script>
@endpush
