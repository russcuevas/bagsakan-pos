<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Delivery;
use App\Models\Purchase;
use App\Models\PurchaseLine;
use App\Models\ReceivingBatch;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StaffReceivingController extends Controller
{
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    public function index()
    {
        $pendingPurchases = Purchase::with(['supplier', 'warehouse', 'lines.product'])
            ->whereIn('status', ['ordered', 'partial', 'draft'])
            ->latest('purchase_date')
            ->get();

        $recentBatches = ReceivingBatch::with(['product', 'supplier', 'warehouse'])
            ->latest('receipt_date')
            ->limit(50)
            ->get();

        return view('staff.receiving.index', compact('pendingPurchases', 'recentBatches'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'purchase_id' => 'required|exists:purchases,id',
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

        $purchase = Purchase::findOrFail($validated['purchase_id']);
        $isInvoicePaid = $request->boolean('is_invoice_paid');

        $delivery = DB::transaction(function () use ($purchase, $validated, $isInvoicePaid) {
            $receivingItems = [];

            foreach ($validated['items'] as $itemData) {
                $qtyReceived = (float) $itemData['quantity_received'];
                $qtyDamaged = (float) ($itemData['quantity_damaged'] ?? 0);
                $qtyRejected = (float) ($itemData['quantity_rejected'] ?? 0);
                $qtyMissing = (float) ($itemData['quantity_missing'] ?? 0);

                $line = PurchaseLine::where('purchase_id', $purchase->id)->findOrFail($itemData['line_id']);
                $line->quantity_received += $qtyReceived;
                $line->save();

                if ($qtyReceived > 0 || $qtyDamaged > 0 || $qtyRejected > 0) {
                    $receivingItems[] = [
                        'purchase_line_id' => $line->id,
                        'product_id' => $line->product_id,
                        'supplier_id' => $line->supplier_id ?? $purchase->supplier_id,
                        'unit_name' => $line->unit_name,
                        'conversion_factor' => $line->conversion_factor,
                        'quantity_received' => $qtyReceived,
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

            AuditLog::log('staff_goods_received', Purchase::class, $purchase->id, null, [
                'dr_number' => $validated['invoice_dr_number'],
                'receipt_date' => $validated['receipt_date'],
                'status' => $newStatus,
                'is_partial' => !$allCompleted,
                'is_invoice_paid' => $isInvoicePaid,
            ], $allCompleted ? 'Inbound stock fully received by warehouse staff' : 'Inbound stock partially received by warehouse staff');

            // Auto generate DR if complete and has quotation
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

        return redirect()->route('staff.receiving.index')->with('success', $msg);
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
}
