<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Delivery;
use App\Models\DeliveryItem;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\ReceivingBatch;
use App\Models\Sale;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeliveryController extends Controller
{
    protected InventoryService $inventoryService;

    public function __construct(InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
    }

    /**
     * List all deliveries
     */
    public function index(Request $request)
    {
        $query = Delivery::with(['quotation', 'purchase', 'customer', 'warehouse', 'deliveredBy', 'sale', 'items.product']);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('dr_number', 'like', "%{$s}%")
                    ->orWhere('recipient_name', 'like', "%{$s}%")
                    ->orWhereHas('customer', function ($cq) use ($s) {
                        $cq->where('name', 'like', "%{$s}%")->orWhere('business_name', 'like', "%{$s}%");
                    })
                    ->orWhereHas('quotation', function ($qq) use ($s) {
                        $qq->where('quotation_number', 'like', "%{$s}%");
                    });
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('delivery_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('delivery_date', '<=', $request->date_to);
        }

        $deliveries = $query->latest('id')->paginate(15)->withQueryString();

        $counts = [
            'all' => Delivery::count(),
            'ready' => Delivery::where('status', 'ready_for_delivery')->count(),
            'out' => Delivery::where('status', 'out_for_delivery')->count(),
            'delivered' => Delivery::where('status', 'delivered')->count(),
        ];

        return view('deliveries.index', compact('deliveries', 'counts'));
    }

    /**
     * Show Delivery JSON details
     */
    public function show(Delivery $delivery)
    {
        $delivery->load(['quotation.items', 'purchase.lines', 'customer', 'warehouse', 'deliveredBy', 'sale', 'items.product']);

        return response()->json([
            'success' => true,
            'data' => $delivery,
            'total_capital_cost' => $delivery->total_capital_cost,
            'total_selling_amount' => $delivery->total_selling_amount,
        ]);
    }

    /**
     * Printable Delivery Receipt (DR)
     */
    public function print(Delivery $delivery)
    {
        $delivery->load(['quotation', 'purchase', 'customer', 'warehouse', 'deliveredBy', 'items.product']);
        return view('deliveries.print', compact('delivery'));
    }

    /**
     * Mark delivery as Out for Delivery
     */
    public function dispatchDelivery(Request $request, Delivery $delivery)
    {
        if ($delivery->status === 'delivered') {
            return response()->json(['success' => false, 'message' => 'Delivery is already completed.'], 422);
        }

        $delivery->status = 'out_for_delivery';
        if ($request->filled('notes')) {
            $delivery->notes = ($delivery->notes ? $delivery->notes . "\n" : '') . "Dispatch note: " . $request->notes;
        }
        $delivery->save();

        AuditLog::log('delivery_dispatched', Delivery::class, $delivery->id, null, [
            'dr_number' => $delivery->dr_number,
            'status' => 'out_for_delivery',
        ], "Dispatched Delivery Receipt #{$delivery->dr_number}");

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Delivery #{$delivery->dr_number} is now Out for Delivery!",
                'delivery' => $delivery,
            ]);
        }

        return back()->with('success', "Delivery #{$delivery->dr_number} marked as Out for Delivery.");
    }

    /**
     * Mark delivery as Delivered (requires Proof of Delivery photo)
     * CRITICAL CLIENT REQUIREMENT:
     * "once delivered na tsaka cya magbabawas sa inventory (need proof of delivered (picture))"
     */
    public function markDelivered(Request $request, Delivery $delivery)
    {
        if ($delivery->status === 'delivered') {
            return response()->json(['success' => false, 'message' => 'Delivery has already been marked as delivered.'], 422);
        }

        $validated = $request->validate([
            'proof_of_delivery_image' => 'required|image|max:10240', // max 10MB image
            'recipient_name' => 'nullable|string|max:255',
            'recipient_contact' => 'nullable|string|max:100',
            'delivery_address' => 'nullable|string',
            'delivery_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        // Upload Proof of Delivery Image
        $imagePath = null;
        if ($request->hasFile('proof_of_delivery_image')) {
            $file = $request->file('proof_of_delivery_image');
            $filename = 'POD_' . $delivery->dr_number . '_' . time() . '.' . $file->getClientOriginalExtension();
            $imagePath = $file->storeAs('proof_of_delivery', $filename, 'public');
        }

        DB::transaction(function () use ($delivery, $validated, $imagePath) {
            $delivery->load('items.product');

            // 1. Update Delivery details
            $delivery->status = 'delivered';
            $delivery->delivered_at = now();
            $delivery->delivered_by = auth()->id();
            $delivery->proof_of_delivery_image = $imagePath;
            if (!empty($validated['recipient_name'])) $delivery->recipient_name = $validated['recipient_name'];
            if (!empty($validated['recipient_contact'])) $delivery->recipient_contact = $validated['recipient_contact'];
            if (!empty($validated['delivery_address'])) $delivery->delivery_address = $validated['delivery_address'];
            if (!empty($validated['delivery_date'])) $delivery->delivery_date = $validated['delivery_date'];
            if (!empty($validated['notes'])) {
                $delivery->notes = ($delivery->notes ? $delivery->notes . "\n" : '') . "Delivered Note: " . $validated['notes'];
            }
            $delivery->save();

            // 2. DEDUCT FROM INVENTORY (FIFO Batch Allocation)
            foreach ($delivery->items as $item) {
                $product = Product::with('activeBatches')->lockForUpdate()->find($item->product_id);
                if (!$product) continue;

                $conversionFactor = (float) ($item->conversion_factor ?: 1);
                $deliveredQty = (float) $item->quantity;
                $baseQtyNeeded = $deliveredQty * $conversionFactor;

                $currentStock = (float) $product->available_stock;
                $qtyRemainingToDeduct = $baseQtyNeeded;

                // FIFO Batch deduction
                $batches = ReceivingBatch::where('product_id', $product->id)
                    ->where('warehouse_id', $delivery->warehouse_id)
                    ->where('current_quantity', '>', 0)
                    ->orderBy('receipt_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->lockForUpdate()
                    ->get();

                foreach ($batches as $batch) {
                    if ($qtyRemainingToDeduct <= 0) break;

                    $batchAvailable = (float) $batch->current_quantity;
                    $deductFromBatch = min($batchAvailable, $qtyRemainingToDeduct);

                    $batch->current_quantity -= $deductFromBatch;
                    if ($batch->current_quantity <= 0) {
                        $batch->status = 'depleted';
                    }
                    $batch->save();

                    // Movement per batch
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'batch_id' => $batch->id,
                        'warehouse_id' => $delivery->warehouse_id,
                        'movement_type' => 'delivery_out',
                        'reference_type' => 'delivery',
                        'reference_id' => $delivery->id,
                        'quantity_change' => -$deductFromBatch,
                        'unit_cost' => $batch->unit_cost,
                        'unit_price' => $item->unit_price,
                        'stock_before' => $currentStock,
                        'stock_after' => $currentStock - $deductFromBatch,
                        'notes' => "Delivered {$deliveredQty} {$item->unit_name} via DR #{$delivery->dr_number}",
                        'created_by' => auth()->id(),
                    ]);

                    $currentStock -= $deductFromBatch;
                    $qtyRemainingToDeduct -= $deductFromBatch;
                }

                // If remaining deficit (anti-overselling tolerance)
                if ($qtyRemainingToDeduct > 0) {
                    InventoryMovement::create([
                        'product_id' => $product->id,
                        'batch_id' => null,
                        'warehouse_id' => $delivery->warehouse_id,
                        'movement_type' => 'delivery_out',
                        'reference_type' => 'delivery',
                        'reference_id' => $delivery->id,
                        'quantity_change' => -$qtyRemainingToDeduct,
                        'unit_cost' => $product->average_cost,
                        'unit_price' => $item->unit_price,
                        'stock_before' => $currentStock,
                        'stock_after' => $currentStock - $qtyRemainingToDeduct,
                        'notes' => "Delivered unallocated balance via DR #{$delivery->dr_number}",
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            AuditLog::log('delivery_completed', Delivery::class, $delivery->id, null, [
                'dr_number' => $delivery->dr_number,
                'proof_image' => $imagePath,
                'recipient' => $delivery->recipient_name,
            ], "Delivery Receipt #{$delivery->dr_number} confirmed delivered with POD image. Warehouse stock deducted.");
        });

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Delivery #{$delivery->dr_number} marked as Delivered with Proof of Delivery! Inventory has been updated.",
                'delivery' => $delivery->fresh(['items.product', 'customer']),
            ]);
        }

        return back()->with('success', "Delivery #{$delivery->dr_number} marked as Delivered! Stock successfully deducted.");
    }

    /**
     * Process Customer Payment & Finalize Pricing
     * CRITICAL CLIENT REQUIREMENT:
     * "Costumer payment- tsaka palang cla maglalagay ng price kung magkano nila benenta. Idisplay kung magkano ang capital nila per items para may basis cla sa pricing. Data sa capital dun kukunin sa PR."
     */
    public function processCustomerPayment(Request $request, Delivery $delivery)
    {
        if ($delivery->sale_id) {
            return response()->json([
                'success' => false,
                'message' => 'Customer payment for this delivery has already been finalized (Sale #' . ($delivery->sale?->sale_number ?? '') . ').',
            ], 422);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1',
            'items.*.id' => 'required|exists:delivery_items,id',
            'items.*.unit_price' => 'required|numeric|min:0',
            'payment_method' => 'required|in:cash,gcash,bank_transfer,credit',
            'amount_paid' => 'required|numeric|min:0',
            'payment_terms' => 'nullable|string|max:100',
            'due_date' => 'nullable|date',
            'reference_number' => 'nullable|string|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $sale = DB::transaction(function () use ($delivery, $validated) {
            $delivery->load(['items.product', 'quotation', 'customer']);

            $subtotal = 0;
            $totalCogs = 0;
            $itemsData = [];

            // Update delivery items with actual selling prices
            foreach ($validated['items'] as $itemInput) {
                $delItem = DeliveryItem::where('delivery_id', $delivery->id)->findOrFail($itemInput['id']);
                $newUnitPrice = (float) $itemInput['unit_price'];
                $itemSubtotal = $delItem->quantity * $newUnitPrice;
                $itemCogs = $delItem->quantity * $delItem->capital_cost;

                $delItem->unit_price = $newUnitPrice;
                $delItem->subtotal = $itemSubtotal;
                $delItem->save();

                $subtotal += $itemSubtotal;
                $totalCogs += $itemCogs;

                $itemsData[] = [
                    'product_id' => $delItem->product_id,
                    'unit_name' => $delItem->unit_name,
                    'conversion_factor' => (float) $delItem->conversion_factor,
                    'quantity' => (float) $delItem->quantity,
                    'unit_price' => $newUnitPrice,
                    'unit_cost' => (float) $delItem->capital_cost,
                    'subtotal' => $itemSubtotal,
                    'cogs' => $itemCogs,
                ];
            }

            $discountAmount = (float) ($validated['discount_amount'] ?? 0);
            $totalAmount = max(0, $subtotal - $discountAmount);
            $amountPaid = (float) $validated['amount_paid'];
            $changeAmount = max(0, $amountPaid - $totalAmount);

            $paymentStatus = 'paid';
            if ($validated['payment_method'] === 'credit') {
                $paymentStatus = $amountPaid >= $totalAmount ? 'paid' : ($amountPaid > 0 ? 'partial' : 'unpaid');
            } elseif ($amountPaid < $totalAmount) {
                $paymentStatus = 'partial';
            }

            $saleNumber = 'SI-' . date('Ym') . '-' . strtoupper(substr(uniqid(), -5));

            // Create Sale record
            $sale = Sale::create([
                'sale_number' => $saleNumber,
                'customer_id' => $delivery->customer_id,
                'warehouse_id' => $delivery->warehouse_id,
                'cashier_id' => auth()->id(),
                'sale_date' => now(),
                'subtotal' => $subtotal,
                'discount_type' => $discountAmount > 0 ? 'fixed' : 'none',
                'discount_value' => $discountAmount,
                'discount_amount' => $discountAmount,
                'discount_reason' => "Customer Payment for DR #{$delivery->dr_number}",
                'total_amount' => $totalAmount,
                'total_cogs' => $totalCogs,
                'payment_method' => $validated['payment_method'],
                'amount_paid' => min($amountPaid, $totalAmount),
                'change_amount' => $changeAmount,
                'payment_status' => $paymentStatus,
                'due_date' => $validated['due_date'] ?? null,
                'payment_terms' => $validated['payment_terms'] ?? ($delivery->customer?->payment_terms_days ? $delivery->customer->payment_terms_days . ' Days' : 'Cash'),
                'reference_number' => $validated['reference_number'] ?? null,
                'status' => 'completed',
                'notes' => "Generated from Delivery Receipt #{$delivery->dr_number}" . ($validated['notes'] ? " | Note: " . $validated['notes'] : ''),
            ]);

            // Create Sale Items
            foreach ($itemsData as $row) {
                $sale->items()->create([
                    'product_id' => $row['product_id'],
                    'unit_name' => $row['unit_name'],
                    'conversion_factor' => $row['conversion_factor'],
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'unit_cost' => $row['unit_cost'],
                    'subtotal' => $row['subtotal'],
                    'cogs' => $row['cogs'],
                    'line_discount' => 0,
                    'line_tax' => 0,
                ]);
            }

            // Link Sale to Delivery
            $delivery->sale_id = $sale->id;
            $delivery->save();

            // Link Sale to Quotation if exists
            if ($delivery->quotation) {
                $quotation = $delivery->quotation;
                $quotation->status = 'converted';
                $quotation->converted_sale_id = $sale->id;
                $quotation->converted_at = now();
                $quotation->subtotal = $subtotal;
                $quotation->total_amount = $totalAmount;
                $quotation->save();
            }

            AuditLog::log('customer_payment_processed', Sale::class, $sale->id, null, [
                'sale_number' => $saleNumber,
                'dr_number' => $delivery->dr_number,
                'total_amount' => $totalAmount,
                'total_cogs' => $totalCogs,
                'gross_profit' => $totalAmount - $totalCogs,
                'payment_method' => $validated['payment_method'],
            ], "Processed Customer Payment for DR #{$delivery->dr_number}. Generated Sale #{$saleNumber}.");

            return $sale;
        });

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Customer Payment finalized successfully! Sales Invoice #{$sale->sale_number} created.",
                'sale' => $sale->load(['items.product', 'customer']),
            ]);
        }

        return back()->with('success', "Customer payment processed! Sales Invoice #{$sale->sale_number} generated.");
    }
}
