<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentMethodController extends Controller
{
    public function index(Request $request)
    {
        $locale = $request->query('lang', app()->getLocale());

        $methods = PaymentMethod::with(['translations' => function ($q) use ($locale) {
            $q->where('locale', $locale);
        }])->get();

        $data = $methods->map(function ($method) use ($locale) {
            $t = $method->translate($locale);
            return [
                'id' => $method->id,
                'key' => $method->key,
                'name' => $t->name ?? null,
                'description' => $t->description ?? null,
            ];
        });

        Log::info("Payment methods list olundu, lang: {$locale}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş üsulları siyahısı',
            'data' => $data
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:50|unique:payment_methods,key',
            'translations' => 'required|array',
            'translations.*.name' => 'required|string|max:100',
            'translations.*.description' => 'nullable|string',
        ]);

        $method = PaymentMethod::create(['key' => $validated['key']]);

        foreach ($validated['translations'] as $locale => $data) {
            $method->translations()->create([
                'locale' => $locale,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);
        }

        $t = $method->translate($request->query('lang', app()->getLocale()));

        Log::info("PaymentMethod yaradıldı: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş üsulu uğurla yaradıldı',
            'data' => $t
        ], 201);
    }

    public function show(Request $request, PaymentMethod $paymentMethod)
    {
        $locale = $request->query('lang', app()->getLocale());
        $t = $paymentMethod->translate($locale);

        Log::info("PaymentMethod göstərildi: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş üsulu məlumatı',
            'data' => $t
        ]);
    }

    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $validated = $request->validate([
            'key' => 'sometimes|string|max:50|unique:payment_methods,key,' . $paymentMethod->id,
            'translations' => 'sometimes|array',
            'translations.*.name' => 'required|string|max:100',
            'translations.*.description' => 'nullable|string',
        ]);

        if (isset($validated['key'])) {
            $paymentMethod->update(['key' => $validated['key']]);
        }

        if (isset($validated['translations'])) {
            foreach ($validated['translations'] as $locale => $data) {
                $paymentMethod->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $data['name'],
                        'description' => $data['description'] ?? null,
                    ]
                );
            }
        }

        $t = $paymentMethod->translate($request->query('lang', app()->getLocale()));

        Log::info("PaymentMethod yeniləndi: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş üsulu uğurla yeniləndi',
            'data' => $t
        ]);
    }

    public function destroy(PaymentMethod $paymentMethod)
    {
        $t = $paymentMethod->translate(app()->getLocale());
        $paymentMethod->delete();

        Log::warning("PaymentMethod silindi: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş üsulu uğurla silindi',
            'data' => null
        ]);
    }
}
