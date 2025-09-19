<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Support\Facades\Log;

class InvoiceController extends Controller
{
    // Bütün qaimələr
    public function index()
    {
        $invoices = Invoice::with('order', 'items')->get();
        return response()->json([
            'status' => true,
            'message' => 'Bütün qaimələr siyahısı.',
            'data' => $invoices
        ]);
    }

    // Yeni qaimə yarat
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

    // Müəyyən qaiməni göstər
    public function show($id)
    {
        $invoice = Invoice::with('order', 'items')->find($id);

        if (!$invoice) {
            return response()->json([
                'status' => false,
                'message' => 'Qaimə tapılmadı.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Qaimə məlumatları.',
            'data' => $invoice
        ]);
    }

    // Qaiməni redaktə et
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
            $invoice->update($request->validated());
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

    // Qaiməni sil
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
