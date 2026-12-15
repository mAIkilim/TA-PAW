<?php

namespace App\Services;

use App\Models\Konser;
use App\Models\TicketType;
use Illuminate\Support\Facades\DB;

class TicketInventoryService
{
    public function __construct(private ActivityLogService $activity) {}

    public function create(Konser $concert, array $data): TicketType
    {
        return DB::transaction(function () use ($concert, $data) {
            $parent = Konser::lockForUpdate()->findOrFail($concert->id);

            $category = $parent->ticketTypes()->create($data);
            $this->activity->record('ticket_type.created', $category);
            return $category;
        }, 5);
    }

    public function update(TicketType $category, array $data): TicketType
    {
        return DB::transaction(function () use ($category, $data) {
            Konser::lockForUpdate()->findOrFail($category->konser_id);
            $current = TicketType::where('konser_id', $category->konser_id)->lockForUpdate()->findOrFail($category->id);
            $before = $this->activity->snapshot($current);
            $current->update($data);
            $this->activity->record('ticket_type.updated', $current, $before);

            return $current;
        }, 5);
    }

    public function delete(TicketType $category): bool
    {
        return DB::transaction(function () use ($category) {
            Konser::lockForUpdate()->findOrFail($category->konser_id);
            $current = TicketType::lockForUpdate()->findOrFail($category->id);
            if ($current->pesanans()->exists()) {
                return false;
            }
            $current->delete();
            $this->activity->record('ticket_type.deleted', $current);

            return true;
        }, 5);
    }
}
