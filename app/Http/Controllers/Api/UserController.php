<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateUserRequest;
use App\Models\ApiKey;
use App\Models\Role;
use App\Models\UserDevice;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Services\UserFilterService;
use App\Services\CacheService;
use Illuminate\Support\Str;
use Carbon\Carbon;

class UserController extends Controller
{

    public function index(Request $request)
    {
        $filters = $request->all();
        $perPage = $filters['per_page'] ?? 20;

        $cacheKey = "users_" . md5(json_encode($filters)) . "_perPage_{$perPage}";

        CacheService::trackKey('users', $cacheKey);

        $usersArray = Cache::remember($cacheKey, 60, function () use ($filters, $perPage) {
            $filters['per_page'] = $perPage;
            $paginator = (new UserFilterService())->filter($filters);

            return $paginator->toArray();
        });

        foreach ($usersArray['data'] as &$user) {
            $user['created_at'] = Carbon::parse($user['created_at'])->format('d.m.Y');
            if (empty($user['role'])) {
                $user['role'] = ['name' => 'User'];
            }

            $model = \App\Models\User::find($user['id']);
            $user['latest_password'] = $model?->latest_password;
        }

        Log::info("İstifadəçilər cache ilə çağırıldı", [
            'perPage' => $perPage,
            'filters' => $filters,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'İstifadəçilər uğurla göstərildi',
            'data'    => $usersArray,
        ]);
    }

    public function show($id)
    {
        $user = User::with('role')->findOrFail($id);

        Log::info("User məlumatları göstərildi: #{$user->id}, email: {$user->email}");

        return response()->json([
            "status" => "success",
            'message' => 'İstifadəçi məlumatları uğurla göstərildi',
            'data' => $user
        ]);
    }

