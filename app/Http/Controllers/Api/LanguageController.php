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
        return response()->json(Language::all());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'code'       => 'required|string|max:10|unique:languages,code',
            'name'       => 'required|string|max:100',
            'is_visible' => 'boolean',
            'image'      => 'nullable|string',
        ]);

        if (!empty($data['image'])) {
            $uploadPath = 'languages/';
            Storage::disk('public')->makeDirectory($uploadPath);

            $fileName = uniqid() . '.png';

            // Base64 prefiksi varsa çıxar
            $base64Image = $data['image'];
            if (strpos($base64Image, 'base64,') !== false) {
                $base64Image = explode('base64,', $base64Image)[1];
            }

            Storage::disk('public')->put($uploadPath . $fileName, base64_decode($base64Image));

            $data['image'] = url('storage/' . $uploadPath . $fileName);
        }

        $language = Language::create($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Language uğurla əlavə edildi',
            'data' => $language
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $language = Language::findOrFail($id);

        $data = $request->validate([
            'name'       => 'sometimes|string|max:100',
            'is_visible' => 'sometimes|boolean',
            'image'      => 'nullable|string',
        ]);

        if (!empty($data['image'])) {

            // Əgər köhnə şəkil varsa sil
            if ($language->image) {
                $parsedPath = parse_url($language->image, PHP_URL_PATH);
                $oldPath = ltrim(str_replace('/storage/', '', $parsedPath), '/');
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }

            $uploadPath = 'languages/';
            Storage::disk('public')->makeDirectory($uploadPath);
            $fileName = uniqid() . '.png';

            $base64Image = $data['image'];
            if (strpos($base64Image, 'base64,') !== false) {
                $base64Image = explode('base64,', $base64Image)[1];
            }

            Storage::disk('public')->put($uploadPath . $fileName, base64_decode($base64Image));
            $data['image'] = url('storage/' . $uploadPath . $fileName);
        }

        $language->update($data);

        return response()->json([
            'status' => 'ok',
            'message' => 'Language yeniləndi',
            'data' => $language
        ]);
    }

    public function destroy($id)
    {
        $language = Language::findOrFail($id);

        if ($language->image) {
            $parsedPath = parse_url($language->image, PHP_URL_PATH);
            $oldPath = ltrim(str_replace('/storage/', '', $parsedPath), '/');
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $language->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Language uğurla silindi'
        ]);
    }
}
