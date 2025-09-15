<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Role;

class RoleController extends Controller
{

     public function index()
    {
        $roles = Role::all();

        info("Role siyahısı çəkildi");

        return response()->json([
            'status' => 'success',
            'message' => 'Rollar uğurla göstərildi',
            'data' => $roles
        ]);
    }


    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name',
        ]);

        $role = Role::create([
            'name' => $request->name,
        ]);

        info("Yeni role yaradıldı: #{$role->id}, adı: {$role->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Role uğurla yaradıldı',
            'data' => $role,
        ], 201);
    }

     public function show($id)
    {
        $role = Role::findOrFail($id);

        info("Role məlumatı göstərildi: #{$role->id}");

        return response()->json([
            "status"=> "success",
            "message"=> "Role məlumatı uğurla göstərildi",
            'data' => $role
        ]);
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255|unique:roles,name,' . $role->id,
        ]);

        $role->update([
            'name' => $request->name
        ]);

        info("Role yeniləndi: #{$role->id}, yeni adı: {$role->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Role uğurla yeniləndi',
            'data' => $role
        ]);
    }

    public function destroy($id)
    {
        $role = Role::findOrFail($id);
        $role->delete();

        info("Role silindi: #{$role->id}, adı: {$role->name}");

        return response()->json([
            'status' => 'success',
            'message' => 'Role uğurla silindi'
        ]);
    }
}
