<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Delivery;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseLine;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminPurchaseController extends Controller
{
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public function index(Request $request)
    {
        $relations = ['supplier', 'warehouse', 'creator', 'lines.product', 'batches'];
        if (method_exists(\App\Models\PurchaseLine::class, 'supplier')) {
            $relations[] = 'lines.supplier';
        }

        $query = Purchase::with($relations);

        if ($request->filled('supplier_id')) {
            $query->where(function ($q) use ($request) {
                $q->where('supplier_id', $request->supplier_id);
                if (\Illuminate\Support\Facades\Schema::hasColumn('purchase_lines', 'supplier_id')) {
                    $q->orWhereHas('lines', function ($lq) use ($request) {
                        $lq->where('supplier_id', $request->supplier_id);
                    });
                }
            });
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $purchases = $query->latest('purchase_date')->get();
        $suppliers = Supplier::where('is_active', true)->get();
        $warehouses = Warehouse::where('is_active', true)->get();
        $products = Product::with(['units', 'suppliers'])->where('is_active', true)->get();
        $deliveredBatches = ReceivingBatch::with(['purchase', 'product', 'supplier', 'warehouse'])->latest('receipt_date')->get();

        return view('admin.purchases.index', compact('purchases', 'suppliers', 'warehouses', 'products', 'deliveredBatches'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'purchase_date' => 'required|date',
            'invoice_dr_number' => 'nullable|string|max:100',
            'payment_terms' => 'nullable|string|max:100',
            'auto_receive' => 'nullable|boolean',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.supplier_id' => 'nullable|exists:suppliers,id',
            'items.*.unit_name' => 'required|string',
            'items.*.conversion_factor' => 'required|numeric|min:0.0001',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $purchaseNumber = 'PO-' . date('Ym') . '-' . strtoupper(substr(uniqid(), -5));
            $totalAmount = 0;

            foreach ($validated['items'] as $item) {
                $totalAmount += ($item['quantity'] * $item['unit_cost']);
            }

            // If header supplier is not explicitly chosen, check if single supplier across all items
            $lineSuppliers = collect($validated['items'])->pluck('supplier_id')->filter()->unique();
            $headerSupplierId = $validated['supplier_id'] ?? ($lineSuppliers->count() === 1 ? $lineSuppliers->first() : null);

            $purchase = Purchase::create([
                'purchase_number' => $purchaseNumber,
                'supplier_id' => $headerSupplierId,
                'warehouse_id' => $validated['warehouse_id'],
                'invoice_dr_number' => $validated['invoice_dr_number'] ?? null,
                'purchase_date' => $validated['purchase_date'],
                'payment_terms' => $validated['payment_terms'] ?? 'Cash',
                'payment_status' => 'unpaid',
                'status' => !empty($validated['auto_receive']) ? 'received' : 'ordered',
                'total_amount' => $totalAmount,
                'paid_amount' => 0,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $receivingItems = [];

            foreach ($validated['items'] as $item) {
                $conversionFactor = (float) $item['conversion_factor'];
                $unitCost = (float) $item['unit_cost'];
                $baseCost = $conversionFactor > 0 ? ($unitCost / $conversionFactor) : $unitCost;
                $lineSubtotal = $item['quantity'] * $unitCost;
                $lineSupplierId = $item['supplier_id'] ?? $headerSupplierId ?? null;

                $line = PurchaseLine::create([
                    'purchase_id' => $purchase->id,
                    'product_id' => $item['product_id'],
                    'supplier_id' => $lineSupplierId,
                    'unit_name' => $item['unit_name'],
                    'conversion_factor' => $conversionFactor,
                    'quantity_ordered' => $item['quantity'],
                    'quantity_received' => !empty($validated['auto_receive']) ? $item['quantity'] : 0,
                    'unit_cost' => $unitCost,
                    'base_cost' => $baseCost,
                    'subtotal' => $lineSubtotal,
                ]);

                if (!empty($validated['auto_receive'])) {
                    $receivingItems[] = [
                        'purchase_line_id' => $line->id,
                        'product_id' => $item['product_id'],
                        'supplier_id' => $lineSupplierId,
                        'unit_name' => $item['unit_name'],
                        'conversion_factor' => $conversionFactor,
                        'quantity_received' => $item['quantity'],
                        'unit_cost' => $unitCost,
                    ];
                }
            }

            // Auto-receive goods if flagged
            if (!empty($validated['auto_receive']) && !empty($receivingItems)) {
                $this->inventoryService->receiveGoods(
                    purchaseId: $purchase->id,
                    supplierId: $purchase->supplier_id,
                    warehouseId: $purchase->warehouse_id,
                    invoiceDrNumber: $purchase->invoice_dr_number ?? 'DR-DIRECT',
                    receiptDate: $purchase->purchase_date->format('Y-m-d'),
                    items: $receivingItems,
                    userId: auth()->id()
                );
            }

            AuditLog::log('purchase_created', Purchase::class, $purchase->id, null, [
                'purchase_number' => $purchaseNumber,
                'total_amount' => $totalAmount,
                'supplier_id' => $purchase->supplier_id,
                'is_multi_supplier' => $lineSuppliers->count() > 1,
                'auto_receive' => !empty($validated['auto_receive']),
            ], 'Created Purchase Order / Inbound Purchase');
        });

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Purchase order created and posted successfully!',
            ]);
        }

        return redirect()->route('admin.purchases.index')->with('success', 'Purchase recorded successfully!');
    }

    public function show(Purchase $purchase)
    {
        $relations = ['supplier', 'warehouse', 'creator', 'lines.product', 'batches.supplier', 'purchaseRequest.quotation', 'quotation.customer'];
        if (method_exists(\App\Models\PurchaseLine::class, 'supplier')) {
            $relations[] = 'lines.supplier';
        }
        $purchase->load($relations);
        return response()->json([
            'success' => true,
            'data' => $purchase,
        ]);
    }

    public function update(Request $request, Purchase $purchase)
    {
        if ($purchase->status === 'received' && $purchase->deficit_quantity <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot edit a Purchase Order that has already been fully received.',
            ], 422);
        }

        $validated = $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'purchase_date' => 'required|date',
            'invoice_dr_number' => 'nullable|string|max:100',
            'payment_terms' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.id' => 'nullable|exists:purchase_lines,id',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.supplier_id' => 'nullable|exists:suppliers,id',
            'items.*.unit_name' => 'required|string',
            'items.*.conversion_factor' => 'required|numeric|min:0.0001',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($purchase, $validated) {
            $totalAmount = 0;
            $lineSuppliers = collect($validated['items'])->pluck('supplier_id')->filter()->unique();
            $headerSupplierId = $validated['supplier_id'] ?? ($lineSuppliers->count() === 1 ? $lineSuppliers->first() : $purchase->supplier_id);
            $processedLineIds = [];

            foreach ($validated['items'] as $item) {
                $sub = (float) $item['quantity'] * (float) $item['unit_cost'];
                $totalAmount += $sub;
                $lineSupplierId = $item['supplier_id'] ?? $headerSupplierId;

                if (!empty($item['id'])) {
                    $line = \App\Models\PurchaseLine::where('purchase_id', $purchase->id)->find($item['id']);
                    if ($line) {
                        $line->update([
                            'product_id' => $item['product_id'],
                            'supplier_id' => $lineSupplierId,
                            'unit_name' => $item['unit_name'],
                            'conversion_factor' => (float) $item['conversion_factor'],
                            'quantity_ordered' => (float) $item['quantity'],
                            'unit_cost' => (float) $item['unit_cost'],
                            'subtotal' => $sub,
                        ]);
                        $processedLineIds[] = $line->id;
                    }
                } else {
                    $newLine = $purchase->lines()->create([
                        'product_id' => $item['product_id'],
                        'supplier_id' => $lineSupplierId,
                        'unit_name' => $item['unit_name'],
                        'conversion_factor' => (float) $item['conversion_factor'],
                        'quantity_ordered' => (float) $item['quantity'],
                        'quantity_received' => 0,
                        'unit_cost' => (float) $item['unit_cost'],
                        'subtotal' => $sub,
                    ]);
                    $processedLineIds[] = $newLine->id;
                }
            }

            // Delete removed lines that haven't received items
            \App\Models\PurchaseLine::where('purchase_id', $purchase->id)
                ->whereNotIn('id', $processedLineIds)
                ->where('quantity_received', '<=', 0)
                ->delete();

            $purchase->update([
                'supplier_id' => $headerSupplierId,
                'warehouse_id' => $validated['warehouse_id'],
                'invoice_dr_number' => $validated['invoice_dr_number'] ?? $purchase->invoice_dr_number,
                'purchase_date' => $validated['purchase_date'],
                'payment_terms' => $validated['payment_terms'] ?? $purchase->payment_terms,
                'total_amount' => $totalAmount,
                'notes' => $validated['notes'] ?? $purchase->notes,
            ]);

            \App\Models\AuditLog::create([
                'user_id' => auth()->id(),
                'action' => 'update',
                'model' => 'Purchase',
                'model_id' => $purchase->id,
                'description' => "Updated Purchase Order {$purchase->purchase_number}",
            ]);
        });

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Purchase Order {$purchase->purchase_number} updated successfully!",
            ]);
        }

        return redirect()->route('admin.purchases.index')->with('success', "PO {$purchase->purchase_number} updated successfully!");
    }

    public function print(Purchase $purchase)
    {
        $relations = ['supplier', 'warehouse', 'creator', 'lines.product', 'purchaseRequest.quotation', 'quotation.customer'];
        if (method_exists(\App\Models\PurchaseLine::class, 'supplier')) {
            $relations[] = 'lines.supplier';
        }
        $purchase->load($relations);
        return view('purchases.print', compact('purchase'));
    }

    public function receive(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'invoice_dr_number' => 'required|string|max:100',
            'receipt_date' => 'required|date',
            'is_invoice_paid' => 'nullable|boolean',
            'items' => 'required|array|min:1',
            'items.*.line_id' => 'required|exists:purchase_lines,id',
            'items.*.quantity_received' => 'required|numeric|min:0',
            'items.*.quantity_damaged' => 'nullable|numeric|min:0',
            'items.*.quantity_rejected' => 'nullable|numeric|min:0',
            'items.*.quantity_missing' => 'nullable|numeric|min:0',
            'items.*.damage_notes' => 'nullable|string',
        ]);

        $isInvoicePaid = $request->boolean('is_invoice_paid');

        $delivery = DB::transaction(function () use ($purchase, $validated, $isInvoicePaid) {
            $receivingItems = [];

            foreach ($validated['items'] as $itemData) {
                $qty = (float) $itemData['quantity_received'];
                $qtyDamaged = (float) ($itemData['quantity_damaged'] ?? 0);
                $qtyRejected = (float) ($itemData['quantity_rejected'] ?? 0);
                $qtyMissing = (float) ($itemData['quantity_missing'] ?? 0);

                $line = PurchaseLine::where('purchase_id', $purchase->id)->findOrFail($itemData['line_id']);
                $line->quantity_received += $qty;
                $line->save();

                if ($qty > 0 || $qtyDamaged > 0 || $qtyRejected > 0) {
                    $receivingItems[] = [
                        'purchase_line_id' => $line->id,
                        'product_id' => $line->product_id,
                        'supplier_id' => $line->supplier_id ?? $purchase->supplier_id,
                        'unit_name' => $line->unit_name,
                        'conversion_factor' => $line->conversion_factor,
                        'quantity_received' => $qty,
                        'quantity_damaged' => $qtyDamaged,
                        'quantity_rejected' => $qtyRejected,
                        'quantity_missing' => $qtyMissing,
                        'damage_notes' => $itemData['damage_notes'] ?? null,
                        'unit_cost' => $line->unit_cost,
                    ];
                }
            }

            if ($purchase->invoice_dr_number) {
                if (!str_contains($purchase->invoice_dr_number, $validated['invoice_dr_number'])) {
                    $purchase->invoice_dr_number .= ', ' . $validated['invoice_dr_number'];
                }
            } else {
                $purchase->invoice_dr_number = $validated['invoice_dr_number'];
            }

            if ($isInvoicePaid) {
                $purchase->payment_status = 'paid';
                $purchase->paid_amount = $purchase->total_amount;
            }

            // Check if all lines are completely received
            $purchase->load('lines');
            $allCompleted = true;
            foreach ($purchase->lines as $l) {
                if ((float) $l->quantity_received < (float) $l->quantity_ordered) {
                    $allCompleted = false;
                    break;
                }
            }

            $newStatus = $allCompleted ? 'received' : 'partial';
            try {
                $purchase->status = $newStatus;
                $purchase->save();
            } catch (\Throwable $e) {
                $purchase->status = $allCompleted ? 'received' : 'ordered';
                $purchase->save();
            }

            if (!empty($receivingItems)) {
                $this->inventoryService->receiveGoods(
                    purchaseId: $purchase->id,
                    supplierId: $purchase->supplier_id,
                    warehouseId: $purchase->warehouse_id,
                    invoiceDrNumber: $validated['invoice_dr_number'],
                    receiptDate: $validated['receipt_date'],
                    items: $receivingItems,
                    userId: auth()->id(),
                    isInvoicePaid: $isInvoicePaid
                );
            }

            AuditLog::log('goods_received', Purchase::class, $purchase->id, null, [
                'dr_number' => $validated['invoice_dr_number'],
                'receipt_date' => $validated['receipt_date'],
                'status' => $newStatus,
                'is_partial' => !$allCompleted,
                'is_invoice_paid' => $isInvoicePaid,
            ], $allCompleted ? 'Goods fully received and completed' : 'Goods partially received (Received Partial - Deficit logged)');

            $delivery = null;
            if ($allCompleted) {
                $delivery = $this->autoGenerateDelivery($purchase);
            }

            return $delivery;
        });

        $msg = 'Goods received and inventory updated successfully!';
        if ($delivery) {
            $msg .= " Delivery Receipt #{$delivery->dr_number} has been automatically generated (Ready for Delivery)!";
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'delivery' => $delivery,
            ]);
        }

        return redirect()->route('admin.purchases.index')->with('success', $msg);
    }

    protected function autoGenerateDelivery(Purchase $purchase): ?Delivery
    {
        $quotation = $purchase->quotation ?: $purchase->purchaseRequest?->quotation;
        if (!$quotation) {
            return null;
        }

        $existingDelivery = Delivery::where('quotation_id', $quotation->id)->first();
        if ($existingDelivery) {
            return $existingDelivery;
        }

        $drNumber = 'DR-' . $quotation->quotation_number;

        $delivery = Delivery::create([
            'dr_number' => $drNumber,
            'quotation_id' => $quotation->id,
            'purchase_id' => $purchase->id,
            'customer_id' => $quotation->customer_id,
            'warehouse_id' => $purchase->warehouse_id,
            'status' => 'ready_for_delivery',
            'delivery_date' => now()->toDateString(),
            'recipient_name' => $quotation->customer_name ?: ($quotation->customer?->name ?? 'Customer'),
            'recipient_contact' => $quotation->customer_contact ?: ($quotation->customer?->contact_number ?? null),
            'delivery_address' => $quotation->customer_address ?: ($quotation->customer?->address ?? null),
            'notes' => "Auto-generated upon complete PO receiving (PO #{$purchase->purchase_number}) for Quotation #{$quotation->quotation_number}",
        ]);

        foreach ($quotation->items as $qItem) {
            $poLine = $purchase->lines()->where('product_id', $qItem->product_id)->first();
            $capCost = $poLine ? (float) $poLine->unit_cost : (float) ($qItem->product?->average_cost ?? 0);

            $delivery->items()->create([
                'product_id' => $qItem->product_id,
                'unit_name' => $qItem->unit_name,
                'conversion_factor' => (float) ($qItem->conversion_factor ?: 1),
                'quantity' => (float) $qItem->quantity,
                'capital_cost' => $capCost,
                'unit_price' => (float) $qItem->unit_price,
                'subtotal' => (float) ($qItem->quantity * $qItem->unit_price),
                'notes' => $qItem->notes ?? null,
            ]);
        }

        AuditLog::log('delivery_auto_generated', Delivery::class, $delivery->id, null, [
            'dr_number' => $drNumber,
            'quotation_number' => $quotation->quotation_number,
            'po_number' => $purchase->purchase_number,
        ], "Auto-generated Delivery Receipt #{$drNumber} from complete PO #{$purchase->purchase_number}");

        return $delivery;
    }

    public function receivingHistory(Purchase $purchase)
    {
        $purchase->load([
            'supplier',
            'warehouse',
            'lines.product',
            'lines.supplier',
            'batches.product',
            'batches.supplier',
            'batches.warehouse',
            'batches.movements'
        ]);

        $batches = $purchase->batches->map(function ($b) {
            return [
                'id' => $b->id,
                'batch_code' => $b->batch_code,
                'purchase_line_id' => $b->purchase_line_id,
                'product_name' => $b->product?->name ?? 'N/A',
                'product_sku' => $b->product?->sku ?? 'N/A',
                'supplier_name' => $b->supplier?->name ?? 'N/A',
                'warehouse_name' => $b->warehouse?->name ?? 'N/A',
                'receipt_date' => $b->receipt_date ? $b->receipt_date->format('M d, Y') : 'N/A',
                'invoice_dr_number' => $b->invoice_dr_number,
                'quantity_received' => (float) $b->initial_quantity,
                'unit_cost' => (float) $b->unit_cost,
                'received_by' => $b->movements->first()?->created_by ? (\App\Models\User::find($b->movements->first()->created_by)?->name ?? 'Staff') : 'Staff',
                'created_at' => $b->created_at ? $b->created_at->format('M d, Y h:i A') : 'N/A',
            ];
        });

        $linesSummary = $purchase->lines->map(function ($l) {
            $ordered = (float) $l->quantity_ordered;
            $received = (float) $l->quantity_received;
            $deficit = max(0, $ordered - $received);

            return [
                'id' => $l->id,
                'product_name' => $l->product?->name ?? 'N/A',
                'product_sku' => $l->product?->sku ?? 'N/A',
                'supplier_name' => $l->supplier?->name ?? 'N/A',
                'unit_name' => $l->unit_name,
                'quantity_ordered' => $ordered,
                'quantity_received' => $received,
                'deficit' => $deficit,
                'status' => $deficit <= 0 ? 'Full' : ($received > 0 ? 'Partial' : 'Pending'),
            ];
        });

        return response()->json([
            'success' => true,
            'purchase' => [
                'id' => $purchase->id,
                'purchase_number' => $purchase->purchase_number,
                'status' => $purchase->status,
                'status_label' => $purchase->status_label,
                'total_ordered' => $purchase->total_ordered_quantity,
                'total_received' => $purchase->total_received_quantity,
                'total_deficit' => $purchase->deficit_quantity,
                'invoice_dr_number' => $purchase->invoice_dr_number,
            ],
            'lines' => $linesSummary,
            'batches' => $batches,
        ]);
    }
}
