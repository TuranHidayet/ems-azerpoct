<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaymentStatusController extends Controller
{
    public function index(Request $request)
    {
        $locale = $request->query('lang', app()->getLocale());

        $statuses = PaymentStatus::with(['translations' => function ($q) use ($locale) {
            $q->where('locale', $locale);
        }])->get();

        $data = $statuses->map(function ($status) use ($locale) {
            $t = $status->translate($locale);
            return [
                'id' => $status->id,
                'key' => $status->key,
                'name' => $t->name ?? null,
            ];
        });

        Log::info("Payment statuses list olundu, lang: {$locale}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş statusları siyahısı',
            'data' => $data
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:50|unique:payment_statuses,key',
            'translations' => 'required|array',
            'translations.*.name' => 'required|string|max:100',
        ]);

        $status = PaymentStatus::create(['key' => $validated['key']]);

        foreach ($validated['translations'] as $locale => $data) {
            $status->translations()->create([
                'locale' => $locale,
                'name' => $data['name'],
            ]);
        }

        $t = $status->translate($request->query('lang', app()->getLocale()));

        Log::info("PaymentStatus yaradıldı: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Yeni ödəniş statusu əlavə edildi',
            'data' => $t
        ], 201);
    }

    public function show(Request $request, PaymentStatus $status)
    {
        $locale = $request->query('lang', app()->getLocale());

        $status->load('translations');

        $defaultTranslation = $status->translations->firstWhere('locale', $locale);

        Log::info("PaymentStatus göstərildi: {$defaultTranslation->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş statusu məlumatı',
            'default' => $defaultTranslation,
            'all_translations' => $status->translations
        ]);
    }


    public function update(Request $request, PaymentStatus $status)
    {
        $rules = [
            'translations' => 'sometimes|array',
            'translations.*.name' => 'required|string|max:100',
        ];

        if ($request->filled('key')) {
            $rules['key'] = 'string|max:50|unique:payment_statuses,key,' . $status->id;
        }

        $validated = $request->validate($rules);

        if ($request->filled('key')) {
            $status->update(['key' => $validated['key']]);
        }

        if (isset($validated['translations'])) {
            foreach ($validated['translations'] as $locale => $data) {
                \App\Models\PaymentStatusTranslation::updateOrCreate(
                    [
                        'payment_status_id' => $status->id,
                        'locale' => $locale,
                    ],
                    [
                        'name' => $data['name']
                    ]
                );
            }
        }

        $t = $status->translate($request->query('lang', app()->getLocale()));

        Log::info("PaymentStatus yeniləndi: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş statusu uğurla yeniləndi',
            'data' => $t
        ]);
    }



    public function destroy(PaymentStatus $status)
    {
        $t = $status->translate(app()->getLocale());
        $status->delete();

        $name = $t->name ?? $status->key ?? 'Naməlum';

        Log::warning("PaymentStatus silindi: {$name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Ödəniş statusu uğurla silindi',
            'data' => null
        ]);
    }
}
