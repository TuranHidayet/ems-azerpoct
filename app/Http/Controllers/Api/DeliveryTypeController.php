<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeliveryType\StoreDeliveryTypeRequest;
use App\Http\Requests\DeliveryType\UpdateDeliveryTypeRequest;
use App\Models\DeliveryType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DeliveryTypeController extends Controller
{
    public function index(Request $request)
    {
        $locale = $request->query('lang', app()->getLocale());

        $types = DeliveryType::where('is_active', true)
            ->with(['translations' => function ($q) use ($locale) {
                $q->where('locale', $locale);
            }])->get();

        $data = $types->map(function ($type) use ($locale) {
            $t = $type->translate($locale);
            return [
                'id' => $type->id,
                'name' => $t->name ?? null,
                'description' => $t->description ?? null,
                'is_active' => $type->is_active,
            ];
        });

        Log::info("DeliveryTypes list olundu, lang: {$locale}");

        return response()->json([
            'status' => 'success',
            'message' => 'Aktiv delivery növləri',
            'data' => $data
        ]);
    }

    public function store(StoreDeliveryTypeRequest $request)
    {
        $deliveryType = DeliveryType::create($request->validated());

        if ($request->has('translations')) {
            foreach ($request->translations as $locale => $data) {
                $deliveryType->translations()->create([
                    'locale' => $locale,
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                ]);
            }
        }

        $t = $deliveryType->translate($request->query('lang', app()->getLocale()));

        Log::info("DeliveryType yaradıldı", [
            'delivery_type_id' => $deliveryType->id,
            'name' => $t->name ?? null
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Delivery type uğurla yaradıldı',
            'data' => $t
        ], 201);
    }

    public function show(Request $request, DeliveryType $deliveryType)
    {
        $locale = $request->query('lang', app()->getLocale());

        $deliveryType->load('translations');

        $defaultTranslation = $deliveryType->translations->firstWhere('locale', $locale);

        return response()->json([
            'status' => 'success',
            'message' => 'Delivery type məlumatı',
            'default' => $defaultTranslation,
            'all_translations' => $deliveryType->translations
        ]);
    }


    public function update(UpdateDeliveryTypeRequest $request, DeliveryType $deliveryType)
    {
        $deliveryType->update($request->validated());

        if ($request->has('translations')) {
            foreach ($request->translations as $locale => $data) {
                $deliveryType->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $data['name'],
                        'description' => $data['description'] ?? null,
                    ]
                );
            }
        }

        $t = $deliveryType->translate($request->query('lang', app()->getLocale()));

        Log::info("DeliveryType yeniləndi", [
            'delivery_type_id' => $deliveryType->id,
            'name' => $t->name ?? null
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Delivery type uğurla yeniləndi',
            'data' => $t
        ]);
    }

    public function destroy(DeliveryType $deliveryType)
    {
        $t = $deliveryType->translate(app()->getLocale());
        $deliveryType->delete();

        Log::info("DeliveryType silindi: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Delivery type uğurla silindi',
            'data' => null
        ]);
    }
}
