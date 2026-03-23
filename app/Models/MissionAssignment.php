<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\AgentProfile;
use App\Models\Mission;
use App\Models\CellControl;
use App\Models\Faction;
use App\Support\Factions;
use App\Services\MissionResolutionService;

class MissionAssignment extends Model
{
    private static function getFactionSlugForId(?int $factionId): ?string
    {
        if (! $factionId) {
            return null;
        }

        try {
            $faction = Faction::find($factionId);
        } catch (\Throwable $e) {
            \Log::error('Failed to load faction for response alert', [
                'faction_id' => $factionId,
                'exception' => $e->getMessage(),
            ]);

            return null;
        }

        if (! $faction) {
            return null;
        }

        return Factions::normalize($faction->slug);
    }

    public static function assignToUser(int $missionId, int $userId): self
    {
        $existing = self::where('mission_id', $missionId)
            ->where('user_id', $userId)
            ->first();

        if ($existing) {
            return $existing;
        }

        $assignment = new self();
        $assignment->mission_id = $missionId;
        $assignment->user_id = $userId;
        $assignment->status = 'assigned';
        $assignment->assigned_at = now();
        $assignment->save();

        return $assignment;
    }

    public function markAsCompleted(): self
    {
        $agentProfile = AgentProfile::where('user_id', $this->user_id)->first();
        $mission = Mission::find($this->mission_id);

        if ($agentProfile) {
            $canConsume = $agentProfile->consumeEnergy(10);

            if (! $canConsume) {
                throw new \RuntimeException('Not enough energy to complete mission.');
            }

            if ($mission) {
                $agentProfile->addXp((int) $mission->reward_xp);
                $role = 'neutral';
                if (! empty($mission->meta)) {
                    $meta = json_decode($mission->meta, true);
                    if (is_array($meta) && isset($meta['role']) && is_string($meta['role'])) {
                        $role = $meta['role'];
                    }
                }
                if ($role === 'intel') {
                    $agentProfile->addIntel(5);
                }
            }
        } elseif ($mission === null) {
            // no profile and no mission: nothing to do, just complete
        } else {
            // no profile but mission exists: allow completion without XP/energy
        }

        $this->status = 'completed';
        $this->completed_at = now();
        $this->save();

        if ($mission && $agentProfile) {
            /** @var MissionResolutionService $resolver */
            $resolver = app(MissionResolutionService::class);
            $resolver->resolve($this, $mission, $agentProfile);
        }

        if ($mission) {
            $mission->status = 'archived';
            $mission->save();
        }

        return $this;
    }
}

