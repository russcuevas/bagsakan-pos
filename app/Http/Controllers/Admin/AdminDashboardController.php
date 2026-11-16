<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ReceivingBatch;
use App\Models\Sale;
use App\Models\SaleLine;
use App\Models\Spoilage;
use App\Models\Supplier;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $today = Carbon::today();
        $startOfMonth = Carbon::now()->startOfMonth();

        // 1. Today's Key Metrics
        $todaySales = Sale::whereDate('sale_date', $today)->where('status', 'completed')->sum('total_amount');
        $todayCogs = Sale::whereDate('sale_date', $today)->where('status', 'completed')->sum('total_cogs');
        $todayGrossProfit = $todaySales - $todayCogs;
        $todayExpenses = Expense::whereDate('expense_date', $today)->sum('amount');
        $todaySpoilageLoss = Spoilage::whereDate('spoilage_date', $today)->where('status', 'approved')->sum('total_cost');

        // 2. Month to Date Metrics
        $monthSales = Sale::whereBetween('sale_date', [$startOfMonth, Carbon::now()])->where('status', 'completed')->sum('total_amount');
        $monthCogs = Sale::whereBetween('sale_date', [$startOfMonth, Carbon::now()])->where('status', 'completed')->sum('total_cogs');
        $monthGrossProfit = $monthSales - $monthCogs;
        $monthExpenses = Expense::whereBetween('expense_date', [$startOfMonth, Carbon::now()])->sum('amount');
        $monthNetProfit = $monthGrossProfit - $monthExpenses;

        // 3. Inventory Valuation (Sum of remaining batches: qty * unit_cost)
        $totalInventoryValue = ReceivingBatch::where('status', 'active')
            ->selectRaw('SUM(current_quantity * unit_cost) as val')
            ->value('val') ?? 0;

        // 4. Receivables (AR) and Payables (AP)
        $totalReceivables = Customer::sum('current_balance');
        $totalPayables = Supplier::sum('outstanding_balance');

        // Overdue Accounts Receivable (Unpaid credit sales past due date or older than 30 days)
        $overdueSales = Sale::with(['customer'])
            ->where('status', 'completed')
            ->where('payment_status', '!=', 'paid')
            ->where(function ($q) use ($today) {
                $q->where(function ($sq) use ($today) {
                    $sq->whereNotNull('due_date')->where('due_date', '<', $today);
                })->orWhere(function ($sq) use ($today) {
                    $sq->whereNull('due_date')->where('sale_date', '<', $today->copy()->subDays(30));
                });
            })
            ->get()
            ->map(function ($sale) use ($today) {
                $effectiveDueDate = $sale->due_date ?? ($sale->sale_date ? $sale->sale_date->copy()->addDays(30) : $today);
                $daysOverdue = max(0, (int) $today->diffInDays($effectiveDueDate, false) * -1);
                $balance = (float) $sale->total_amount - (float) $sale->amount_paid;
                $sale->effective_due_date = $effectiveDueDate;
                $sale->days_overdue = $daysOverdue;
                $sale->unpaid_balance = $balance;
                return $sale;
            })
            ->filter(fn($sale) => $sale->unpaid_balance > 0);

        $totalOverdueAR = (float) $overdueSales->sum('unpaid_balance');
        $overdueARCount = $overdueSales->count();

        // Overdue Accounts Payable (Unpaid POs past payment terms)
        $overduePurchases = \App\Models\Purchase::with(['supplier', 'warehouse'])
            ->where('status', '!=', 'cancelled')
            ->where('payment_status', '!=', 'paid')
            ->get()
            ->map(function ($po) use ($today) {
                $termsStr = $po->payment_terms ?: ($po->supplier->payment_terms ?? '30 days');
                $termDays = 30;
                if (preg_match('/(\d+)/', $termsStr, $matches)) {
                    $termDays = (int) $matches[1];
                }
                $purchaseDate = $po->purchase_date ? Carbon::parse($po->purchase_date) : $po->created_at;
                $dueDate = $purchaseDate ? $purchaseDate->copy()->addDays($termDays) : $today;
                $isOverdue = $dueDate->lt($today);
                $daysOverdue = $isOverdue ? (int) $today->diffInDays($dueDate) : 0;
                $balance = (float) $po->total_amount - (float) $po->paid_amount;

                $po->calculated_due_date = $dueDate;
                $po->days_overdue = $daysOverdue;
                $po->unpaid_balance = $balance;
                $po->is_overdue = $isOverdue;
                return $po;
            })
            ->filter(fn($po) => $po->is_overdue && $po->unpaid_balance > 0);

        $totalOverdueAP = (float) $overduePurchases->sum('unpaid_balance');
        $overdueAPCount = $overduePurchases->count();

        // 5. Stock status counts
        $allProducts = Product::with('activeBatches')->get();
        $lowStockCount = 0;
        $outOfStockCount = 0;

        foreach ($allProducts as $p) {
            $avail = $p->available_stock;
            if ($avail <= 0) {
                $outOfStockCount++;
            } elseif ($avail <= $p->low_stock_threshold) {
                $lowStockCount++;
            }
        }

        // 6. Top Selling Products (by quantity and revenue)
        $topSelling = SaleLine::join('sales', 'sale_lines.sale_id', '=', 'sales.id')
            ->join('products', 'sale_lines.product_id', '=', 'products.id')
            ->where('sales.status', 'completed')
            ->where('sales.sale_date', '>=', Carbon::now()->subDays(30))
            ->groupBy('products.id', 'products.name', 'products.sku', 'products.base_unit')
            ->select(
                'products.name',
                'products.sku',
                'products.base_unit',
                DB::raw('SUM(sale_lines.base_quantity) as total_qty'),
                DB::raw('SUM(sale_lines.subtotal) as total_revenue'),
                DB::raw('SUM(sale_lines.subtotal - sale_lines.line_cogs) as total_profit')
            )
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get();

        // 7. Recent Sales Transactions
        $recentSales = Sale::with(['customer', 'cashier'])
            ->latest('sale_date')
            ->limit(7)
            ->get();

        // 8. Pending Approvals (Spoilage)
        $pendingSpoilages = Spoilage::with(['product', 'submitter'])
            ->where('status', 'pending')
            ->latest()
            ->limit(5)
            ->get();

        // 9. 7-Day Sales Trend Chart Data
        $chartDates = [];
        $chartSales = [];
        $chartProfits = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $dateStr = $date->format('Y-m-d');
            $dateLabel = $date->format('M d');

            $daySale = Sale::whereDate('sale_date', $dateStr)->where('status', 'completed')->sum('total_amount');
            $dayCogs = Sale::whereDate('sale_date', $dateStr)->where('status', 'completed')->sum('total_cogs');

            $chartDates[] = $dateLabel;
            $chartSales[] = (float) $daySale;
            $chartProfits[] = (float) ($daySale - $dayCogs);
        }

        return view('admin.dashboard.index', compact(
            'todaySales',
            'todayCogs',
            'todayGrossProfit',
            'todayExpenses',
            'todaySpoilageLoss',
            'monthSales',
            'monthGrossProfit',
            'monthExpenses',
            'monthNetProfit',
            'totalInventoryValue',
            'totalReceivables',
            'totalPayables',
            'totalOverdueAR',
            'overdueARCount',
            'overdueSales',
            'totalOverdueAP',
            'overdueAPCount',
            'overduePurchases',
            'lowStockCount',
            'outOfStockCount',
            'topSelling',
            'recentSales',
            'pendingSpoilages',
            'chartDates',
            'chartSales',
            'chartProfits'
        ));
    }
}
