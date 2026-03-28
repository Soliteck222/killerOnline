<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>K!LL3R: Online Test Game API</title>
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            margin: 0;
            padding: 16px;
        }
        .controls {
            margin-bottom: 12px;
        }
        .controls label {
            display: inline-block;
            margin-right: 12px;
        }
        #map {
            width: 100%;
            min-height: 450px;
            border: 1px solid #ccc;
            margin-bottom: 12px;
        }
        .legend {
            margin-bottom: 8px;
            font-size: 0.9rem;
        }
        .legend span {
            display: inline-block;
            margin-right: 12px;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 0.75rem;
            font-weight: 600;
            color: #fff;
        }
        .badge-available {
            background-color: #1d4ed8; /* blue */
        }
        .badge-assigned {
            background-color: #d97706; /* orange */
        }
        .badge-completed {
            background-color: #15803d; /* green */
        }
        .results-section {
            margin-top: 8px;
        }
        .missions-item {
            border: 1px solid #ccc;
            padding: 8px;
            margin: 4px 0;
            border-radius: 4px;
            background-color: #fafafa;
        }
        .missions-item button {
            margin-right: 4px;
        }
        .missions-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 4px;
        }
        .missions-meta {
            font-size: 0.85rem;
            color: #555;
        }
        .role-badges {
            margin-top: 4px;
            font-size: 0.8rem;
        }
        .role-badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 600;
            margin-right: 4px;
            color: #fff;
        }
        .role-badge-control {
            background-color: #1d4ed8; /* blue */
        }
        .role-badge-intel {
            background-color: #3b82f6; /* lighter blue */
        }
        .role-badge-sabotage {
            background-color: #b91c1c; /* red */
        }
        .role-badge-special {
            background-color: #7c3aed; /* purple */
        }
        .role-badge-response-alert {
            background-color: #9a3412; /* strong orange/dark */
        }
        #missions_status {
            margin: 4px 0;
            font-size: 0.9rem;
            color: #1d4ed8;
        }
        #missions_debug {
            display: none;
            max-height: 200px;
            overflow: auto;
            background-color: #111;
            color: #0f0;
            padding: 6px;
            font-size: 0.75rem;
        }
        .agent-card {
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 8px;
            margin-bottom: 12px;
            background-color: #f5f5f5;
        }
        .agent-card h2 {
            margin: 0 0 4px 0;
            font-size: 1rem;
        }
        .agent-card p {
            margin: 2px 0;
            font-size: 0.9rem;
        }
        .territory-card {
            border: 1px solid #ccc;
            border-radius: 4px;
            padding: 10px;
            margin-top: 8px;
            background-color: #f9fafb;
        }
        .territory-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        .territory-title {
            font-size: 0.95rem;
            font-weight: 600;
            margin: 0;
        }
        .territory-status-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            color: #111827;
            background-color: #e5e7eb;
            min-width: 140px;
        }
        .territory-status-badge-neutral {
            background-color: #6b7280;
            color: #f9fafb;
        }
        .territory-status-badge-contested {
            background-color: #ea580c;
            color: #fff7ed;
        }
        .territory-status-badge-controlled {
            background-color: #16a34a;
            color: #ecfdf3;
        }
        .territory-status-explanation {
            font-size: 0.85rem;
            color: #4b5563;
            margin-top: 6px;
            margin-bottom: 8px;
            line-height: 1.35;
        }
        .territory-faction-name-controlled {
            font-weight: 700;
        }
        .territory-meta-row {
            font-size: 0.9rem;
            margin: 2px 0;
        }
        .territory-faction-color-dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 50%;
            margin-left: 4px;
        }
        .territory-control-bar {
            position: relative;
            width: 200px;
            height: 14px;
            border-radius: 999px;
            background-color: #e5e7eb;
            overflow: hidden;
            margin-top: 4px;
        }
        .territory-control-bar-fill {
            height: 100%;
            width: 0%;
            max-width: 100%;
            background-color: #6b7280;
            transition: width 0.25s ease-out, background-color 0.25s ease-out;
        }
        .territory-control-bar-row {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        .territory-control-bar-value {
            font-size: 0.85rem;
            font-weight: 600;
            color: #374151;
        }
        .territory-capture-threshold {
            font-size: 0.75rem;
            color: #16a34a;
            font-weight: 600;
        }
        .territory-friendly-bonus-note {
            font-size: 0.8rem;
            color: #16a34a;
            margin: 4px 0 0 0;
        }
        .tactical-intel-box {
            border: 1px solid #d1d5db;
            border-radius: 8px;
            padding: 10px;
            margin-top: 10px;
            background-color: #f3f4f6; /* slightly different background */
        }
        .tactical-intel-title {
            font-weight: 800;
            margin: 0 0 8px 0;
            font-size: 0.95rem;
            color: #111827;
        }
        .tactical-intel-row {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 4px 0;
            font-size: 0.9rem;
        }
        .tactical-intel-label {
            font-weight: 700;
            color: #111827;
            min-width: 150px;
        }
        .tactical-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            border: 1px solid transparent;
            text-transform: uppercase;
            user-select: none;
        }
        .tactical-badge-neutral {
            background-color: #9ca3af; /* gray */
            color: #111827;
            border-color: #6b7280;
        }
        .tactical-badge-success {
            background-color: #16a34a; /* green */
            color: #ecfdf3;
            border-color: #166534;
        }
        .tactical-badge-danger {
            background-color: #b91c1c; /* red */
            color: #fff1f2;
            border-color: #7f1d1d;
        }
        .tactical-badge-fortified {
            background-color: #7f1d1d; /* dark red */
            color: #fff1f2;
            border-color: #450a0a;
        }
        .tactical-badge-weak {
            background-color: #f97316; /* orange */
            color: #fff7ed;
            border-color: #9a3412;
        }
        .tactical-badge-stable {
            background-color: #2563eb; /* blue */
            color: #eff6ff;
            border-color: #1e40af;
        }
        .tactical-intel-action {
            margin-top: 8px;
            padding: 8px;
            border-radius: 6px;
            background-color: #ffffff;
            border: 1px solid #e5e7eb;
            font-size: 0.9rem;
            line-height: 1.35;
            color: #111827;
        }
        .mission-expected-effect {
            font-size: 0.8rem;
            margin-top: 2px;
        }
        .mission-expected-effect-control {
            color: #16a34a;
        }
        .mission-expected-effect-sabotage {
            color: #b91c1c;
        }
        .mission-expected-effect-neutral {
            color: #4b5563;
        }
        .mission-expected-effect-intel {
            color: #2563eb;
        }
    </style>
