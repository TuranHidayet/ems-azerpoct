<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LanguageController extends Controller
{
    public function index()
    {
        return response()->json(Language::where('is_visible', true)->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|max:10|unique:languages,code',
            'name' => 'required|string|max:100',
            'is_visible' => 'boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,svg|max:2048'
        ]);

        // Fayl varsa — saxla
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('languages', 'public');
            $data['image'] = $path;
        }

        $language = Language::create($data);

        return response()->json($language, 201);
    }

    public function update(Request $request, $id)
    {
        $language = Language::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|string|max:100',
            'is_visible' => 'sometimes|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,svg|max:2048'
        ]);

        // Əgər yeni şəkil göndərilibsə — köhnəsini sil, yenisini yüklə
        if ($request->hasFile('image')) {
            if ($language->image && Storage::disk('public')->exists($language->image)) {
                Storage::disk('public')->delete($language->image);
            }
            $path = $request->file('image')->store('languages', 'public');
            $data['image'] = $path;
        }

        $language->update($data);

        return response()->json($language);
    }

    public function destroy($id)
    {
        $language = Language::findOrFail($id);

        // Əgər şəkil varsa — sil
        if ($language->image && Storage::disk('public')->exists($language->image)) {
            Storage::disk('public')->delete($language->image);
        }

        $language->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Language uğurla silindi'
        ]);
    }
}
