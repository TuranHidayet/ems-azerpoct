<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class LogResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'user' => $this->username ?? 'Sistem',
            'type' => ucfirst($this->type),
            'action' => $this->formatAction($this->action),
            'model' => class_basename($this->model),
            'model_id' => $this->model_id,
            'ip' => $this->ip,
            'route' => $this->route,
            'url' => $this->url,
            'description' => $this->description,
            'created_at' => $this->created_at->format('d.m.Y H:i'),
        ];
    }

    private function formatAction($action)
    {
        return match ($action) {
            'created' => 'Yaradıldı',
            'updated' => 'Yeniləndi',
            'deleted' => 'Silindi',
            default => ucfirst($action),
        };
    }
}
