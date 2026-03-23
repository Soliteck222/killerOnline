<?php

namespace Tests\Feature;

use App\Models\Cell;
use App\Models\User;
use App\Models\AgentProfile;
use App\Services\WorldEventService;
use App\Services\WorldScanner;
use App\Models\WorldEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorldEventsTest extends TestCase
{
    use RefreshDatabase;

    private function makeAgentAndCell(): array
    {
        $user = User::factory()->create();

        $profile = new AgentProfile();
        $profile->user_id = $user->id;
        $profile->codename = 'WorldEventTester';
        $profile->alias = 'Tester';
        $profile->level = 1;
        $profile->xp = 0;
        $profile->energy = 100;
        $profile->intel = 0;
        $profile->meta = [];
        $profile->save();

        $cell = new Cell();
        $cell->cell_key = 'world-events-' . uniqid();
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

    public function test_world_event_is_generated_and_active(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $events = $service->seedForCell($cell);

        $this->assertNotEmpty($events);
        $event = $events[0];

        $this->assertSame('active', $event->status);
        $this->assertNotNull($event->event_type);
        $this->assertNotNull($event->title);
        $this->assertSame($cell->id, $event->cell_id);
    }

    public function test_world_scan_exposes_active_world_events(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $service->seedForCell($cell);

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);
        $result = $scanner->scan($profile->user_id, 0, 0, true);

        $this->assertArrayHasKey('world_events', $result);
        $events = $result['world_events'];

        $this->assertIsArray($events);
        $this->assertNotEmpty($events);

        $first = $events[0];
        $this->assertArrayHasKey('id', $first);
        $this->assertArrayHasKey('event_type', $first);
        $this->assertArrayHasKey('title', $first);
        $this->assertArrayHasKey('cell_id', $first);
        $this->assertArrayHasKey('status', $first);
    }

    public function test_world_event_expires_correctly(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $events = $service->seedForCell($cell);
        $this->assertNotEmpty($events);

        /** @var WorldEvent $event */
        $event = $events[0];

        $event->expires_at = Carbon::now()->subMinute();
        $event->save();

        $service->tick();

        $event->refresh();
        $this->assertSame('expired', $event->status);
    }

    public function test_world_event_does_not_duplicate_active_type_in_same_cell(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $eventsFirst = $service->seedForCell($cell);
        $this->assertNotEmpty($eventsFirst);

        $eventsSecond = $service->seedForCell($cell);

        $this->assertGreaterThanOrEqual(1, count($eventsSecond));

        $types = WorldEvent::active()
            ->where('cell_id', $cell->id)
            ->pluck('event_type')
            ->all();

        $this->assertSame(
            count($types),
            count(array_unique($types)),
            'Active world events per cell should not duplicate the same event_type.'
        );
    }
}

