<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class OrderStatusController extends Controller
{
    public function index(Request $request)
    {
        $locale = $request->query('lang', app()->getLocale());

        $statuses = OrderStatus::with(['translations' => function ($q) use ($locale) {
            $q->where('locale', $locale);
        }])->get();

        $data = $statuses->map(function ($status) use ($locale) {
            $t = $status->translate($locale);
            return [
                'id' => $status->id,
                'key' => $status->key,
                'title' => $t->title ?? null,
            ];
        });

        Log::info("Order statuses list olundu, lang: {$locale}");

        return response()->json([
            'status' => 'success',
            'message' => 'Statuslar siyahısı',
            'data' => $data
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:50|unique:order_statuses,key',
            'translations' => 'required|array',
            'translations.*.title' => 'required|string|max:100',
        ]);

        $status = OrderStatus::create(['key' => $validated['key']]);

        foreach ($validated['translations'] as $locale => $data) {
            $status->translations()->create([
                'locale' => $locale,
                'title' => $data['title'],
            ]);
        }

        $t = $status->translate($request->query('lang', app()->getLocale()));

        Log::info("OrderStatus yaradıldı: {$t->title}");

        return response()->json([
            'status' => 'success',
            'message' => 'Yeni status əlavə edildi',
            'data' => $t
        ], 201);
    }

    public function show(Request $request, OrderStatus $status)
    {
        $locale = $request->query('lang', app()->getLocale());
        $t = $status->translate($locale);

        Log::info("OrderStatus göstərildi: {$t->title}");

        return response()->json([
            'status' => 'success',
            'message' => 'Status məlumatı',
            'data' => $t
        ]);
    }

    public function update(Request $request, OrderStatus $status)
    {
        $validated = $request->validate([
            'key' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('order_statuses', 'key')->ignore($status->id),
            ],
            'translations' => 'sometimes|array',
            'translations.*.title' => 'required|string|max:100',
        ]);

        // "key" varsa — yenilə
        if (isset($validated['key'])) {
            $status->update(['key' => $validated['key']]);
        }

        // Tərcümələr varsa — yenilə və ya yarat
        if (isset($validated['translations'])) {
            foreach ($validated['translations'] as $locale => $data) {
                $status->translations()->updateOrCreate(
                    [
                        'order_status_id' => $status->id,
                        'locale' => $locale,
                    ],
                    [
                        'title' => $data['title'],
                    ]
                );
            }
        }

        // Cavab üçün düzgün tərcüməni tap
        $t = $status->translate($request->query('lang', app()->getLocale()));

        return response()->json([
            'status' => 'success',
            'message' => 'Status yeniləndi',
            'data' => $t
        ]);
    }


    public function destroy(OrderStatus $status)
    {
        $t = $status->translate(app()->getLocale());
        $status->delete();

        Log::info("OrderStatus silindi: {$t->title}");

        return response()->json([
            'status' => 'success',
            'message' => 'Status silindi',
            'data' => null
        ]);
    }
}
