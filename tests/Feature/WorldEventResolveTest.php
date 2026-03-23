<?php

namespace Tests\Feature;

use App\Models\AgentProfile;
use App\Models\Cell;
use App\Models\User;
use App\Models\WorldEvent;
use App\Services\WorldEventService;
use App\Services\WorldScanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorldEventResolveTest extends TestCase
{
    use RefreshDatabase;

    private function makeAgentAndCell(): array
    {
        $user = User::factory()->create();

        $profile = new AgentProfile();
        $profile->user_id = $user->id;
        $profile->codename = 'WorldEventResolver';
        $profile->alias = 'Resolver';
        $profile->level = 1;
        $profile->xp = 0;
        $profile->energy = 100;
        $profile->intel = 0;
        $profile->meta = [];
        $profile->save();

        $cell = new Cell();
        $cell->cell_key = 'world-events-resolve-' . uniqid();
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

    public function test_resolving_active_event_works_and_applies_reward(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $events = $service->seedForCell($cell);
        $this->assertNotEmpty($events);

        /** @var WorldEvent $event */
        $event = $events[0];

        $initialInventory = $profile->inventory;
        $initialIntel = (int) $profile->intel;
        $initialXp = (int) $profile->xp;
        $initialRep = (int) $profile->faction_reputation;

        $response = $this->postJson('/api/world-events/resolve', [
            'user_id' => $profile->user_id,
            'event_id' => $event->id,
            'lat' => 0,
            'lng' => 0,
        ]);

        $response->assertStatus(200);
        $response->assertJsonFragment(['message' => 'World event resolved.']);

        $event->refresh();
        $this->assertSame('resolved', $event->status);

        $profile->refresh();
        $finalInventory = $profile->inventory;

        $this->assertTrue(
            $finalInventory['credits'] > $initialInventory['credits']
            || $finalInventory['supplies'] > $initialInventory['supplies']
            || (int) $profile->intel > $initialIntel
            || (int) $profile->xp > $initialXp
            || (int) $profile->faction_reputation > $initialRep,
            'Resolving a world event should apply at least one visible reward.'
        );
    }

    public function test_event_cannot_be_resolved_twice(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $events = $service->seedForCell($cell);
        $this->assertNotEmpty($events);

        /** @var WorldEvent $event */
        $event = $events[0];

        $first = $this->postJson('/api/world-events/resolve', [
            'user_id' => $profile->user_id,
            'event_id' => $event->id,
            'lat' => 0,
            'lng' => 0,
        ]);
        $first->assertStatus(200);

        $second = $this->postJson('/api/world-events/resolve', [
            'user_id' => $profile->user_id,
            'event_id' => $event->id,
            'lat' => 0,
            'lng' => 0,
        ]);

        $second->assertStatus(422);
        $second->assertJsonFragment(['error' => 'World event already resolved.']);
    }

    public function test_resolved_event_no_longer_exposed_in_world_scan(): void
    {
        [$user, $profile, $cell] = $this->makeAgentAndCell();

        /** @var WorldEventService $service */
        $service = app(WorldEventService::class);
        $events = $service->seedForCell($cell);
        $this->assertNotEmpty($events);

        /** @var WorldEvent $event */
        $event = $events[0];

        $this->postJson('/api/world-events/resolve', [
            'user_id' => $profile->user_id,
            'event_id' => $event->id,
            'lat' => 0,
            'lng' => 0,
        ])->assertStatus(200);

        /** @var WorldScanner $scanner */
        $scanner = app(WorldScanner::class);
        $result = $scanner->scan($profile->user_id, 0, 0, true);

        $this->assertArrayHasKey('world_events', $result);
        $ids = collect($result['world_events'])->pluck('id')->all();
        $this->assertNotContains($event->id, $ids);
    }
}