</head>
<body>
    <h1>K!LL3R: Online Test Game API</h1>

    <div class="controls">
        <label>
            User ID:
            <input type="number" id="user_id" value="1">
        </label>
        <label>
            Latitude:
            <input type="text" id="lat" value="42.50779">
        </label>
        <label>
            Longitude:
            <input type="text" id="lng" value="1.52109">
        </label>
        <button id="scanBtn">Scan World</button>
        <button id="locateBtn">Use my location</button>
        <button id="rechargeBtn">Recharge Energy</button>
        <label style="margin-left: 12px; font-size: 0.9rem;">
            <input type="checkbox" id="autoRefreshToggle">
            Auto Refresh (30s)
        </label>
    </div>

    <div class="agent-card">
        <h2>Agent Profile</h2>
        <p>Codename: <span id="agent_codename">-</span></p>
        <p>Alias: <span id="agent_alias">-</span></p>
        <p>Level: <span id="agent_level">-</span></p>
        <p>XP: <span id="agent_xp">-</span></p>
        <p>Energy: <span id="agent_energy">-</span></p>
        <p>Intel: <span id="agent_intel">-</span></p>
        <p>Faction: <span id="agent_faction">-</span></p>
        <p>Faction Reputation: <span id="agent_faction_reputation">0</span></p>
        <p>Faction Rank: <span id="agent_faction_rank">Recruit</span></p>
        <p>Faction Bonus: <span id="agent_faction_bonus">-</span></p>
        <p>Mission Points: <span id="agent_mission_points">0</span></p>
        <p>Faction Unlocks: <span id="agent_faction_unlocks">-</span></p>
        <p>Inventory:
            <span id="agent_inventory_credits">0</span> cr,
            <span id="agent_inventory_supplies">0</span> sup,
            <span id="agent_inventory_keys">0</span> keys,
            <span id="agent_inventory_scrap">0</span> scrap
        </p>
        <p>Last update: <span id="agent_updated_at">-</span></p>
        <label>
            Faction:
            <select id="faction_slug">
                <option value="unit57">unit57</option>
                <option value="blue_vipers">blue_vipers</option>
                <option value="c3r">c3r</option>
            </select>
        </label>
        <button id="changeFactionBtn" type="button">Change Faction</button>
        <div style="margin-top: 8px;">
            <button type="button" onclick="performAgentAction('recharge_kit')">Recharge Kit</button>
            <button type="button" onclick="performAgentAction('buy_intel_ping')">Buy Intel Ping</button>
            <button type="button" onclick="performAgentAction('craft_field_tool')">Craft Field Tool</button>
            <button type="button" onclick="performAgentAction('field_cache_request')">Field Cache Request</button>
        </div>
    </div>

    <div id="map"></div>

    <div class="legend">
        <strong>Legend:</strong>
        <span>Player: default marker at your position</span>
        <span>POI: marker at POI position</span>
        <span><span class="badge badge-available">AVAILABLE</span> mission not yet assigned</span>
        <span><span class="badge badge-assigned">ASSIGNED</span> mission assigned to user</span>
        <span><span class="badge badge-completed">COMPLETED</span> mission completed</span>
    </div>

    <div class="results-section">
        <h2>World Scan Result</h2>
        <div>
            <p>Cell ID: <span id="cell_id">-</span></p>
            <p>Visited: <span id="visited">-</span></p>
            <p>POIs Total: <span id="pois_total">-</span></p>
            <p>Missions Total: <span id="missions_total">-</span></p>
        </div>

        <h3>POIs in Range</h3>
        <ul id="pois_list"></ul>

        <h3>Missions</h3>
        <div id="missions_status"></div>
        <button id="toggle_debug_btn" type="button">Toggle debug</button>
        <div id="missions_list"></div>
        <pre id="missions_debug"></pre>
    </div>

    <div class="results-section">
        <h2>World Events</h2>
        <ul id="world_events_list"></ul>
        <div id="world_events_message" style="font-size:0.9rem;color:#1d4ed8;margin-top:4px;"></div>
    </div>

    <div class="results-section">
        <h2>Nearby Cells</h2>
        <table id="nearby_cells_table" border="1" cellpadding="4" cellspacing="0" style="width: 100%; max-width: 800px; font-size: 0.9rem;">
            <thead>
                <tr>
                    <th>Current</th>
                    <th>Cell ID</th>
                    <th>Grid (X,Y)</th>
                    <th>Visibility</th>
                    <th>Faction</th>
                    <th>Control</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            </tbody>
        </table>
    </div>

    <div class="results-section">
        <h2>Active Timers / Cooldowns</h2>
        <p>Intel Scan Cooldown: <span id="timer_intel_scan">Ready</span></p>
        <p>Intel Ping: <span id="timer_intel_ping">Inactive</span></p>
        <p>POI Cooldowns: <span id="timer_poi_cooldowns">0 active</span></p>
    </div>

    <div class="results-section">
        <h2>Intel Ping Result</h2>
        <div id="intel_ping_block">
            <p>Status: <span id="intel_ping_status">-</span></p>
            <p>Expires at: <span id="intel_ping_expires_at">-</span></p>
            <ul id="intel_ping_cells"></ul>
        </div>
    </div>

    <div class="results-section">
        <h2>Territory Control</h2>
        <div class="territory-card">
            <div class="territory-header">
                <p class="territory-title">
                    Cell ID:
                    <span id="territory_cell_id">-</span>
                </p>
                <span id="territory_status_badge" class="territory-status-badge territory-status-badge-neutral">
                    <span id="territory_status_label">NEUTRAL</span>
                </span>
            </div>
            <p id="territory_status_explanation" class="territory-status-explanation">No faction currently controls this cell.</p>
            <div class="territory-meta-row">
                <strong>Controlling Faction:</strong>
                <span id="territory_faction_name">Neutral</span>
                <span id="territory_faction_color_indicator"></span>
            </div>
            <div class="territory-meta-row">
                <strong>Control Value:</strong>
                <span id="territory_control_value">0</span>%
            </div>
            <div class="territory-meta-row">
                <strong>Control Bar:</strong>
                <div class="territory-control-bar-row">
                    <div class="territory-control-bar" style="flex-shrink: 0;">
                        <div id="territory_control_bar_fill" class="territory-control-bar-fill"></div>
                    </div>
                    <span id="territory_control_bar_value" class="territory-control-bar-value">0%</span>
                </div>
                <div class="territory-meta-row">
                    <strong>Capture Threshold:</strong>
                    <span id="territory_capture_threshold_value">50%</span>
                </div>
                <div id="territory_capture_threshold" class="territory-capture-threshold" style="display: none;">Capture threshold reached</div>
            </div>
            <div class="territory-meta-row">
                <strong>Friendly Territory Bonus:</strong>
                <span id="territory_friendly_bonus">NO</span>
            </div>
            <p id="territory_friendly_bonus_note" class="territory-friendly-bonus-note" style="display: none;">Energy regeneration bonus active.</p>
            <div class="tactical-intel-box">
                <p class="tactical-intel-title">Tactical Intel</p>
                <div class="tactical-intel-row">
                    <span class="tactical-intel-label">Enemy Territory</span>
                    <span id="intel_enemy" class="tactical-badge tactical-badge-neutral">-</span>
                </div>
                <div class="tactical-intel-row">
                    <span class="tactical-intel-label">Weakness Level</span>
                    <span id="intel_weakness" class="tactical-badge tactical-badge-neutral">-</span>
                </div>
                <div class="tactical-intel-action">
                    <strong>Recommended Action</strong><br>
                    <span id="intel_action">-</span>
                </div>
            </div>
            <div class="tactical-intel-box">
                <p class="tactical-intel-title">INTEL ALERTS</p>
                <div id="intel_alerts">No recent intel alerts.</div>
            </div>
            <div class="tactical-intel-box">
                <p class="tactical-intel-title">Hidden POIs Revealed</p>
                <div id="revealed_pois_list">No hidden POIs revealed.</div>
                <div id="generated_hidden_missions_list"></div>
            </div>
        </div>
        <button id="intelScanBtn" type="button">Intel Scan</button>
        <button id="simulateFactionActivityBtn" type="button">Simulate Faction Activity</button>
    </div>

    <div class="results-section">
        <h2>World Map</h2>
        <div id="world_map_legend" style="margin:8px 0 10px 0; font-size:13px;">
            <strong>Legend:</strong>
            Player = blue marker |
            POI = small colored marker |
            Mission = larger colored marker |
            POI radius = soft colored circle |
            Controlled = blue/green/red cell |
            Contested = orange cell |
            Unknown = gray cell
        </div>
        <div id="world_map" style="width: 100%; min-height: 500px; height: 500px; margin-top: 10px; background: #222;"></div>
    </div>

    <div class="results-section">
        <h2>Faction War Overview</h2>
        <table id="faction_war_table" border="1" cellpadding="4" cellspacing="0" style="width: 100%; max-width: 800px; font-size: 0.9rem;">
            <thead>
                <tr>
                    <th>Faction</th>
                    <th>Controlled Cells</th>
                    <th>Contested Cells</th>
                    <th>Total Control</th>
                    <th>Active Alerts</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
    <script>
        const INITIAL_LAT = 42.50779;
        const INITIAL_LNG = 1.52109;

        let map;
        let playerMarker = null;
        let poiMarkers = [];
        let revealedPoiMarkers = [];
        let autoRefreshTimerId = null;
        let isScanInProgress = false;

        // World map (minimal, safe)
        let worldMap = null;
        let worldMapInitialized = false;
        let worldMapPlayerMarker = null;
        let worldMapCellLayers = [];
        let worldMapPoiLayers = [];
        let worldMapPoiRadiusLayers = [];
        let worldMapMissionLayers = [];
        let worldMapEventLayers = [];
        let worldMapAutoFittedOnce = false;
        let worldMapNavigationTriggered = false;

        function getCurrentMapCoordinates() {
            const latInput = document.getElementById('lat');
            const lngInput = document.getElementById('lng');

            const lat = latInput ? parseFloat(latInput.value) : NaN;
            const lng = lngInput ? parseFloat(lngInput.value) : NaN;

            if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                return null;
            }

            return { lat, lng };
        }

        function initWorldMap(lat, lng) {
            console.log('Initializing world map with', lat, lng);

            if (typeof L === 'undefined') {
                console.warn('Leaflet (L) is not defined.');
                return;
            }

            const el = document.getElementById('world_map');
            if (!el) {
                console.warn('world_map container not found.');
                return;
            }

            if (!worldMapInitialized) {
                worldMap = L.map('world_map').setView([lat, lng], 15);
                console.log('worldMap created');

                const worldMapTiles = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '© OpenStreetMap contributors',
                    maxZoom: 19
                });

                worldMapTiles.on('tileerror', function (e) {
                    console.error('Leaflet tile error', e);
                });

                worldMapTiles.addTo(worldMap);
                console.log('worldMap tile layer added');

                setTimeout(() => {
                    if (worldMap) {
                        worldMap.invalidateSize();
                    }
                }, 100);

                worldMapInitialized = true;
            } else if (worldMap) {
                worldMap.setView([lat, lng], 15);
                setTimeout(() => {
                    if (worldMap) {
                        worldMap.invalidateSize();
                    }
                }, 100);
            }

            if (!worldMap) {
                return;
            }

            // Player marker
            if (!worldMapPlayerMarker) {
                worldMapPlayerMarker = L.marker([lat, lng]).addTo(worldMap).bindPopup("Agent Position");
            } else {
                worldMapPlayerMarker.setLatLng([lat, lng]);
            }
        }

        function clearWorldMapCells() {
            if (!Array.isArray(worldMapCellLayers) || !worldMap) {
                return;
            }
            worldMapCellLayers.forEach(layer => {
                try {
                    worldMap.removeLayer(layer);
                } catch (e) {
                    console.warn('Failed to remove world map cell layer', e);
                }
            });
            worldMapCellLayers = [];
        }

        function clearWorldMapPois() {
            if (!Array.isArray(worldMapPoiLayers) || !worldMap) return;
            worldMapPoiLayers.forEach(layer => {
                try {
                    worldMap.removeLayer(layer);
                } catch (e) {}
            });
            worldMapPoiLayers = [];
        }

        function clearWorldMapPoiRadii() {
            if (!Array.isArray(worldMapPoiRadiusLayers) || !worldMap) return;
            worldMapPoiRadiusLayers.forEach(layer => {
                try {
                    worldMap.removeLayer(layer);
                } catch (e) {}
            });
            worldMapPoiRadiusLayers = [];
        }

        function getCellStyle(cell) {
            let color = '#888';
            let fillOpacity = 0.20;

            const faction = cell.controlling_faction_slug || null;
            const status = cell.territory_status || 'unknown';
            const control = Number(cell.control_value || 0);

            if (status === 'unknown') {
                color = '#666';
                fillOpacity = 0.10;
            } else if (status === 'neutral') {
                color = '#999';
                fillOpacity = 0.15;
            } else if (status === 'controlled') {
                if (faction === 'unit57') color = '#3b82f6';
                else if (faction === 'blue_vipers') color = '#22c55e';
                else if (faction === 'c3r') color = '#ef4444';
                else color = '#888';
                fillOpacity = 0.30;
            } else if (status === 'contested') {
                color = '#f59e0b';
                fillOpacity = 0.28;
            }

            if (control >= 75) fillOpacity += 0.10;
            if (cell.is_current_cell) fillOpacity += 0.10;

            return {
                color,
                weight: cell.is_current_cell ? 3 : 1,
                fillOpacity
            };
        }

        function renderWorldMapCells(cells) {
            if (!worldMap || !Array.isArray(cells)) return;

            clearWorldMapCells();

            cells.forEach(cell => {
                if (
                    typeof cell.center_lat !== 'number' ||
                    typeof cell.center_lng !== 'number'
                ) {
                    return;
                }

                const latStep = 0.00179662235;
                const lngStep = 0.002437137475;

                const halfLat = latStep / 2;
                const halfLng = lngStep / 2;

                const bounds = [
                    [cell.center_lat - halfLat, cell.center_lng - halfLng],
                    [cell.center_lat + halfLat, cell.center_lng + halfLng]
                ];

                const style = getCellStyle(cell);

                const rect = L.rectangle(bounds, {
                    color: style.color,
                    weight: style.weight,
                    fillColor: style.color,
                    fillOpacity: style.fillOpacity
                }).addTo(worldMap);

                const label = [
                    `Cell: ${cell.cell_id ?? '-'}`,
                    `Grid: ${cell.grid_x}, ${cell.grid_y}`,
                    `Faction: ${cell.controlling_faction_name || 'Neutral'}`,
                    `Control: ${cell.control_value || 0}%`,
                    `Status: ${cell.territory_status || 'unknown'}`,
                    `Visibility: ${cell.visibility_state || 'unknown'}`,
                    'Click to move here'
                ].join('<br>');

                rect.bindPopup(label);
                rect.on('click', function () {
                    moveToMapCell(cell);
                });

                worldMapCellLayers.push(rect);
            });
        }

        function moveToMapCell(cell) {
            const latInput = document.getElementById('lat');
            const lngInput = document.getElementById('lng');

            if (!latInput || !lngInput) return;
            if (typeof cell.center_lat !== 'number' || typeof cell.center_lng !== 'number') return;

            latInput.value = Number(cell.center_lat).toFixed(6);
            lngInput.value = Number(cell.center_lng).toFixed(6);

            if (typeof scanWorld === 'function') {
                worldMapNavigationTriggered = true;
                scanWorld();
            }
        }

        function collectWorldMapBounds(data) {
            const boundsPoints = [];

            if (Array.isArray(data.nearby_cells)) {
                data.nearby_cells.forEach(cell => {
                    const lat = Number(cell.center_lat);
                    const lng = Number(cell.center_lng);
                    if (Number.isFinite(lat) && Number.isFinite(lng)) {
                        boundsPoints.push([lat, lng]);
                    }
                });
            }

            if (Array.isArray(data.pois_in_range)) {
                data.pois_in_range.forEach(poi => {
                    const lat = Number(poi.lat);
                    const lng = Number(poi.lng);
                    if (Number.isFinite(lat) && Number.isFinite(lng)) {
                        boundsPoints.push([lat, lng]);
                    }
                });
            }

            if (Array.isArray(data.missions) && Array.isArray(data.pois_in_range)) {
                data.missions.forEach(mission => {
                    const poi = data.pois_in_range.find(p => p.id === mission.poi_id);
                    if (!poi) return;
                    const lat = Number(poi.lat);
                    const lng = Number(poi.lng);
                    if (Number.isFinite(lat) && Number.isFinite(lng)) {
                        boundsPoints.push([lat, lng]);
                    }
                });
            }

            if (Array.isArray(data.world_events) && Array.isArray(data.nearby_cells)) {
                data.world_events.forEach(event => {
                    const cell = data.nearby_cells.find(c => c.cell_id === event.cell_id);
                    if (!cell) return;
                    const lat = Number(cell.center_lat);
                    const lng = Number(cell.center_lng);
                    if (Number.isFinite(lat) && Number.isFinite(lng)) {
                        boundsPoints.push([lat, lng]);
                    }
                });
            }

            return boundsPoints;
        }

        function autoFitWorldMap(data) {
            if (!worldMap || typeof L === 'undefined') return;

            const points = collectWorldMapBounds(data);
            if (!Array.isArray(points) || points.length === 0) return;

            const bounds = L.latLngBounds(points);

            if (!bounds.isValid()) return;

            worldMap.fitBounds(bounds.pad(0.20), {
                maxZoom: 17
            });
        }

        function getPoiColor(poi) {
            const role = (poi.poi_role || poi.type || '').toString();

            if (role.includes('hidden')) return '#a855f7';
            if (role.includes('sabotage')) return '#ef4444';
            if (role.includes('secure')) return '#22c55e';
            if (role.includes('intel')) return '#facc15';

            return '#ffffff';
        }

        function renderWorldMapPois(pois) {
            if (!worldMap || !Array.isArray(pois)) return;

            clearWorldMapPois();
            clearWorldMapPoiRadii();

            pois.forEach(poi => {
                const lat = Number(poi.lat);
                const lng = Number(poi.lng);

                if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
                    return;
                }

                const color = getPoiColor(poi);

                const marker = L.circleMarker([lat, lng], {
                    radius: 7,
                    color: '#111',
                    weight: 1,
                    fillColor: color,
                    fillOpacity: 0.95
                }).addTo(worldMap);

                const popupHtml = [
                    `<strong>${poi.name || 'POI'}</strong>`,
                    `Type: ${poi.type || '-'}`,
                    `Role: ${poi.poi_role || poi.type || '-'}`,
                    `Radius: ${poi.radius || '-'} m`,
                    `Faction: ${poi.faction_slug || '-'}`,
                    `<button type="button" class="poi-map-action" data-poi-id="${poi.id}">Interact</button>`
                ].join('<br>');

                marker.bindPopup(popupHtml);
                bindPoiPopupAction(marker, poi.id);

                worldMapPoiLayers.push(marker);

                const poiRadius = Number(poi.radius || 0);
                if (Number.isFinite(poiRadius) && poiRadius > 0) {
                    const radiusCircle = L.circle([lat, lng], {
                        radius: poiRadius,
                        color: color,
                        weight: 1,
                        fillColor: color,
                        fillOpacity: 0.08
                    }).addTo(worldMap);

                    worldMapPoiRadiusLayers.push(radiusCircle);
                }
            });
        }

        function bindPoiPopupAction(marker, poiId) {
            marker.on('popupopen', function (e) {
                const popupEl = e.popup.getElement();
                if (!popupEl) return;

                const btn = popupEl.querySelector('.poi-map-action');
                if (!btn) return;

                btn.onclick = function () {
                    if (typeof interactWithPoi === 'function') {
                        interactWithPoi(poiId);
                    }
                };
            });
        }

        function clearWorldMapMissions() {
            if (!Array.isArray(worldMapMissionLayers) || !worldMap) return;
            worldMapMissionLayers.forEach(layer => {
                try {
                    worldMap.removeLayer(layer);
                } catch (e) {}
            });
            worldMapMissionLayers = [];
        }

        function clearWorldMapEvents() {
            if (!Array.isArray(worldMapEventLayers) || !worldMap) return;
            worldMapEventLayers.forEach(layer => {
                try {
                    worldMap.removeLayer(layer);
                } catch (e) {}
            });
            worldMapEventLayers = [];
        }

        function getMissionColor(mission) {
            const status = mission.status || 'unknown';
            const assignment = mission.assignment_status || null;

            if (status === 'completed') return '#22c55e';   // verde
            if (assignment === 'assigned') return '#3b82f6'; // azul
            if (status === 'active') return '#f59e0b';       // naranja
            return '#9ca3af'; // gris
        }

        function getWorldEventColor(event) {
            const type = event.event_type || '';

            if (type === 'rogue_signal') return '#a855f7';
            if (type === 'black_site') return '#111827';
            if (type === 'supply_window') return '#22c55e';
            if (type === 'hostile_operation') return '#ef4444';

            return '#eab308';
        }

        function renderWorldMapMissions(missions, pois) {
            if (!worldMap || !Array.isArray(missions) || !Array.isArray(pois)) return;

            clearWorldMapMissions();

            missions.forEach(mission => {
                const poi = pois.find(p => p.id === mission.poi_id);
                if (!poi) return;

                const lat = Number(poi.lat);
                const lng = Number(poi.lng);
                if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

                const color = getMissionColor(mission);

                const marker = L.circleMarker([lat, lng], {
                    radius: 10,
                    color: '#000',
                    weight: 2,
                    fillColor: color,
                    fillOpacity: 0.9
                }).addTo(worldMap);

                let actionsHtml = '';
                if (mission.assignment_status === null || mission.assignment_status === undefined) {
                    actionsHtml = `<button type="button" class="mission-map-assign" data-mission-id="${mission.id}">Assign</button>`;
                } else if (mission.assignment_status === 'assigned') {
                    actionsHtml = `<button type="button" class="mission-map-complete" data-mission-id="${mission.id}" data-assignment-id="${mission.assignment_id || ''}">Complete</button>`;
                }

                const popupHtml = [
                    `<strong>Mission: ${mission.title}</strong>`,
                    `Type: ${mission.type}`,
                    `Status: ${mission.status}`,
                    `Assignment: ${mission.assignment_status || 'none'}`,
                    `XP: ${mission.reward_xp}`,
                    `Points: ${mission.reward_points}`,
                    actionsHtml
                ].join('<br>');

                marker.bindPopup(popupHtml);
                bindMissionPopupActions(marker, mission);

                worldMapMissionLayers.push(marker);
            });
        }

        function bindMissionPopupActions(marker, mission) {
            marker.on('popupopen', function (e) {
                const popupEl = e.popup.getElement();
                if (!popupEl) return;

                const assignBtn = popupEl.querySelector('.mission-map-assign');
                if (assignBtn) {
                    assignBtn.onclick = function () {
                        if (typeof assignMission === 'function') {
                            assignMission(mission.id);
                        } else if (typeof assignMissionToAgent === 'function') {
                            assignMissionToAgent(mission.id);
                        }
                    };
                }

                const completeBtn = popupEl.querySelector('.mission-map-complete');
                if (completeBtn) {
                    completeBtn.onclick = function () {
                        if (typeof completeMission === 'function') {
                            if (mission.assignment_id) completeMission(mission.assignment_id);
                            else completeMission(mission.id);
                        } else if (typeof completeAssignedMission === 'function') {
                            if (mission.assignment_id) completeAssignedMission(mission.assignment_id);
                            else completeAssignedMission(mission.id);
                        }
                    };
                }
            });
        }

        function renderWorldMapEvents(events, cells) {
            if (!worldMap || !Array.isArray(events) || !Array.isArray(cells)) return;

            clearWorldMapEvents();

            events.forEach(event => {
                const linkedCell = cells.find(c => c.cell_id === event.cell_id);
                if (!linkedCell) return;

                const lat = Number(linkedCell.center_lat);
                const lng = Number(linkedCell.center_lng);

                if (!Number.isFinite(lat) || !Number.isFinite(lng)) return;

                const color = getWorldEventColor(event);

                const marker = L.circleMarker([lat, lng], {
                    radius: 12,
                    color: '#000',
                    weight: 2,
                    fillColor: color,
                    fillOpacity: 0.95
                }).addTo(worldMap);

                const popupHtml = [
                    `<strong>${event.title || 'World Event'}</strong>`,
                    `Type: ${event.event_type || '-'}`,
                    `Cell: ${event.cell_id || '-'}`,
                    `Status: ${event.status || '-'}`,
                    `Expires: ${event.expires_at || '-'}`
                ].join('<br>');

                marker.bindPopup(popupHtml);

                worldMapEventLayers.push(marker);
            });
        }

        function initMap() {
            map = L.map('map').setView([INITIAL_LAT, INITIAL_LNG], 17);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);
        }

        async function resolveWorldEvent(eventId) {
            const userId = document.getElementById('user_id').value;
            const lat = document.getElementById('lat').value;
            const lng = document.getElementById('lng').value;
            const messageEl = document.getElementById('world_events_message');

            if (messageEl) {
                messageEl.textContent = '';
            }

            try {
                const response = await fetch('/api/world-events/resolve', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        user_id: parseInt(userId, 10),
                        event_id: eventId,
                        lat: parseFloat(lat),
                        lng: parseFloat(lng)
                    })
                });

                const rawText = await response.text();
                console.log('world-events/resolve raw response:', rawText);

                let msg = '';
                try {
                    const data = JSON.parse(rawText);
                    if (response.ok) {
                        msg = data.message || 'World event resolved.';
                    } else {
                        msg = data.error || data.message || 'Failed to resolve world event.';
                    }
                } catch (e) {
                    msg = response.ok ? 'World event resolved.' : 'Failed to resolve world event.';
                }

                if (messageEl) {
                    messageEl.textContent = msg;
                }

                await scanWorld();
            } catch (e) {
                console.error(e);
                if (messageEl) {
                    messageEl.textContent = 'World event resolution failed. Check console.';
                }
            }
        }

        async function scanWorld() {
            if (isScanInProgress) {
                return;
            }

            const userId = document.getElementById('user_id').value;
            const lat = document.getElementById('lat').value;
            const lng = document.getElementById('lng').value;

            isScanInProgress = true;

            try {
                const response = await fetch('/api/world-scan', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        user_id: parseInt(userId, 10),
                        lat: parseFloat(lat),
                        lng: parseFloat(lng)
                    })
                });

                const rawText = await response.text();
                console.log('world-scan raw response:', rawText);

                if (!response.ok) {
                    let errorText = 'World scan failed.';
                    try {
                        const errorData = JSON.parse(rawText);
                        if (errorData && errorData.error) {
                            errorText = errorData.error;
                        } else if (errorData && errorData.message) {
                            errorText = errorData.message;
                        }
                    } catch (e) {
                        console.error('world-scan returned non-JSON response', e);
                    }
                    setMissionStatusMessage(errorText, true);
                    return;
                }

                const data = JSON.parse(rawText);
                renderWorldScan(data);
            } catch (e) {
                console.error(e);
                setMissionStatusMessage('World scan failed. Check console.', true);
            } finally {
                isScanInProgress = false;
            }
        }

        function setAutoRefresh(enabled) {
            const intervalMs = 30000;

            if (autoRefreshTimerId !== null) {
                clearInterval(autoRefreshTimerId);
                autoRefreshTimerId = null;
            }

            if (!enabled) {
                return;
            }

            autoRefreshTimerId = setInterval(() => {
                if (!isScanInProgress) {
                    scanWorld();
                }
            }, intervalMs);
        }

        function renderWorldScan(data) {
            document.getElementById('cell_id').textContent = data.cell_id ?? '-';
            document.getElementById('visited').textContent = data.visited ? 'true' : 'false';
            document.getElementById('pois_total').textContent = data.pois_total ?? 0;
            document.getElementById('missions_total').textContent = data.missions_total ?? 0;

            const agent = data.agent || null;
            if (agent) {
                document.getElementById('agent_codename').textContent = agent.codename ?? '-';
                document.getElementById('agent_alias').textContent = agent.alias ?? '-';
                document.getElementById('agent_level').textContent = agent.level ?? '-';
                document.getElementById('agent_xp').textContent = agent.xp ?? '-';
                document.getElementById('agent_energy').textContent = agent.energy ?? '-';
                document.getElementById('agent_intel').textContent = agent.intel ?? 0;
                document.getElementById('agent_faction').textContent = agent.faction_name ?? '-';
                document.getElementById('agent_faction_reputation').textContent = agent.faction_reputation ?? 0;
                document.getElementById('agent_faction_rank').textContent = agent.faction_rank ?? 'Recruit';
                document.getElementById('agent_faction_bonus').textContent = agent.faction_bonus_summary ?? '-';
                document.getElementById('agent_mission_points').textContent = agent.mission_points ?? 0;
                const unlocks = agent.faction_unlocks || [];
                document.getElementById('agent_faction_unlocks').textContent = unlocks.length ? unlocks.join(', ') : '-';
                const inv = agent.inventory || {};
                document.getElementById('agent_inventory_credits').textContent = inv.credits ?? 0;
                document.getElementById('agent_inventory_supplies').textContent = inv.supplies ?? 0;
                document.getElementById('agent_inventory_keys').textContent = inv.keys ?? 0;
                document.getElementById('agent_inventory_scrap').textContent = inv.scrap ?? 0;
                document.getElementById('agent_updated_at').textContent = agent.updated_at ?? '-';
                if (agent.faction_slug) {
                    const factionSelect = document.getElementById('faction_slug');
                    factionSelect.value = agent.faction_slug;
                }
            } else {
                document.getElementById('agent_codename').textContent = '-';
                document.getElementById('agent_alias').textContent = '-';
                document.getElementById('agent_level').textContent = '-';
                document.getElementById('agent_xp').textContent = '-';
                document.getElementById('agent_energy').textContent = '-';
                document.getElementById('agent_intel').textContent = '-';
                document.getElementById('agent_faction').textContent = '-';
                document.getElementById('agent_faction_reputation').textContent = 0;
                document.getElementById('agent_faction_rank').textContent = 'Recruit';
                document.getElementById('agent_faction_bonus').textContent = '-';
                document.getElementById('agent_mission_points').textContent = 0;
                document.getElementById('agent_faction_unlocks').textContent = '-';
                document.getElementById('agent_inventory_credits').textContent = 0;
                document.getElementById('agent_inventory_supplies').textContent = 0;
                document.getElementById('agent_inventory_keys').textContent = 0;
                document.getElementById('agent_inventory_scrap').textContent = 0;
                document.getElementById('agent_updated_at').textContent = '-';
            }

            const nearbyCells = data.nearby_cells || [];
            const nearbyTableBody = document.querySelector('#nearby_cells_table tbody');
            if (nearbyTableBody) {
                nearbyTableBody.innerHTML = '';
                nearbyCells.forEach(cell => {
                    const tr = document.createElement('tr');
                    const isCurrent = cell.is_current_cell === true;

                    const tdCurrent = document.createElement('td');
                    tdCurrent.textContent = isCurrent ? '▶' : '';
                    tr.appendChild(tdCurrent);

                    const tdId = document.createElement('td');
                    tdId.textContent = cell.cell_id ?? '-';
                    tr.appendChild(tdId);

                    const tdGrid = document.createElement('td');
                    tdGrid.textContent = `${cell.grid_x ?? '-'}, ${cell.grid_y ?? '-'}`;
                    tr.appendChild(tdGrid);

                    const tdVisibility = document.createElement('td');
                    const vis = (cell.visibility_state || 'unknown').toString().toUpperCase();
                    tdVisibility.textContent = vis;
                    tr.appendChild(tdVisibility);

                    const tdFaction = document.createElement('td');
                    tdFaction.textContent = cell.controlling_faction_name
                        ? cell.controlling_faction_name
                        : 'Neutral';
                    tr.appendChild(tdFaction);

                    const tdControl = document.createElement('td');
                    tdControl.textContent = `${cell.control_value ?? 0}%`;
                    tr.appendChild(tdControl);

                    const tdStatus = document.createElement('td');
                    tdStatus.textContent = cell.territory_status ?? 'neutral';
                    tr.appendChild(tdStatus);

                    const tdAction = document.createElement('td');
                    if (typeof cell.center_lat === 'number' && typeof cell.center_lng === 'number') {
                        const btn = document.createElement('button');
                        btn.textContent = 'Go';
                        btn.onclick = () => {
                            document.getElementById('lat').value = cell.center_lat.toFixed(6);
                            document.getElementById('lng').value = cell.center_lng.toFixed(6);
                            scanWorld();
                        };
                        tdAction.appendChild(btn);
                    } else {
                        tdAction.textContent = '-';
                    }
                    tr.appendChild(tdAction);

                    nearbyTableBody.appendChild(tr);
                });
            }

            // Agent timers / cooldowns.
            const timers = data.agent_timers || {};
            const intelScan = timers.intel_scan || {};
            const intelPing = timers.intel_ping || {};
            const poiTimers = timers.poi_interactions || {};

            const intelScanEl = document.getElementById('timer_intel_scan');
            const intelPingEl = document.getElementById('timer_intel_ping');
            const poiCooldownsEl = document.getElementById('timer_poi_cooldowns');

            if (intelScanEl) {
                if (intelScan.cooldown_active) {
                    intelScanEl.textContent = `${intelScan.remaining_seconds ?? 0}s`;
                } else {
                    intelScanEl.textContent = 'Ready';
                }
            }

            if (intelPingEl) {
                if (intelPing.active) {
                    const secs = intelPing.remaining_seconds ?? 0;
                    intelPingEl.textContent = `Active (${secs}s left)`;
                } else {
                    intelPingEl.textContent = 'Inactive';
                }
            }

            if (poiCooldownsEl) {
                const count = poiTimers.active_count ?? 0;
                poiCooldownsEl.textContent = `${count} active`;
            }

            // World events
            const events = data.world_events || [];
            const eventsListEl = document.getElementById('world_events_list');
            const eventsMsgEl = document.getElementById('world_events_message');
            if (eventsListEl) {
                eventsListEl.innerHTML = '';
                if (eventsMsgEl) {
                    eventsMsgEl.textContent = '';
                }
                if (!events.length) {
                    const li = document.createElement('li');
                    li.textContent = 'No active world events.';
                    eventsListEl.appendChild(li);
                } else {
                    events.forEach(ev => {
                        const li = document.createElement('li');
                        const expires = ev.expires_at ? ` (expires: ${ev.expires_at})` : '';
                        const infoSpan = document.createElement('span');
                        infoSpan.textContent = `[${ev.event_type}] ${ev.title} - cell ${ev.cell_id}${expires} `;
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.textContent = 'Resolve';
                        btn.onclick = () => resolveWorldEvent(ev.id);
                        li.appendChild(infoSpan);
                        li.appendChild(btn);
                        eventsListEl.appendChild(li);
                    });
                }
            }

            // Intel Ping Result
            const ping = data.intel_ping_result || null;
            const pingStatusEl = document.getElementById('intel_ping_status');
            const pingExpiresEl = document.getElementById('intel_ping_expires_at');
            const pingListEl = document.getElementById('intel_ping_cells');
            if (pingStatusEl && pingExpiresEl && pingListEl) {
                if (ping && ping.active) {
                    pingStatusEl.textContent = 'ACTIVE';
                    pingExpiresEl.textContent = ping.expires_at || '-';
                    pingListEl.innerHTML = '';
                    (ping.highlighted_cells || []).forEach(cell => {
                        const li = document.createElement('li');
                        const reason = cell.reason || 'unknown_signal';
                        const summary = cell.summary || 'Intel ping detected activity.';
                        const label = `Cell ${cell.cell_id ?? '-'} [${cell.grid_x},${cell.grid_y}] - ${reason}`;
                        li.textContent = `${label}: ${summary}`;
                        pingListEl.appendChild(li);
                    });
                    if (ping.highlighted_cells.length === 0) {
                        const li = document.createElement('li');
                        li.textContent = 'No interesting cells detected.';
                        pingListEl.appendChild(li);
                    }
                } else {
                    pingStatusEl.textContent = '-';
                    pingExpiresEl.textContent = '-';
                    pingListEl.innerHTML = '';
                }
            }

            // Faction war overview
            const warTableBody = document.querySelector('#faction_war_table tbody');
            if (warTableBody) {
                warTableBody.innerHTML = '';
                const overview = data.faction_war_overview || [];
                if (!overview.length) {
                    const tr = document.createElement('tr');
                    const td = document.createElement('td');
                    td.colSpan = 5;
                    td.textContent = 'No data available.';
                    tr.appendChild(td);
                    warTableBody.appendChild(tr);
                } else {
                    overview.forEach(row => {
                        const tr = document.createElement('tr');

                        const tdFaction = document.createElement('td');
                        tdFaction.textContent = row.faction_name ?? row.faction_slug ?? row.faction_id;
                        tr.appendChild(tdFaction);

                        const tdControlled = document.createElement('td');
                        tdControlled.textContent = row.controlled_cells ?? 0;
                        tr.appendChild(tdControlled);

                        const tdContested = document.createElement('td');
                        tdContested.textContent = row.contested_cells ?? 0;
                        tr.appendChild(tdContested);

                        const tdControl = document.createElement('td');
                        tdControl.textContent = row.total_control_value ?? 0;
                        tr.appendChild(tdControl);

                        const tdAlerts = document.createElement('td');
                        tdAlerts.textContent = row.active_alerts ?? 0;
                        tr.appendChild(tdAlerts);

                        warTableBody.appendChild(tr);
                    });
                }
            }

            // World map init (minimal, based on UI inputs)
            const coords = getCurrentMapCoordinates();
            console.log('Map coords from inputs', coords);
            if (coords) {
                initWorldMap(coords.lat, coords.lng);
                if (Array.isArray(data.nearby_cells)) {
                    console.log('Rendering nearby cells on map', data.nearby_cells.length);
                    renderWorldMapCells(data.nearby_cells);
                }
                if (Array.isArray(data.pois_in_range)) {
                    console.log('Rendering POIs on map', data.pois_in_range.length);
                    renderWorldMapPois(data.pois_in_range);
                }
                if (Array.isArray(data.missions) && Array.isArray(data.pois_in_range)) {
                    console.log('Rendering missions on map', data.missions.length);
                    renderWorldMapMissions(data.missions, data.pois_in_range);
                }
                if (Array.isArray(data.world_events) && Array.isArray(data.nearby_cells)) {
                    console.log('Rendering world events on map', data.world_events.length);
                    renderWorldMapEvents(data.world_events, data.nearby_cells);
                }

                if (!worldMapAutoFittedOnce || worldMapNavigationTriggered) {
                    autoFitWorldMap(data);
                    worldMapAutoFittedOnce = true;
                    worldMapNavigationTriggered = false;
                }
            }

            const poisList = document.getElementById('pois_list');
            poisList.innerHTML = '';
            (data.pois_in_range || []).forEach(poi => {
                const li = document.createElement('li');
                const factionLabel = poi.faction_slug ? poi.faction_slug : '-';
                const colorDot = poi.faction_color
                    ? `<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background-color:${poi.faction_color};margin-left:4px;"></span>`
                    : '';
                const roleLabel = poi.poi_role || poi.type || '-';
                const interactButton = `<button type="button" onclick="interactWithPoi(${poi.id})">Interact</button>`;

                li.innerHTML =
                    `<strong>${poi.name}</strong>${colorDot}<br>` +
                    `<small>Type: ${poi.type} | Role: ${roleLabel} | Radius: ${poi.radius} m | Faction: ${factionLabel}</small><br>` +
                    interactButton;

                poisList.appendChild(li);
            });

            const missionsContainer = document.getElementById('missions_list');
            missionsContainer.innerHTML = '';

            const missions = data.missions || [];

            // update debug block
            const debugEl = document.getElementById('missions_debug');
            debugEl.textContent = JSON.stringify(missions, null, 2);

            missions.forEach(mission => {
                const div = document.createElement('div');
                div.className = 'missions-item';

                let statusBadge = '';
                if (mission.assignment_status === null) {
                    statusBadge = '<span class="badge badge-available">AVAILABLE</span> ';
                } else if (mission.assignment_status === 'assigned') {
                    statusBadge = '<span class="badge badge-assigned">ASSIGNED</span> ';
                } else if (mission.assignment_status === 'completed') {
                    statusBadge = '<span class="badge badge-completed">COMPLETED</span> ';
                }

                const header = document.createElement('div');
                header.className = 'missions-header';
                header.innerHTML =
                    `<strong>${mission.title}</strong>` +
                    (statusBadge ? `<span>${statusBadge}</span>` : '');
                div.appendChild(header);

                const meta = document.createElement('div');
                meta.className = 'missions-meta';
                meta.textContent =
                    `ID: ${mission.id} | Type: ${mission.type} | Status: ${mission.status} | ` +
                    `XP: ${mission.reward_xp} | Points: ${mission.reward_points} | ` +
                    `Assignment ID: ${mission.assignment_id ?? 'null'} | Assignment Status: ${mission.assignment_status ?? 'null'}`;
                div.appendChild(meta);

                const roleContainer = document.createElement('div');
                roleContainer.className = 'role-badges';
                const roleLabel = mission.mission_role ?? 'neutral';
                roleContainer.textContent = `Mission Role: ${roleLabel}`;

                const role = (mission.mission_role || '').toLowerCase();
                if (role === 'control') {
                    const badge = document.createElement('span');
                    badge.className = 'role-badge role-badge-control';
                    badge.textContent = 'TERRITORY IMPACT';
                    roleContainer.appendChild(document.createTextNode(' '));
                    roleContainer.appendChild(badge);
                } else if (role === 'intel') {
                    const badge = document.createElement('span');
                    badge.className = 'role-badge role-badge-intel';
                    badge.textContent = 'INTEL OP';
                    roleContainer.appendChild(document.createTextNode(' '));
                    roleContainer.appendChild(badge);
                } else if (role === 'sabotage') {
                    const badge = document.createElement('span');
                    badge.className = 'role-badge role-badge-sabotage';
                    badge.textContent = 'SABOTAGE';
                    roleContainer.appendChild(document.createTextNode(' '));
                    roleContainer.appendChild(badge);
                }

                if (mission.is_special === true) {
                    const badge = document.createElement('span');
                    badge.className = 'role-badge role-badge-special';
                    badge.textContent = 'SPECIAL OP';
                    roleContainer.appendChild(document.createTextNode(' '));
                    roleContainer.appendChild(badge);
                }

                if (mission.is_response_alert === true) {
                    const badge = document.createElement('span');
                    badge.className = 'role-badge role-badge-response-alert';
                    badge.textContent = 'RESPONSE ALERT';
                    roleContainer.appendChild(document.createTextNode(' '));
                    roleContainer.appendChild(badge);
                }

                div.appendChild(roleContainer);

                const expectedEffectEl = document.createElement('div');
                expectedEffectEl.className = 'mission-expected-effect';

                if (role === 'control') {
                    expectedEffectEl.textContent = 'Expected Effect: +10 territorial control for your faction';
                    expectedEffectEl.classList.add('mission-expected-effect-control');
                } else if (role === 'sabotage') {
                    expectedEffectEl.textContent = 'Expected Effect: -15 enemy territorial control';
                    expectedEffectEl.classList.add('mission-expected-effect-sabotage');
                } else if (role === 'intel') {
                    expectedEffectEl.textContent = 'Expected Effect: No territorial change';
                    expectedEffectEl.classList.add('mission-expected-effect-intel');
                } else {
                    expectedEffectEl.textContent = 'Expected Effect: No territorial effect';
                    expectedEffectEl.classList.add('mission-expected-effect-neutral');
                }

                div.appendChild(expectedEffectEl);

                if (!mission.assignment_id) {
                    const assignBtn = document.createElement('button');
                    assignBtn.textContent = 'Assign';
                    assignBtn.onclick = () => assignMission(mission.id);
                    div.appendChild(assignBtn);
                } else if (mission.assignment_status === 'assigned') {
                    const completeBtn = document.createElement('button');
                    completeBtn.textContent = 'Complete';
                    completeBtn.onclick = () => completeMission(mission.assignment_id);
                    div.appendChild(completeBtn);
                } else if (mission.assignment_status === 'completed') {
                    const doneText = document.createElement('div');
                    doneText.className = 'missions-meta';
                    doneText.textContent = 'Mission completed successfully';
                    div.appendChild(doneText);
                }

                missionsContainer.appendChild(div);
            });

            updateMapMarkers(data);

            const territory = data.territory || null;
            const territoryCellIdEl = document.getElementById('territory_cell_id');
            const territoryFactionNameEl = document.getElementById('territory_faction_name');
            const territoryFactionColorIndicatorEl = document.getElementById('territory_faction_color_indicator');
            const territoryControlValueEl = document.getElementById('territory_control_value');
            const territoryStatusLabelEl = document.getElementById('territory_status_label');
            const territoryStatusBadgeEl = document.getElementById('territory_status_badge');
            const territoryControlBarFillEl = document.getElementById('territory_control_bar_fill');
            const territoryStatusExplanationEl = document.getElementById('territory_status_explanation');
            const territoryControlBarValueEl = document.getElementById('territory_control_bar_value');
            const territoryCaptureThresholdEl = document.getElementById('territory_capture_threshold');
            const territoryCaptureThresholdValueEl = document.getElementById('territory_capture_threshold_value');
            const territoryFriendlyBonusEl = document.getElementById('territory_friendly_bonus');
            const territoryFriendlyBonusNoteEl = document.getElementById('territory_friendly_bonus_note');
            const territoryIsEnemyEl = document.getElementById('intel_enemy');
            const territoryWeaknessLevelEl = document.getElementById('intel_weakness');
            const territoryRecommendedActionEl = document.getElementById('intel_action');

            if (territory) {
                territoryCellIdEl.textContent = territory.cell_id ?? '-';

                const hasController = territory.controlling_faction_id !== null && territory.controlling_faction_id !== undefined;
                const rawValue = territory.control_value ?? 0;
                const value = hasController ? rawValue : 0;
                const numericValue = typeof value === 'number' ? value : parseInt(value, 10) || 0;
                const backendStatus = (territory.territory_status || '').toString().toLowerCase();
                const captureThreshold = typeof territory.capture_threshold === 'number'
                    ? territory.capture_threshold
                    : 50;

                // Controlling faction name / neutral fallback
                if (hasController && territory.controlling_faction_name) {
                    territoryFactionNameEl.textContent = territory.controlling_faction_name;
                } else {
                    territoryFactionNameEl.textContent = 'Neutral';
                }

                territoryControlValueEl.textContent = numericValue;

                // Faction color indicator (only if controller exists and color present)
                territoryFactionColorIndicatorEl.innerHTML = '';
                let barColor = '#6b7280';
                if (hasController && territory.controlling_faction_color) {
                    territoryFactionColorIndicatorEl.innerHTML =
                        `<span class="territory-faction-color-dot" style="background-color:${territory.controlling_faction_color};"></span>`;
                    barColor = territory.controlling_faction_color;
                }

                // Territory status calculation
                let statusText = 'NEUTRAL';
                let statusClass = 'territory-status-badge-neutral';
                let explanationText = 'No faction currently controls this cell.';

                if (backendStatus === 'neutral' || backendStatus === '') {
                    statusText = 'NEUTRAL';
                    statusClass = 'territory-status-badge-neutral';
                    explanationText = 'No faction currently controls this cell.';
                } else if (backendStatus === 'contested') {
                    statusText = 'CONTESTED';
                    statusClass = 'territory-status-badge-contested';
                    explanationText = 'A faction is building influence but has not secured the cell.';
                } else if (backendStatus === 'controlled') {
                    statusText = 'CONTROLLED';
                    statusClass = 'territory-status-badge-controlled';
                    explanationText = 'This cell is firmly controlled by the current faction.';
                } else {
                    // Fallback to frontend calculation if an unknown backend status arrives
                    if (!hasController || numericValue === 0) {
                        statusText = 'NEUTRAL';
                        statusClass = 'territory-status-badge-neutral';
                        explanationText = 'No faction currently controls this cell.';
                    } else if (numericValue > 0 && numericValue < 50) {
                        statusText = 'CONTESTED';
                        statusClass = 'territory-status-badge-contested';
                        explanationText = 'A faction is building influence but has not secured the cell.';
                    } else if (numericValue >= 50) {
                        statusText = 'CONTROLLED';
                        statusClass = 'territory-status-badge-controlled';
                        explanationText = 'This cell is firmly controlled by the current faction.';
                    }
                }

                territoryStatusLabelEl.textContent = statusText;
                territoryStatusBadgeEl.className = 'territory-status-badge ' + statusClass;
                territoryStatusExplanationEl.textContent = explanationText;

                // CONTROLLED: faction name in bold
                if (statusText === 'CONTROLLED') {
                    territoryFactionNameEl.classList.add('territory-faction-name-controlled');
                } else {
                    territoryFactionNameEl.classList.remove('territory-faction-name-controlled');
                }

                // Control bar
                const clampedValue = Math.max(0, Math.min(100, numericValue));
                if (territoryControlBarFillEl) {
                    territoryControlBarFillEl.style.width = clampedValue + '%';
                    territoryControlBarFillEl.style.backgroundColor = barColor;
                }
                if (territoryControlBarValueEl) {
                    territoryControlBarValueEl.textContent = clampedValue + '%';
                }
                if (territoryCaptureThresholdEl) {
                    territoryCaptureThresholdEl.style.display = statusText === 'CONTROLLED' ? 'block' : 'none';
                }
                if (territoryCaptureThresholdValueEl) {
                    territoryCaptureThresholdValueEl.textContent = captureThreshold + '%';
                }
                const isFriendlyControlled = territory.is_friendly_controlled === true;
                if (territoryFriendlyBonusEl) {
                    territoryFriendlyBonusEl.textContent = isFriendlyControlled ? 'YES' : 'NO';
                }
                if (territoryFriendlyBonusNoteEl) {
                    territoryFriendlyBonusNoteEl.style.display = isFriendlyControlled ? 'block' : 'none';
                }
            } else {
                territoryCellIdEl.textContent = '-';
                territoryFactionNameEl.textContent = 'Neutral';
                territoryFactionNameEl.classList.remove('territory-faction-name-controlled');
                territoryControlValueEl.textContent = '0';
                territoryFactionColorIndicatorEl.innerHTML = '';

                territoryStatusLabelEl.textContent = 'NEUTRAL';
                territoryStatusBadgeEl.className = 'territory-status-badge territory-status-badge-neutral';
                territoryStatusExplanationEl.textContent = 'No faction currently controls this cell.';

                if (territoryControlBarFillEl) {
                    territoryControlBarFillEl.style.width = '0%';
                    territoryControlBarFillEl.style.backgroundColor = '#6b7280';
                }
                if (territoryControlBarValueEl) {
                    territoryControlBarValueEl.textContent = '0%';
                }
                if (territoryCaptureThresholdEl) {
                    territoryCaptureThresholdEl.style.display = 'none';
                }
                if (territoryCaptureThresholdValueEl) {
                    territoryCaptureThresholdValueEl.textContent = '50%';
                }
                if (territoryFriendlyBonusEl) {
                    territoryFriendlyBonusEl.textContent = 'NO';
                }
                if (territoryFriendlyBonusNoteEl) {
                    territoryFriendlyBonusNoteEl.style.display = 'none';
                }
                if (territoryIsEnemyEl) {
                    territoryIsEnemyEl.textContent = '-';
                    territoryIsEnemyEl.className = 'tactical-badge tactical-badge-neutral';
                }
                if (territoryWeaknessLevelEl) {
                    territoryWeaknessLevelEl.textContent = '-';
                    territoryWeaknessLevelEl.className = 'tactical-badge tactical-badge-neutral';
                }
                if (territoryRecommendedActionEl) {
                    territoryRecommendedActionEl.textContent = '-';
                }
            }

            const tactical = data.tactical_intel || null;
            const isEnemy = tactical ? tactical.enemy_territory : null;
            const weaknessLevel = tactical ? tactical.weakness_level : null;
            const recommendedAction = tactical ? tactical.recommended_action : null;

            document.getElementById('intel_enemy').textContent =
                isEnemy === null ? '-' : (isEnemy ? 'YES' : 'NO');

            document.getElementById('intel_weakness').textContent =
                weaknessLevel ?? '-';

            document.getElementById('intel_action').textContent =
                recommendedAction ?? '-';

            const intelAlertsContainer = document.getElementById('intel_alerts');
            if (intelAlertsContainer) {
                const intelAlerts = data.intel_alerts || [];
                if (Array.isArray(intelAlerts) && intelAlerts.length > 0) {
                    intelAlertsContainer.innerHTML = '';
                    intelAlerts.forEach(a => {
                        const div = document.createElement('div');
                        div.className = 'missions-item';
                        div.innerHTML =
                            `<strong>⚠ Intel Alert</strong><br>` +
                            `${a.description ?? '-'}`;
                        intelAlertsContainer.appendChild(div);
                    });

                    const hasResponseAlertMission = (missions || []).some(m => m && m.is_response_alert === true);
                    if (hasResponseAlertMission) {
                        const note = document.createElement('div');
                        note.className = 'missions-meta';
                        note.style.marginTop = '6px';
                        note.textContent = 'Defensive response mission available.';
                        intelAlertsContainer.appendChild(note);
                    }
                } else {
                    intelAlertsContainer.textContent = 'No recent intel alerts.';
                }
            }
        }

        function updateMapMarkers(data) {
            const lat = parseFloat(document.getElementById('lat').value);
            const lng = parseFloat(document.getElementById('lng').value);

            if (!isNaN(lat) && !isNaN(lng)) {
                if (!playerMarker) {
                    playerMarker = L.marker([lat, lng], { title: 'You' }).addTo(map);
                } else {
                    playerMarker.setLatLng([lat, lng]);
                }
                map.setView([lat, lng], map.getZoom());
            }

            poiMarkers.forEach(marker => map.removeLayer(marker));
            poiMarkers = [];

            const pois = data.pois_in_range || [];

            const missionsByPoiId = {};
            (data.missions || []).forEach(mission => {
                if (mission.poi_id) {
                    if (!missionsByPoiId[mission.poi_id]) {
                        missionsByPoiId[mission.poi_id] = [];
                    }
                    missionsByPoiId[mission.poi_id].push(mission);
                }
            });

            pois.forEach(poi => {
                const marker = L.marker([poi.lat, poi.lng], { title: poi.name }).addTo(map);

                let popupContent =
                    `<strong>${poi.name}</strong><br>` +
                    `ID: ${poi.id}<br>` +
                    `Type: ${poi.type}<br>` +
                    `Radius: ${poi.radius} m<br>` +
                    `Faction: ${poi.faction_slug || '-'}`;

                const relatedMissions = missionsByPoiId[poi.id] || [];
                if (relatedMissions.length > 0) {
                    popupContent += '<br><br><strong>Missions here:</strong><br>';
                    relatedMissions.forEach(m => {
                        let statusLabel = m.assignment_status ?? 'available';
                        popupContent += `#${m.id} - ${m.title} (${statusLabel})<br>`;
                    });
                }

                marker.bindPopup(popupContent);
                poiMarkers.push(marker);
            });
        }

        function updateRevealedPoiMarkers(revealedPois) {
            revealedPoiMarkers.forEach(marker => map.removeLayer(marker));
            revealedPoiMarkers = [];

            (revealedPois || []).forEach(poi => {
                const marker = L.marker([poi.lat, poi.lng], { title: poi.name }).addTo(map);

                const popupContent =
                    `<strong>Hidden POI</strong><br>` +
                    `<strong>${poi.name}</strong><br>` +
                    `Type: ${poi.type}<br>` +
                    `Radius: ${poi.radius} m`;

                marker.bindPopup(popupContent);
                revealedPoiMarkers.push(marker);
            });
        }

        function renderRevealedPois(revealedPois) {
            const container = document.getElementById('revealed_pois_list');
            if (!container) {
                return;
            }

            const list = revealedPois || [];
            if (!Array.isArray(list) || list.length === 0) {
                container.textContent = 'No hidden POIs revealed.';
                return;
            }

            container.innerHTML = '';
            list.forEach(poi => {
                const div = document.createElement('div');
                div.className = 'missions-item';
                div.innerHTML =
                    `<strong>Hidden POI Revealed</strong><br>` +
                    `${poi.name}<br>` +
                    `<small>Type: ${poi.type} | Radius: ${poi.radius} m</small>`;
                container.appendChild(div);
            });
        }

        function renderGeneratedHiddenMissions(generatedMissions) {
            const container = document.getElementById('generated_hidden_missions_list');
            if (!container) {
                return;
            }

            const list = generatedMissions || [];
            if (!Array.isArray(list) || list.length === 0) {
                container.innerHTML = '';
                return;
            }

            container.innerHTML = '<p class="tactical-intel-title" style="margin-top: 10px;">Generated Hidden Missions</p>';
            list.forEach(m => {
                const div = document.createElement('div');
                div.className = 'missions-item';
                div.innerHTML =
                    `<strong>${m.title ?? 'Mission'}</strong><br>` +
                    `<small>Type: ${m.type ?? '-'}</small>`;
                container.appendChild(div);
            });
        }

        function setMissionStatusMessage(message, isError = false) {
            const el = document.getElementById('missions_status');
            el.textContent = message;
            el.style.color = isError ? '#b91c1c' : '#1d4ed8';
        }

        async function interactWithPoi(poiId) {
            const userId = document.getElementById('user_id').value;
            const lat = document.getElementById('lat').value;
            const lng = document.getElementById('lng').value;

            setMissionStatusMessage('Interacting with POI...');

            try {
                const response = await fetch('/api/poi-interact', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        user_id: parseInt(userId, 10),
                        poi_id: parseInt(poiId, 10),
                        lat: parseFloat(lat),
                        lng: parseFloat(lng)
                    })
                });

                const rawText = await response.text();
                console.log('poi-interact raw response:', rawText);

                let isError = !response.ok;
                let message = isError ? 'POI interaction failed.' : 'POI interaction complete.';

                try {
                    const data = JSON.parse(rawText);
                    if (data && data.error) {
                        message = data.error;
                        isError = true;
                    } else if (data && data.message) {
                        message = data.message;
                    }
                } catch (e) {
                    console.error('poi-interact returned non-JSON response', e);
                }

                setMissionStatusMessage(message, isError);

                if (!isError) {
                    await scanWorld();
                }
            } catch (e) {
                console.error(e);
                setMissionStatusMessage('POI interaction failed. Check console.', true);
            }
        }

        async function performAgentAction(actionKey) {
            const userId = document.getElementById('user_id').value;

            setMissionStatusMessage('Performing agent action...');

            try {
                const response = await fetch('/api/agent-action', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        user_id: parseInt(userId, 10),
                        action: actionKey
                    })
                });

                const rawText = await response.text();
                console.log('agent-action raw response:', rawText);

                let isError = !response.ok;
                let message = isError ? 'Agent action failed.' : 'Agent action applied.';

                try {
                    const data = JSON.parse(rawText);
                    if (data && data.error) {
                        message = data.error;
                        isError = true;
                    } else if (data && data.message) {
                        message = data.message;
                    }
                } catch (e) {
                    console.error('agent-action returned non-JSON response', e);
                }

                setMissionStatusMessage(message, isError);

                if (!isError) {
                    await scanWorld();
                }
            } catch (e) {
                console.error(e);
                setMissionStatusMessage('Agent action failed. Check console.', true);
            }
        }

        async function changeFaction() {
            const userId = document.getElementById('user_id').value;
            const factionSlug = document.getElementById('faction_slug').value;

            setMissionStatusMessage('Changing faction...');

            try {
                const response = await fetch('/api/agent/set-faction', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        user_id: parseInt(userId, 10),
                        faction_slug: factionSlug
                    })
                });

                if (!response.ok) {
                    const rawText = await response.text();
                    console.log('Change faction failed raw response:', rawText);

                    let errorText = 'Action failed. Check console.';
                    try {
                        const errorData = JSON.parse(rawText);
                        if (errorData && errorData.error) {
                            errorText = errorData.error;
                        }
                    } catch (e) {
                        console.error('Raw response is not valid JSON', e);
                    }

                    setMissionStatusMessage(errorText, true);
                    return;
                }

                setMissionStatusMessage('Faction changed.');
                await scanWorld();
            } catch (e) {
                console.error(e);
                setMissionStatusMessage('Action failed. Check console.', true);
            }
        }

        async function rechargeEnergy() {
            const userId = document.getElementById('user_id').value;

            setMissionStatusMessage('Recharging energy...');

            try {
                const response = await fetch('/api/agent/recharge', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        user_id: parseInt(userId, 10)
                    })
                });

                if (!response.ok) {
                    const rawText = await response.text();
                    console.log('Recharge failed raw response:', rawText);

                    let errorText = 'Action failed. Check console.';
                    try {
                        const errorData = JSON.parse(rawText);
                        if (errorData && errorData.error) {
                            errorText = errorData.error;
                        }
                    } catch (e) {
                        console.error('Raw response is not valid JSON', e);
                    }

                    setMissionStatusMessage(errorText, true);
                    return;
                }

                setMissionStatusMessage('Energy recharged.');
                await scanWorld();
            } catch (e) {
                console.error(e);
                setMissionStatusMessage('Action failed. Check console.', true);
            }
        }

        async function assignMission(missionId) {
            const userId = document.getElementById('user_id').value;

            setMissionStatusMessage('Assigning mission...');

            try {
                const response = await fetch('/api/missions/assign', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        user_id: parseInt(userId, 10),
                        mission_id: missionId
                    })
                });

                if (!response.ok) {
                    const rawText = await response.text();
                    console.log('Assign failed raw response:', rawText);

                    let errorText = 'Action failed. Check console.';
                    try {
                        const errorData = JSON.parse(rawText);
                        if (errorData && errorData.error) {
                            errorText = errorData.error;
                        }
                    } catch (e) {
                        console.error('Raw response is not valid JSON', e);
                    }

                    setMissionStatusMessage(errorText, true);
                    return;
                }

                setMissionStatusMessage('Mission updated.');
                await scanWorld();
            } catch (e) {
                console.error(e);
                setMissionStatusMessage('Action failed. Check console.', true);
            }
        }

        async function completeMission(assignmentId) {
            setMissionStatusMessage('Completing mission...');

            try {
                const response = await fetch('/api/missions/complete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        assignment_id: assignmentId
                    })
                });

                if (!response.ok) {
                    const rawText = await response.text();
                    console.log('Complete failed raw response:', rawText);

                    let errorText = 'Action failed. Check console.';
                    try {
                        const errorData = JSON.parse(rawText);
                        if (errorData && errorData.error) {
                            errorText = errorData.error;
                        }
                    } catch (e) {
                        console.error('Raw response is not valid JSON', e);
                    }

                    setMissionStatusMessage(errorText, true);
                    return;
                }

                setMissionStatusMessage('Mission updated.');
                await scanWorld();
            } catch (e) {
                console.error(e);
                setMissionStatusMessage('Action failed. Check console.', true);
            }
        }

        async function performIntelScan() {
            const userId = document.getElementById('user_id').value;
            const cellIdText = document.getElementById('cell_id').textContent;
            const cellId = parseInt(cellIdText, 10);

            if (!cellId || Number.isNaN(cellId)) {
                setMissionStatusMessage('No valid cell selected for intel scan.', true);
                return;
            }

            setMissionStatusMessage('Performing intel scan...');

            try {
                const response = await fetch('/api/intel/scan', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        user_id: parseInt(userId, 10),
                        cell_id: cellId
                    })
                });

                const rawText = await response.text();

                if (!response.ok) {
                    let errorText = 'Action failed. Check console.';
                    try {
                        const errorData = JSON.parse(rawText);
                        if (errorData && errorData.error) {
                            errorText = errorData.error;
                        }
                    } catch (e) {
                        console.error('Intel scan failed raw response:', rawText);
                    }

                    setMissionStatusMessage(errorText, true);
                    return;
                }

                let data;
                try {
                    data = JSON.parse(rawText);
                } catch (e) {
                    console.error('Intel scan success but response is not valid JSON:', rawText);
                    setMissionStatusMessage('Intel scan complete.', false);
                    await scanWorld();
                    return;
                }

                if (data && data.message) {
                    setMissionStatusMessage(data.message, false);
                } else {
                    setMissionStatusMessage('Intel scan complete.', false);
                }

                await scanWorld();

                const territory = data.territory || null;
                const territoryIsEnemyEl = document.getElementById('intel_enemy');
                const territoryWeaknessLevelEl = document.getElementById('intel_weakness');
                const territoryRecommendedActionEl = document.getElementById('intel_action');
                const revealedPois = data.revealed_pois || [];
                const generatedHiddenMissions = data.generated_hidden_missions || [];

                if (territory) {
                    if (territoryIsEnemyEl) {
                        if (typeof territory.is_enemy === 'boolean') {
                            territoryIsEnemyEl.textContent = territory.is_enemy ? 'YES' : 'NO';
                            territoryIsEnemyEl.className = territory.is_enemy
                                ? 'tactical-badge tactical-badge-danger'
                                : 'tactical-badge tactical-badge-success';
                        } else {
                            territoryIsEnemyEl.textContent = '-';
                            territoryIsEnemyEl.className = 'tactical-badge tactical-badge-neutral';
                        }
                    }
                    if (territoryWeaknessLevelEl) {
                        const wl = territory.weakness_level ?? '-';
                        territoryWeaknessLevelEl.textContent = wl;

                        const normalized = (wl || '').toString().toLowerCase();
                        if (normalized === 'neutral') {
                            territoryWeaknessLevelEl.className = 'tactical-badge tactical-badge-neutral';
                        } else if (normalized === 'weak') {
                            territoryWeaknessLevelEl.className = 'tactical-badge tactical-badge-weak';
                        } else if (normalized === 'stable') {
                            territoryWeaknessLevelEl.className = 'tactical-badge tactical-badge-stable';
                        } else if (normalized === 'fortified') {
                            territoryWeaknessLevelEl.className = 'tactical-badge tactical-badge-fortified';
                        } else {
                            territoryWeaknessLevelEl.className = 'tactical-badge tactical-badge-neutral';
                        }
                    }
                    if (territoryRecommendedActionEl) {
                        territoryRecommendedActionEl.textContent = territory.recommended_action ?? '-';
                    }
                } else {
                    if (territoryIsEnemyEl) {
                        territoryIsEnemyEl.textContent = '-';
                        territoryIsEnemyEl.className = 'tactical-badge tactical-badge-neutral';
                    }
                    if (territoryWeaknessLevelEl) {
                        territoryWeaknessLevelEl.textContent = '-';
                        territoryWeaknessLevelEl.className = 'tactical-badge tactical-badge-neutral';
                    }
                    if (territoryRecommendedActionEl) {
                        territoryRecommendedActionEl.textContent = '-';
                    }
                }

                renderRevealedPois(revealedPois);
                updateRevealedPoiMarkers(revealedPois);
                renderGeneratedHiddenMissions(generatedHiddenMissions);
            } catch (e) {
                console.error(e);
                setMissionStatusMessage('Action failed. Check console.', true);
            }
        }

        async function simulateFactionActivity() {
            setMissionStatusMessage('Simulating faction activity...');

            try {
                const response = await fetch('/api/simulate-faction-activity', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({})
                });

                const rawText = await response.text();

                if (!response.ok) {
                    console.log('simulate-faction-activity failed raw response:', rawText);
                    setMissionStatusMessage('Simulation failed. Check console.', true);
                    return;
                }

                let summary = 'No faction activity executed.';
                try {
                    const data = JSON.parse(rawText);
                    const actions = Array.isArray(data.actions) ? data.actions : [];
                    if (actions.length > 0) {
                        const a = actions[0];
                        summary = `Faction activity: ${a.type} on cell ${a.target_cell_id} (control ${a.before_control} -> ${a.after_control})`;
                    }
                } catch (e) {
                    console.error('simulate-faction-activity parse error:', e, rawText);
                }

                setMissionStatusMessage(summary);
                await scanWorld();
            } catch (e) {
                console.error(e);
                setMissionStatusMessage('Simulation failed. Check console.', true);
            }
        }

        document.getElementById('scanBtn').addEventListener('click', scanWorld);
        document.getElementById('locateBtn').addEventListener('click', () => {
            if (!navigator.geolocation) {
                alert('Geolocation is not supported by this browser.');
                return;
            }

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    document.getElementById('lat').value = lat.toFixed(6);
                    document.getElementById('lng').value = lng.toFixed(6);

                    scanWorld();
                },
                (error) => {
                    console.error(error);
                    alert('Unable to get your location.');
                }
            );
        });

        document.getElementById('rechargeBtn').addEventListener('click', rechargeEnergy);
        document.getElementById('changeFactionBtn').addEventListener('click', changeFaction);
        document.getElementById('simulateFactionActivityBtn').addEventListener('click', simulateFactionActivity);
        document.getElementById('intelScanBtn').addEventListener('click', performIntelScan);
        document.getElementById('autoRefreshToggle').addEventListener('change', (e) => {
            const checked = e.target.checked;
            setAutoRefresh(checked);
            setMissionStatusMessage(checked ? 'Auto refresh enabled.' : 'Auto refresh disabled.');
        });

        document.getElementById('toggle_debug_btn').addEventListener('click', () => {
            const el = document.getElementById('missions_debug');
            el.style.display = el.style.display === 'none' || el.style.display === '' ? 'block' : 'none';
        });

        window.addEventListener('load', () => {
            initMap();
            scanWorld();
        });
    </script>
</body>
</html>

