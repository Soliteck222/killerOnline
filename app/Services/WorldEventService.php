<?php

namespace App\Services;

use App\Models\Cell;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\WorldEvent;
use Illuminate\Support\Carbon;

class WorldEventService
{
    /**
     * Expire old events and optionally seed a small number of events.
     */
    public function tick(): void
    {
        $now = Carbon::now();

        $expiredIds = WorldEvent::where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', $now)
            ->pluck('id')
            ->all();

        if (! empty($expiredIds)) {
            WorldEvent::whereIn('id', $expiredIds)->update(['status' => 'expired']);

            $missions = Mission::where('status', 'active')
                ->whereNotNull('meta')
                ->get();

            foreach ($missions as $mission) {
                if (empty($mission->meta)) {
                    continue;
                }
                $meta = json_decode($mission->meta, true);
                if (! is_array($meta)) {
                    continue;
                }
                if (($meta['world_event_generated'] ?? false) !== true) {
                    continue;
                }
                if (! in_array((int) ($meta['world_event_id'] ?? 0), $expiredIds, true)) {
                    continue;
                }
                if (MissionAssignment::where('mission_id', $mission->id)->exists()) {
                    continue;
                }

                $mission->status = 'archived';
                $mission->save();
            }
        }

        $this->seedEventsIfNeeded();
    }

    /**
     * Generate a small number of events around a cell.
     *
     * @return WorldEvent[]
     */
    public function seedForCell(Cell $cell, int $maxPerCell = 1): array
    {
        $now = Carbon::now();

        $active = WorldEvent::active()
            ->where('cell_id', $cell->id)
            ->get();

        if ($active->count() >= $maxPerCell) {
            return $active->all();
        }

        $types = [
            'rogue_signal',
            'black_site',
            'supply_window',
            'hostile_operation',
        ];

        $existingTypes = $active->pluck('event_type')->all();
        $availableTypes = array_values(array_diff($types, $existingTypes));

        if (count($availableTypes) === 0) {
            return $active->all();
        }

        $selectedType = $availableTypes[array_rand($availableTypes)];

        $durationMinutes = match ($selectedType) {
            'rogue_signal' => 15,
            'black_site' => 30,
            'supply_window' => 20,
            'hostile_operation' => 25,
            default => 15,
        };

        $title = match ($selectedType) {
            'rogue_signal' => 'Rogue Signal Detected',
            'black_site' => 'Black Site Activity',
            'supply_window' => 'Supply Window Open',
            'hostile_operation' => 'Hostile Operation in Progress',
            default => 'World Event',
        };

        $description = match ($selectedType) {
            'rogue_signal' => 'Unstable transmissions are originating from this sector. Intel opportunities may arise.',
            'black_site' => 'Covert infrastructure has been spotted. High-risk, high-reward operations available.',
            'supply_window' => 'A brief window of secure logistics is open. Supplies can be moved with reduced risk.',
            'hostile_operation' => 'Hostile forces are executing operations nearby. Expect increased activity.',
            default => 'Temporary world event in this cell.',
        };

        $rewardHint = match ($selectedType) {
            'rogue_signal' => '+intel, mission hooks',
            'black_site' => '+xp, reputation, hidden missions',
            'supply_window' => '+supplies, credits',
            'hostile_operation' => '+xp, scrap, alerts',
            default => null,
        };

        $event = new WorldEvent();
        $event->event_type = $selectedType;
        $event->title = $title;
        $event->description = $description;
        $event->cell_id = $cell->id;
        $event->status = 'active';
        $event->starts_at = $now;
        $event->expires_at = $now->copy()->addMinutes($durationMinutes);
        $event->reward_hint = $rewardHint;
        $event->meta = [
            'generated_at' => $now->toIso8601String(),
        ];
        $event->save();
        $this->ensureMissionForEvent($event);

        return WorldEvent::active()
            ->where('cell_id', $cell->id)
            ->get()
            ->all();
    }

    /**
     * Seed a few global events if the world feels empty.
     */
    public function seedEventsIfNeeded(int $globalMax = 10): void
    {
        $activeCount = WorldEvent::active()->count();

        if ($activeCount >= $globalMax) {
            return;
        }

        $cell = Cell::inRandomOrder()->first();

        if (! $cell) {
            return;
        }

        $this->seedForCell($cell);
    }

    /**
     * Ensure there is at most one active mission associated with a world event.
     */
    protected function ensureMissionForEvent(WorldEvent $event): void
    {
        if (! $event->cell_id) {
            return;
        }

        $existing = Mission::where('status', 'active')
            ->where('origin_cell_id', $event->cell_id)
            ->get()
            ->first(function (Mission $mission) use ($event) {
                if (empty($mission->meta)) {
                    return false;
                }
                $meta = json_decode($mission->meta, true);
                if (! is_array($meta)) {
                    return false;
                }

                return ($meta['world_event_generated'] ?? false) === true
                    && (int) ($meta['world_event_id'] ?? 0) === (int) $event->id;
            });

        if ($existing) {
            return;
        }

        $missionType = match ($event->event_type) {
            'rogue_signal' => 'investigate-signal',
            'black_site' => 'breach-site',
            'supply_window' => 'secure-supplies',
            'hostile_operation' => 'disrupt-operation',
            default => 'world-event',
        };

        $missionRole = match ($event->event_type) {
            'rogue_signal' => 'intel',
            'black_site' => 'sabotage',
            'supply_window' => 'control',
            'hostile_operation' => 'sabotage',
            default => 'neutral',
        };

        $mission = new Mission();
        $mission->title = $event->title;
        $mission->briefing = $event->description ?? 'Temporary world event mission.';
        $mission->type = $missionType;
        $mission->status = 'active';
        $mission->origin_cell_id = $event->cell_id;
        $mission->target_cell_id = $event->cell_id;
        $mission->reward_xp = 40;
        $mission->reward_points = 10;

        $meta = [
            'role' => $missionRole,
            'world_event_generated' => true,
            'world_event_id' => $event->id,
            'world_event_type' => $event->event_type,
            'world_event_expires_at' => $event->expires_at ? $event->expires_at->toIso8601String() : null,
        ];

        $mission->meta = json_encode($meta);
        $mission->save();
    }
}

