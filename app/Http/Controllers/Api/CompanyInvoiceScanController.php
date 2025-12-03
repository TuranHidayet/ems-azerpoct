<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CompanyInvoice;

class CompanyInvoiceScanController extends Controller
{
    public function scan(Request $request)
    {
        $request->validate([
            'user_id'   => 'required|exists:users,id',
            'barcodes'  => 'required|array',
            'barcodes.*'=> 'string'
        ]);

        $success = [];
        $failed  = [];

        foreach ($request->barcodes as $barcode) {

            if (strlen($barcode) < 3) {
                $failed[] = [
                    'barcode' => $barcode,
                    'reason'  => 'Keçərsiz barkod formatı.'
                ];
                continue;
            }

            $existing = CompanyInvoice::where('barcode', $barcode)->first();

            if ($existing) {
                $failed[] = [
                    'barcode' => $barcode,
                    'reason'  => 'Bu barkod artıq sistemdə mövcuddur.'
                ];
                continue;
            }

            $new = CompanyInvoice::create([
                'barcode' => $barcode,
                'user_id' => $request->user_id,
            ]);

            $success[] = [
                'id'      => $new->id,
                'barcode' => $new->barcode
            ];
        }

        return response()->json([
            'status'  => true,
            'message' => 'Qaimələrin yüklənməsi tamamlandı.',
            'summary' => [
                'total_received' => count($request->barcodes),
                'success_count'  => count($success),
                'failed_count'   => count($failed)
            ],
            'success' => $success,
            'failed'  => $failed
        ]);
    }

    public function report($userId)
    {
        $invoices = CompanyInvoice::where('user_id', $userId)->get();

        return response()->json([
            'status'       => true,
            'message'      => 'Company qaimə hesabatı alındı.',
            'total'        => $invoices->count(),
            'used'         => $invoices->where('status', true)->count(),
            'unused'       => $invoices->where('status', false)->count(),
            'used_list'    => $invoices->where('status', true)->map(function ($item) {
                return [
                    'barcode'       => $item->barcode,
                    'order_id'      => $item->used_order_id,
                    'company_name'  => optional($item->order)->company_name,
                ];
            }),
            'unused_list'  => $invoices->where('status', false)->pluck('barcode')->toArray(),
        ]);
    }
}
