<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Courier\StoreCourierRequest;
use App\Http\Requests\Courier\UpdateCourierRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CourierController extends Controller
{
    /**
     * Bütün kuryerlərin siyahısı
     */
    public function index()
    {
        $couriers = User::with(['courierDetail.vehicle'])
            ->whereHas('role', fn($q) => $q->where('name', 'courier'))
            ->where('is_deleted', 0)
            ->get();

        return response()->json([
            'status'  => true,
            'message' => 'Bütün kuryerlər siyahısı',
            'data'    => $couriers,
        ]);
    }

    /**
     * Tək kuryerin məlumatları
     */
    public function show($id)
    {
        $courier = User::with(['courierDetail.vehicle'])
            ->whereHas('role', fn($q) => $q->where('name', 'courier'))
            ->where('is_deleted', 0)
            ->find($id);

        if (!$courier) {
            return response()->json([
                'status'  => false,
                'message' => 'Kuryer tapılmadı',
            ], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Kuryer məlumatları',
            'data'    => $courier,
        ]);
    }

    /**
     * Yeni kuryer yarat
     */
    public function store(StoreCourierRequest $request)
    {
        DB::beginTransaction();

        try {
            $roleId = Role::where('name', 'courier')->value('id');

            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'phone'    => $request->phone,
                'password' => Hash::make($request->password),
                'role_id'  => $roleId,
                'type'     => 'individual',
            ]);

            $imagePath = null;
            if ($request->filled('image')) {
                $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $request->image);
                $imageData = str_replace(' ', '+', $imageData);
                $imageName = 'courier_' . time() . '_' . uniqid() . '.png';
                Storage::disk('public')->put('couriers/' . $imageName, base64_decode($imageData));
                $imagePath = 'couriers/' . $imageName;
            }

            $user->courierDetail()->create([
                'vehicle_id'   => $request->vehicle_id,
                'plate_number' => $request->plate_number,
                'image'        => $imagePath,
                'password_plain'  => $request->password,
            ]);

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Kuryer uğurla yaradıldı ✅',
                'data'    => $user->load('courierDetail.vehicle'),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Kuryer yaradılarkən xəta baş verdi ❌',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Kuryer məlumatlarını yenilə
     */
    public function update(UpdateCourierRequest $request, $id)
    {
        $user = User::with('courierDetail')->findOrFail($id);

        DB::beginTransaction();

        try {
            $userData = [
                'name'  => $request->name ?? $user->name,
                'email' => $request->email ?? $user->email,
                'phone' => $request->phone ?? $user->phone,
            ];

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $user->update($userData);

            $imagePath = $user->courierDetail?->getAttributes()['image'] ?? null;

            if ($request->filled('image')) {
                if ($imagePath && Storage::disk('public')->exists($imagePath)) {
                    Storage::disk('public')->delete($imagePath);
                }

                $imageData = preg_replace('/^data:image\/\w+;base64,/', '', $request->image);
                $imageData = str_replace(' ', '+', $imageData);
                $imageName = 'courier_' . time() . '_' . uniqid() . '.png';
                Storage::disk('public')->put('couriers/' . $imageName, base64_decode($imageData));
                $imagePath = 'couriers/' . $imageName;
            }

            if ($user->courierDetail) {
                $user->courierDetail->update([
                    'vehicle_id'   => $request->vehicle_id ?? $user->courierDetail->vehicle_id,
                    'plate_number' => $request->plate_number ?? $user->courierDetail->plate_number,
                    'image'        => $imagePath,
                ]);
            } else {
                $user->courierDetail()->create([
                    'vehicle_id'   => $request->vehicle_id,
                    'plate_number' => $request->plate_number,
                    'image'        => $imagePath,
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Kuryer məlumatları uğurla yeniləndi ✅',
                'data'    => $user->load('courierDetail.vehicle'),
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => 'error',
                'message' => 'Kuryer yenilənərkən xəta baş verdi ❌',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Kuryeri soft delete et
     */
    public function destroy($id)
    {
        $user = User::with('courierDetail')->find($id);

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Kuryer tapılmadı',
            ], 404);
        }

        DB::beginTransaction();

        try {
            $user->update(['is_deleted' => 1]);

            if ($user->courierDetail) {
                $user->courierDetail->update(['is_deleted' => 1]);
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Kuryer uğurla deaktiv edildi ✅',
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Kuryer deaktiv edilərkən xəta baş verdi ❌',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}
