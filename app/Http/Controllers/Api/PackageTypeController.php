<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PackageType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PackageTypeController extends Controller
{
    /**
     * Bütün paket növlərini göstər
     */
    public function index(Request $request)
    {
        $locale = $request->query('lang', app()->getLocale());

        $types = PackageType::with(['translations' => function ($q) use ($locale) {
            $q->where('locale', $locale);
        }])->get();

        $data = $types->map(function ($type) use ($locale) {
            $t = $type->translations->first();
            return [
                'id' => $type->id,
                'name' => $t->name ?? null,
                'description' => $t->description ?? null,
                'locale' => $t->locale ?? $locale,
            ];
        });

        Log::info('Paket növləri siyahısı alındı', ['count' => $types->count()]);

        return response()->json([
            'status' => true,
            'message' => 'Bütün paket növləri uğurla alındı',
            'data' => $data
        ]);
    }

    /**
     * Tək paket növünü göstər
     */
    public function show(Request $request, PackageType $packageType)
    {
        $locale = $request->query('lang', app()->getLocale());

        $packageType->load('translations');

        $defaultTranslation = $packageType->translations->firstWhere('locale', $locale);

        return response()->json([
            'status' => true,
            'message' => 'Paket növü uğurla göstərildi',
            'default' => [
                'id' => $packageType->id,
                'name' => $defaultTranslation->name ?? null,
                'description' => $defaultTranslation->description ?? null,
                'locale' => $defaultTranslation->locale ?? $locale,
            ],
            'all_translations' => $packageType->translations
        ]);
    }


    /**
     * Yeni paket növü yarat
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'translations' => 'required|array',
            'translations.*.locale' => 'required|string|max:5',
            'translations.*.name' => 'required|string|max:100',
            'translations.*.description' => 'nullable|string',
        ]);

        $type = PackageType::create(); // yalnız id, timestamps

        foreach ($validated['translations'] as $data) {
            $type->translations()->create([
                'locale' => $data['locale'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);
        }

        Log::info('Yeni paket növü yaradıldı', ['package_type_id' => $type->id]);

        return response()->json([
            'status' => true,
            'message' => 'Yeni paket növü uğurla yaradıldı',
            'data' => $type->load('translations')
        ], 201);
    }

    /**
     * Paket növünü yenilə
     */
    public function update(Request $request, PackageType $packageType)
    {
        $validated = $request->validate([
            'translations' => 'required|array',
            'translations.*.locale' => 'required|string|max:5',
            'translations.*.name' => 'required|string|max:100',
            'translations.*.description' => 'nullable|string',
        ]);

        foreach ($validated['translations'] as $data) {
            $packageType->translations()->updateOrCreate(
                ['locale' => $data['locale']],
                [
                    'name' => $data['name'],
                    'description' => $data['description'] ?? null,
                ]
            );
        }

        Log::info('Paket növü yeniləndi', ['package_type_id' => $packageType->id]);

        return response()->json([
            'status' => true,
            'message' => 'Paket növü uğurla yeniləndi',
            'data' => $packageType->load('translations')
        ]);
    }

    /**
     * Paket növünü sil
     */
    public function destroy(PackageType $packageType)
    {
        $packageType->translations()->delete();
        $packageType->delete();

        Log::warning('Paket növü silindi', ['package_type_id' => $packageType->id]);

        return response()->json([
            'status' => true,
            'message' => 'Paket növü uğurla silindi',
            'data' => null
        ]);
    }
}
