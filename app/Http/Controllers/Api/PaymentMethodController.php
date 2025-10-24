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
            'translations' => 'required|array',
            'translations.*.name' => 'required|string|max:100',
            'translations.*.description' => 'nullable|string',
        ]);

        $method = PaymentMethod::create();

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

        $paymentMethod->load('translations');

        $defaultTranslation = $paymentMethod->translations->firstWhere('locale', $locale);

        Log::info("PaymentMethod göstərildi: {$defaultTranslation->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş üsulu məlumatı',
            'default' => $defaultTranslation,
            'all_translations' => $paymentMethod->translations
        ]);
    }


    public function update(Request $request, PaymentMethod $paymentMethod)
    {
        $validated = $request->validate([
            'translations' => 'sometimes|array',
            'translations.*.name' => 'required|string|max:100',
            'translations.*.description' => 'nullable|string',
        ]);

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

    public function destroy($id)
    {
        $method = PaymentMethod::findOrFail($id);

        if ($method->orders()->exists()) {
            return response()->json([
                'status' => false,
                'message' => 'Bu ödəniş növü sifarişlərdə istifadə olunur, silmək mümkün deyil.'
            ], 400);
        }

        $method->delete();

        return response()->json([
            'status' => true,
            'message' => 'Ödəniş növü uğurla silindi.'
        ]);
    }
}
