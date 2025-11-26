<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\InvoiceNumber;

class InvoiceNumberController extends Controller
{
    public function store(Request $request)
    {
        // Validate
        $request->validate([
            'barcodes'   => 'required|array',
            'barcodes.*' => 'required|string'
        ]);

        $success = [];
        $failed  = [];

        foreach ($request->barcodes as $barcode) {
            // Yalnız rəqəm olmalıdır
            if (!ctype_digit($barcode)) {
                $failed[] = [
                    'number' => $barcode,
                    'reason' => 'Yalnız rəqəm olmalıdır.'
                ];
                continue;
            }

            // DB-də yoxla
            $existing = InvoiceNumber::where('number', $barcode)->first();
            if ($existing) {
                $failed[] = [
                    'number' => $barcode,
                    'reason' => 'Bu nömrə artıq sistemdə mövcuddur.'
                ];
                continue;
            }

            // Əlavə et
            $new = InvoiceNumber::create([
                'number' => $barcode,
            ]);

            $success[] = [
                'id'     => $new->id,
                'number' => $new->number
            ];
        }

        // Response
        return response()->json([
            'status'  => true,
            'message' => 'Qaimə nömrələrinin yüklənməsi tamamlandı.',
            'summary' => [
                'total'    => count($request->barcodes),
                'success'  => count($success),
                'failed'   => count($failed),
            ],
            'success' => $success,
            'failed'  => $failed,
        ]);
    }
}
