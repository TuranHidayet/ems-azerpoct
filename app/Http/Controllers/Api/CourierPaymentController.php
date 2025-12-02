<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CourierPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CourierPaymentController extends Controller
{
    /**
     * Bütün ödənişləri göstər
     */
    public function index()
    {
        try {
            $payments = CourierPayment::with(['courier', 'order'])->orderby('id', 'desc')->get();

            $payments->map(function ($item) {
                $item->status_name = [
                    0 => 'Gözləmədə',
                    1 => 'Ödənilib',
                    2 => 'Ləğv olunub'
                ][$item->status];
                return $item;
            });

            Log::info("courier payments list retrieved");

            return response()->json([
                'status' => true,
                'message' => 'Ödəniş siyahısı',
                'data' => $payments
            ], 200);

        } catch (\Exception $e) {
            Log::error("courier payments index error: " . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Xəta baş verdi!',
                'data' => []
            ], 500);
        }
    }

    /**
     * Yeni ödəniş yarat
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'courier_id' => 'required|exists:courier_details,id',
                'amount'     => 'required|numeric|min:0',
                'order_id'   => 'nullable|exists:orders,id',
                'status'     => 'nullable|in:0,1,2',
            ]);

            $payment = CourierPayment::create([
                'courier_id' => $request->courier_id,
                'order_id'   => $request->order_id,
                'amount'     => $request->amount,
                'status'     => $request->status ?? 0,
                'pay_date'   => $request->status == 1 ? now() : null,
            ]);

            Log::info("courier payment created: ID {$payment->id}");

            return response()->json([
                'status' => true,
                'message' => 'Ödəniş əlavə edildi',
                'data' => $payment
            ], 201);

        } catch (\Exception $e) {
            Log::error("courier payment store error: " . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Xəta baş verdi!',
                'data' => []
            ], 500);
        }
    }

    /**
     * Tək ödəniş göstərişi
     */
    public function show($id)
    {
        try {
            $payment = CourierPayment::with(['courier', 'order'])->find($id);

            if (!$payment) {
                return response()->json([
                    'status' => false,
                    'message' => 'Ödəniş tapılmadı',
                    'data' => []
                ], 404);
            }

            $payment->status_name = [
                0 => 'Gözləmədə',
                1 => 'Ödənilib',
                2 => 'Ləğv olunub'
            ][$payment->status];

            Log::info("courier payment show: ID $id");

            return response()->json([
                'status' => true,
                'message' => 'Ödəniş məlumatı',
                'data' => $payment
            ], 200);

        } catch (\Exception $e) {
            Log::error("courier payment show error: " . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Xəta baş verdi!',
                'data' => []
            ], 500);
        }
    }

    /**
     * Ödəniş yeniləmə
     */
    public function update(Request $request, $id)
    {
        try {
            $payment = CourierPayment::find($id);

            if (!$payment) {
                return response()->json([
                    'status' => false,
                    'message' => 'Ödəniş tapılmadı',
                    'data' => []
                ], 404);
            }

            $request->validate([
                'amount' => 'nullable|numeric|min:0',
                'status' => 'nullable|in:0,1,2'
            ]);

            $payment->update([
                'amount' => $request->amount ?? $payment->amount,
                'status' => $request->status ?? $payment->status,
                'pay_date' => $request->status == 1 ? now() : $payment->pay_date,
            ]);

            Log::info("courier payment updated: ID $id");

            return response()->json([
                'status' => true,
                'message' => 'Ödəniş yeniləndi',
                'data' => $payment
            ], 200);

        } catch (\Exception $e) {
            Log::error("courier payment update error: " . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Xəta baş verdi!',
                'data' => []
            ], 500);
        }
    }

    /**
     * Silmə
     */
    public function destroy($id)
    {
        try {
            $payment = CourierPayment::find($id);

            if (!$payment) {
                return response()->json([
                    'status' => false,
                    'message' => 'Ödəniş tapılmadı',
                    'data' => []
                ], 404);
            }

            $payment->delete();

            Log::info("courier payment deleted: ID $id");

            return response()->json([
                'status' => true,
                'message' => 'Ödəniş silindi',
                'data' => []
            ], 200);

        } catch (\Exception $e) {
            Log::error("courier payment delete error: " . $e->getMessage());

            return response()->json([
                'status' => false,
                'message' => 'Xəta baş verdi!',
                'data' => []
            ], 500);
        }
    }
}
