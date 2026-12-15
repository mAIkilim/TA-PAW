<?php

namespace App\Services;

use App\Models\{Konser, Promotor};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AdminCatalogService
{
    public function __construct(private ActivityLogService $activity) {}

    public function create(string $model, array $data): Model
    {
        $type = $this->type($model);
        return DB::transaction(function () use ($model, $data, $type) {
            $subject = $model::create($data);
            $this->activity->record($type.'.created', $subject);
            return $subject;
        }, 5);
    }

    public function update(Model $subject, array $data): Model
    {
        $type = $this->type($subject::class);
        return DB::transaction(function () use ($subject, $data, $type) {
            $current = $subject::lockForUpdate()->findOrFail($subject->id);
            $before = $this->activity->snapshot($current);
            $current->update($data);
            $this->activity->record($type.'.updated', $current, $before);
            return $current;
        }, 5);
    }

    public function delete(Model $subject): bool
    {
        $type = $this->type($subject::class);
        return DB::transaction(function () use ($subject, $type) {
            $current = $subject::lockForUpdate()->findOrFail($subject->id);
            if ($current instanceof Konser ? $current->pesanans()->exists() : $current->konsers()->exists()) return false;
            $current->delete();
            $this->activity->record($type.'.deleted', $current);
            return true;
        }, 5);
    }

    private function type(string $model): string
    {
        return match ($model) { Konser::class => 'concert', Promotor::class => 'promoter', default => throw new \InvalidArgumentException('Unsupported catalogue model.') };
    }
}
