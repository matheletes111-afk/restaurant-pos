<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\RestaurantMaster;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class SubscriptionGstReportController extends Controller
{
    /**
     * Display the Super Admin Subscription GST Report.
     */
    public function index(Request $request)
    {
        $baseQuery = $this->buildFilteredQuery($request);

        // Compute summary totals across matching records
        $allMatching = (clone $baseQuery)->get();
        $totalAmount = 0.0;
        $totalGst = 0.0;
        $withGstCount = 0;

        foreach ($allMatching as $sub) {
            $row = $this->formatSubscriptionRow($sub);
            $totalAmount += $row['subscription_amount'];
            $totalGst += $row['subscription_gst_amount'];
            if ($row['has_gst']) {
                $withGstCount++;
            }
        }

        $subscriptions = $baseQuery->paginate(20)->withQueryString();
        $rows = $subscriptions->getCollection()->map(fn ($sub) => $this->formatSubscriptionRow($sub));
        $subscriptions->setCollection($rows);

        $restaurants = RestaurantMaster::where(function ($q) {
            $q->whereNull('status')->orWhere('status', '!=', 'D');
        })->orderBy('name', 'asc')->get(['id', 'name']);
        $plans = Plan::where('is_delete', 'N')->orderBy('name', 'asc')->get(['id', 'name']);

        $statistics = [
            'total_subscriptions' => $allMatching->count(),
            'with_billing_gst'    => $withGstCount,
            'total_amount'        => round($totalAmount, 2),
            'total_gst'           => round($totalGst, 2),
        ];

        return view('admin.subscriptions.gst-report', compact(
            'subscriptions',
            'restaurants',
            'plans',
            'statistics'
        ));
    }

    /**
     * Export filtered Subscription GST Report to Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $records = $this->buildFilteredQuery($request)->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Subscription GST Report');

        $headers = [
            'A1' => '#',
            'B1' => 'Date',
            'C1' => 'Restaurant Name',
            'D1' => 'Restaurant Phone',
            'E1' => 'Email',
            'F1' => 'Address',
            'G1' => 'Pincode',
            'H1' => 'Restaurant GSTIN',
            'I1' => 'Subscription Name',
            'J1' => 'Currency',
            'K1' => 'Subscription Amount',
            'L1' => 'GST %',
            'M1' => 'Subscription GST',
            'N1' => 'Has Billing GST',
            'O1' => 'Billing GSTIN',
            'P1' => 'Billing Company Name',
            'Q1' => 'Billing Company Address',
            'R1' => 'Status',
        ];

        foreach ($headers as $cell => $label) {
            $sheet->setCellValue($cell, $label);
        }

        $sheet->getStyle('A1:R1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['argb' => 'FFFFFFFF'],
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF0F172A'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $rowNum = 2;
        foreach ($records as $idx => $sub) {
            $r = $this->formatSubscriptionRow($sub);
            $sheet->setCellValue('A' . $rowNum, $idx + 1);
            $sheet->setCellValue('B' . $rowNum, $r['date']);
            $sheet->setCellValue('C' . $rowNum, $r['restaurant_name']);
            $sheet->setCellValue('D' . $rowNum, $r['restaurant_phone']);
            $sheet->setCellValue('E' . $rowNum, $r['restaurant_email']);
            $sheet->setCellValue('F' . $rowNum, $r['restaurant_address']);
            $sheet->setCellValue('G' . $rowNum, $r['restaurant_pincode']);
            $sheet->setCellValue('H' . $rowNum, $r['restaurant_gstin']);
            $sheet->setCellValue('I' . $rowNum, $r['subscription_name']);
            $sheet->setCellValue('J' . $rowNum, $r['currency']);
            $sheet->setCellValue('K' . $rowNum, $r['subscription_amount']);
            $sheet->setCellValue('L' . $rowNum, $r['subscription_gst_percent']);
            $sheet->setCellValue('M' . $rowNum, $r['subscription_gst_amount']);
            $sheet->setCellValue('N' . $rowNum, $r['has_gst'] ? 'Yes' : 'No');
            $sheet->setCellValue('O' . $rowNum, $r['billing_gst_number']);
            $sheet->setCellValue('P' . $rowNum, $r['billing_company_name']);
            $sheet->setCellValue('Q' . $rowNum, $r['billing_company_details']);
            $sheet->setCellValue('R' . $rowNum, strtoupper($r['status']));

            $sheet->getStyle("K{$rowNum}:M{$rowNum}")
                ->getNumberFormat()
                ->setFormatCode('#,##0.00');

            $rowNum++;
        }

        foreach (range('A', 'R') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $filename = 'subscription_gst_report_' . now()->format('Y-m-d_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control'       => 'max-age=0',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function buildFilteredQuery(Request $request): Builder
    {
        $query = Subscription::with([
            'restaurant_details.owner',
            'plan',
            'payments' => function ($q) {
                $q->whereIn('status', ['captured', 'success'])->orderBy('id', 'desc');
            },
        ])->whereHas('restaurant_details', function ($rq) {
            $rq->where(function ($sq) {
                $sq->whereNull('status')->orWhere('status', '!=', 'D');
            });
        })->orderBy('id', 'desc');

        if ($request->filled('restaurant_id')) {
            $query->where('user_id', (int) $request->restaurant_id);
        }

        if ($request->filled('plan_id')) {
            $query->where('plan_id', (int) $request->plan_id);
        }

        if ($request->filled('has_gst') && $request->has_gst !== 'all') {
            $query->where('has_gst', $request->has_gst === 'yes');
        }

        if ($request->filled('from_date')) {
            $query->whereDate('created_at', '>=', $request->from_date);
        }

        if ($request->filled('to_date')) {
            $query->whereDate('created_at', '<=', $request->to_date);
        }

        if ($request->filled('search')) {
            $term = '%' . trim((string) $request->search) . '%';
            $query->where(function ($q) use ($term) {
                $q->where('billing_company_name', 'like', $term)
                    ->orWhere('billing_gst_number', 'like', $term)
                    ->orWhereHas('restaurant_details', function ($rq) use ($term) {
                        $rq->where('name', 'like', $term)
                            ->orWhere('gstin', 'like', $term);
                    });
            });
        }

        return $query;
    }

    private function formatSubscriptionRow(Subscription $sub): array
    {
        $restaurant = $sub->restaurant_details;
        $owner = $restaurant ? $restaurant->owner : null;
        $plan = $sub->plan;
        $payment = $sub->payments->first();

        $currency = strtoupper((string) ($payment->currency ?? $plan->currency ?? 'INR'));
        $isInternational = ($plan && $plan->plan_type === 'INTERNATIONAL')
            || ($payment && $payment->gst_percentage !== null && (float) $payment->gst_percentage == 0.0);

        $amountPaid = $payment ? (float) $payment->amount : (float) ($plan->price ?? 0);
        $gstPercent = $isInternational
            ? 0.0
            : (float) ($payment->gst_percentage ?? $plan->gst_percentage ?? 18);

        if ($amountPaid <= 0 || $gstPercent <= 0) {
            $gstAmount = 0.0;
        } else {
            $taxable = $amountPaid / (1 + ($gstPercent / 100));
            $gstAmount = round($amountPaid - $taxable, 2);
        }

        return [
            'id'                       => $sub->id,
            'date'                     => $sub->created_at ? $sub->created_at->format('d M Y') : '',
            'restaurant_name'          => $restaurant->name ?? 'N/A',
            'restaurant_phone'         => $owner->phone ?? 'N/A',
            'restaurant_email'         => $owner->email ?? 'N/A',
            'restaurant_address'       => $restaurant->address ?? 'N/A',
            'restaurant_pincode'       => $restaurant->pincode ?? 'N/A',
            'restaurant_gstin'         => $restaurant->gstin ?: 'N/A',
            'subscription_name'        => $plan->name ?? 'N/A',
            'currency'                 => $currency,
            'subscription_amount'      => round($amountPaid, 2),
            'subscription_gst_percent' => round($gstPercent, 2),
            'subscription_gst_amount'  => $gstAmount,
            'has_gst'                  => (bool) $sub->has_gst,
            'billing_gst_number'       => $sub->billing_gst_number ?: '-',
            'billing_company_name'     => $sub->billing_company_name ?: '-',
            'billing_company_details'  => $sub->billing_company_details ?: '-',
            'status'                   => (string) ($sub->status ?? 'active'),
        ];
    }
}
