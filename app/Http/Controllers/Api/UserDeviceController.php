<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\UserDevice;
use Illuminate\Support\Facades\Log;

class UserDeviceController extends Controller
{
    public function store(Request $request)
    {
        Log::info('Device token request received', [
            'user_id' => auth()->id(),
            'payload' => $request->all(),
        ]);

        $request->validate([
            'device_type' => 'required|string|in:web,android,ios',
            'fcm_token'   => 'required|string',
        ]);

        Log::info('Saving device token', [
            'user_id'     => auth()->id(),
            'device_type'=> $request->device_type,
            'fcm_token'  => substr($request->fcm_token, 0, 20) . '...',
        ]);

        $device = UserDevice::updateOrCreate(
            [
                'fcm_token' => $request->fcm_token,
            ],
            [
                'user_id'      => auth()->id(),
                'device_type'  => $request->device_type,
                'last_used_at' => now(),
            ]
        );

        Log::info('Device token saved', [
            'device_id' => $device->id,
            'user_id'   => $device->user_id,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Device token saxlanıldı'
        ]);
    }
}
