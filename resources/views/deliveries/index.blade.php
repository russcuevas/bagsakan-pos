@extends('layouts.app')

@section('title', 'Delivery Receipts (DR) & Fulfillment')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <div>
            <h1 class="page-title"><i class="bi bi-truck text-primary me-2"></i> Delivery Receipts (DR) & Dispatch</h1>
            <p class="page-subtitle">Auto-generated from completed Purchase Orders & linked to Sales Quotations</p>
        </div>
    </div>

    <!-- Metrics Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 24px;">
        <div class="card" style="margin-bottom: 0;">
            <div class="card-body" style="padding: 18px;">
                <div style="font-size: 0.76rem; color: var(--text-muted); text-transform: uppercase; font-weight: 700;">Total Deliveries</div>
                <div style="font-size: 1.8rem; font-weight: 800; color: var(--color-deep-navy); margin-top: 4px;">{{ $counts['all'] }}</div>
                <div style="font-size: 0.74rem; color: var(--text-light); margin-top: 4px;">All delivery receipts</div>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0;">
            <div class="card-body" style="padding: 18px;">
                <div style="font-size: 0.76rem; color: #b45309; text-transform: uppercase; font-weight: 700;">Ready for Delivery</div>
                <div style="font-size: 1.8rem; font-weight: 800; color: #b45309; margin-top: 4px;">{{ $counts['ready'] }}</div>
                <div style="font-size: 0.74rem; color: var(--text-light); margin-top: 4px;">Awaiting courier dispatch</div>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0;">
            <div class="card-body" style="padding: 18px;">
                <div style="font-size: 0.76rem; color: #1e40af; text-transform: uppercase; font-weight: 700;">Out for Delivery</div>
                <div style="font-size: 1.8rem; font-weight: 800; color: #1e40af; margin-top: 4px;">{{ $counts['out'] }}</div>
                <div style="font-size: 0.74rem; color: var(--text-light); margin-top: 4px;">In transit to customer</div>
            </div>
        </div>
        <div class="card" style="margin-bottom: 0;">
            <div class="card-body" style="padding: 18px;">
                <div style="font-size: 0.76rem; color: #15803d; text-transform: uppercase; font-weight: 700;">Delivered & Stock Deducted</div>
                <div style="font-size: 1.8rem; font-weight: 800; color: #15803d; margin-top: 4px;">{{ $counts['delivered'] }}</div>
                <div style="font-size: 0.74rem; color: var(--text-light); margin-top: 4px;">With verified POD photo</div>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('deliveries.index') }}" style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
                <div class="form-group" style="flex: 1; min-width: 200px; margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.75rem;">Search DR #, Customer, Quotation #</label>
                    <input type="text" name="search" class="form-control form-control-sm" value="{{ request('search') }}" placeholder="Search...">
                </div>
                <div class="form-group" style="min-width: 150px; margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.75rem;">Status</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">All Statuses</option>
                        <option value="ready_for_delivery" {{ request('status') === 'ready_for_delivery' ? 'selected' : '' }}>Ready for Delivery</option>
                        <option value="out_for_delivery" {{ request('status') === 'out_for_delivery' ? 'selected' : '' }}>Out for Delivery</option>
                        <option value="delivered" {{ request('status') === 'delivered' ? 'selected' : '' }}>Delivered</option>
                    </select>
                </div>
                <div class="form-group" style="min-width: 130px; margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.75rem;">Date From</label>
                    <input type="date" name="date_from" class="form-control form-control-sm" value="{{ request('date_from') }}">
                </div>
                <div class="form-group" style="min-width: 130px; margin-bottom: 0;">
                    <label class="form-label" style="font-size: 0.75rem;">Date To</label>
                    <input type="date" name="date_to" class="form-control form-control-sm" value="{{ request('date_to') }}">
                </div>
                <div style="display: flex; gap: 6px;">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-filter me-1"></i> Filter</button>
                    <a href="{{ route('deliveries.index') }}" class="btn btn-sm btn-outline">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- Deliveries Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>DR Number</th>
                            <th>Quotation / PO Ref</th>
                            <th>Customer / Recipient</th>
                            <th>Warehouse Hub</th>
                            <th>Items & Lines</th>
                            <th>Status</th>
                            <th>POD Image</th>
                            <th>Customer Payment</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deliveries as $del)
                            <tr>
                                <td>
                                    <strong>{{ $del->dr_number }}</strong>
                                    <div style="font-size: 0.72rem; color: var(--text-muted);">
                                        {{ $del->delivery_date ? $del->delivery_date->format('M d, Y') : $del->created_at->format('M d, Y') }}
                                    </div>
                                </td>
                                <td>
                                    @if($del->quotation)
                                        <div style="font-weight: 600; color: var(--color-primary-blue);">{{ $del->quotation->quotation_number }}</div>
                                    @endif
                                    @if($del->purchase)
                                        <div style="font-size: 0.72rem; color: var(--text-muted);"><i class="bi bi-cart me-1"></i> PO: {{ $del->purchase->purchase_number }}</div>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $del->recipient_name ?: ($del->customer->name ?? 'Walk-in Customer') }}</strong>
                                    @if($del->recipient_contact ?: $del->customer?->contact_number)
                                        <div style="font-size: 0.72rem; color: var(--text-muted);">{{ $del->recipient_contact ?: $del->customer->contact_number }}</div>
                                    @endif
                                </td>
                                <td>{{ $del->warehouse->name ?? 'Default' }}</td>
                                <td>
                                    <span class="badge badge-navy">{{ $del->items->count() }} item(s)</span>
                                </td>
                                <td>
                                    @php
                                        $badgeClass = match($del->status) {
                                            'ready_for_delivery' => 'badge-warning',
                                            'out_for_delivery' => 'badge-primary',
                                            'delivered' => 'badge-success',
                                            default => 'badge-secondary'
                                        };
                                    @endphp
                                    <span class="badge {{ $badgeClass }}">{{ strtoupper(str_replace('_', ' ', $del->status)) }}</span>
                                </td>
                                <td>
                                    @if($del->proof_of_delivery_image)
                                        <a href="{{ asset('storage/' . $del->proof_of_delivery_image) }}" target="_blank" class="badge badge-success" title="Click to view full photo">
                                            <i class="bi bi-image me-1"></i> POD Photo
                                        </a>
                                    @else
                                        <span class="badge badge-secondary" style="font-size: 0.70rem;">No Photo Yet</span>
                                    @endif
                                </td>
                                <td>
                                    @if($del->sale_id && $del->sale)
                                        <a href="{{ route('cashier.sales.show', $del->sale_id) }}" class="badge badge-success" style="font-size: 0.72rem;">
                                            <i class="bi bi-check-circle-fill me-1"></i> Paid ({{ $del->sale->sale_number }})
                                        </a>
                                    @else
                                        <button type="button" class="btn btn-xs btn-outline-success" onclick="openCustomerPaymentModal({{ $del->id }})" title="Input selling price and process payment">
                                            <i class="bi bi-cash-stack me-1"></i> Set Price & Pay
                                        </button>
                                    @endif
                                </td>
                                <td style="text-align: right;">
                                    <div style="display: inline-flex; gap: 4px; align-items: center; justify-content: flex-end;">
                                        <!-- Print Delivery Receipt -->
                                        <a href="{{ route('deliveries.print', $del->id) }}" target="_blank" class="btn btn-sm btn-outline-primary" title="Print Delivery Receipt">
                                            <i class="bi bi-printer"></i> DR
                                        </a>

                                        <!-- Dispatch button if ready -->
                                        @if($del->status === 'ready_for_delivery')
                                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="dispatchDelivery({{ $del->id }})" title="Dispatch / Out for Delivery">
                                                <i class="bi bi-truck me-1"></i> Dispatch
                                            </button>
                                        @endif

                                        <!-- Mark Delivered & Upload POD Photo -->
                                        @if($del->status !== 'delivered')
                                            <button type="button" class="btn btn-sm btn-success" onclick="openMarkDeliveredModal({{ $del->id }}, '{{ $del->dr_number }}', '{{ $del->recipient_name }}')" title="Mark as Delivered and upload proof picture (Deducts Inventory)">
                                                <i class="bi bi-camera-fill me-1"></i> Mark Delivered
                                            </button>
                                        @endif

                                        <!-- View Details -->
                                        <button type="button" class="btn btn-sm btn-secondary" onclick="viewDeliveryDetails({{ $del->id }})" title="View Details">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 36px; color: var(--text-muted);">
                                    <i class="bi bi-truck text-muted" style="font-size: 2.2rem; display: block; margin-bottom: 8px;"></i>
                                    No delivery receipts found. When Purchase Orders are fully received in warehouse, Delivery Receipts are auto-generated!
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 16px;">
                {{ $deliveries->links() }}
            </div>
        </div>
    </div>
