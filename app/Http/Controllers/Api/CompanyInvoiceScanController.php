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
}
