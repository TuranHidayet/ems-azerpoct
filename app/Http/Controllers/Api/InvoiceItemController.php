<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInvoiceItemRequest;
use App\Http\Requests\UpdateInvoiceItemRequest;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\Log;

class InvoiceItemController extends Controller
{
    // Bütün invoice item-lar
    public function index()
    {
        $items = InvoiceItem::with('invoice.order')->get();
        return response()->json([
            'status' => true,
            'message' => 'Bütün qaimə məhsulları.',
            'data' => $items
        ]);
    }

    // Yeni invoice item əlavə et
    public function store(StoreInvoiceItemRequest $request)
    {
        try {
            $data = $request->validated();
            $data['total'] = $data['price'] * $data['quantity'];

            $item = InvoiceItem::create($data);

            Log::info('Yeni qaimə məhsulu əlavə olundu: ' . $item->product_name);

            return response()->json([
                'status' => true,
                'message' => 'Qaimə məhsulu uğurla əlavə edildi.',
                'data' => $item->load('invoice'),
            ], 201);
        } catch (\Exception $e) {
            Log::error('Qaimə məhsulu əlavə olunarkən xəta: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Qaimə məhsulu əlavə olunarkən xəta baş verdi.',
                'data' => null,
            ], 500);
        }
    }


    // Müəyyən item-i göstər
    public function show($id)
    {
        $item = InvoiceItem::with('invoice.order')->find($id);

        if (!$item) {
            return response()->json([
                'status' => false,
                'message' => 'Qaimə məhsulu tapılmadı.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'status' => true,
            'message' => 'Qaimə məhsulu məlumatları.',
            'data' => $item
        ]);
    }

    // Item-i redaktə et
    public function update(UpdateInvoiceItemRequest $request, $id)
    {
        $item = InvoiceItem::find($id);

        if (!$item) {
            return response()->json([
                'status' => false,
                'message' => 'Qaimə məhsulu tapılmadı.',
                'data' => null,
            ], 404);
        }

        try {
            $item->update($request->validated());
            Log::info('Qaimə məhsulu redaktə olundu: ' . $item->product_name);

            return response()->json([
                'status' => true,
                'message' => 'Qaimə məhsulu uğurla redaktə olundu.',
                'data' => $item->load('invoice.order'),
            ]);
        } catch (\Exception $e) {
            Log::error('Qaimə məhsulu redaktə edilərkən xəta: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Qaimə məhsulu redaktə edilərkən xəta baş verdi.',
                'data' => null,
            ], 500);
        }
    }

    // Item-i sil
    public function destroy($id)
    {
        $item = InvoiceItem::find($id);

        if (!$item) {
            return response()->json([
                'status' => false,
                'message' => 'Qaimə məhsulu tapılmadı.',
                'data' => null,
            ], 404);
        }

        try {
            $item->delete();
            Log::info('Qaimə məhsulu silindi: ' . $item->product_name);

            return response()->json([
                'status' => true,
                'message' => 'Qaimə məhsulu uğurla silindi.',
                'data' => null,
            ]);
        } catch (\Exception $e) {
            Log::error('Qaimə məhsulu silinərkən xəta: ' . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Qaimə məhsulu silinərkən xəta baş verdi.',
                'data' => null,
            ], 500);
        }
    }
}
