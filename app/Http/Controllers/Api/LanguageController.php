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
            Storage::disk('public')->put($uploadPath . $fileName, base64_decode($data['image']));

            $data['image'] = env('APP_URL') . '/storage/' . $uploadPath . $fileName;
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

            if ($language->image) {
                $oldPath = str_replace(env('APP_URL') . '/storage/', '', $language->image);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }

            $uploadPath = 'languages/';
            Storage::disk('public')->makeDirectory($uploadPath);

            $fileName = uniqid() . '.png';
            Storage::disk('public')->put($uploadPath . $fileName, base64_decode($data['image']));

            $data['image'] = env('APP_URL') . '/storage/' . $uploadPath . $fileName;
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