</div>

<!-- ==================== MARK DELIVERED MODAL (PROOF OF DELIVERY) ==================== -->
<div id="markDeliveredModal" class="modal-overlay">
    <div class="modal-dialog modal-lg" style="max-width: 620px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-camera-fill text-success me-2"></i> Confirm Delivery & Upload POD Proof</h3>
            <button type="button" class="modal-close-btn" data-close-modal="markDeliveredModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="markDeliveredForm" method="POST" enctype="multipart/form-data" onsubmit="submitMarkDelivered(event)">
            @csrf
            <input type="hidden" id="pod_delivery_id" name="delivery_id">
            <div class="modal-body">
                <div style="background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 12px 14px; border-radius: 6px; font-size: 0.82rem; margin-bottom: 16px;">
                    <i class="bi bi-shield-check me-1"></i>
                    <strong>Inventory Deduction Rule:</strong> Uploading the photo proof of delivery confirms the customer received the goods. At this moment, warehouse inventory stock is officially deducted.
                </div>

                <div class="form-group mb-3">
                    <label class="form-label">Delivery Receipt #</label>
                    <input type="text" id="pod_dr_number" class="form-control" readonly style="background: #f1f5f9; font-weight: 700;">
                </div>

                <div class="form-group mb-3">
                    <label class="form-label">Proof of Delivery Picture (Required) <span class="text-danger">*</span></label>
                    <input type="file" name="proof_of_delivery_image" id="pod_image_input" class="form-control" accept="image/*" capture="environment" required>
                    <div style="font-size: 0.74rem; color: var(--text-muted); margin-top: 3px;">
                        Take a photo using camera or upload a clear picture of the signed delivery receipt or received goods.
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label class="form-label">Received / Accepted By (Recipient Name)</label>
                        <input type="text" name="recipient_name" id="pod_recipient_name" class="form-control" placeholder="Customer / Receiver Name">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="recipient_contact" id="pod_recipient_contact" class="form-control" placeholder="Receiver Contact #">
                    </div>
                </div>

                <div class="form-group mb-3">
                    <label class="form-label">Delivery Remarks / Driver Notes</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Received in good condition, complete crates..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="markDeliveredModal">Cancel</button>
                <button type="submit" class="btn btn-success" id="podSubmitBtn">
                    <i class="bi bi-check-circle me-1"></i> Confirm Delivered & Deduct Stock
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== CUSTOMER PAYMENT & PRICING MODAL ==================== -->
<div id="customerPaymentModal" class="modal-overlay">
    <div class="modal-dialog modal-xl" style="max-width: 950px;">
        <div class="modal-header">
            <h3 class="modal-title"><i class="bi bi-cash-stack text-success me-2"></i> Customer Payment & Pricing Setup</h3>
            <button type="button" class="modal-close-btn" data-close-modal="customerPaymentModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="customerPaymentForm" method="POST" onsubmit="submitCustomerPayment(event)">
            @csrf
            <input type="hidden" id="pay_delivery_id" name="delivery_id">
            <div class="modal-body" id="customerPaymentBody">
                <div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" data-close-modal="customerPaymentModal">Cancel</button>
                <button type="submit" class="btn btn-success" id="submitCustomerPayBtn">
                    <i class="bi bi-check2-circle me-1"></i> Finalize Sale & Record Payment
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== VIEW DELIVERY MODAL ==================== -->
<div id="viewDeliveryModal" class="modal-overlay">
    <div class="modal-dialog modal-lg" style="max-width: 820px;">
        <div class="modal-header">
            <h3 class="modal-title" id="viewDeliveryTitle">Delivery Receipt Details</h3>
            <button type="button" class="modal-close-btn" data-close-modal="viewDeliveryModal"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="modal-body" id="viewDeliveryBody">
            <div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>
        </div>
        <div class="modal-footer" id="viewDeliveryFooter">
            <button type="button" class="btn btn-secondary" data-close-modal="viewDeliveryModal">Close</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const csrfToken = '{{ csrf_token() }}';

    function openMarkDeliveredModal(id, drNum, recipient) {
        document.getElementById('pod_delivery_id').value = id;
        document.getElementById('pod_dr_number').value = drNum;
        document.getElementById('pod_recipient_name').value = recipient || '';
        document.getElementById('markDeliveredForm').reset();
        document.getElementById('pod_delivery_id').value = id;
        document.getElementById('pod_dr_number').value = drNum;
        document.getElementById('pod_recipient_name').value = recipient || '';
        openModal('markDeliveredModal');
    }

    async function submitMarkDelivered(e) {
        e.preventDefault();
        const form = document.getElementById('markDeliveredForm');
        const id = document.getElementById('pod_delivery_id').value;
        const btn = document.getElementById('podSubmitBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Uploading & Deducting Stock...';

        const formData = new FormData(form);

        try {
            const res = await fetch(`/deliveries/${id}/deliver`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await res.json();
            if (data.success) {
                alert(data.message);
                closeModal('markDeliveredModal');
                // Ask if they want to proceed immediately to customer payment
                if (confirm('Delivery confirmed! Would you like to proceed directly to Customer Payment & Pricing now?')) {
                    openCustomerPaymentModal(id);
                } else {
                    location.reload();
                }
            } else {
                alert(data.message || 'Failed to confirm delivery.');
            }
        } catch (err) {
            alert('An error occurred during submission.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Confirm Delivered & Deduct Stock';
        }
    }

    async function dispatchDelivery(id) {
        if (!confirm('Mark this delivery as Out for Delivery / In Transit?')) return;
        try {
            const res = await fetch(`/deliveries/${id}/dispatch`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                }
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert(data.message || 'Failed to dispatch delivery.');
            }
        } catch (e) {
            alert('Error updating delivery status.');
        }
    }

    async function viewDeliveryDetails(id) {
        openModal('viewDeliveryModal');
        document.getElementById('viewDeliveryBody').innerHTML = '<div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>';

        try {
            const res = await fetch(`/deliveries/${id}`, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            const d = data.data;

            document.getElementById('viewDeliveryTitle').innerText = `Delivery Receipt #${d.dr_number}`;
            
            let itemsHtml = d.items.map((item, idx) => `
                <tr>
                    <td>${idx + 1}</td>
                    <td><strong>${item.product?.sku || 'N/A'}</strong> - ${item.product?.name || 'Item'}</td>
                    <td style="text-align: center;"><strong>${parseFloat(item.quantity).toFixed(2)}</strong> ${item.unit_name}</td>
                    <td style="text-align: right; color: #166534; font-weight: 700;">₱${parseFloat(item.capital_cost).toFixed(2)}</td>
                    <td style="text-align: right; font-weight: 700;">₱${parseFloat(item.unit_price).toFixed(2)}</td>
                    <td style="text-align: right; font-weight: 800;">₱${parseFloat(item.subtotal).toFixed(2)}</td>
                </tr>
            `).join('');

            document.getElementById('viewDeliveryBody').innerHTML = `
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; background: var(--color-mist-blue); padding: 14px; border-radius: 8px;">
                    <div>
                        <div style="font-size: 0.74rem; color: var(--text-muted);">Customer:</div>
                        <strong style="color: var(--color-deep-navy); font-size: 1rem;">${d.recipient_name || d.customer?.name || 'Walk-in'}</strong>
                        ${d.recipient_contact ? `<div style="font-size: 0.8rem; color: var(--text-light);"><i class="bi bi-telephone me-1"></i> ${d.recipient_contact}</div>` : ''}
                        ${d.delivery_address ? `<div style="font-size: 0.8rem; color: var(--text-light);"><i class="bi bi-geo-alt me-1"></i> ${d.delivery_address}</div>` : ''}
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 0.74rem; color: var(--text-muted);">Status:</div>
                        <div><span class="badge badge-success">${d.status.toUpperCase()}</span></div>
                        <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 4px;">Warehouse: <strong>${d.warehouse?.name || 'Main Warehouse'}</strong></div>
                        ${d.quotation ? `<div style="font-size: 0.8rem; color: var(--color-primary-blue);">Quotation: <strong>${d.quotation.quotation_number}</strong></div>` : ''}
                    </div>
                </div>

                ${d.proof_of_delivery_image ? `
                <div style="margin-bottom: 16px; padding: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; text-align: center;">
                    <div style="font-size: 0.76rem; font-weight: 700; color: #166534; text-transform: uppercase; margin-bottom: 6px;">
                        <i class="bi bi-camera-fill me-1"></i> Uploaded Proof of Delivery
                    </div>
                    <a href="/storage/${d.proof_of_delivery_image}" target="_blank">
                        <img src="/storage/${d.proof_of_delivery_image}" alt="Proof" style="max-height: 180px; border-radius: 6px; border: 1px solid #cbd5e1;">
                    </a>
                </div>
                ` : ''}

                <div class="table-responsive" style="border: 1px solid var(--card-border); border-radius: 8px; margin-bottom: 16px;">
                    <table class="table mb-0" style="font-size: 0.84rem; width: 100%;">
                        <thead style="background: var(--color-mist-blue);">
                            <tr>
                                <th>#</th>
                                <th>Product SKU & Description</th>
                                <th style="text-align: center;">Qty</th>
                                <th style="text-align: right;">Capital Cost (PR)</th>
                                <th style="text-align: right;">Selling Price</th>
                                <th style="text-align: right;">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>${itemsHtml}</tbody>
                    </table>
                </div>
            `;

            document.getElementById('viewDeliveryFooter').innerHTML = `
                <a href="/deliveries/${d.id}/print" target="_blank" class="btn btn-outline-primary btn-sm"><i class="bi bi-printer me-1"></i> Print DR</a>
                <button type="button" class="btn btn-secondary btn-sm" data-close-modal="viewDeliveryModal">Close</button>
            `;
        } catch (e) {
            document.getElementById('viewDeliveryBody').innerHTML = '<div class="alert alert-danger">Failed to load delivery details.</div>';
        }
    }

    async function openCustomerPaymentModal(id) {
        document.getElementById('pay_delivery_id').value = id;
        openModal('customerPaymentModal');
        document.getElementById('customerPaymentBody').innerHTML = '<div style="text-align: center; padding: 40px;"><div class="spinner-border text-primary"></div></div>';

        try {
            const res = await fetch(`/deliveries/${id}`, { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            const d = data.data;

            let rowsHtml = d.items.map((item, idx) => {
                const qty = parseFloat(item.quantity) || 0;
                const cap = parseFloat(item.capital_cost) || 0;
                const currentPrice = parseFloat(item.unit_price) > 0 ? parseFloat(item.unit_price) : (cap > 0 ? (cap * 1.25).toFixed(2) : 0);
                const subtotal = qty * currentPrice;

                return `
                <tr id="pay_row_${idx}">
                    <td style="padding: 8px 10px;">
                        <strong>${item.product?.sku || 'N/A'}</strong>
                        <div>${item.product?.name || 'Item'}</div>
                        <input type="hidden" name="items[${idx}][id]" value="${item.id}">
                        <input type="hidden" id="pay_qty_${idx}" value="${qty}">
                        <input type="hidden" id="pay_cap_${idx}" value="${cap}">
                    </td>
                    <td style="padding: 8px 10px; text-align: center; font-weight: 700;">
                        ${qty.toFixed(2)} ${item.unit_name}
                    </td>
                    <td style="padding: 8px 10px; text-align: right; background: #f0fdf4;">
                        <div style="font-weight: 800; color: #166534; font-size: 0.95rem;">₱${cap.toFixed(2)}</div>
                        <div style="font-size: 0.70rem; color: #64748b;">Capital from PR</div>
                    </td>
                    <td style="padding: 8px 10px; width: 140px;">
                        <input type="number" step="0.01" min="0" name="items[${idx}][unit_price]" id="pay_price_${idx}" class="form-control form-control-sm text-end fw-bold" value="${currentPrice}" oninput="calcPayRow(${idx})" required>
                    </td>
                    <td style="padding: 8px 10px; text-align: right;" id="pay_profit_${idx}">
                        <div style="font-weight: 700; color: #047857;">+₱${(qty * (currentPrice - cap)).toFixed(2)}</div>
                    </td>
                    <td style="padding: 8px 10px; text-align: right; font-weight: 800; font-size: 0.95rem;" id="pay_sub_${idx}">
                        ₱${subtotal.toFixed(2)}
                    </td>
                </tr>
                `;
            }).join('');

            document.getElementById('customerPaymentBody').innerHTML = `
                <div style="background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; padding: 12px 16px; border-radius: 8px; margin-bottom: 16px;">
                    <div style="font-weight: 800; font-size: 0.95rem;">
                        <i class="bi bi-cash-coin me-1"></i> Pricing & Payment for DR: ${d.dr_number} (${d.recipient_name || d.customer?.name || 'Customer'})
                    </div>
                    <div style="font-size: 0.78rem; margin-top: 2px;">
                        Review your buying capital per item (derived from PR/PO) and set the final selling price charged to customer.
                    </div>
                </div>

                <div class="table-responsive" style="border: 1px solid var(--card-border); border-radius: 8px; margin-bottom: 16px;">
                    <table class="table mb-0" style="font-size: 0.84rem; width: 100%;">
                        <thead style="background: var(--color-mist-blue);">
                            <tr>
                                <th>Product SKU & Name</th>
                                <th style="text-align: center;">Delivered Qty</th>
                                <th style="text-align: right; background: #dcfce7; color: #166534;">Capital per Item (PR)</th>
                                <th style="text-align: right;">Selling Price / Unit <span class="text-danger">*</span></th>
                                <th style="text-align: right;">Gross Profit</th>
                                <th style="text-align: right;">Line Total</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                        <tfoot style="background: #f8fafc; font-size: 0.9rem;">
                            <tr>
                                <td colspan="4" style="text-align: right; font-weight: 800;">Total Profit Margin:</td>
                                <td style="text-align: right; font-weight: 800; color: #059669;" id="pay_total_profit">₱0.00</td>
                                <td style="text-align: right; font-weight: 900; color: var(--color-primary-blue);" id="pay_grand_subtotal">₱0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <div class="card" style="margin-bottom: 0; background: var(--bg-light); border: 1px solid var(--border-color);">
                        <div class="card-body" style="padding: 14px;">
                            <h5 style="font-size: 0.85rem; font-weight: 700; margin-bottom: 10px;">Payment Details</h5>
                            <div class="form-group mb-2">
                                <label class="form-label" style="font-size: 0.78rem;">Payment Method <span class="text-danger">*</span></label>
                                <select name="payment_method" id="pay_method" class="form-select form-select-sm" required>
                                    <option value="cash">Cash</option>
                                    <option value="gcash">GCash / E-Wallet</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="credit">Credit / Accounts Receivable (Terms)</option>
                                </select>
                            </div>
                            <div class="form-group mb-2">
                                <label class="form-label" style="font-size: 0.78rem;">Amount Tendered / Paid (₱) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" min="0" name="amount_paid" id="pay_amount_paid" class="form-control form-control-sm text-end fw-bold" required>
                            </div>
                            <div class="form-group mb-0">
                                <label class="form-label" style="font-size: 0.78rem;">Reference # (if Gcash/Bank/Check)</label>
                                <input type="text" name="reference_number" class="form-control form-control-sm" placeholder="Ref code">
                            </div>
                        </div>
                    </div>

                    <div class="card" style="margin-bottom: 0; background: var(--bg-light); border: 1px solid var(--border-color);">
                        <div class="card-body" style="padding: 14px;">
                            <h5 style="font-size: 0.85rem; font-weight: 700; margin-bottom: 10px;">Discount & Summary</h5>
                            <div class="form-group mb-2">
                                <label class="form-label" style="font-size: 0.78rem;">Discount Amount (₱)</label>
                                <input type="number" step="0.01" min="0" name="discount_amount" id="pay_discount" class="form-control form-control-sm text-end" value="0.00" oninput="calcPayTotals()">
                            </div>
                            <div style="margin-top: 10px; border-top: 1px solid #e2e8f0; padding-top: 10px;">
                                <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 4px;">
                                    <span>Subtotal:</span><strong id="summary_subtotal">₱0.00</strong>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 0.85rem; margin-bottom: 4px;">
                                    <span>Discount:</span><span style="color: #dc2626;" id="summary_discount">-₱0.00</span>
                                </div>
                                <div style="display: flex; justify-content: space-between; font-size: 1.15rem; font-weight: 800; border-top: 2px solid #cbd5e1; padding-top: 6px; color: var(--color-primary-blue);">
                                    <span>Grand Total:</span><span id="summary_grand_total">₱0.00</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;

            window.currentPayItemsCount = d.items.length;
            calcPayTotals();
        } catch (e) {
            document.getElementById('customerPaymentBody').innerHTML = '<div class="alert alert-danger">Failed to load payment screen.</div>';
        }
    }

    function calcPayRow(idx) {
        const qty = parseFloat(document.getElementById(`pay_qty_${idx}`)?.value || 0);
        const cap = parseFloat(document.getElementById(`pay_cap_${idx}`)?.value || 0);
        const price = parseFloat(document.getElementById(`pay_price_${idx}`)?.value || 0);
        const sub = qty * price;
        const profit = qty * (price - cap);

        const subEl = document.getElementById(`pay_sub_${idx}`);
        if (subEl) subEl.innerText = '₱' + sub.toFixed(2);

        const profitEl = document.getElementById(`pay_profit_${idx}`);
        if (profitEl) {
            const pClass = profit >= 0 ? '#047857' : '#dc2626';
            const sign = profit >= 0 ? '+' : '';
            profitEl.innerHTML = `<div style="font-weight: 700; color: ${pClass};">${sign}₱${profit.toFixed(2)}</div>`;
        }

        calcPayTotals();
    }

    function calcPayTotals() {
        let totalSub = 0;
        let totalProfit = 0;
        const count = window.currentPayItemsCount || 0;

        for (let i = 0; i < count; i++) {
            const qty = parseFloat(document.getElementById(`pay_qty_${i}`)?.value || 0);
            const cap = parseFloat(document.getElementById(`pay_cap_${i}`)?.value || 0);
            const price = parseFloat(document.getElementById(`pay_price_${i}`)?.value || 0);
            totalSub += (qty * price);
            totalProfit += (qty * (price - cap));
        }

        const discount = parseFloat(document.getElementById('pay_discount')?.value || 0);
        const grandTotal = Math.max(0, totalSub - discount);

        const totProfEl = document.getElementById('pay_total_profit');
        if (totProfEl) totProfEl.innerText = '₱' + totalProfit.toFixed(2);

        const grandSubEl = document.getElementById('pay_grand_subtotal');
        if (grandSubEl) grandSubEl.innerText = '₱' + totalSub.toFixed(2);

        const sumSubEl = document.getElementById('summary_subtotal');
        if (sumSubEl) sumSubEl.innerText = '₱' + totalSub.toFixed(2);

        const sumDiscEl = document.getElementById('summary_discount');
        if (sumDiscEl) sumDiscEl.innerText = '-₱' + discount.toFixed(2);

        const sumGrandEl = document.getElementById('summary_grand_total');
        if (sumGrandEl) sumGrandEl.innerText = '₱' + grandTotal.toFixed(2);

        const amtPaidInput = document.getElementById('pay_amount_paid');
        if (amtPaidInput && (!amtPaidInput.value || parseFloat(amtPaidInput.value) <= 0)) {
            amtPaidInput.value = grandTotal.toFixed(2);
        }
    }

    async function submitCustomerPayment(e) {
        e.preventDefault();
        const form = document.getElementById('customerPaymentForm');
        const id = document.getElementById('pay_delivery_id').value;
        const btn = document.getElementById('submitCustomerPayBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Recording Payment...';

        const formData = new FormData(form);

        try {
            const res = await fetch(`/deliveries/${id}/customer-payment`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: formData
            });

            const data = await res.json();
            if (data.success) {
                alert(data.message);
                closeModal('customerPaymentModal');
                if (data.sale && confirm('Payment successfully recorded! Would you like to view/print the Sales Invoice now?')) {
                    window.location.href = `/cashier/sales/${data.sale.id}`;
                } else {
                    location.reload();
                }
            } else {
                alert(data.message || 'Failed to record customer payment.');
            }
        } catch (err) {
            alert('An error occurred during submission.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check2-circle me-1"></i> Finalize Sale & Record Payment';
        }
    }
</script>
@endpush
@endsection
