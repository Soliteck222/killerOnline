<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Date;

class AgentProfile extends Model
{
    protected $fillable = [
        'user_id',
        'faction_id',
        'codename',
        'alias',
        'level',
        'xp',
        'energy',
        'intel',
        'last_lat',
        'last_lng',
        'last_seen_at',
        'is_admin',
        'meta',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'updated_at' => 'datetime',
        'meta' => 'array',
    ];

    public function getFactionObjectivesAttribute(): array
    {
        $meta = is_array($this->meta) ? $this->meta : (json_decode($this->meta ?? '{}', true) ?: []);
        $objectives = $meta['faction_objectives'] ?? null;

        if (! is_array($objectives) || count($objectives) === 0) {
            $objectives = [[
                'id' => 'capture_cell',
                'title' => 'Consolidar presencia de facción',
                'description' => 'Interactúa con puntos de interés en territorio propio para reforzar la presencia de tu facción.',
                'progress' => 0,
                'target' => 5,
                'reward' => [
                    'credits' => 100,
                    'supplies' => 20,
                    'keys' => 0,
                    'scrap' => 0,
                ],
                'completed' => false,
            ]];
            $meta['faction_objectives'] = $objectives;
            $this->attributes['meta'] = json_encode($meta);
        }

        return $objectives;
    }

    public function completeFactionObjective(string $objectiveId): void
    {
        $meta = is_array($this->meta) ? $this->meta : (json_decode($this->meta ?? '{}', true) ?: []);
        $objectives = $meta['faction_objectives'] ?? [];

        if (! is_array($objectives) || count($objectives) === 0) {
            return;
        }

        $changed = false;
        foreach ($objectives as &$objective) {
            if (! is_array($objective) || ($objective['id'] ?? null) !== $objectiveId) {
                continue;
            }

            if (! empty($objective['completed'])) {
                continue;
            }

            $objective['progress'] = (int) ($objective['target'] ?? 1);
            $objective['completed'] = true;

            $reward = $objective['reward'] ?? [];
            if (is_array($reward) && ! empty($reward)) {
                $inventory = $meta['inventory'] ?? [];
                $inventory['credits'] = (int) ($inventory['credits'] ?? 0) + (int) ($reward['credits'] ?? 0);
                $inventory['supplies'] = (int) ($inventory['supplies'] ?? 0) + (int) ($reward['supplies'] ?? 0);
                $inventory['keys'] = (int) ($inventory['keys'] ?? 0) + (int) ($reward['keys'] ?? 0);
                $inventory['scrap'] = (int) ($inventory['scrap'] ?? 0) + (int) ($reward['scrap'] ?? 0);
                $meta['inventory'] = $inventory;

                $repReward = (int) ($reward['reputation'] ?? ($reward['rep'] ?? 0));
                if ($repReward > 0) {
                    $currentRep = (int) ($meta['faction_reputation'] ?? 0);
                    $meta['faction_reputation'] = $currentRep + $repReward;
                }
            }

            $changed = true;
            break;
        }
        unset($objective);

        if ($changed) {
            $meta['faction_objectives'] = $objectives;
            $this->meta = $meta;
            $this->save();
        }
    }

    public function getFactionReputationAttribute(): int
    {
        $meta = is_array($this->meta) ? $this->meta : (json_decode($this->meta ?? '{}', true) ?: []);
        return (int) ($meta['faction_reputation'] ?? 0);
    }

    public function setFactionReputationAttribute(int $value): void
    {
        $meta = is_array($this->meta) ? $this->meta : (json_decode($this->meta ?? '{}', true) ?: []);
        $meta['faction_reputation'] = max(0, (int) $value);
        $this->attributes['meta'] = json_encode($meta);
    }

    public function getFactionRankAttribute(): string
    {
        $rep = (int) $this->faction_reputation;

        if ($rep >= 100) {
            return 'Handler';
        }
        if ($rep >= 50) {
            return 'Specialist';
        }
        if ($rep >= 20) {
            return 'Operative';
        }

        return 'Recruit';
    }

    public function addFactionReputation(int $amount): self
    {
        $this->faction_reputation = (int) $this->faction_reputation + $amount;
        $this->save();

        return $this;
    }

