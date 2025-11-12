<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Role;

class RoleController extends Controller
{

    public function index()
    {
        $roles = Role::with('permissions')->get();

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
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        $role = Role::create(['name' => $request->name]);

        if ($request->has('permissions')) {
            $role->permissions()->sync($request->permissions);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Role uğurla yaradıldı',
            'data' => $role->load('permissions'),
        ], 201);
    }

    public function show($id)
    {
        $role = Role::with('permissions')->findOrFail($id);

        return response()->json([
            "status" => "success",
            "message" => "Role məlumatı uğurla göstərildi",
            'data' => $role
        ]);
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $request->validate([
            'name' => 'nullable|string|max:255|unique:roles,name,' . $role->id,
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,id',
        ]);

        if ($request->filled('name')) {
            $role->update(['name' => $request->name]);
        }

        if ($request->has('permissions')) {
            $role->permissions()->sync($request->permissions);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Role uğurla yeniləndi',
            'data' => $role->load('permissions'),
        ]);
    }

    public function assignPermissions(Request $request, $roleId)
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'integer|exists:permissions,id'
        ]);

        $role = Role::findOrFail($roleId);

        $role->permissions()->syncWithoutDetaching($request->permissions);

        return response()->json([
            'status' => 'success',
            'message' => 'Permissions uğurla təyin edildi',
            'role_id' => $role->id,
            'permissions' => $role->permissions()->pluck('permissions.id')
        ]);
    }

    public function removePermission(Request $request, $role)
    {
        $request->validate([
            'permissions' => 'required|array',
            'permissions.*' => 'integer|exists:permissions,id'
        ]);

        $role = Role::findOrFail($role);

        $role->permissions()->detach($request->permissions);

        return response()->json([
            'status' => 'success',
            'message' => 'İcazələr roldan uğurla silindi',
            'role_id' => $role->id,
            'permissions_qalan' => $role->permissions()->pluck('permissions.id')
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
