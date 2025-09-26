<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use App\Services\ActivityLogger;

class ModelActivityObserver
{
    protected $logger;
    public function __construct()
    {
        $this->logger = app(ActivityLogger::class);
    }

    public function created(Model $model)
    {
        $this->logger->log([
            'type' => 'audit',
            'action' => 'created',
            'model' => get_class($model),
            'model_id' => $model->getKey(),
            'changes' => ['before' => null, 'after' => $model->getAttributes()]
        ]);
    }

    public function updated(Model $model)
    {
        $changes = $model->getChanges();
        $before = [];
        foreach ($changes as $key => $value) {
            $before[$key] = $model->getOriginal($key);
        }
        $this->logger->log([
            'type' => 'audit',
            'action' => 'updated',
            'model' => get_class($model),
            'model_id' => $model->getKey(),
            'changes' => [
                'before' => $before,
                'after' => $changes
            ]
        ]);
    }

    public function deleted(Model $model)
    {
        $this->logger->log([
            'type' => 'audit',
            'action' => 'deleted',
            'model' => get_class($model),
            'model_id' => $model->getKey(),
            'changes' => ['before' => $model->getAttributes(), 'after' => null]
        ]);
    }
}