    public function searchCorporate(Request $request)
    {
        $term = $request->query('term');

        if (!$term || strlen($term) < 2) {
            return response()->json([]);
        }

        $user = auth()->user();

        $query = User::where('type', 'corporate')
            ->select('id', 'name', 'email', 'phone', 'address', 'building', 'floor', 'apartment')
            ->limit(10);

        if ($user && $user->type === 'corporate') {
            $query->where('id', $user->id);
        } else {
            $query->where('name', 'LIKE', "%{$term}%");
        }

        return $query->get();
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required_without:company_name|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:users,email',
            'phone' => 'nullable|string|max:20|unique:users,phone',
            'password' => 'nullable|string|min:6',
            'address' => 'nullable|string|max:255',
            'building' => 'nullable|string|max:100',
            'floor' => 'nullable|string|max:50',
            'apartment' => 'nullable|string|max:50',
            'role_id' => 'nullable|exists:roles,id',
            'voen' => 'nullable|string|max:15|unique:users,voen',
            'contract_number' => 'nullable|string|max:255|unique:users,contract_number',
            'contract_date' => 'nullable|date',
        ]);

        $isCorporate = !empty($validated['company_name']);
        $name = $isCorporate ? $validated['company_name'] : $validated['name'];

        $plainPassword = $validated['password'] ?? Str::random(10);
        $validated['password'] = Hash::make($plainPassword);

        if ($isCorporate) {
            $corporateRole = \App\Models\Role::where('name', 'corporate')->first();
            $validated['role_id'] = $corporateRole ? $corporateRole->id : null;
        }

        $user = User::create([
            'name' => $name,
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => $validated['password'],
            'type' => $isCorporate ? 'corporate' : 'individual',
            'address' => $validated['address'] ?? null,
            'building' => $validated['building'] ?? null,
            'floor' => $validated['floor'] ?? null,
            'apartment' => $validated['apartment'] ?? null,
            'role_id' => $validated['role_id'] ?? null,
            'voen' => $validated['voen'] ?? null,
            'contract_number' => $validated['contract_number'] ?? null,
            'contract_date' => $validated['contract_date'] ?? null,
        ]);

        \App\Models\UserPasswordLog::create([
            'user_id' => $user->id,
            'password' => $plainPassword,
        ]);

        \App\Models\Profile::create([
            'user_id' => $user->id,
            'fullname' => $user->name,
            'role_id' => $user->role_id ?? null,
        ]);

        CacheService::clearByPrefix('users');

        Log::info("Yeni istifadəçi yaradıldı (admin paneldən)", [
            'user_id' => $user->id,
            'type' => $user->type,
            'email' => $user->email,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'İstifadəçi uğurla yaradıldı',
            'data' => [
                'user' => $user,
                'plain_password' => $plainPassword,
            ]
        ], 201);
    }

    public function update(UpdateUserRequest $request, $id)
    {
        $user = User::findOrFail($id);
        $validated = $request->validated();

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        CacheService::clearByPrefix('users');

        Log::info("İstifadəçi məlumatları yeniləndi", ['user_id' => $user->id, 'email' => $user->email]);

        return response()->json([
            'status' => 'success',
            'message' => 'İstifadəçi məlumatları uğurla yeniləndi',
            'data' => $user
        ]);
    }

    public function assignRole(Request $request, $userId)
    {
        $request->validate([
            'role_id' => 'required|exists:roles,id',
        ]);

        $user = User::findOrFail($userId);
        $user->update(['role_id' => $request->role_id]);

        CacheService::clearByPrefix('users');

        $role = Role::findOrFail($request->role_id);

        return response()->json([
            'message' => 'Rol uğurla təyin edildi',
            'role' => $role
        ]);
    }

    public function invoices($id)
    {
        $user = User::findOrFail($id);
        return response()->json([
            'user' => $user->name,
            'invoices' => $user->invoices
        ]);
    }

    public function adminUsers(Request $request, UserFilterService $filterService)
    {
        $filters = array_merge($request->all(), [
            'role' => 'admin'
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Adminlər uğurla göstərildi',
            'data' => $filterService->filter($filters)
        ]);
    }

    public function dispatchers(Request $request, UserFilterService $filterService)
    {
        $filters = array_merge($request->all(), [
            'role' => 'dispatcher'
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Dispetcherlər uğurla göstərildi',
            'data' => $filterService->filter($filters)
        ]);
    }

    public function getCouriers(Request $request, UserFilterService $filterService)
    {
        $filters = array_merge($request->all(), [
            'role' => 'courier'
        ]);

        return response()->json([
            'status' => true,
            'message' => 'Kuryerlər uğurla göstərildi',
            'data' => $filterService->filter($filters)
        ]);
    }

    public function getCorporates()
    {
        $corporates = User::corporates()
            ->where('is_deleted', 0)
            ->get();

        return response()->json([
            'status' => true,
            'data' => $corporates
        ]);
    }

    public function getIndividuals()
    {
        $individuals = User::individuals()
            ->where('is_deleted', 0)
            ->get();

        return response()->json([
            'status' => true,
            'data' => $individuals
        ]);
    }

    public function saveDeviceToken(Request $request)
    {
        $request->validate([
            'device_type' => 'required|in:android,ios,web',
            'fcm_token'   => 'required|string',
        ]);

        $user = auth()->user();

        $device = UserDevice::updateOrCreate(
            [
                'user_id'    => $user->id,
                'fcm_token'  => $request->fcm_token,
            ],
            [
                'device_type'  => $request->device_type,
                'last_used_at' => now(),
            ]
        );

        return response()->json([
            'status' => true,
            'message' => 'Cihaz token-i uğurla yadda saxlandı.',
            'data' => $device
        ]);
    }

    public function destroy($id)
    {
        $user = User::with('orders')->findOrFail($id);
        $user->update(['is_deleted' => 1]);
        $user->orders()->update(['is_deleted' => 1]);

        CacheService::clearByPrefix('users');

        Log::info("İstifadəçi soft delete edildi: #{$user->id}, email: {$user->email}");

        return response()->json([
            "status" => "success",
            'message' => 'İstifadəçi uğurla silindi (is_deleted=1)'
        ]);
    }

    public function deleted()
    {
        $users = User::with('orders')
            ->where('is_deleted', 1)
            ->latest()
            ->get();

        return response()->json([
            'status' => true,
            'message' => 'Silinmiş istifadəçilər',
            'data' => $users
        ]);
    }

    public function restore($id)
    {
        $user = User::withoutGlobalScope('not_deleted')->findOrFail($id);
        $user->update(['is_deleted' => 0]);
        $user->orders()->withoutGlobalScope('not_deleted')->update(['is_deleted' => 0]);

        CacheService::clearByPrefix('users');

        Log::info("İstifadəçi və order-ləri bərpa edildi: #{$user->id}");

        return response()->json([
            'status' => 'success',
            'message' => 'İstifadəçi və onun order-ləri uğurla bərpa edildi'
        ]);
    }
}
