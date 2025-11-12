<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCourierRequest;
use App\Http\Requests\UpdateCourierRequest;
use App\Models\User;
use App\Models\Role;
use App\Models\CourierDetail;
use Illuminate\Support\Facades\DB;

class CourierController extends Controller
{
    public function index()
    {
        $couriers = User::with('courierDetail.vehicle')
            ->whereHas('role', fn($q) => $q->where('name', 'courier'))
            ->where('is_deleted', 0)
            ->get();

        return response()->json([
            'status'  => true,
            'message' => 'Bütün kuryerlər siyahısı.',
            'data'    => $couriers,
        ]);
    }

    public function show($id)
    {
        $user = User::with('courierDetail.vehicle')
            ->whereHas('role', fn($q) => $q->where('name', 'courier'))
            ->find($id);

        if (!$user) {
            return response()->json([
                'status'  => false,
                'message' => 'Kuryer tapılmadı.',
                'data'    => null,
            ], 404);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Kuryer məlumatları.',
            'data'    => $user,
        ]);
    }

    public function store(StoreCourierRequest $request)
    {
        DB::beginTransaction();

        try {
            $roleId = Role::where('name', 'courier')->value('id');

            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'phone'    => $request->phone,
                'password' => bcrypt($request->password),
                'role_id'  => $roleId,
            ]);

            $user->courierDetail()->create([
                'vehicle_id'   => $request->vehicle_id,
                'plate_number' => $request->plate_number,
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


    public function update(UpdateCourierRequest $request, $id)
    {
        $user = User::findOrFail($id);

        DB::beginTransaction();

        try {
            $user->update([
                'name'  => $request->name ?? $user->name,
                'email' => $request->email ?? $user->email,
                'phone' => $request->phone ?? $user->phone,
            ]);

            if ($user->courierDetail) {
                $user->courierDetail->update([
                    'vehicle_id'   => $request->vehicle_id ?? $user->courierDetail->vehicle_id,
                    'plate_number' => $request->plate_number ?? $user->courierDetail->plate_number,
                ]);
            } else {
                $user->courierDetail()->create([
                    'vehicle_id'   => $request->vehicle_id ?? null,
                    'plate_number' => $request->plate_number ?? null,
                ]);
            }

            DB::commit();

            return response()->json([
                'status'  => 'success',
                'message' => 'Kuryer məlumatları uğurla yeniləndi ✅',
                'data'    => $user->load('courierDetail'),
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


    public function destroy($id)
    {
        $user = User::with('courierDetail')->find($id);

        if (!$user) {
            return response()->json([
                'status' => false,
                'message' => 'Kuryer tapılmadı.'
            ], 404);
        }

        DB::beginTransaction();

        try {
            // Soft delete (user)
            $user->update(['is_deleted' => 1]);



            // Soft delete (courier details)
            if ($user->courierDetail) {
                $user->courierDetail->update(['is_deleted' => 1]);
            }

            DB::commit();

            return response()->json([
                'status'  => true,
                'message' => 'Kuryer uğurla deaktiv edildi (is_deleted = 1)'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'status'  => false,
                'message' => 'Kuryer deaktiv edilərkən xəta baş verdi',
                'error'   => $e->getMessage()
            ], 500);
        }
    }
}
