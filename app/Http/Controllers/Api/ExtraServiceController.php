<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ExtraService\StoreExtraServiceRequest;
use App\Http\Requests\ExtraService\UpdateExtraServiceRequest;
use App\Models\ExtraService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ExtraServiceController extends Controller
{
    public function index(Request $request)
    {
        $locale = $request->query('lang', app()->getLocale());

        $services = ExtraService::with(['translations' => function ($q) use ($locale) {
            $q->where('locale', $locale);
        }])->get();

        $data = $services->map(function ($service) use ($locale) {
            $t = $service->translate($locale);
            return [
                'id' => $service->id,
                'key' => $service->key,
                'name' => $t->name ?? null,
                'description' => $t->description ?? null,
                'price' => $service->price,
                'locale' => $t->locale ?? $locale,
            ];
        });

        Log::info("ExtraServices list olundu, lang: {$locale}");

        return response()->json([
            'status' => 'success',
            'message' => 'Əlavə xidmətlər siyahısı',
            'data' => $data
        ]);
    }

    public function store(StoreExtraServiceRequest $request)
    {
        $extraService = ExtraService::create($request->validated());

        if ($request->has('translations')) {
            foreach ($request->translations as $locale => $data) {
                $extraService->translations()->create([
                    'locale' => $locale,
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                ]);
            }
        }

        $t = $extraService->translate($request->query('lang', app()->getLocale()));

        Log::info("ExtraService yaradıldı: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Əlavə xidmət yaradıldı',
            'data' => $t
        ], 201);
    }

    public function show(Request $request, ExtraService $extraService)
    {
        $locale = $request->query('lang', app()->getLocale());

        $extraService->load('translations');

        $defaultTranslation = $extraService->translations->firstWhere('locale', $locale);

        return response()->json([
            'status' => 'success',
            'message' => 'Əlavə xidmət məlumatı',
            'default' => $defaultTranslation,
            'all_translations' => $extraService->translations
        ]);
    }


    public function update(UpdateExtraServiceRequest $request, ExtraService $extraService)
    {
        $extraService->update($request->validated());

        if ($request->has('translations')) {
            foreach ($request->translations as $locale => $data) {
                $extraService->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $data['name'],
                        'description' => $data['description'] ?? null,
                    ]
                );
            }
        }

        $t = $extraService->translate($request->query('lang', app()->getLocale()));

        Log::info("ExtraService yeniləndi: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Əlavə xidmət yeniləndi',
            'data' => $t
        ]);
    }

    public function destroy(ExtraService $extraService)
    {
        $t = $extraService->translate(app()->getLocale());
        $extraService->delete();

        Log::info("ExtraService silindi: {$t->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Əlavə xidmət silindi',
            'data' => null
        ]);
    }
}
