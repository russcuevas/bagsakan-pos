<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Delivery;
use App\Models\InventoryMovement;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Quotation;
use App\Models\ReceivingBatch;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Http\Request;

class TransactionHistoryController extends Controller
{
    public function index(Request $request)
    {
        $activeTab = $request->query('tab', 'supplier');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $products = Product::with('category')->where('is_active', true)->orderBy('name')->get();

        $selectedSupplierId = $request->query('supplier_id');
        $selectedCustomerId = $request->query('customer_id');
        $selectedProductId = $request->query('product_id');

        $supplierData = null;
        $customerData = null;
        $productData = null;

        // 1. Per Supplier History
        if ($activeTab === 'supplier') {
            $selectedSupplier = null;
            if ($selectedSupplierId) {
                $selectedSupplier = Supplier::with(['purchases.lines.product', 'receivingBatches.product', 'payments'])->find($selectedSupplierId);
            }

            $transactions = collect();

            if ($selectedSupplier) {
                // PO Transactions
                foreach ($selectedSupplier->purchases as $po) {
                    if ($dateFrom && $po->purchase_date < $dateFrom) continue;
                    if ($dateTo && $po->purchase_date > $dateTo) continue;

                    $itemsList = $po->lines->map(fn($l) => "{$l->product?->name} ({$l->quantity_ordered} {$l->unit_name})")->implode(', ');
                    $transactions->push([
                        'date' => $po->purchase_date ? $po->purchase_date->format('Y-m-d') : $po->created_at->format('Y-m-d'),
                        'type' => 'Purchase Order',
                        'type_badge' => 'badge-navy',
                        'reference' => $po->purchase_number,
                        'reference_url' => route('purchases.print.shared', $po->id),
                        'items_summary' => $itemsList ?: 'No items',
                        'amount' => (float) $po->total_amount,
                        'payment_terms' => $po->payment_terms ?: 'Cash',
                        'status' => strtoupper($po->status),
                        'notes' => $po->notes,
                    ]);
                }

                // Inbound Batches / Receiving
                foreach ($selectedSupplier->receivingBatches as $batch) {
                    if ($dateFrom && $batch->receipt_date < $dateFrom) continue;
                    if ($dateTo && $batch->receipt_date > $dateTo) continue;

                    $discrepancyInfo = [];
                    if ($batch->quantity_damaged > 0) $discrepancyInfo[] = "Damaged: {$batch->quantity_damaged}";
                    if ($batch->quantity_rejected > 0) $discrepancyInfo[] = "Rejected: {$batch->quantity_rejected}";
                    if ($batch->quantity_missing > 0) $discrepancyInfo[] = "Missing: {$batch->quantity_missing}";

                    $transactions->push([
                        'date' => $batch->receipt_date->format('Y-m-d'),
                        'type' => 'Goods Received Intake',
                        'type_badge' => 'badge-success',
                        'reference' => $batch->invoice_dr_number ?: $batch->batch_code,
                        'reference_url' => null,
                        'items_summary' => "{$batch->product?->name} (Received: {$batch->initial_quantity} {$batch->product?->base_unit})" . ($discrepancyInfo ? ' [' . implode(', ', $discrepancyInfo) . ']' : ''),
                        'amount' => (float) ($batch->initial_quantity * $batch->unit_cost),
                        'payment_terms' => $batch->is_invoice_paid ? 'Paid Upfront' : 'Unpaid (AP)',
                        'status' => strtoupper($batch->status),
                        'notes' => $batch->damage_notes,
                    ]);
                }

                // Payments made to supplier
                foreach ($selectedSupplier->payments as $pay) {
                    if ($dateFrom && $pay->payment_date < $dateFrom) continue;
                    if ($dateTo && $pay->payment_date > $dateTo) continue;

                    $transactions->push([
                        'date' => $pay->payment_date ? date('Y-m-d', strtotime($pay->payment_date)) : $pay->created_at->format('Y-m-d'),
                        'type' => 'Supplier Payment',
                        'type_badge' => 'badge-primary',
                        'reference' => $pay->payment_number,
                        'reference_url' => null,
                        'items_summary' => "AP Settlement via " . ucfirst(str_replace('_', ' ', $pay->payment_method)),
                        'amount' => -(float) $pay->amount,
                        'payment_terms' => ucfirst(str_replace('_', ' ', $pay->payment_method)),
                        'status' => 'PAID',
                        'notes' => $pay->reference_number ? "Ref: {$pay->reference_number}" : $pay->notes,
                    ]);
                }
            }

            $supplierData = [
                'supplier' => $selectedSupplier,
                'transactions' => $transactions->sortByDesc('date')->values(),
                'total_purchases' => $selectedSupplier ? $selectedSupplier->purchases->sum('total_amount') : 0,
                'total_payments' => $selectedSupplier ? $selectedSupplier->payments->sum('amount') : 0,
                'outstanding_balance' => $selectedSupplier ? $selectedSupplier->outstanding_balance : 0,
            ];
        }

        // 2. Per Customer History
        if ($activeTab === 'customer') {
            $selectedCustomer = null;
            if ($selectedCustomerId) {
                $selectedCustomer = Customer::with(['sales.items.product', 'quotations.items.product'])->find($selectedCustomerId);
            }

            $transactions = collect();

            if ($selectedCustomer) {
                // Quotations
                foreach ($selectedCustomer->quotations as $q) {
                    if ($dateFrom && $q->quotation_date < $dateFrom) continue;
                    if ($dateTo && $q->quotation_date > $dateTo) continue;

                    $itemsList = $q->items->map(fn($i) => "{$i->description} ({$i->quantity} {$i->unit_name})")->implode(', ');
                    $transactions->push([
                        'date' => $q->quotation_date ? $q->quotation_date->format('Y-m-d') : $q->created_at->format('Y-m-d'),
                        'type' => 'Sales Quotation',
                        'type_badge' => 'badge-navy',
                        'reference' => $q->quotation_number,
                        'reference_url' => route('quotations.print', ['quotation' => $q->id, 'with_price' => 1]),
                        'items_summary' => $itemsList ?: 'No items',
                        'amount' => (float) $q->total_amount,
                        'status' => strtoupper($q->status),
                        'payment_method' => 'Quote',
                        'notes' => $q->remarks,
                    ]);
                }

                // Deliveries
                $deliveries = Delivery::with(['items.product', 'quotation'])
                    ->where('customer_id', $selectedCustomer->id)
                    ->get();

                foreach ($deliveries as $del) {
                    $dDate = $del->delivery_date ? $del->delivery_date->format('Y-m-d') : $del->created_at->format('Y-m-d');
                    if ($dateFrom && $dDate < $dateFrom) continue;
                    if ($dateTo && $dDate > $dateTo) continue;

                    $itemsList = $del->items->map(fn($i) => "{$i->product?->name} ({$i->quantity} {$i->unit_name})")->implode(', ');
                    $transactions->push([
                        'date' => $dDate,
                        'type' => 'Delivery Receipt',
                        'type_badge' => $del->status === 'delivered' ? 'badge-success' : 'badge-warning',
                        'reference' => $del->dr_number,
                        'reference_url' => route('deliveries.print', $del->id),
                        'items_summary' => $itemsList,
                        'amount' => (float) $del->total_selling_amount,
                        'status' => strtoupper(str_replace('_', ' ', $del->status)),
                        'payment_method' => $del->proof_of_delivery_image ? 'POD Verified' : 'Pending POD',
                        'notes' => $del->recipient_name ? "Received by: {$del->recipient_name}" : $del->notes,
                    ]);
                }

                // Sales
                foreach ($selectedCustomer->sales as $sale) {
                    $sDate = $sale->sale_date ? date('Y-m-d', strtotime($sale->sale_date)) : $sale->created_at->format('Y-m-d');
                    if ($dateFrom && $sDate < $dateFrom) continue;
                    if ($dateTo && $sDate > $dateTo) continue;

                    $itemsList = $sale->items->map(fn($i) => "{$i->product?->name} ({$i->quantity} {$i->unit_name})")->implode(', ');
                    $transactions->push([
                        'date' => $sDate,
                        'type' => 'Sales Invoice / Payment',
                        'type_badge' => 'badge-success',
                        'reference' => $sale->sale_number,
                        'reference_url' => route('cashier.sales.show', $sale->id),
                        'items_summary' => $itemsList,
                        'amount' => (float) $sale->total_amount,
                        'status' => strtoupper($sale->payment_status),
                        'payment_method' => ucfirst(str_replace('_', ' ', $sale->payment_method)),
                        'notes' => $sale->notes,
                    ]);
                }
            }

            $customerData = [
                'customer' => $selectedCustomer,
                'transactions' => $transactions->sortByDesc('date')->values(),
                'total_quotations' => $selectedCustomer ? $selectedCustomer->quotations->sum('total_amount') : 0,
                'total_sales' => $selectedCustomer ? $selectedCustomer->sales->sum('total_amount') : 0,
                'outstanding_balance' => $selectedCustomer ? $selectedCustomer->outstanding_balance : 0,
            ];
        }

        // 3. Per Item History
        if ($activeTab === 'item') {
            $selectedProduct = null;
            if ($selectedProductId) {
                $selectedProduct = Product::with(['category', 'suppliers', 'batches'])->find($selectedProductId);
            }

            $movements = collect();

            if ($selectedProduct) {
                $mQuery = InventoryMovement::with(['batch.supplier', 'warehouse', 'creator'])
                    ->where('product_id', $selectedProduct->id);

                if ($dateFrom) $mQuery->whereDate('created_at', '>=', $dateFrom);
                if ($dateTo) $mQuery->whereDate('created_at', '<=', $dateTo);

                $rawMovements = $mQuery->latest('id')->get();

                foreach ($rawMovements as $m) {
                    $movements->push([
                        'date' => $m->created_at->format('Y-m-d H:i'),
                        'movement_type' => ucwords(str_replace('_', ' ', $m->movement_type)),
                        'type_badge' => $m->quantity_change > 0 ? 'badge-success' : 'badge-danger',
                        'reference_type' => strtoupper($m->reference_type),
                        'reference_id' => $m->reference_id,
                        'warehouse' => $m->warehouse?->name ?? 'Default',
                        'qty_change' => (float) $m->quantity_change,
                        'unit_cost' => (float) $m->unit_cost,
                        'unit_price' => (float) $m->unit_price,
                        'stock_before' => (float) $m->stock_before,
                        'stock_after' => (float) $m->stock_after,
                        'notes' => $m->notes,
                        'user' => $m->creator?->name ?? 'System',
                    ]);
                }
            }

            $productData = [
                'product' => $selectedProduct,
                'movements' => $movements,
                'available_stock' => $selectedProduct ? $selectedProduct->available_stock : 0,
                'average_cost' => $selectedProduct ? $selectedProduct->average_cost : 0,
                'selling_price' => $selectedProduct ? $selectedProduct->selling_price : 0,
            ];
        }

        return view('reports.transactions', compact(
            'activeTab',
            'suppliers',
            'customers',
            'products',
            'selectedSupplierId',
            'selectedCustomerId',
            'selectedProductId',
            'supplierData',
            'customerData',
            'productData',
            'dateFrom',
            'dateTo'
        ));
    }
}
