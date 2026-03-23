<?php

namespace App\Services;

use App\Models\Cell;
use App\Models\CellVisit;
use App\Models\Mission;
use App\Models\MissionAssignment;
use App\Models\PointOfInterest;
use App\Models\AgentProfile;
use App\Models\CellControl;
use App\Models\WorldEvent;
use App\Models\Faction;
use App\Models\IntelAlert;
use App\Support\Factions;
use Illuminate\Support\Carbon;

class WorldScanner
{
    public function scan(int $userId, float $lat, float $lng, bool $recordVisit = false): array
    {
        $cell = Cell::getOrCreateFromLatLng($lat, $lng);

        $visited = CellVisit::where('user_id', $userId)
            ->where('cell_id', $cell->id)
            ->exists();

        if ($recordVisit && ! $visited) {
            CellVisit::recordVisit($userId, $lat, $lng, 200);
            $visited = true;
        }

        // Determinar facción del agente (si existe) para POIs y estilo
        $agentProfileForPois = AgentProfile::where('user_id', $userId)->first();
        $factionSlugForPois = null;
        $factionColorForPois = null;

        if ($agentProfileForPois && $agentProfileForPois->faction_id) {
            $factionForPois = Faction::find($agentProfileForPois->faction_id);

            if ($factionForPois) {
                $factionSlugForPois = Factions::normalize($factionForPois->slug);
                $factionColorForPois = $factionForPois->color;
            }
        }

        $pois = $cell->pois();

        // Determinar contexto territorial para POIs.
        $cellControlForPois = CellControl::getOrCreateForCell($cell->id);
        $profileForPois = $agentProfileForPois;
        $isFriendlyTerritoryForPois = $profileForPois
            && $cellControlForPois->controlling_faction_id
            && (int) $profileForPois->faction_id === (int) $cellControlForPois->controlling_faction_id
            && (int) $cellControlForPois->control_value >= 50;
        $isEnemyTerritoryForPois = $profileForPois
            && $cellControlForPois->controlling_faction_id
            && (int) $profileForPois->faction_id !== (int) $cellControlForPois->controlling_faction_id
            && (int) $cellControlForPois->control_value >= 50;

        // Si la celda no tiene POIs, crear uno procedural en la posición actual del jugador.
        if ($pois->count() === 0) {
            $poi = new PointOfInterest();
            $poi->cell_id = $cell->id;

            // Tipo base según contexto territorial.
            if ($isEnemyTerritoryForPois) {
                $poi->type = 'sabotage_point';
            } elseif ($isFriendlyTerritoryForPois) {
                $poi->type = 'secure_cache';
            } else {
                $poi->type = 'intel_drop';
            }

            // Nombre coherente con facción + tipo.
            if (Factions::equals($factionSlugForPois, Factions::UNIT57)) {
                $poi->name = 'Unit57 ' . ucfirst(str_replace('_', ' ', $poi->type)) . ' ' . $cell->id;
            } elseif (Factions::equals($factionSlugForPois, Factions::BLUE_VIPERS)) {
                $poi->name = 'Blue Vipers ' . ucfirst(str_replace('_', ' ', $poi->type)) . ' ' . $cell->id;
            } elseif (Factions::equals($factionSlugForPois, Factions::C3R)) {
                $poi->name = 'C3R ' . ucfirst(str_replace('_', ' ', $poi->type)) . ' ' . $cell->id;
            } else {
                $poi->name = 'Procedural ' . ucfirst(str_replace('_', ' ', $poi->type)) . ' ' . $cell->id;
            }

            $poi->slug = 'procedural-' . $poi->type . '-' . $cell->id;
            $poi->lat = $lat;
            $poi->lng = $lng;
            $poi->interaction_radius_m = 60;
            $poi->is_active = true;
            $poi->is_hidden = false;
            $poi->save();

            $pois = $cell->pois();
        }

        // Crear POI oculto procedural si aún no existe ninguno
        $hasHiddenPoi = PointOfInterest::where('cell_id', $cell->id)
            ->where('is_active', true)
            ->where('is_hidden', true)
            ->exists();

        if (! $hasHiddenPoi) {
            // Optional: hidden POI seeding should never break world-scan.
            try {
                $hiddenPoi = new PointOfInterest();
                $hiddenPoi->cell_id = $cell->id;
                if (Factions::equals($factionSlugForPois, Factions::UNIT57)) {
                    $hiddenPoi->name = 'Unit57 Secure Cache ' . $cell->id;
                } elseif (Factions::equals($factionSlugForPois, Factions::BLUE_VIPERS)) {
                    $hiddenPoi->name = 'Blue Vipers Shadow Cache ' . $cell->id;
                } elseif (Factions::equals($factionSlugForPois, Factions::C3R)) {
                    $hiddenPoi->name = 'C3R Black Cache ' . $cell->id;
                } else {
                    $hiddenPoi->name = 'Hidden Cache ' . $cell->id;
                }
                $hiddenPoi->slug = 'hidden-cache-' . $cell->id;
                $hiddenPoi->type = 'hidden_cache';
                $hiddenPoi->lat = $lat;
                $hiddenPoi->lng = $lng;
                $hiddenPoi->interaction_radius_m = 40;
                $hiddenPoi->is_active = true;
                $hiddenPoi->is_hidden = true;
                $hiddenPoi->save();
            } catch (\Throwable $e) {
                \Log::error('WorldScanner: failed to seed hidden POI', [
                    'cell_id' => $cell->id,
                    'exception' => $e->getMessage(),
                ]);
            }
        }

        // Calcular POIs en rango con la colección actual
        $nearby = [];
        foreach ($pois as $poi) {
            if ($poi->isWithinRange($lat, $lng)) {
                $poiRole = $poi->getContextualRole($isEnemyTerritoryForPois, $isFriendlyTerritoryForPois);
                $nearby[] = [
                    'id' => $poi->id,
                    'name' => $poi->name,
                    'type' => $poi->type,
                    'poi_role' => $poiRole,
                    'radius' => $poi->interaction_radius_m,
                    'lat' => (float) $poi->lat,
                    'lng' => (float) $poi->lng,
                    'faction_slug' => $factionSlugForPois,
                    'faction_color' => $factionColorForPois,
                ];
            }
        }

        // Si no hay POIs en rango, intentar corregir un POI procedural antiguo de esta celda
        if (count($nearby) === 0) {
            $proceduralPoi = PointOfInterest::where('cell_id', $cell->id)
                ->where('slug', 'procedural-drop-' . $cell->id)
                ->first();

            if ($proceduralPoi) {
                $proceduralPoi->lat = $lat;
                $proceduralPoi->lng = $lng;
                $proceduralPoi->save();

                $pois = $cell->pois();
                $nearby = [];

                foreach ($pois as $poi) {
                    if ($poi->isWithinRange($lat, $lng)) {
                        $poiRole = $poi->getContextualRole($isEnemyTerritoryForPois, $isFriendlyTerritoryForPois);
                        $nearby[] = [
                            'id' => $poi->id,
                            'name' => $poi->name,
                            'type' => $poi->type,
                            'poi_role' => $poiRole,
                            'radius' => $poi->interaction_radius_m,
                            'lat' => (float) $poi->lat,
                            'lng' => (float) $poi->lng,
                            'faction_slug' => $factionSlugForPois,
                            'faction_color' => $factionColorForPois,
                        ];
                    }
                }
            }
        }

        // Misiones activas relevantes para la celda actual o celdas legacy equivalentes.
        $candidateMissionCellIds = [$cell->id];
        $extraMissionCellIds = Cell::where('size_m', $cell->size_m)
            ->where('min_lat', '<=', $lat)
            ->where('max_lat', '>=', $lat)
            ->where('min_lng', '<=', $lng)
            ->where('max_lng', '>=', $lng)
            ->pluck('id')
            ->all();
        $candidateMissionCellIds = array_values(array_unique(array_merge($candidateMissionCellIds, $extraMissionCellIds)));

        $missionsQuery = Mission::where('status', 'active')
            ->where(function ($query) use ($candidateMissionCellIds) {
                $query->whereIn('origin_cell_id', $candidateMissionCellIds)
                    ->orWhereIn('target_cell_id', $candidateMissionCellIds);
            });

        $missionsCollection = $missionsQuery->get();

        // Caducidad básica de misiones procedurales no asignadas.
        if ($missionsCollection->count() > 0) {
            $now = Carbon::now();
            $expiryMinutes = 15;
            $contextForProcedural = 'neutral';
            $cellControlForProcedural = CellControl::getOrCreateForCell($cell->id);

            $profileForProcedural = AgentProfile::where('user_id', $userId)->first();
            $friendlyProc = $profileForProcedural
                && $cellControlForProcedural->controlling_faction_id
                && (int) $profileForProcedural->faction_id === (int) $cellControlForProcedural->controlling_faction_id
                && (int) $cellControlForProcedural->control_value >= 50;
            $enemyProc = $profileForProcedural
                && $cellControlForProcedural->controlling_faction_id
                && (int) $profileForProcedural->faction_id !== (int) $cellControlForProcedural->controlling_faction_id
                && (int) $cellControlForProcedural->control_value >= 50;

            if ($enemyProc) {
                $contextForProcedural = 'enemy';
            } elseif ($friendlyProc) {
                $contextForProcedural = 'own';
            } elseif ($cellControlForProcedural->getTerritoryStatus() === 'neutral') {
                $contextForProcedural = 'neutral';
            }

            $anyArchived = false;

            foreach ($missionsCollection as $missionForExpiry) {
                if ($missionForExpiry->status !== 'active') {
                    continue;
                }

                if (empty($missionForExpiry->meta)) {
                    continue;
                }

                $meta = json_decode($missionForExpiry->meta, true);
                if (! is_array($meta)) {
                    continue;
                }

                if (($meta['procedural'] ?? false) !== true) {
                    continue;
                }

                // No caducar misiones ya asignadas ni de respuesta defensiva.
                $hasAssignment = MissionAssignment::where('mission_id', $missionForExpiry->id)
                    ->exists();
                if ($hasAssignment) {
                    continue;
                }
                if (($meta['response_alert'] ?? false) === true) {
                    continue;
                }

                $generatedAt = null;
                if (! empty($meta['generated_at'])) {
                    try {
                        $generatedAt = Carbon::parse($meta['generated_at']);
                    } catch (\Throwable $e) {
                        $generatedAt = null;
                    }
                }

                if (! $generatedAt && $missionForExpiry->created_at) {
                    $generatedAt = $missionForExpiry->created_at;
                }

                $isExpiredByTime = $generatedAt
                    ? $generatedAt->lt($now->copy()->subMinutes($expiryMinutes))
                    : false;

                $storedContext = $meta['procedural_context'] ?? null;
                $contextChanged = $storedContext !== null && $storedContext !== $contextForProcedural;

                if ($isExpiredByTime || $contextChanged) {
                    $missionForExpiry->status = 'archived';
                    $missionForExpiry->save();
                    $anyArchived = true;
                }
            }

            if ($anyArchived) {
                $missionsCollection = $missionsQuery->get();
            }
        }

        // Caducidad de misiones generadas por intel ping (temporales).
        if ($missionsCollection->count() > 0) {
            $now = Carbon::now();
            $anyArchivedPing = false;

            foreach ($missionsCollection as $missionForPing) {
                if ($missionForPing->status !== 'active') {
                    continue;
                }

                if (empty($missionForPing->meta)) {
                    continue;
                }

                $meta = json_decode($missionForPing->meta, true);
                if (! is_array($meta)) {
                    continue;
                }

                if (($meta['intel_ping_generated'] ?? false) !== true) {
                    continue;
                }

                // No caducar misiones ya asignadas.
                $hasAssignment = MissionAssignment::where('mission_id', $missionForPing->id)
                    ->exists();
                if ($hasAssignment) {
                    continue;
                }

                $expiresAt = null;
                if (! empty($meta['intel_ping_expires_at'])) {
                    try {
                        $expiresAt = Carbon::parse($meta['intel_ping_expires_at']);
                    } catch (\Throwable $e) {
                        $expiresAt = null;
                    }
                }

                if ($expiresAt && $expiresAt->isPast()) {
                    $missionForPing->status = 'archived';
                    $missionForPing->save();
                    $anyArchivedPing = true;
                }
            }

            if ($anyArchivedPing) {
                $missionsCollection = $missionsQuery->get();
            }
        }

        // Generar misión contextual breve ligada a Intel Ping si aplica.
        // Esto se ejecuta más abajo, cuando ya tenemos $agentProfile, $factionId e intel_ping_result.

        if ($missionsCollection->count() === 0) {
            $firstPoi = $cell->pois()->first();

            if ($firstPoi) {
                $mission = new Mission();

                // Determinar facción del agente (si existe) para personalizar la misión
                $factionSlug = null;
                $profileForMissions = AgentProfile::where('user_id', $userId)->first();

                if ($profileForMissions && $profileForMissions->faction_id) {
                    $factionForMissions = Faction::find($profileForMissions->faction_id);

                    if ($factionForMissions) {
                        $factionSlug = Factions::normalize($factionForMissions->slug);
                    }
                }

                $missionRole = 'neutral';
                if (Factions::equals($factionSlug, Factions::UNIT57)) {
                    $missionRole = 'control';
                } elseif (Factions::equals($factionSlug, Factions::BLUE_VIPERS)) {
                    $missionRole = 'intel';
                } elseif (Factions::equals($factionSlug, Factions::C3R)) {
                    $missionRole = 'sabotage';
                }

                // Contexto territorial simple para ajustar tipo de misión.
                $controlForMissions = CellControl::getOrCreateForCell($cell->id);
                $territoryStatusForMissions = $controlForMissions->getTerritoryStatus();
                $isFriendlyTerritoryForMissions = $profileForMissions
                    && $controlForMissions->controlling_faction_id
                    && (int) $profileForMissions->faction_id === (int) $controlForMissions->controlling_faction_id
                    && (int) $controlForMissions->control_value >= 50;
                $isEnemyTerritoryForMissions = $profileForMissions
                    && $controlForMissions->controlling_faction_id
                    && (int) $profileForMissions->faction_id !== (int) $controlForMissions->controlling_faction_id
                    && (int) $controlForMissions->control_value >= 50;

                $prefixes = null;
                if (Factions::equals($factionSlug, Factions::UNIT57)) {
                    $prefixes = ['Secure', 'Control', 'Stabilize'];
                } elseif (Factions::equals($factionSlug, Factions::BLUE_VIPERS)) {
                    $prefixes = ['Shadow', 'Intercept', 'Extract'];
                } elseif (Factions::equals($factionSlug, Factions::C3R)) {
                    $prefixes = ['Disrupt', 'Breach', 'Sabotage'];
                }

                $variant = $cell->id % 3;
                if ($variant === 0) {
                    $mission->title = 'Scan Sector ' . $cell->id;
                    $mission->briefing = 'Explora la zona y confirma actividad en el punto de interés local.';
                    $mission->type = 'scout';
                    $mission->reward_xp = 50;
                    $mission->reward_points = 10;
                } elseif ($variant === 1) {
                    $mission->title = 'Collect Intel ' . $cell->id;
                    $mission->briefing = 'Recoge información del entorno y transmite un informe de campo.';
                    $mission->type = 'intel';
                    $mission->reward_xp = 70;
                    $mission->reward_points = 15;
                } else {
                    $mission->title = 'Deliver Package ' . $cell->id;
                    $mission->briefing = 'Asegura el punto y simula una entrega discreta en la zona.';
                    $mission->type = 'deliver';
                    $mission->reward_xp = 90;
                    $mission->reward_points = 20;
                }

                // Ajustar título, briefing, tipo y recompensas según la facción
                if ($prefixes !== null) {
                    $prefixIndex = $cell->id % count($prefixes);
                    $prefix = $prefixes[$prefixIndex];

                    if ($mission->type === 'scout') {
                        $mission->title = $prefix . ' Sector ' . $cell->id;

                        if (Factions::equals($factionSlug, Factions::UNIT57)) {
                            $mission->briefing = 'Asegura presencia en el sector, mantén el control visual y reporta cualquier actividad anómala.';
                        } elseif (Factions::equals($factionSlug, Factions::BLUE_VIPERS)) {
                            $mission->briefing = 'Muévete en silencio por el sector, detecta rutas y patrones sin ser detectado.';
                        } elseif (Factions::equals($factionSlug, Factions::C3R)) {
                            $mission->briefing = 'Entra en el sector, identifica puntos vulnerables y prepara el terreno para operaciones irregulares.';
                        }
                    } elseif ($mission->type === 'intel') {
                        $mission->title = $prefix . ' Intel ' . $cell->id;

                        if (Factions::equals($factionSlug, Factions::UNIT57)) {
                            $mission->briefing = 'Controla el área y asegura el flujo de información relevante desde este punto.';
                        } elseif (Factions::equals($factionSlug, Factions::BLUE_VIPERS)) {
                            $mission->briefing = 'Recoge inteligencia sin ser visto, intercepta señales y registra patrones de movimiento.';
                        } elseif (Factions::equals($factionSlug, Factions::C3R)) {
                            $mission->briefing = 'Obtén datos sensibles aprovechando el caos local y la falta de estructura enemiga.';
                        }
                    } elseif ($mission->type === 'deliver') {
                        $mission->title = $prefix . ' Delivery ' . $cell->id;

                        if (Factions::equals($factionSlug, Factions::UNIT57)) {
                            $mission->briefing = 'Asegura la ruta y garantiza que el paquete llegue manteniendo control del perímetro.';
                        } elseif (Factions::equals($factionSlug, Factions::BLUE_VIPERS)) {
                            $mission->briefing = 'Realiza la entrega sin dejar rastro, evitando exposición directa y huellas digitales.';
                        } elseif (Factions::equals($factionSlug, Factions::C3R)) {
                            $mission->briefing = 'Utiliza la entrega como tapadera para desestabilizar activos y rutas enemigas.';
                        }
                    }

                    // Ajustar tipo y recompensas específicas por facción y variante base
                    if (Factions::equals($factionSlug, Factions::UNIT57)) {
                        if ($variant === 0) {
                            $mission->type = 'secure';
                            $mission->reward_xp = 60;
                            $mission->reward_points = 12;
                        } elseif ($variant === 1) {
                            $mission->type = 'control-intel';
                            $mission->reward_xp = 80;
                            $mission->reward_points = 18;
                        } else {
                            $mission->type = 'stabilize-delivery';
                            $mission->reward_xp = 100;
                            $mission->reward_points = 24;
                        }
                    } elseif (Factions::equals($factionSlug, Factions::BLUE_VIPERS)) {
                        if ($variant === 0) {
                            $mission->type = 'shadow';
                            $mission->reward_xp = 60;
                            $mission->reward_points = 12;
                        } elseif ($variant === 1) {
                            $mission->type = 'extract-intel';
                            $mission->reward_xp = 85;
                            $mission->reward_points = 18;
                        } else {
                            $mission->type = 'intercept-delivery';
                            $mission->reward_xp = 105;
                            $mission->reward_points = 24;
                        }
                    } elseif (Factions::equals($factionSlug, Factions::C3R)) {
                        if ($variant === 0) {
                            $mission->title = 'Disrupt Sector ' . $cell->id;
                            $mission->type = 'disrupt';
                            $missionRole = 'sabotage';
                            $mission->reward_xp = 70;
                            $mission->reward_points = 14;
                            $mission->briefing = 'Desestabiliza la presencia enemiga en el sector, degradando su capacidad de respuesta y coordinación local.';
                        } elseif ($variant === 1) {
                            $mission->title = 'Breach Intel ' . $cell->id;
                            $mission->type = 'breach-intel';
                            $missionRole = 'intel';
                            $mission->reward_xp = 90;
                            $mission->reward_points = 20;
                            $mission->briefing = 'Infiltra las redes enemigas y obtén datos sensibles sin revelar la fuente de la intrusión.';
                        } else {
                            $mission->title = 'Sabotage Delivery ' . $cell->id;
                            $mission->type = 'sabotage-delivery';
                            $missionRole = 'sabotage';
                            $mission->reward_xp = 110;
                            $mission->reward_points = 26;
                            $mission->briefing = 'Interrumpe rutas y activos críticos, provocando retrasos y pérdidas logísticas en el enemigo.';
                        }
                    }
                }

                // Ajustar tipo según contexto territorial (capa ligera de coherencia).
                if ($isEnemyTerritoryForMissions) {
                    if ($missionRole === 'sabotage' && strpos($mission->type, 'sabotage') === false) {
                        $mission->type = 'sabotage';
                    } elseif ($missionRole === 'intel' && strpos($mission->type, 'intel') === false) {
                        $mission->type = 'intel-breach';
                    } elseif ($missionRole === 'control' && strpos($mission->type, 'secure') === false) {
                        $mission->type = 'secure';
                    }
                } elseif ($isFriendlyTerritoryForMissions) {
                    if ($missionRole === 'control' && strpos($mission->type, 'secure') === false) {
                        $mission->type = 'secure';
                    } elseif ($missionRole === 'intel' && strpos($mission->type, 'intel') === false) {
                        $mission->type = 'control-intel';
                    }
                } elseif ($territoryStatusForMissions === 'neutral') {
                    if ($missionRole === 'control' && strpos($mission->type, 'secure') === false) {
                        $mission->type = 'secure';
                    }
                }

                // Actualizar meta con el rol de misión y datos procedurales
                $existingMeta = [];
                if (! empty($mission->meta)) {
                    $decoded = json_decode($mission->meta, true);
                    if (is_array($decoded)) {
                        $existingMeta = $decoded;
                    }
                }
                $existingMeta['role'] = $missionRole;
                // Marcar misión procedural generada por world-scan.
                $existingMeta['procedural'] = true;
                $existingMeta['procedural_context'] = $isEnemyTerritoryForMissions
                    ? 'enemy'
                    : ($isFriendlyTerritoryForMissions ? 'own' : ($territoryStatusForMissions === 'neutral' ? 'neutral' : 'unknown'));
                $existingMeta['generated_for_faction_slug'] = $factionSlug;
                $existingMeta['generated_at'] = Carbon::now()->toIso8601String();
                $mission->meta = json_encode($existingMeta);

                $mission->status = 'active';
                $mission->origin_cell_id = $cell->id;
                $mission->target_cell_id = $cell->id;
                $mission->poi_id = $firstPoi->id;
                $mission->save();

                $missionsCollection = $missionsQuery->get();
            }
        }

        $missions = [];
        foreach ($missionsCollection as $mission) {
            $assignment = MissionAssignment::where('mission_id', $mission->id)
                ->where('user_id', $userId)
                ->first();

            $metaArray = [];
            if (! empty($mission->meta)) {
                $decodedMeta = json_decode($mission->meta, true);
                if (is_array($decodedMeta)) {
                    $metaArray = $decodedMeta;
                }
            }

            $missions[] = [
                'id' => $mission->id,
                'title' => $mission->title,
                'type' => $mission->type,
                'mission_role' => $metaArray['role'] ?? null,
                'is_special' => ($metaArray['special'] ?? false) === true,
                'is_response_alert' => ($metaArray['response_alert'] ?? false) === true,
                'status' => $mission->status,
                'reward_xp' => $mission->reward_xp,
                'reward_points' => $mission->reward_points,
                'poi_id' => $mission->poi_id,
                'assignment_id' => $assignment ? $assignment->id : null,
                'assignment_status' => $assignment ? $assignment->status : null,
            ];
        }

        $agentProfile = AgentProfile::where('user_id', $userId)->first();

        if ($agentProfile) {
            $agentProfile->regenerateEnergy();
        }

        $factionId = null;
        $factionName = null;
        $factionSlug = null;
        $factionColor = null;

        if ($agentProfile && $agentProfile->faction_id) {
            $faction = Faction::find($agentProfile->faction_id);

            if ($faction) {
                $factionId = $faction->id;
                $factionName = $faction->name;
                $factionSlug = Factions::normalize($faction->slug);
                $factionColor = $faction->color;
            }
        }

        $cellControl = CellControl::getOrCreateForCell($cell->id);

        $isFriendlyControlled = false;
        if ($agentProfile && $cellControl->controlling_faction_id !== null
            && $agentProfile->faction_id === $cellControl->controlling_faction_id
            && (int) $cellControl->control_value >= 50) {
            $isFriendlyControlled = true;
            $agentProfile->rechargeEnergy(1);
        }

        $territoryFactionId = $cellControl->controlling_faction_id;
        $territoryFactionName = null;
        $territoryFactionSlug = null;
        $territoryFactionColor = null;

        if ($territoryFactionId) {
            $territoryFaction = Faction::find($territoryFactionId);

            if ($territoryFaction) {
                $territoryFactionName = $territoryFaction->name;
                $territoryFactionSlug = Factions::normalize($territoryFaction->slug);
                $territoryFactionColor = $territoryFaction->color;
            }
        }

        $intelAlerts = [];
        $latestHostileAlert = null;
        // Optional: intel alerts must not break world-scan.
        try {
            $allAlerts = IntelAlert::where('cell_id', $cell->id)
                ->whereNull('resolved_at')
                ->orderByDesc('created_at')
                ->get();

            // Deduplicate visible alerts: keep most recent per (type + attacker + target) trio.
            $seenKeys = [];
            $alerts = [];
            foreach ($allAlerts as $alert) {
                $key = implode(':', [
                    $alert->alert_type,
                    (int) $alert->triggering_faction_id,
                    (int) $alert->target_faction_id,
                ]);

                if (isset($seenKeys[$key])) {
                    continue;
                }

                $seenKeys[$key] = true;
                $alerts[] = $alert;

                if (count($alerts) >= 5) {
                    break;
                }
            }

            foreach ($alerts as $alert) {
                $intelAlerts[] = [
                    'id' => $alert->id,
                    'alert_type' => $alert->alert_type,
                    'description' => $alert->description,
                    'triggering_faction_id' => (int) $alert->triggering_faction_id,
                    'target_faction_id' => (int) $alert->target_faction_id,
                    'created_at' => $alert->created_at ? $alert->created_at->toIso8601String() : null,
                ];
            }

            if ($agentProfile && $agentProfile->faction_id) {
                $latestHostileAlert = collect($alerts)
                    ->filter(function (IntelAlert $alert) use ($agentProfile) {
                        return (int) $alert->target_faction_id === (int) $agentProfile->faction_id;
                    })
                    ->sortByDesc('created_at')
                    ->first();
            }
        } catch (\Throwable $e) {
            \Log::error('WorldScanner: failed to load intel alerts', [
                'cell_id' => $cell->id,
                'exception' => $e->getMessage(),
            ]);
        }

        // Tactical intel (optional, must never break scan)
        $tacticalIntel = [
            'enemy_territory' => false,
            'weakness_level' => 'none',
            'recommended_action' => null,
            'recent_hostile_alert' => false,
            'recent_hostile_alert_type' => null,
        ];

        try {
            $agentFactionId = $agentProfile && $agentProfile->faction_id ? (int) $agentProfile->faction_id : null;
            $controllerFactionId = $territoryFactionId ? (int) $territoryFactionId : null;
            $controlValue = (int) $cellControl->control_value;

            $enemyTerritory = false;
            if ($agentFactionId !== null && $controllerFactionId !== null
                && $agentFactionId !== $controllerFactionId
                && $controlValue >= 50) {
                $enemyTerritory = true;
            }

            $weakness = 'none';
            if ($enemyTerritory) {
                if ($controlValue >= 50 && $controlValue <= 59) {
                    $weakness = 'high';
                } elseif ($controlValue >= 60 && $controlValue <= 74) {
                    $weakness = 'medium';
                } elseif ($controlValue >= 75) {
                    $weakness = 'low';
                }
            }

            $recommendedAction = null;
            if ($enemyTerritory) {
                if ($weakness === 'high') {
                    $recommendedAction = 'Sabotage';
                } elseif ($weakness === 'medium') {
                    $recommendedAction = 'Intel Breach';
                } elseif ($weakness === 'low') {
                    $recommendedAction = 'Avoid direct action';
                }
            } elseif ($latestHostileAlert && $agentFactionId !== null) {
                $recommendedAction = 'Defend Cell';
            }

            $recentHostile = false;
            $recentHostileType = null;
            if ($latestHostileAlert && $agentFactionId !== null
                && (int) $latestHostileAlert->target_faction_id === $agentFactionId) {
                $recentHostile = true;
                $recentHostileType = $latestHostileAlert->alert_type;
            }

            $tacticalIntel = [
                'enemy_territory' => $enemyTerritory,
                'weakness_level' => $weakness,
                'recommended_action' => $recommendedAction,
                'recent_hostile_alert' => $recentHostile,
                'recent_hostile_alert_type' => $recentHostileType,
            ];
        } catch (\Throwable $e) {
            \Log::error('WorldScanner: failed to compute tactical intel', [
                'cell_id' => $cell->id,
                'exception' => $e->getMessage(),
            ]);
        }

        // Global faction war overview (optional, must never break scan)
        $factionWarOverview = [];
        try {
            $factions = Faction::all();

            foreach ($factions as $fwFaction) {
                $fid = (int) $fwFaction->id;

                $controlledCells = CellControl::where('controlling_faction_id', $fid)
                    ->where('control_value', '>=', 50)
                    ->count();

                $contestedCells = CellControl::where('controlling_faction_id', $fid)
                    ->where('control_value', '>', 0)
                    ->where('control_value', '<', 50)
                    ->count();

                $totalControlValue = (int) CellControl::where('controlling_faction_id', $fid)
                    ->sum('control_value');

                $activeAlerts = IntelAlert::whereNull('resolved_at')
                    ->where(function ($q) use ($fid) {
                        $q->where('triggering_faction_id', $fid)
                            ->orWhere('target_faction_id', $fid);
                    })
                    ->count();

                $factionWarOverview[] = [
                    'faction_id' => $fid,
                    'faction_slug' => Factions::normalize($fwFaction->slug),
                    'faction_name' => $fwFaction->name,
                    'controlled_cells' => (int) $controlledCells,
                    'contested_cells' => (int) $contestedCells,
                    'total_control_value' => $totalControlValue,
                    'active_alerts' => (int) $activeAlerts,
                ];
            }
        } catch (\Throwable $e) {
            \Log::error('WorldScanner: failed to compute faction war overview', [
                'exception' => $e->getMessage(),
            ]);
        }

        // Nearby cells in local grid (3x3 around current cell).
        $nearbyCells = [];
        try {
            if ($cell->grid_x !== null && $cell->grid_y !== null && $cell->size_m !== null) {
                $baseGridX = (int) $cell->grid_x;
                $baseGridY = (int) $cell->grid_y;
                $latStep = (float) $cell->max_lat - (float) $cell->min_lat;
                $lngStep = (float) $cell->max_lng - (float) $cell->min_lng;

                for ($gx = $baseGridX - 1; $gx <= $baseGridX + 1; $gx++) {
                    for ($gy = $baseGridY - 1; $gy <= $baseGridY + 1; $gy++) {
                        $neighbor = Cell::where('size_m', $cell->size_m)
                            ->where('grid_x', $gx)
                            ->where('grid_y', $gy)
                            ->first();

                        $existsInDb = $neighbor !== null;
                        $cellIdValue = $existsInDb ? $neighbor->id : null;

                        $isVisited = false;
                        if ($existsInDb) {
                            $centerLat = (float) $neighbor->center_lat;
                            $centerLng = (float) $neighbor->center_lng;
                            $neighborControl = CellControl::getOrCreateForCell($neighbor->id);

                            $controllerId = $neighborControl->controlling_faction_id;
                            $controllerSlug = null;
                            $controllerName = null;

                            if ($controllerId) {
                                $controllerFaction = Faction::find($controllerId);
                                if ($controllerFaction) {
                                    $controllerSlug = Factions::normalize($controllerFaction->slug);
                                    $controllerName = $controllerFaction->name;
                                }
                            }

                            $controlValue = (int) $neighborControl->control_value;
                            $territoryStatus = $neighborControl->getTerritoryStatus();

                            // Visitas por usuario para esta celda.
                            $isVisited = CellVisit::where('user_id', $userId)
                                ->where('cell_id', $neighbor->id)
                                ->exists();
                        } else {
                            // No crear celdas nuevas aquí: solo estimar el centro del grid.
                            $deltaX = $gx - $baseGridX;
                            $deltaY = $gy - $baseGridY;
                            $centerLat = (float) $cell->center_lat + $latStep * $deltaY;
                            $centerLng = (float) $cell->center_lng + $lngStep * $deltaX;

                            $controllerId = null;
                            $controllerSlug = null;
                            $controllerName = null;
                            $controlValue = 0;
                            $territoryStatus = 'unknown';
                        }

                        // Visibilidad básica.
                        $visibilityState = 'unknown';
                        if ($existsInDb && $cellIdValue === $cell->id) {
                            $visibilityState = 'current';
                        } elseif ($isVisited) {
                            $visibilityState = 'visited';
                        } else {
                            $visibilityState = 'discovered';
                        }

                        $nearbyCells[] = [
                            'cell_id' => $cellIdValue,
                            'grid_x' => $gx,
                            'grid_y' => $gy,
                            'center_lat' => $centerLat,
                            'center_lng' => $centerLng,
                            'exists_in_db' => $existsInDb,
                            'visibility_state' => $visibilityState,
                            'is_visited' => $isVisited,
                            'is_discovered' => $visibilityState === 'discovered',
                            'controlling_faction_id' => $controllerId,
                            'controlling_faction_slug' => $controllerSlug,
                            'controlling_faction_name' => $controllerName,
                            'control_value' => $controlValue,
                            'territory_status' => $territoryStatus,
                            'is_current_cell' => $existsInDb && $cellIdValue === $cell->id,
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            \Log::error('WorldScanner: failed to compute nearby cells', [
                'cell_id' => $cell->id,
                'exception' => $e->getMessage(),
            ]);
        }

        // Intel ping result (si existe estado temporal).
        $intelPingResult = [
            'active' => false,
            'expires_at' => null,
            'highlighted_cells' => [],
        ];

        if ($agentProfile) {
            $meta = is_array($agentProfile->meta) ? $agentProfile->meta : (json_decode($agentProfile->meta ?? '{}', true) ?: []);
            $ping = $meta['intel_ping'] ?? null;

            if (is_array($ping) && ! empty($ping['expires_at'])) {
                try {
                    $expiresAt = Carbon::parse($ping['expires_at']);
                    if ($expiresAt->isFuture()) {
                        $intelPingResult['active'] = true;
                        $intelPingResult['expires_at'] = $expiresAt->toIso8601String();

                        foreach ($nearbyCells as $nc) {
                            $reason = null;

                            if (! empty($nc['controlling_faction_id']) && (int) $nc['control_value'] >= 50 && $factionId && (int) $nc['controlling_faction_id'] !== (int) $factionId) {
                                $reason = 'enemy_control';
                            } elseif ((int) $nc['control_value'] > 0 && (int) $nc['control_value'] < 50) {
                                $reason = 'weak_control';
                            }

                            if (! $reason && ! empty($intelAlerts)) {
                                foreach ($intelAlerts as $alert) {
                                    if (! empty($alert['cell_id']) && (int) $alert['cell_id'] === (int) ($nc['cell_id'] ?? 0)) {
                                        $reason = 'hostile_alert';
                                        break;
                                    }
                                }
                            }

                            if (! $reason && $nc['territory_status'] === 'unknown') {
                                $reason = 'unknown_signal';
                            }

                            if (! $reason) {
                                continue;
                            }

                            $intelPingResult['highlighted_cells'][] = [
                                'cell_id' => $nc['cell_id'],
                                'grid_x' => $nc['grid_x'],
                                'grid_y' => $nc['grid_y'],
                                'reason' => $reason,
                                'summary' => match ($reason) {
                                    'enemy_control' => 'Enemy control detected nearby.',
                                    'weak_control' => 'Control is weak and unstable.',
                                    'hostile_alert' => 'Recent hostile activity detected.',
                                    'unknown_signal' => 'Unknown signals detected.',
                                    default => 'Intel ping detected activity.',
                                },
                            ];
                        }
                    }
                } catch (\Throwable $e) {
                    // Ignorar errores de parseo.
                }
            }
        }

        // Generar misión contextual breve ligada a Intel Ping si aplica.
        if ($agentProfile && $intelPingResult['active'] && ! empty($intelPingResult['highlighted_cells'])) {
            $intelPingTargetCellId = null;
            $intelPingReason = null;

            foreach ($intelPingResult['highlighted_cells'] as $target) {
                if (! isset($target['cell_id']) || $target['cell_id'] === null) {
                    continue;
                }
                $intelPingTargetCellId = (int) $target['cell_id'];
                $intelPingReason = $target['reason'] ?? null;
                if ($intelPingReason !== null) {
                    break;
                }
            }

            if ($intelPingTargetCellId !== null && $intelPingReason !== null) {
                // Evitar duplicar misión equivalente.
                $existingPingMission = Mission::where('status', 'active')
                    ->where('origin_cell_id', $intelPingTargetCellId)
                    ->get()
                    ->first(function (Mission $m) use ($intelPingReason) {
                        if (empty($m->meta)) {
                            return false;
                        }
                        $meta = json_decode($m->meta, true);
                        if (! is_array($meta)) {
                            return false;
                        }
                        return ($meta['intel_ping_generated'] ?? false) === true
                            && ($meta['intel_ping_reason'] ?? null) === $intelPingReason;
                    });

                if (! $existingPingMission) {
                    $mission = new Mission();
                    $mission->status = 'active';
                    $mission->origin_cell_id = $intelPingTargetCellId;
                    $mission->target_cell_id = $intelPingTargetCellId;

                    // Tipo y texto según reason.
                    switch ($intelPingReason) {
                        case 'enemy_control':
                            $mission->type = 'intel-ping-recon';
                            $mission->title = 'Recon Enemy Cell ' . $intelPingTargetCellId;
                            $mission->briefing = 'Investigate enemy-controlled cell highlighted by intel ping and report vulnerabilities.';
                            break;
                        case 'weak_control':
                            $mission->type = 'intel-ping-secure';
                            $mission->title = 'Secure Weak Cell ' . $intelPingTargetCellId;
                            $mission->briefing = 'Apply pressure on this weakly controlled cell and help secure it for your faction.';
                            break;
                        case 'hostile_alert':
                            $mission->type = 'intel-ping-defend';
                            $mission->title = 'Defend Hotspot ' . $intelPingTargetCellId;
                            $mission->briefing = 'Hostile activity detected. Move to the hotspot and stabilize the situation.';
                            break;
                        case 'unknown_signal':
                        default:
                            $mission->type = 'intel-ping-scan';
                            $mission->title = 'Scan Sector ' . $intelPingTargetCellId;
                            $mission->briefing = 'Unknown signals detected. Perform a focused scan of the sector.';
                            break;
                    }

                    $mission->reward_xp = 40;
                    $mission->reward_points = 10;
                    $mission->meta = json_encode([
                        'intel_ping_generated' => true,
                        'intel_ping_reason' => $intelPingReason,
                        'intel_ping_expires_at' => $intelPingResult['expires_at']
                            ?? Carbon::now()->addMinute()->toIso8601String(),
                    ]);
                    $mission->save();
                }
            }
        }

        // World events (optional, must never break scan)
        $worldEvents = [];
        try {
            // Compatibilidad con celdas legacy creadas manualmente:
            // incluir cualquier celda que contenga las coordenadas actuales.
            $candidateCellIds = [$cell->id];
            $additionalCellIds = Cell::where('size_m', $cell->size_m)
                ->where('min_lat', '<=', $lat)
                ->where('max_lat', '>=', $lat)
                ->where('min_lng', '<=', $lng)
                ->where('max_lng', '>=', $lng)
                ->pluck('id')
                ->all();
            $candidateCellIds = array_values(array_unique(array_merge($candidateCellIds, $additionalCellIds)));

            $eventsQuery = WorldEvent::active()
                ->whereIn('cell_id', $candidateCellIds);

            $events = $eventsQuery->orderBy('expires_at', 'asc')->limit(5)->get();

            foreach ($events as $event) {
                $worldEvents[] = [
                    'id' => $event->id,
                    'event_type' => $event->event_type,
                    'title' => $event->title,
                    'description' => $event->description,
                    'cell_id' => $event->cell_id,
                    'status' => $event->status,
                    'starts_at' => $event->starts_at ? $event->starts_at->toIso8601String() : null,
                    'expires_at' => $event->expires_at ? $event->expires_at->toIso8601String() : null,
                    'reward_hint' => $event->reward_hint,
                ];
            }
        } catch (\Throwable $e) {
            \Log::error('WorldScanner: failed to load world events', [
                'cell_id' => $cell->id,
                'exception' => $e->getMessage(),
            ]);
        }

        // Timers y cooldowns del agente (vista agregada sobre meta).
        $agentTimers = [
            'intel_scan' => [
                'cooldown_active' => false,
                'remaining_seconds' => 0,
            ],
            'intel_ping' => [
                'active' => false,
                'expires_at' => null,
                'remaining_seconds' => 0,
            ],
            'poi_interactions' => [
                'active_count' => 0,
            ],
        ];

        if ($agentProfile) {
            $metaForTimers = is_array($agentProfile->meta) ? $agentProfile->meta : (json_decode($agentProfile->meta ?? '{}', true) ?: []);
            $nowForTimers = Carbon::now();

            // Intel scan cooldown (15s window, se expone como cooldown global).
            $intelScanMeta = $metaForTimers['intel_scan'] ?? [];
            if (is_array($intelScanMeta) && ! empty($intelScanMeta)) {
                $maxRemaining = 0;
                foreach ($intelScanMeta as $ts) {
                    try {
                        $last = Carbon::parse($ts);
                        $elapsed = $last->diffInSeconds($nowForTimers);
                        $remaining = max(0, 15 - $elapsed);
                        if ($remaining > $maxRemaining) {
                            $maxRemaining = $remaining;
                        }
                    } catch (\Throwable $e) {
                        // ignorar timestamps inválidos
                    }
                }
                if ($maxRemaining > 0) {
                    $agentTimers['intel_scan']['cooldown_active'] = true;
                    $agentTimers['intel_scan']['remaining_seconds'] = $maxRemaining;
                }
            }

            // Intel ping timers (ya tenemos intel_ping_result).
            if ($intelPingResult['active'] && ! empty($intelPingResult['expires_at'])) {
                try {
                    $expiresAt = Carbon::parse($intelPingResult['expires_at']);
                    $remaining = max(0, $nowForTimers->diffInSeconds($expiresAt, false));
                    $agentTimers['intel_ping']['active'] = true;
                    $agentTimers['intel_ping']['expires_at'] = $intelPingResult['expires_at'];
                    $agentTimers['intel_ping']['remaining_seconds'] = $remaining;
                } catch (\Throwable $e) {
                    // ignorar
                }
            }

            // POI interactions cooldowns (30s window, contar activos).
            $poiMeta = $metaForTimers['poi_interactions'] ?? [];
            if (is_array($poiMeta) && ! empty($poiMeta)) {
                $activeCount = 0;
                foreach ($poiMeta as $ts) {
                    try {
                        $last = Carbon::parse($ts);
                        $elapsed = $last->diffInSeconds($nowForTimers);
                        if ($elapsed < 30) {
                            $activeCount++;
                        }
                    } catch (\Throwable $e) {
                        // ignorar
                    }
                }
                $agentTimers['poi_interactions']['active_count'] = $activeCount;
            }
        }

        return [
            'cell_id' => $cell->id,
            'pois_total' => $pois->count(),
            'pois_in_range' => $nearby,
            'missions_total' => count($missions),
            'missions' => $missions,
            'visited' => $visited,
            'intel_alerts' => $intelAlerts,
            'tactical_intel' => $tacticalIntel,
            'nearby_cells' => $nearbyCells,
            'intel_ping_result' => $intelPingResult,
            'agent_timers' => $agentTimers,
            'world_events' => $worldEvents,
            'faction_war_overview' => $factionWarOverview,
            'agent' => $agentProfile ? [
                'profile_id' => $agentProfile->id,
                'user_id' => $agentProfile->user_id,
                'codename' => $agentProfile->codename,
                'alias' => $agentProfile->alias,
                'level' => (int) $agentProfile->level,
                'xp' => (int) $agentProfile->xp,
                'energy' => (int) $agentProfile->energy,
                'intel' => (int) ($agentProfile->intel ?? 0),
                'inventory' => $agentProfile->inventory,
                'faction_reputation' => (int) $agentProfile->faction_reputation,
                'faction_rank' => (string) $agentProfile->faction_rank,
                'mission_points' => (int) $agentProfile->mission_points,
                'faction_bonus_summary' => (string) $agentProfile->faction_bonus_summary,
                'faction_unlocks' => $agentProfile->faction_unlocks,
                'faction_objectives' => $agentProfile->faction_objectives,
                'updated_at' => $agentProfile->updated_at ? $agentProfile->updated_at->toIso8601String() : null,
                'faction_id' => $factionId,
                'faction_name' => $factionName,
                'faction_slug' => $factionSlug,
                'faction_color' => $factionColor,
            ] : null,
            'territory' => [
                'cell_id' => $cell->id,
                'controlling_faction_id' => $territoryFactionId,
                'controlling_faction_name' => $territoryFactionName,
                'controlling_faction_slug' => $territoryFactionSlug,
                'controlling_faction_color' => $territoryFactionColor,
                'control_value' => (int) $cellControl->control_value,
                'territory_status' => $cellControl->getTerritoryStatus(),
                'capture_threshold' => 50,
                'is_friendly_controlled' => $isFriendlyControlled,
            ],
        ];
    }
}

