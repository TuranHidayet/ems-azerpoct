<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatus;
use Illuminate\Support\Facades\Log;
use Illuminate\Auth\Access\AuthorizationException;
use Exception;

class OrderCancelService
{
    public function cancel(Order $order, $user, string $reason, string $actor)
    {
        try {

            Log::info('Sifarişin ləğvi cəhdi başladı', [
                'order_id' => $order->id,
                'actor' => $actor,
                'user_id' => $user->id ?? null,
                'role' => $user->role ?? null,
            ]);

            if ($order->cancelled_at) {

                Log::warning('Təkrar sifariş ləğv cəhdi', [
                    'order_id' => $order->id,
                    'user_id' => $user->id,
                ]);

                throw new Exception('Sifariş artıq ləğv edilib');
            }

            if ($actor === 'customer') {

                if ($order->user_id !== $user->id) {

                    Log::error('Müştəri başqa sifarişi ləğv etməyə cəhd etdi', [
                        'order_id' => $order->id,
                        'user_id' => $user->id,
                    ]);

                    throw new AuthorizationException('Bu sifarişi ləğv etmək icazən yoxdur');
                }

                if (!in_array($order->status->key, ['new', 'pending'])) {

                    Log::warning('Müştəri icazəsiz statusda ləğv cəhdi etdi', [
                        'order_id' => $order->id,
                        'status' => $order->status->key,
                    ]);

                    throw new Exception('Bu statusda sifarişi ləğv etmək mümkün deyil');
                }

            } else {

                $roleKey = $user->role?->name;

                if (!in_array($roleKey, ['admin', 'dispatcher'])) {

                    Log::error('İcazəsiz staff sifarişi ləğv etməyə cəhd etdi', [
                        'order_id' => $order->id,
                        'user_id' => $user->id,
                        'role' => $roleKey,
                    ]);

                    throw new AuthorizationException('Sifarişi ləğv etmək səlahiyyətin yoxdur');
                }
            }

            $cancelledStatusId = OrderStatus::where('key', 'cancelled')->value('id');

            $order->update([
                'status_id'     => $cancelledStatusId,
                'cancelled_at'  => now(),
                'cancelled_by'  => $actor,
                'cancel_reason' => $reason,
            ]);

            Log::info('Sifariş uğurla ləğv edildi', [
                'order_id' => $order->id,
                'actor' => $actor,
                'user_id' => $user->id,
            ]);

            return true;

        } catch (AuthorizationException $e) {

            Log::error('Sifariş ləğvində icazə xətası', [
                'order_id' => $order->id,
                'xəta' => $e->getMessage(),
            ]);

            throw $e;

        } catch (Exception $e) {

            Log::error('Sifariş ləğvində sistem xətası', [
                'order_id' => $order->id,
                'xəta' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
