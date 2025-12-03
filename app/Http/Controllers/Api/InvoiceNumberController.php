<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\InvoiceNumber;

class InvoiceNumberController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'barcodes'   => 'required|array',
            'barcodes.*' => 'required|string'
        ]);

        $success = [];
        $failed  = [];

        foreach ($request->barcodes as $barcode) {
            if (!ctype_digit($barcode)) {
                $failed[] = [
                    'number' => $barcode,
                    'reason' => 'Yalnız rəqəm olmalıdır.'
                ];
                continue;
            }

            $existing = InvoiceNumber::where('number', $barcode)->first();
            if ($existing) {
                $failed[] = [
                    'number' => $barcode,
                    'reason' => 'Bu nömrə artıq sistemdə mövcuddur.'
                ];
                continue;
            }

            $new = InvoiceNumber::create([
                'number' => $barcode,
            ]);

            $success[] = [
                'id'     => $new->id,
                'number' => $new->number
            ];
        }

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

    public function report()
    {
        $invoices = InvoiceNumber::all();

        return response()->json([
            'status'       => true,
            'message'      => 'Ümumi invoice nömrələri hesabatı alındı.',
            'total'        => $invoices->count(),
            'used'         => $invoices->where('status', true)->count(),
            'unused'       => $invoices->where('status', false)->count(),
            'used_list' => $invoices->where('status', true)
                ->values()
                ->map(function ($item) {
                    return [
                        'number'        => $item->number,
                        'used_order_id'      => $item->used_order_id,
                        'sender_name'  => optional($item->order)->sender_name ?? null,
                    ];
                }),
            'unused_list'  => $invoices->where('status', false)->pluck('number')->toArray(),
        ]);
    }

}
