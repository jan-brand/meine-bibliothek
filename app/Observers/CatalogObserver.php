<?php

namespace App\Observers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CatalogObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created', $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        if ($model->isDirty('deleted_at')) {
            return;
        }

        $changes = collect($model->getChanges())->except(['updated_at', 'updated_by'])->all();
        if ($changes) {
            $this->record($model, 'updated', $changes);
        }
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', []);
    }

    public function restored(Model $model): void
    {
        $this->record($model, 'restored', []);
    }

    private function record(Model $model, string $action, array $changes): void
    {
        DB::table('audit_logs')->insert([
            'user_id' => auth()->id(),
            'entity_type' => $model->getTable(),
            'entity_id' => $model->getKey(),
            'action' => $action,
            'changes' => json_encode($changes, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
    }
}
