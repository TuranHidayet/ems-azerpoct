<?php

namespace App\Services;

use App\Models\LogEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

class ActivityLogger
{
    /**
     * Log yazmaq üçün əsas metod
     * @param array $data
     */
    public function log(array $data)
    {
        $user = Auth::user();

        if (!empty($data['model'])) {
            $data['model'] = class_basename($data['model']);
        }

        $default = [
            'type' => $data['type'] ?? 'audit',
            'level' => $data['level'] ?? 'info',
            'user_id' => $data['user_id'] ?? optional($user)->id,
            'username' => $data['username'] ?? optional($user)->name,
            'ip' => $data['ip'] ?? Request::ip(),
            'user_agent' => $data['user_agent'] ?? Request::header('User-Agent'),
            'route' => $data['route'] ?? optional(Route::current())->getName() ?? 'undefined',
            'url' => $data['url'] ?? Request::fullUrl(),
            'payload' => $data['payload'] ?? Request::all(),
            'tags' => $data['tags'] ?? $this->generateTags($data),
        ];

        $payload = array_merge($default, $data);

        if (isset($payload['payload'])) {
            $payload['payload'] = $this->maskSensitive($payload['payload']);
        }
        if (isset($payload['changes'])) {
            $payload['changes'] = $this->maskSensitive($payload['changes']);
        }

        if (empty($payload['description'])) {
            $payload['description'] = $this->generateDescription($payload);
        }

        Log::info('ActivityLogger Payload:', $payload);

        LogEntry::create($payload);
    }


    protected function maskSensitive($arr)
    {
        $sensitive = ['password', 'password_confirmation', 'card_number', 'cvv', 'token'];

        if (is_array($arr)) {
            foreach ($sensitive as $key) {
                if (array_key_exists($key, $arr)) {
                    $arr[$key] = '*****';
                }
            }
            foreach ($arr as $k => $v) {
                if (is_array($v)) {
                    $arr[$k] = $this->maskSensitive($v);
                }
            }
        }
        return $arr;
    }


    protected function generateTags(array $data)
    {
        $tags = [];

        if (!empty($data['action'])) {
            $tags[] = strtolower($data['action']);
        }

        if (!empty($data['model'])) {
            $modelParts = explode('\\', $data['model']);
            $tags[] = strtolower(end($modelParts));
        }

        if (!empty($data['type'])) {
            $tags[] = strtolower($data['type']);
        }

        return implode(',', $tags);
    }

    protected function generateDescription(array $data)
    {
        $user = $data['username'] ?? 'Naməlum istifadəçi';
        $action = $this->translateAction($data['action'] ?? 'performed');
        $model = !empty($data['model']) ? class_basename($data['model']) : 'obyekt';
        $id = $data['model_id'] ?? null;

        $modelText = $id ? "{$model} (ID: {$id})" : $model;

        return "{$user} {$modelText} üzərində {$action} əməliyyatı icra etdi.";
    }

    protected function translateAction(string $action): string
    {
        return match (strtolower($action)) {
            'created'   => 'yaratma',
            'updated'   => 'yeniləmə',
            'deleted'   => 'silmə',
            'viewed'    => 'baxış',
            'cancelled' => 'ləğv',
            'approved'  => 'təsdiq',
            'rejected'  => 'rədd',
            'shipped'   => 'göndərmə',
            'delivered' => 'çatdırılma',
            'paid'      => 'ödəmə',
            'refunded'  => 'geri ödəniş',
            'assigned'  => 'təyin edilib',
            'completed' => 'tamamlanıb',
            'pending'   => 'gözləyir',
            'failed'    => 'uğursuz',
            'processed' => 'emal edildi',
            default => $action,
        };
    }
}
