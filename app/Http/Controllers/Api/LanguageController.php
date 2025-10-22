<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Language;
use Illuminate\Http\Request;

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
            'image' => 'nullable|string'
        ]);

        $language = Language::create($data);

        return response()->json($language, 201);
    }

    public function update(Request $request, $id)
    {
        $language = Language::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|string|max:100',
            'is_visible' => 'sometimes|boolean',
            'image' => 'nullable|string'
        ]);

        $language->update($data);

        return response()->json($language);
    }

    public function destroy($id)
    {
        $language = Language::findOrFail($id);
        $language->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Language uğurla silindi'
        ]);
    }
}
