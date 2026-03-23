<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CellControl extends Model
{
    protected $fillable = [
        'cell_id',
        'controlling_faction_id',
        'control_value',
        'last_action_at',
    ];

    public static function getOrCreateForCell(int $cellId): self
    {
        $existing = self::where('cell_id', $cellId)->first();

        if ($existing) {
            return $existing;
        }

        return self::create([
            'cell_id' => $cellId,
            'controlling_faction_id' => null,
            'control_value' => 0,
            'last_action_at' => null,
        ]);
    }

    public function getTerritoryStatus(): string
    {
        $control = (int) $this->control_value;

        if ($this->controlling_faction_id === null || $control <= 0) {
            return 'neutral';
        }

        if ($control > 0 && $control < 50) {
            return 'contested';
        }

        return 'controlled';
    }

    public function applyMissionImpact(?int $factionId, string $missionRole): self
    {
        if ($factionId === null) {
            return $this;
        }

        $currentFactionId = $this->controlling_faction_id;
        $currentControl = (int) $this->control_value;

        if ($missionRole === 'control') {
            if ($currentFactionId === null) {
                $this->controlling_faction_id = $factionId;
                $currentControl += 10;
            } elseif ($currentFactionId === $factionId) {
                $currentControl += 10;
            } else {
                $currentControl -= 10;
                if ($currentControl <= 0) {
                    $this->controlling_faction_id = $factionId;
                    $currentControl = 10;
                }
            }
        } elseif ($missionRole === 'sabotage') {
            if ($currentFactionId === null) {
                // no change
            } elseif ($currentFactionId === $factionId) {
                // no change
            } else {
                $currentControl -= 15;
                if ($currentControl <= 0) {
                    $this->controlling_faction_id = null;
                    $currentControl = 0;
                }
            }
        } elseif ($missionRole === 'intel') {
            // no territorial change
        }

        if ($currentControl < 0) {
            $currentControl = 0;
        } elseif ($currentControl > 100) {
            $currentControl = 100;
        }

        $this->control_value = $currentControl;
        $this->last_action_at = now();
        $this->save();

        return $this;
    }
}

