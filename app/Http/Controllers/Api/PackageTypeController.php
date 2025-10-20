<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PackageType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PackageTypeController extends Controller
{
    public function index(Request $request)
    {
        $locale = $request->query('lang', app()->getLocale());

        $types = PackageType::with(['translations' => function ($q) use ($locale) {
            $q->where('locale', $locale);
        }])->get();

        $data = $types->map(function ($type) use ($locale) {
            $t = $type->translate($locale);
            return [
                'id' => $type->id,
                'key' => $type->key,
                'name' => $t->name ?? null,
                'description' => $t->description ?? null,
            ];
        });

        Log::info('Paket növləri siyahısı alındı', ['count' => $types->count()]);

        return response()->json([
            'status' => true,
            'message' => 'Bütün paket növləri uğurla alındı',
            'data' => $data
        ]);
    }

    public function show(Request $request, PackageType $packageType)
    {
        $locale = $request->query('lang', app()->getLocale());
        $t = $packageType->translate($locale);

        Log::info('Paket növü göstərildi', ['package_type_id' => $packageType->id]);

        return response()->json([
            'status' => true,
            'message' => 'Paket növü uğurla göstərildi',
            'data' => [
                'id' => $packageType->id,
                'key' => $packageType->key,
                'name' => $t->name ?? null,
                'description' => $t->description ?? null,
            ]
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'key' => 'required|string|max:50|unique:package_types,key',
            'translations' => 'required|array',
            'translations.*.name' => 'required|string|max:100',
            'translations.*.description' => 'nullable|string',
        ]);

        $type = PackageType::create(['key' => $validated['key']]);

        foreach ($validated['translations'] as $locale => $data) {
            $type->translations()->create([
                'locale' => $locale,
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
            ]);
        }

        $t = $type->translate(app()->getLocale());

        Log::info('Yeni paket növü yaradıldı', ['package_type' => $t]);

        event(new \App\Events\PackageTypeCreated($type));

        return response()->json([
            'status' => true,
            'message' => 'Yeni paket növü uğurla yaradıldı',
            'data' => $t
        ], 201);
    }

    public function update(Request $request, PackageType $packageType)
    {
        $validated = $request->validate([
            'key' => 'sometimes|string|max:50|unique:package_types,key,' . $packageType->id,
            'translations' => 'sometimes|array',
            'translations.*.name' => 'required|string|max:100',
            'translations.*.description' => 'nullable|string',
        ]);

        if (isset($validated['key'])) {
            $packageType->update(['key' => $validated['key']]);
        }

        if (isset($validated['translations'])) {
            foreach ($validated['translations'] as $locale => $data) {
                $packageType->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'name' => $data['name'],
                        'description' => $data['description'] ?? null,
                    ]
                );
            }
        }

        $t = $packageType->translate(app()->getLocale());

        Log::info('Paket növü yeniləndi', ['package_type' => $t]);

        event(new \App\Events\PackageTypeUpdated($packageType));

        return response()->json([
            'status' => true,
            'message' => 'Paket növü uğurla yeniləndi',
            'data' => $t
        ]);
    }

    public function destroy(PackageType $packageType)
    {
        $t = $packageType->translate(app()->getLocale());
        $packageType->delete();

        Log::warning('Paket növü silindi', ['package_type_id' => $packageType->id]);

        event(new \App\Events\PackageTypeDeleted($packageType));

        return response()->json([
            'status' => true,
            'message' => 'Paket növü uğurla silindi',
            'data' => null
        ]);
    }
}
