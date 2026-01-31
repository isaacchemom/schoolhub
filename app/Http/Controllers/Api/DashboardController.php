'''<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Exam;
use App\Models\Mark;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = $request->user()->tenant_id;

        return response()->json([
            'stats' => [
                'total_students' => Student::where('tenant_id', $tenantId)->count(),
                'total_revenue' => Payment::where('tenant_id', $tenantId)
                    ->where('status', 'completed')
                    ->sum('amount'),
                'pending_invoices' => Invoice::where('tenant_id', $tenantId)
                    ->where('status', 'unpaid')
                    ->count(),
                'exams_this_month' => Exam::where('tenant_id', $tenantId)
                    ->whereMonth('exam_date', now()->month)
                    ->count(),
            ],
        ]);
    }

    public function getStats(Request $request)
    {
        return $this->index($request);
    }

    public function getCharts(Request $request)
    {
        $tenantId = $request->user()->tenant_id;

        return response()->json([
            'revenue_chart' => [],
            'student_distribution' => [],
            'payment_methods' => [],
        ]);
    }

    public function getFeeCollectionRate(Request $request)
    {
        $tenantId = $request->user()->tenant_id;

        $totalInvoiced = Invoice::where('tenant_id', $tenantId)->sum('amount');
        $totalPaid = Payment::where('tenant_id', $tenantId)
            ->where('status', 'completed')
            ->sum('amount');

        $rate = $totalInvoiced > 0 ? ($totalPaid / $totalInvoiced) * 100 : 0;

        return response()->json([
            'rate' => round($rate, 2),
            'total_invoiced' => $totalInvoiced,
            'total_paid' => $totalPaid,
        ]);
    }

    public function getOutstandingFees(Request $request)
    {
        $tenantId = $request->user()->tenant_id;

        $outstanding = Invoice::where('tenant_id', $tenantId)
            ->where('status', 'unpaid')
            ->sum('amount');

        return response()->json(['outstanding' => $outstanding]);
    }

    public function getPaymentsByMethod(Request $request)
    {
        return response()->json(['methods' => []]);
    }

    public function getStudentPerformance(Request $request)
    {
        return response()->json(['performance' => []]);
    }

    public function getExamStatistics(Request $request)
    {
        return response()->json(['statistics' => []]);
    }

    public function getSettings(Request $request)
    {
        return response()->json(['settings' => []]);
    }

    public function updateSettings(Request $request)
    {
        return response()->json(['message' => 'Settings updated']);
    }

    public function getPaymentMethodSettings(Request $request)
    {
        return response()->json(['methods' => []]);
    }

    public function updatePaymentMethodSettings(Request $request)
    {
        return response()->json(['message' => 'Payment methods updated']);
    }
}
'''