    public function getMissionPointsAttribute(): int
    {
        $meta = is_array($this->meta) ? $this->meta : (json_decode($this->meta ?? '{}', true) ?: []);
        return (int) ($meta['mission_points'] ?? 0);
    }

    public function setMissionPointsAttribute(int $value): void
    {
        $meta = is_array($this->meta) ? $this->meta : (json_decode($this->meta ?? '{}', true) ?: []);
        $meta['mission_points'] = max(0, (int) $value);
        $this->attributes['meta'] = json_encode($meta);
    }

    public function addMissionPoints(int $amount): self
    {
        $this->mission_points = (int) $this->mission_points + $amount;
        $this->save();

        return $this;
    }

    public function getFactionBonusSummaryAttribute(): string
    {
        return match ((string) $this->faction_rank) {
            'Operative' => '+1 points on mission completion',
            'Specialist' => '+2 points on mission completion; +1 intel on intel-like POIs',
            'Handler' => '+3 points on mission completion; +2 intel on intel-like POIs; +1 rep on mission completion',
            default => 'No bonuses',
        };
    }

    public function getFactionUnlocksAttribute(): array
    {
        return match ((string) $this->faction_rank) {
            'Operative' => ['extra_scan_charge'],
            'Specialist' => ['extra_scan_charge', 'field_cache_request'],
            'Handler' => ['extra_scan_charge', 'field_cache_request', 'priority_ping'],
            default => [],
        };
    }

    public function getInventoryAttribute(): array
    {
        $meta = is_array($this->meta) ? $this->meta : (json_decode($this->meta ?? '{}', true) ?: []);
        $inventory = $meta['inventory'] ?? [];

        return [
            'credits' => (int) ($inventory['credits'] ?? 0),
            'supplies' => (int) ($inventory['supplies'] ?? 0),
            'keys' => (int) ($inventory['keys'] ?? 0),
            'scrap' => (int) ($inventory['scrap'] ?? 0),
        ];
    }

    public function setInventoryAttribute(array $value): void
    {
        $meta = is_array($this->meta) ? $this->meta : (json_decode($this->meta ?? '{}', true) ?: []);

        $meta['inventory'] = [
            'credits' => (int) ($value['credits'] ?? 0),
            'supplies' => (int) ($value['supplies'] ?? 0),
            'keys' => (int) ($value['keys'] ?? 0),
            'scrap' => (int) ($value['scrap'] ?? 0),
        ];

        $this->attributes['meta'] = json_encode($meta);
    }

    public function addXp(int $amount): self
    {
        $this->xp = (int) $this->xp + $amount;
        $this->level = (int) floor($this->xp / 100) + 1;
        $this->save();

        return $this;
    }

    public function consumeEnergy(int $amount): bool
    {
        $current = (int) $this->energy;

        if ($current < $amount) {
            return false;
        }

        $this->energy = $current - $amount;
        $this->save();

        return true;
    }

    public function rechargeEnergy(int $amount): self
    {
        $this->energy = min(100, (int) $this->energy + $amount);
        $this->save();

        return $this;
    }

    public function addIntel(int $amount): void
    {
        $this->intel = max(0, (int) $this->intel + $amount);
        $this->save();
    }

    public function consumeIntel(int $amount): bool
    {
        $current = (int) $this->intel;

        if ($current < $amount) {
            return false;
        }

        $this->intel = $current - $amount;
        $this->save();

        return true;
    }

    public function regenerateEnergy(): self
    {
        $currentEnergy = (int) $this->energy;

        if ($currentEnergy >= 100) {
            return $this;
        }

        $updatedAt = $this->updated_at;

        if (! $updatedAt) {
            return $this;
        }

        $now = Date::now();
        $minutesElapsed = $updatedAt->diffInMinutes($now);

        $regeneratedPoints = (int) floor($minutesElapsed / 5);

        if ($regeneratedPoints <= 0) {
            return $this;
        }

        $newEnergy = min(100, $currentEnergy + $regeneratedPoints);

        if ($newEnergy === $currentEnergy) {
            return $this;
        }

        $this->energy = $newEnergy;
        $this->save();

        return $this;
    }
}
