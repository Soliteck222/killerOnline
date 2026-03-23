<?php

namespace App\Services;

use App\Models\CellControl;
use App\Models\Faction;
use App\Support\Factions;

class FactionActivityService
{
    /**
     * Run one small background action on the world, if possible.
     *
     * @return array<string, mixed>|null
     */
    public function simulateOnce(): ?array
    {
        $attacker = $this->pickRandomFaction();
        if (! $attacker) {
            return null;
        }

        $actions = ['sabotage', 'control_pressure', 'intel_activity'];
        $actionType = $actions[array_rand($actions)];

        if ($actionType === 'sabotage') {
            return $this->simulateSabotage($attacker);
        }

        if ($actionType === 'control_pressure') {
            return $this->simulateControlPressure($attacker);
        }

        return $this->simulateIntelActivity($attacker);
    }

    /**
     * Explicit sabotage simulation for tests or manual usage.
     *
     * @return array<string, mixed>|null
     */
    public function simulateSabotage(Faction $attacker): ?array
    {
        $targetControl = CellControl::whereNotNull('controlling_faction_id')
            ->where('controlling_faction_id', '!=', $attacker->id)
            ->inRandomOrder()
            ->first();

        if (! $targetControl) {
            return null;
        }

        $beforeControl = (int) $targetControl->control_value;
        $defenderId = (int) $targetControl->controlling_faction_id;

        $targetControl->applyMissionImpact((int) $attacker->id, 'sabotage');
        $targetControl->refresh();

        /** @var IntelAlertService $alerts */
        $alerts = app(IntelAlertService::class);
        $createdAlert = $alerts->createSabotageAlert(
            (int) $targetControl->cell_id,
            0, // system / background
            (int) $attacker->id,
            $defenderId
        );

        return [
            'type' => 'sabotage',
            'attacker_faction_id' => (int) $attacker->id,
            'target_cell_id' => (int) $targetControl->cell_id,
            'before_control' => $beforeControl,
            'after_control' => (int) $targetControl->control_value,
            'alert_created' => $createdAlert !== null,
        ];
    }

    /**
     * Explicit control pressure simulation.
     *
     * @return array<string, mixed>|null
     */
    public function simulateControlPressure(Faction $attacker): ?array
    {
        $targetControl = CellControl::where(function ($q) use ($attacker) {
            $q->whereNull('controlling_faction_id')
                ->orWhere('controlling_faction_id', $attacker->id);
        })
            ->inRandomOrder()
            ->first();

        if (! $targetControl) {
            return null;
        }

        $beforeControl = (int) $targetControl->control_value;

        $targetControl->applyMissionImpact((int) $attacker->id, 'control');
        $targetControl->refresh();

        return [
            'type' => 'control_pressure',
            'attacker_faction_id' => (int) $attacker->id,
            'target_cell_id' => (int) $targetControl->cell_id,
            'before_control' => $beforeControl,
            'after_control' => (int) $targetControl->control_value,
            'alert_created' => false,
        ];
    }

    /**
     * Explicit intel activity simulation (no territorial change).
     *
     * @return array<string, mixed>|null
     */
    public function simulateIntelActivity(Faction $attacker): ?array
    {
        $targetControl = CellControl::whereNotNull('controlling_faction_id')
            ->where('controlling_faction_id', '!=', $attacker->id)
            ->inRandomOrder()
            ->first();

        if (! $targetControl) {
            return null;
        }

        $beforeControl = (int) $targetControl->control_value;
        $defenderId = (int) $targetControl->controlling_faction_id;

        /** @var IntelAlertService $alerts */
        $alerts = app(IntelAlertService::class);
        $createdAlert = $alerts->createIntelBreachAlert(
            (int) $targetControl->cell_id,
            0,
            (int) $attacker->id,
            $defenderId
        );

        $targetControl->refresh();

        return [
            'type' => 'intel_activity',
            'attacker_faction_id' => (int) $attacker->id,
            'target_cell_id' => (int) $targetControl->cell_id,
            'before_control' => $beforeControl,
            'after_control' => (int) $targetControl->control_value,
            'alert_created' => $createdAlert !== null,
        ];
    }

    private function pickRandomFaction(): ?Faction
    {
        $slugs = Factions::slugs();
        shuffle($slugs);

        foreach ($slugs as $slug) {
            $canonical = $slug;
            $legacy = Factions::toLegacyDbSlug($slug);

            $faction = Faction::whereIn('slug', [$canonical, $legacy])->first();
            if ($faction) {
                return $faction;
            }
        }

        return null;
    }
}

