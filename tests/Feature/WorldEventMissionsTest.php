<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\Mission;
use App\Models\User;
use App\Models\WorldEvent;
use App\Services\WorldEventService;
use App\Services\WorldScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorldEventMissionsTest extends TestCase
{
    use RefreshDatabase;

    private function makeAgentAndCell(): array
    {
        $user = User::factory()->create();

        $profile = new AgentProfile();
        $profile->user_id = $user->id;
        $profile->codename = 'WorldEventMissionAgent';
        $profile->alias = 'WEM';
        $profile->level = 1;
        $profile->xp = 0;
        $profile->energy = 100;
        $profile->intel = 0;
        $profile->meta = [];
        $profile->save();

        $cell = new Cell();
        $cell->cell_key = 'world-events-mission-' . uniqid();
        $cell->grid_x = 1;
        $cell->grid_y = 1;
        $cell->size_m = 200;
        $cell->center_lat = 0;
        $cell->center_lng = 0;
        $cell->min_lat = 0;
        $cell->max_lat = 0;
        $cell->min_lng = 0;
        $cell->max_lng = 0;
        $cell->save();

        return [$user, $profile->refresh(), $cell];
    }

    public function test_world_event_can_generate_associated_mission(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $events = $service->seedForCell($cell);
        $this->assertNotEmpty($events);

        /** @var WorldEvent $event */
        $event = $events[0];

        $missions = Mission::where('origin_cell_id', $cell->id)
            ->where('status', 'active')
            ->get();

        $eventMissions = $missions->filter(function (Mission $mission) use ($event) {
            $meta = json_decode($mission->meta ?? '{}', true) ?: [];

            return ($meta['world_event_generated'] ?? false) === true
                && (int) ($meta['world_event_id'] ?? 0) === (int) $event->id;
        });

        $this->assertNotEmpty($eventMissions);

        /** @var Mission $mission */
        $mission = $eventMissions->first();
        $this->assertSame('active', $mission->status);

        $meta = json_decode($mission->meta ?? '{}', true) ?: [];
        $this->assertTrue($meta['world_event_generated'] ?? false);
        $this->assertSame($event->id, (int) ($meta['world_event_id'] ?? 0));
        $this->assertSame($event->event_type, $meta['world_event_type'] ?? null);
        $this->assertArrayHasKey('world_event_expires_at', $meta);
    }

    public function test_world_event_mission_is_not_duplicated(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $events = $service->seedForCell($cell);
        $this->assertNotEmpty($events);

        /** @var WorldEvent $event */
        $event = $events[0];

        // Segunda llamada no debe crear misión duplicada para el mismo evento.
        $service->seedForCell($cell);

        $missions = Mission::where('origin_cell_id', $cell->id)
            ->where('status', 'active')
            ->get();

        $eventMissions = $missions->filter(function (Mission $mission) use ($event) {
            $meta = json_decode($mission->meta ?? '{}', true) ?: [];

            return ($meta['world_event_generated'] ?? false) === true
                && (int) ($meta['world_event_id'] ?? 0) === (int) $event->id;
        });

        $this->assertCount(1, $eventMissions);
    }

    public function test_world_event_mission_archived_when_event_expires(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $events = $service->seedForCell($cell);
        $this->assertNotEmpty($events);

        /** @var WorldEvent $event */
        $event = $events[0];

        $mission = Mission::where('origin_cell_id', $cell->id)
            ->where('status', 'active')
            ->first();
        $this->assertNotNull($mission);

        $event->expires_at = Carbon::now()->subMinute();
        $event->save();

        $service->tick();

        $mission->refresh();
        $this->assertSame('archived', $mission->status);
    }

    public function test_world_scan_includes_world_event_mission_and_remains_stable(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $service->seedForCell($cell);

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);
        $result = $scanner->scan($profile->user_id, 0, 0, true);

        $this->assertArrayHasKey('missions', $result);
        $missions = $result['missions'];
        $this->assertIsArray($missions);

        $worldEventMissions = array_filter($missions, function (array $mission) {
            return str_starts_with((string) ($mission['type'] ?? ''), 'investigate-')
                || str_starts_with((string) ($mission['type'] ?? ''), 'breach-')
                || str_starts_with((string) ($mission['type'] ?? ''), 'secure-')
                || str_starts_with((string) ($mission['type'] ?? ''), 'disrupt-')
                || (isset($mission['mission_role']) && in_array($mission['mission_role'], ['intel', 'control', 'sabotage'], true));
        });

        $this->assertNotEmpty($worldEventMissions);
    }
}

