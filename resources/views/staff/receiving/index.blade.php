@extends('layouts.app')

@section('title', 'Inbound Goods Receiving')
@section('page_title', 'Inbound Goods Receiving & Batch Intake')

@section('content')
<!-- Pending Delivery Orders -->
<div class="card">
    <div class="card-header">
        <div>
            <h2 class="card-title">Pending Purchase Orders Awaiting Delivery</h2>
            <p class="card-description">Confirm delivered quantities, supplier DR #, and post batches directly into warehouse stock</p>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="custom-table datatable-init">
                <thead>
                    <tr>
                        <th>PO #</th>
                        <th>Supplier</th>
                        <th>Warehouse</th>
                        <th>Order Date</th>
                        <th>Items to Receive</th>
                        <th>Status</th>
                        <th style="text-align: right;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pendingPurchases as $p)
                        <tr>
                            <td><strong>{{ $p->purchase_number }}</strong></td>
                            <td>{{ $p->supplier->name ?? ($p->is_multi_supplier ? 'Multi-Supplier' : 'N/A') }}</td>
                            <td>{{ $p->warehouse->name ?? 'Main' }}</td>
                            <td style="font-size: 0.8rem; color: var(--text-light);">{{ $p->purchase_date->format('M d, Y') }}</td>
                            <td>
                                <div>{{ $p->lines->pluck('product.name')->implode(', ') }}</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted);">
                                    Ordered: <strong>{{ number_format($p->total_ordered_quantity, 1) }}</strong> | 
                                    Received: <strong class="text-success">{{ number_format($p->total_received_quantity, 1) }}</strong>
                                </div>
                            </td>
                            <td>
                                @if($p->status === 'partial' || $p->is_partial)
                                    <span class="badge badge-warning" style="background: #f59e0b; color: #fff;">Received Partial</span>
                                    <div style="font-size: 0.72rem; color: #b45309; font-weight: 700;">Deficit: {{ number_format($p->deficit_quantity, 1) }} left</div>
                                @else
                                    <span class="badge badge-warning">Awaiting DR Intake</span>
                                @endif
                            </td>
                            <td style="text-align: right;">
                                <button type="button" class="btn btn-sm btn-success" onclick="openStaffReceiveModal({{ $p->id }})">
                                    <i class="bi bi-box-arrow-in-down me-1"></i> {{ $p->total_received_quantity > 0 ? 'Receive More' : 'Receive Goods' }}
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Recent Inbound Batches History -->
<div class="card">
    <div class="card-header">
        <div>
            <h3 class="card-title"><i class="bi bi-boxes text-primary me-1"></i> Stock Intake History & Active Batches</h3>
            <p class="card-description">Recently created batches with supplier reference</p>
        </div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="custom-table datatable-init">
                <thead>
                    <tr>
                        <th>Batch Code</th>
                        <th>Product SKU</th>
                        <th>Supplier</th>
                        <th>DR #</th>
                        <th>Initial Qty</th>
                        <th>Current Remaining</th>
                        <th>Receipt Date</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentBatches as $b)
                        <tr>
                            <td><strong>{{ $b->batch_code }}</strong></td>
                            <td>
                                <strong>{{ $b->product->name ?? 'N/A' }}</strong>
                                <div style="font-size: 0.74rem; color: var(--text-light);">{{ $b->product->sku ?? '' }}</div>
                            </td>
                            <td>{{ $b->supplier->name ?? 'N/A' }}</td>
                            <td>{{ $b->invoice_dr_number ?? 'N/A' }}</td>
                            <td>{{ number_format($b->initial_quantity, 2) }} {{ $b->product->base_unit ?? '' }}</td>
                            <td style="font-weight: 800; color: #065F46;">
                                {{ number_format($b->current_quantity, 2) }} {{ $b->product->base_unit ?? '' }}
                            </td>
                            <td style="font-size: 0.8rem; color: var(--text-light);">{{ $b->receipt_date->format('M d, Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Receive Goods Modal -->
<div id="staffReceiveModal" class="modal-overlay">
    <div class="modal-dialog modal-lg">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-box-arrow-in-down text-success me-2"></i> Receive Inbound Shipment</h3>
            <button type="button" class="modal-close-btn" data-close-modal="staffReceiveModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="staffReceiveForm" method="POST" action="{{ route('staff.receiving.store') }}" class="ajax-form">
            @csrf
            <input type="hidden" id="staff_recv_po_id" name="purchase_id">
            <div class="modal-body" id="staffReceiveBody">
                <div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="staffReceiveModal">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="bi bi-check-lg me-1"></i> Confirm & Generate Batches</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function openStaffReceiveModal(id) {
        document.getElementById('staff_recv_po_id').value = id;
        openModal('staffReceiveModal');
        document.getElementById('staffReceiveBody').innerHTML = '<div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>';

        fetch(`/staff/purchases/${id}`, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(res => {
                const p = res.data;
                document.getElementById('staffReceiveBody').innerHTML = `
                    <div style="background: var(--color-mist-blue); padding: 12px 16px; border-radius: var(--radius-sm); margin-bottom: 16px;">
                        <div style="font-weight: 700; color: var(--color-deep-navy);">Inbound Receiving for PO: ${p.purchase_number}</div>
                        <div style="font-size: 0.8rem; color: var(--text-muted);">Supplier: <strong>${p.supplier ? p.supplier.name : ''}</strong> | Dest: <strong>${p.warehouse ? p.warehouse.name : ''}</strong></div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1.2fr; gap: 16px; margin-bottom: 16px; align-items: flex-end;">
                        <div class="form-group">
                            <label class="form-label">Delivery Receipt (DR) / Invoice # <span class="text-danger">*</span></label>
                            <input type="text" name="invoice_dr_number" class="form-control" value="${p.invoice_dr_number || ''}" placeholder="e.g. DR-10558" required>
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

                    <h4 style="font-size: 0.9rem; font-weight: 700; margin-bottom: 8px;">Verify Actual Delivered Quantities & Discrepancies</h4>
                    <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 12px; font-size: 0.75rem; color: #64748b; margin-bottom: 10px;">
                        <i class="bi bi-info-circle me-1 text-primary"></i> <strong>Inspection Guide:</strong> Input acceptable quantity to add to inventory. Log any Damaged, Rejected, or Missing quantities for supplier claims.
                    </div>
                    <div class="table-responsive">
                    <table class="custom-table" style="font-size: 0.82rem;">
                        <thead>
                            <tr>
                                <th>Product SKU</th>
                                <th>Unit</th>
                                <th style="text-align: center;">Ordered</th>
                                <th style="text-align: center;">Prev Received</th>
                                <th style="text-align: center;">Good / Acceptable <span class="text-success">*</span></th>
                                <th style="text-align: center; color: #b45309;">Damaged</th>
                                <th style="text-align: center; color: #dc2626;">Rejected</th>
                                <th style="text-align: center; color: #64748b;">Missing</th>
                                <th style="text-align: center;">Notes / Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${p.lines.map((l, i) => {
                                const ordered = parseFloat(l.quantity_ordered) || 0;
                                const prevReceived = parseFloat(l.quantity_received) || 0;
                                const deficit = Math.max(0, ordered - prevReceived);

                                return `
                                <tr>
                                    <td>
                                        <strong>${l.product ? l.product.name : 'N/A'}</strong>
                                        <div style="font-size: 0.72rem; color: var(--text-muted);">${l.product ? l.product.sku : ''}</div>
                                        <input type="hidden" name="items[${i}][line_id]" value="${l.id}">
                                    </td>
                                    <td><span class="badge badge-navy">${l.unit_name}</span></td>
                                    <td style="text-align: center; font-weight: 700;">${ordered.toFixed(2)}</td>
                                    <td style="text-align: center; font-weight: 600;">${prevReceived.toFixed(2)}</td>
                                    <td style="text-align: center; width: 110px;">
                                        <input type="number" step="0.01" min="0" max="${deficit > 0 ? deficit : ordered}" name="items[${i}][quantity_received]" class="form-control form-control-sm text-center fw-bold text-success" value="${deficit.toFixed(2)}" title="Good stock received" required>
                                    </td>
                                    <td style="text-align: center; width: 85px;">
                                        <input type="number" step="0.01" min="0" name="items[${i}][quantity_damaged]" class="form-control form-control-sm text-center" value="0" placeholder="0" title="Damaged goods">
                                    </td>
                                    <td style="text-align: center; width: 85px;">
                                        <input type="number" step="0.01" min="0" name="items[${i}][quantity_rejected]" class="form-control form-control-sm text-center" value="0" placeholder="0" title="Rejected goods">
                                    </td>
                                    <td style="text-align: center; width: 85px;">
                                        <input type="number" step="0.01" min="0" name="items[${i}][quantity_missing]" class="form-control form-control-sm text-center" value="0" placeholder="0" title="Missing / Kulang">
                                    </td>
                                    <td style="width: 160px;">
                                        <input type="text" name="items[${i}][damage_notes]" class="form-control form-control-sm" placeholder="Notes (optional)">
                                    </td>
                                </tr>
                                `;
                            }).join('')}
                        </tbody>
                    </table>
                    </div>
                `;
            });
    }
</script>
@endpush
