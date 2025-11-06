<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Support\Facades\Log;
use Picqer\Barcode\BarcodeGeneratorPNG;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {

        $locale = $request->query('lang', app()->getLocale());

        $invoices = Invoice::with([
            'order' => function ($q) use ($locale) {
                $q->with([
                    'deliveryType.translations' => fn($t) => $t->where('locale', $locale),
                    'packageType.translations' => fn($t) => $t->where('locale', $locale),
                    'paymentMethod.translations' => fn($t) => $t->where('locale', $locale),
                ]);
            },
            'items'
        ])->get();

        return response()->json([
            'status' => true,
            'message' => 'Bütün qaimələr siyahısı.',
            'data' => $invoices
        ]);
    }

    public function store(StoreInvoiceRequest $request)
    {
        try {
            $order = Order::findOrFail($request->order_id);

            $date = date('Ymd');
            $lastInvoice = Invoice::whereDate('created_at', now()->toDateString())->latest('id')->first();
            $nextNumber = $lastInvoice ? $lastInvoice->id + 1 : 1;
            $invoiceNumber = 'EMS-' . $date . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);

            do {
                $barcode = str_pad(rand(0, 999999999999), 12, '0', STR_PAD_LEFT);
            } while (Invoice::where('barcode', $barcode)->exists());

            $invoice = Invoice::create([
                'order_id' => $order->id,
                'invoice_number' => $invoiceNumber,
                'barcode' => $barcode,
                'is_processed' => false,
            ]);

            Log::info('Yeni qaimə yaradıldı: ' . $invoice->invoice_number);

            return response()->json([
                'status' => 'success',
                'message' => 'Qaimə uğurla yaradıldı.',
                'data' => $invoice->load('order', 'items'),
            ], 201);
        } catch (\Exception $e) {
            Log::error('Qaimə yaradılarkən xəta: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Qaimə yaradılarkən xəta baş verdi.',
                'data' => null,
            ], 500);
        }
    }

    public function generateInvoice($id)
    {
        $invoice = Invoice::with('order')->findOrFail($id);

        $generator = new \Picqer\Barcode\BarcodeGeneratorPNG();

        $bar = $invoice->barcode ?? $invoice->order->tracking_number ?? null;

        $bar = preg_replace('/[^0-9]/', '', $bar);

        if (!$bar) {
            return response()->json([
                'status' => false,
                'message' => 'Barcode mövcud deyil.',
                'data'   => null
            ], 400);
        }

        $barcodeBase64 = base64_encode(
            $generator->getBarcode(
                $bar,
                $generator::TYPE_CODE_128,
                3,
                50
            )
        );

        return response()->json([
            'status'        => 'success',
            'invoice_id'    => $invoice->id,
            'barcode'       => $bar,
            'barcode_image' => "data:image/png;base64," . $barcodeBase64
        ]);
    }

    public function show($id)
    {
        $invoice = Invoice::with([
            'order.deliveryType.translations',
            'order.packageType.translations',
            'order.paymentMethod.translations',
            'items'
        ])->find($id);

        if (!$invoice) {
            return response()->json([
                'status' => false,
                'message' => 'Qaimə tapılmadı.',
                'data' => null,
            ], 404);
        }

        // ✅ Barcode generate
        $generator = new BarcodeGeneratorPNG();

        // barcode yoxdursa tracking_number dəyərini götür
        $bar = $invoice->barcode ?? $invoice->order->tracking_number ?? null;

        // ✅ Barcodu yalnız rəqəmə çevir (lazım olarsa)
        $bar = preg_replace('/[^0-9]/', '', $bar);

        if (!$bar) {
            return response()->json([
                'status' => false,
                'message' => 'Barcode mövcud deyil.',
                'data' => $invoice
            ], 400);
        }

        $barcodeBase64 = base64_encode(
            $generator->getBarcode($bar, $generator::TYPE_CODE_128, 3, 50)
        );

        return response()->json([
            'status' => true,
            'message' => 'Qaimə məlumatları.',
            'data' => [
                "invoice" => $invoice,
                "barcode_image" => "data:image/png;base64," . $barcodeBase64
            ]
        ]);
    }

    public function update(UpdateInvoiceRequest $request, $id)
    {
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return response()->json([
                'status' => false,
                'message' => 'Qaimə tapılmadı.',
                'data' => null,
            ], 404);
        }

        try {
            $data = $request->validated();

            if (isset($data['is_processed'])) {
                if ($data['is_processed']) {
                    $data['processed_at'] = now();
                } else {
                    $data['processed_at'] = null;
                }
            }

            $invoice->update($data);

            Log::info('Qaimə redaktə olundu: ' . $invoice->invoice_number);

            return response()->json([
                'status' => true,
                'message' => 'Qaimə uğurla redaktə olundu.',
                'data' => $invoice->load('order', 'items'),
            ]);
        } catch (\Exception $e) {
            Log::error('Qaimə redaktə edilərkən xəta: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Qaimə redaktə edilərkən xəta baş verdi.',
                'data' => null,
            ], 500);
        }
    }

    public function markAsProcessed($id)
    {
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return response()->json([
                'status' => false,
                'message' => 'Qaimə tapılmadı.',
                'data' => null,
            ], 404);
        }

        $invoice->markAsProcessed();
        Log::info('Qaimə işlənmiş kimi qeyd olundu: ' . $invoice->invoice_number);

        return response()->json([
            'status' => true,
            'message' => 'Qaimə işlənmiş kimi uğurla qeyd edildi.',
            'data' => $invoice->load('order', 'items'),
        ]);
    }

    public function destroy($id)
    {
        $invoice = Invoice::find($id);

        if (!$invoice) {
            return response()->json([
                'status' => false,
                'message' => 'Qaimə tapılmadı.',
                'data' => null,
            ], 404);
        }

        try {
            $invoice->delete();
            Log::info('Qaimə silindi: ' . $invoice->invoice_number);

            return response()->json([
                'status' => true,
                'message' => 'Qaimə uğurla silindi.',
                'data' => null,
            ]);
        } catch (\Exception $e) {
            Log::error('Qaimə silinərkən xəta: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Qaimə silinərkən xəta baş verdi.',
                'data' => null,
            ], 500);
        }
    }
}
