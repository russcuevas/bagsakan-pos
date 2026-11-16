<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add quotation_id to purchase_requests if not exists
        if (Schema::hasTable('purchase_requests') && !Schema::hasColumn('purchase_requests', 'quotation_id')) {
            Schema::table('purchase_requests', function (Blueprint $table) {
                $table->foreignId('quotation_id')->nullable()->after('pr_number')->constrained('quotations')->nullOnDelete();
            });
        }

        // 2. Add quotation_id to purchases if not exists
        if (Schema::hasTable('purchases') && !Schema::hasColumn('purchases', 'quotation_id')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->foreignId('quotation_id')->nullable()->after('purchase_request_id')->constrained('quotations')->nullOnDelete();
            });
        }

        // 3. Add receiving discrepancy columns to receiving_batches
        if (Schema::hasTable('receiving_batches')) {
            Schema::table('receiving_batches', function (Blueprint $table) {
                if (!Schema::hasColumn('receiving_batches', 'quantity_damaged')) {
                    $table->decimal('quantity_damaged', 14, 4)->default(0)->after('current_quantity');
                }
                if (!Schema::hasColumn('receiving_batches', 'quantity_rejected')) {
                    $table->decimal('quantity_rejected', 14, 4)->default(0)->after('quantity_damaged');
                }
                if (!Schema::hasColumn('receiving_batches', 'quantity_missing')) {
                    $table->decimal('quantity_missing', 14, 4)->default(0)->after('quantity_rejected');
                }
                if (!Schema::hasColumn('receiving_batches', 'damage_notes')) {
                    $table->text('damage_notes')->nullable()->after('status');
                }
                if (!Schema::hasColumn('receiving_batches', 'is_invoice_paid')) {
                    $table->boolean('is_invoice_paid')->default(false)->after('damage_notes');
                }
            });
        }

        // 4. Create Deliveries table (Delivery Receipts / Dispatch Slips)
        if (!Schema::hasTable('deliveries')) {
            Schema::create('deliveries', function (Blueprint $table) {
                $table->id();
                $table->string('dr_number')->unique(); // e.g. DR-QTN-202611-D62A5
                $table->foreignId('quotation_id')->nullable()->constrained('quotations')->nullOnDelete();
                $table->foreignId('purchase_id')->nullable()->constrained('purchases')->nullOnDelete();
                $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->enum('status', ['ready_for_delivery', 'out_for_delivery', 'delivered', 'cancelled'])->default('ready_for_delivery');
                $table->date('delivery_date')->nullable();
                $table->dateTime('delivered_at')->nullable();
                $table->foreignId('delivered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('proof_of_delivery_image')->nullable();
                $table->string('recipient_name')->nullable();
                $table->string('recipient_contact')->nullable();
                $table->text('delivery_address')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
                $table->timestamps();
            });
        }

        // 5. Create Delivery Items table
        if (!Schema::hasTable('delivery_items')) {
            Schema::create('delivery_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('delivery_id')->constrained('deliveries')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->string('unit_name');
                $table->decimal('conversion_factor', 12, 4)->default(1);
                $table->decimal('quantity', 12, 4)->default(1);
                $table->decimal('capital_cost', 14, 4)->default(0); // Capital from PR/PO
                $table->decimal('unit_price', 14, 2)->default(0); // Selling price charged
                $table->decimal('subtotal', 14, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_items');
        Schema::dropIfExists('deliveries');

        if (Schema::hasTable('receiving_batches')) {
            Schema::table('receiving_batches', function (Blueprint $table) {
                $columns = ['quantity_damaged', 'quantity_rejected', 'quantity_missing', 'damage_notes', 'is_invoice_paid'];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('receiving_batches', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('purchases') && Schema::hasColumn('purchases', 'quotation_id')) {
            Schema::table('purchases', function (Blueprint $table) {
                $table->dropForeign(['quotation_id']);
                $table->dropColumn('quotation_id');
            });
        }

        if (Schema::hasTable('purchase_requests') && Schema::hasColumn('purchase_requests', 'quotation_id')) {
            Schema::table('purchase_requests', function (Blueprint $table) {
                $table->dropForeign(['quotation_id']);
                $table->dropColumn('quotation_id');
            });
        }
    }
};
