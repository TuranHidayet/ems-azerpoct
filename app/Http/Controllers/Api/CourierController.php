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
                'name'  => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
            ]);

            if ($user->courierDetail) {
                $user->courierDetail->update([
                    'vehicle_id'   => $request->vehicle_id,
                    'plate_number' => $request->plate_number,
                ]);
            } else {
                $user->courierDetail()->create([
                    'vehicle_id'   => $request->vehicle_id,
                    'plate_number' => $request->plate_number,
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

}
