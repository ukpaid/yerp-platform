(function () {
  let mapData = {
    view: 'state',
    summary: {},
    selected_state: null,
    selected_lga: null,
    states: [],
    lgas: [],
    categories: [],
    reports: []
};

  let leafletMap = null;
  let geoJsonLayer = null;
  let nationalGeoJson = null;
  let lgaGeoJson = null;
  let selectedLayer = null;
  let currentMapLevel = 'state';

  const stateAliases = {
    'federal capital territory': 'fct',
    'federal capital territory, abuja': 'fct',
    'abuja federal capital territory': 'fct',
    'akwa-ibom': 'akwa ibom',
    'cross-river': 'cross river',
    'nassarawa': 'nasarawa'
  };

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  }

  function normalizeStateName(value) {
    let name = String(value || '')
      .trim()
      .toLowerCase()
      .replace(/state$/i, '')
      .replace(/[^a-z0-9]+/g, ' ')
      .replace(/\s+/g, ' ')
      .trim();

    return stateAliases[name] || name;
  }

  function normalizeLgaName(value) {
  return String(value || "")
    .toLowerCase()
    .replace(/\//g, " ")
    .replace(/-/g, " ")
    .replace(/local authority/gi, "")
    .replace(/local government/gi, "")
    .replace(/[^a-z0-9 ]/g, "")
    .replace(/\s+/g, " ")
    .trim();
}

function geoJsonLgaName(feature) {
  return feature.properties.NAME_2 || "";
}


function geoJsonLgaState(feature) {
  return feature.properties.NAME_1 || "";
}


  function geoJsonStateName(feature) {
    const props = feature?.properties || {};

    return (
      props.shapeName ||
      props.NAME_1 ||
      props.name ||
      props.NAME ||
      props.admin1Name ||
      props.state_name ||
      ''
    );
  }

  function stateStatsByName(stateName) {
    const normalized = normalizeStateName(stateName);

    return mapData.states.find(item => {
      return normalizeStateName(item.state_name) === normalized;
    }) || {
      state_id: null,
      state_name: stateName,
      total: 0,
      verified: 0,
      pending: 0,
      critical: 0,
      high: 0,
      medium: 0,
      low: 0
    };
  }

  function lgaStatsByName(lgaName) {

  const normalized = normalizeLgaName(lgaName);

  return (
    mapData.lgas.find(item =>
      normalizeLgaName(item.lga_name) === normalized
    ) || {

      lga_id: null,
      lga_name: lgaName,

      total:0,
      verified:0,
      pending:0,

      high:0,
      medium:0,
      critical:0,
      low:0

    }
  );

}


  function getMapFill(total, maximum) {
    if (!total) return '#e5e7eb';

    const ratio = maximum > 0 ? total / maximum : 0;

    if (ratio >= .75) return '#f87171';
    if (ratio >= .5) return '#fdba74';
    if (ratio >= .25) return '#fef08a';

    return '#bbf7d0';
  }

  function severityClass(severity) {
    const value = String(severity || '').toLowerCase();

    if (value === 'critical') return 'severity-critical';
    if (value === 'high') return 'severity-high';
    if (value === 'medium') return 'severity-medium';

    return 'severity-low';
  }

  function formatDate(value) {
    if (!value) return 'Date not provided';

    return new Date(value).toLocaleDateString('en-NG', {
      day: 'numeric',
      month: 'short',
      year: 'numeric'
    });
  }

  function updateSummary() {
    const summary = mapData.summary || {};

    setText('mapTotalReports', summary.total_reports || 0);
    setText('mapVerifiedReports', summary.verified_reports || 0);
    setText('mapPendingReports', summary.pending_reports || 0);
    setText('mapStatesReporting', summary.states_reporting || 0);
  }

  function populateFilters() {
    const stateFilter = document.getElementById('stateFilter');
    const categoryFilter = document.getElementById('categoryFilter');

    const validStates = mapData.states.filter(
      state => state.state_id && state.state_name !== 'Unknown'
    );

    stateFilter.innerHTML =
      '<option value="">All states</option>' +
      validStates.map(state => `
        <option value="${state.state_id}">
          ${escapeHtml(state.state_name)}
        </option>
      `).join('');

    categoryFilter.innerHTML =
      '<option value="">All issue categories</option>' +
      mapData.categories.map(item => `
        <option value="${escapeHtml(item.category)}">
          ${escapeHtml(item.category)}
        </option>
      `).join('');

    const queryState =
      new URLSearchParams(window.location.search).get('state');

    if (queryState) {
      const matched = validStates.find(
        state =>
          normalizeStateName(state.state_name) ===
          normalizeStateName(queryState)
      );

      if (matched) {
        stateFilter.value = matched.state_id;
      }
    }
  }

  function buildTooltip(stateName, stats) {
    return `
      <div class="map-tooltip-card">
        <strong>${escapeHtml(stateName)}</strong>

        <div class="map-tooltip-stats">
          <div class="map-tooltip-stat">
            <span>Total</span>
            <b>${Number(stats.total || 0)}</b>
          </div>

          <div class="map-tooltip-stat">
            <span>Verified</span>
            <b>${Number(stats.verified || 0)}</b>
          </div>

          <div class="map-tooltip-stat">
            <span>High</span>
            <b>${Number(stats.high || 0)}</b>
          </div>

          <div class="map-tooltip-stat">
            <span>Critical</span>
            <b>${Number(stats.critical || 0)}</b>
          </div>
        </div>

        <span class="map-tooltip-help">
          Click to view reports
        </span>
      </div>
    `;
  }

  function selectMapState(layer, stateName, stats) {
    if (selectedLayer && selectedLayer !== layer) {
      geoJsonLayer.resetStyle(selectedLayer);

      if (selectedLayer.getElement()) {
        selectedLayer
          .getElement()
          .classList.remove('map-state-selected');
      }
    }

    selectedLayer = layer;

    layer.setStyle({
      weight: 3.5,
      color: '#080b2d',
      dashArray: '',
      fillOpacity: 1
    });

    if (layer.getElement()) {
      layer.getElement().classList.add('map-state-selected');
    }

    const stateFilter = document.getElementById('stateFilter');

    if (stats.state_id) {
      stateFilter.value = stats.state_id;
    } else {
      stateFilter.value = '';
    }

    setText('selectedStateLabel', stateName);
    renderReports();

    if (layer.getBounds) {
      leafletMap.fitBounds(layer.getBounds(), {
        padding: [35, 35],
        maxZoom: 8
      });
    }
  }

  async function switchToLgaView(
  stateId,
  stateName
) {
  if (!stateId) {
    console.warn(
      `Cannot open LGA view for ${stateName}: state ID is missing.`
    );

    return;
  }

  const loading =
    document.getElementById(
      'mapLoading'
    );

  if (loading) {
    loading.textContent =
      `Loading LGAs in ${stateName}...`;

    loading.classList.remove('hidden');
  }

  try {
    const response = await fetch(
      `/api/map-data?state_id=${encodeURIComponent(
        stateId
      )}`
    );

    if (!response.ok) {
      throw new Error(
        `LGA map API failed: ${response.status}`
      );
    }

    mapData = await response.json();

    await loadLgaBoundaries();

    renderLgaMap();
    renderReports();
  } catch (error) {
    console.error(
      'Unable to load LGA view:',
      error
    );

    if (loading) {
      loading.textContent =
        `Unable to load LGAs in ${stateName}.`;
    }
  }
}

  function renderNigeriaMap(geoJson) {
    currentMapLevel = 'state';
    mapData.selected_state = null;
    mapData.selected_lga = null;
    const maximum = Math.max(
      ...mapData.states.map(item => Number(item.total || 0)),
      1
    );

    if (!leafletMap) {
  leafletMap = L.map(
    'nigeriaMap',
    {
      zoomControl: true,
      attributionControl: true,
      minZoom: 5,
      maxZoom: 11,
      scrollWheelZoom: false
    }
  );

  leafletMap
    .attributionControl
    .setPrefix(false);
} else {
  clearCurrentMapLayer();
}

    geoJsonLayer = L.geoJSON(geoJson, {
      style(feature) {
        const stateName = geoJsonStateName(feature);
        const stats = stateStatsByName(stateName);

        return {
          weight: 1.2,
          color: '#ffffff',
          opacity: 1,
          fillColor: getMapFill(
            Number(stats.total || 0),
            maximum
          ),
          fillOpacity: .86
        };
      },

      onEachFeature(feature, layer) {
        const stateName = geoJsonStateName(feature);
        const stats = stateStatsByName(stateName);

        layer.bindTooltip(
          buildTooltip(stateName, stats),
          {
            sticky: true,
            direction: 'auto',
            offset: [0, 12],
            className: 'yerp-map-tooltip',
            opacity: 1
          }
        );

        layer.on({
          mouseover(event) {
            const target = event.target;

            target.setStyle({
              weight: 2.2,
              color: '#475467',
              fillOpacity: .96
            });

            if (!L.Browser.ie && !L.Browser.opera && !L.Browser.edge) {
              target.bringToFront();
            }
          },

          mouseout(event) {
            if (event.target !== selectedLayer) {
              geoJsonLayer.resetStyle(event.target);
            }
          },

          async click() {
  selectMapState(
    layer,
    stateName,
    stats
  );

  await switchToLgaView(
    stats.state_id,
    stateName
  );
}
        });
      }
    }).addTo(leafletMap);

    const bounds = geoJsonLayer.getBounds();

    leafletMap.fitBounds(bounds, {
      padding: [20, 20]
    });

    document
      .getElementById('mapLoading')
      ?.classList.add('hidden');

    setTimeout(() => {
      leafletMap.invalidateSize();
    }, 150);

    selectStateFromQuery();
  }

  function buildLgaTooltip(lgaName, stats) {
  return `
    <div class="map-tooltip-card">
      <strong>${escapeHtml(lgaName)}</strong>

      <div class="map-tooltip-stats">
        <div class="map-tooltip-stat">
          <span>Total</span>
          <b>${Number(stats.total || 0)}</b>
        </div>

        <div class="map-tooltip-stat">
          <span>Verified</span>
          <b>${Number(stats.verified || 0)}</b>
        </div>

        <div class="map-tooltip-stat">
          <span>High</span>
          <b>${Number(stats.high || 0)}</b>
        </div>

        <div class="map-tooltip-stat">
          <span>Critical</span>
          <b>${Number(stats.critical || 0)}</b>
        </div>
      </div>

      <span class="map-tooltip-help">
        Click to view reports from this LGA
      </span>
    </div>
  `;
}

function clearCurrentMapLayer() {
  if (
    leafletMap &&
    geoJsonLayer &&
    leafletMap.hasLayer(geoJsonLayer)
  ) {
    leafletMap.removeLayer(geoJsonLayer);
  }

  geoJsonLayer = null;
  selectedLayer = null;
}

function renderLgaMap() {
  if (
    !leafletMap ||
    !lgaGeoJson ||
    !mapData.selected_state
  ) {
    return;
  }

  clearCurrentMapLayer();

  currentMapLevel = 'lga';

  const selectedStateName =
    mapData.selected_state.name;

  const stateFeatures = lgaGeoJson.features.filter(
    feature =>
      normalizeStateName(
        geoJsonLgaState(feature)
      ) ===
      normalizeStateName(selectedStateName)
  );

  if (!stateFeatures.length) {
    console.error(
      `No LGA boundaries found for ${selectedStateName}.`
    );

    const loading = document.getElementById(
      'mapLoading'
    );

    if (loading) {
      loading.textContent =
        `Unable to find LGA boundaries for ${selectedStateName}.`;

      loading.classList.remove('hidden');
    }

    return;
  }

  const selectedStateGeoJson = {
    type: 'FeatureCollection',
    features: stateFeatures
  };

  const maximum = Math.max(
    ...mapData.lgas.map(
      item => Number(item.total || 0)
    ),
    1
  );

  geoJsonLayer = L.geoJSON(
    selectedStateGeoJson,
    {
      style(feature) {
        const lgaName =
          geoJsonLgaName(feature);

        const stats =
          lgaStatsByName(lgaName);

        return {
          weight: 1.4,
          color: '#ffffff',
          opacity: 1,
          fillColor: getMapFill(
            Number(stats.total || 0),
            maximum
          ),
          fillOpacity: .9
        };
      },

      onEachFeature(feature, layer) {
        const lgaName =
          geoJsonLgaName(feature);

        const stats =
          lgaStatsByName(lgaName);

        layer.bindTooltip(
          buildLgaTooltip(
            lgaName,
            stats
          ),
          {
            sticky: true,
            direction: 'auto',
            offset: [0, 12],
            className: 'yerp-map-tooltip',
            opacity: 1
          }
        );

        layer.on({
          mouseover(event) {
            const target = event.target;

            target.setStyle({
              weight: 2.5,
              color: '#475467',
              fillOpacity: 1
            });

            if (
              !L.Browser.ie &&
              !L.Browser.opera &&
              !L.Browser.edge
            ) {
              target.bringToFront();
            }
          },

          mouseout(event) {
            if (
              event.target !== selectedLayer &&
              geoJsonLayer
            ) {
              geoJsonLayer.resetStyle(
                event.target
              );
            }
          },

          click() {
            selectMapLga(
              layer,
              lgaName,
              stats
            );
          }
        });
      }
    }
  ).addTo(leafletMap);

  leafletMap.fitBounds(
    geoJsonLayer.getBounds(),
    {
      padding: [25, 25],
      maxZoom: 10
    }
  );

  setText(
    'selectedStateLabel',
    selectedStateName
  );

  updateMapHeadingForLgaView(
    selectedStateName
  );

  showBackToNigeriaButton();

  document
    .getElementById('mapLoading')
    ?.classList.add('hidden');

  setTimeout(() => {
    leafletMap.invalidateSize();
  }, 150);
}

function selectMapLga(
  layer,
  lgaName,
  stats
) {
  if (
    selectedLayer &&
    selectedLayer !== layer &&
    geoJsonLayer
  ) {
    geoJsonLayer.resetStyle(
      selectedLayer
    );

    selectedLayer
      .getElement()
      ?.classList.remove(
        'map-state-selected'
      );
  }

  selectedLayer = layer;

  layer.setStyle({
    weight: 3.5,
    color: '#080b2d',
    dashArray: '',
    fillOpacity: 1
  });

  layer
    .getElement()
    ?.classList.add(
      'map-state-selected'
    );

  mapData.selected_lga = stats.lga_id
    ? {
        id: stats.lga_id,
        name: stats.lga_name
      }
    : null;

  setText(
    'selectedStateLabel',
    mapData.selected_state
      ? `${lgaName}, ${mapData.selected_state.name}`
      : lgaName
  );

  renderReports();

  if (layer.getBounds) {
    leafletMap.fitBounds(
      layer.getBounds(),
      {
        padding: [45, 45],
        maxZoom: 11
      }
    );
  }
}

function updateMapHeadingForLgaView(
  stateName
) {
  setText(
    'mapAreaTitle',
    `Reports by LGA in ${stateName}`
  );

  setText(
    'mapAreaDescription',
    `Click an LGA to view verified reports from that area.`
  );
}

function updateMapHeadingForStateView() {
  setText(
    'mapAreaTitle',
    'Reports by state'
  );

  setText(
    'mapAreaDescription',
    'Click a state to see the reports linked to it.'
  );
}

function showBackToNigeriaButton() {
  const button =
    document.getElementById(
      'backToNigeriaMap'
    );

  if (button) {
    button.hidden = false;
  }
}

function hideBackToNigeriaButton() {
  const button =
    document.getElementById(
      'backToNigeriaMap'
    );

  if (button) {
    button.hidden = true;
  }
}

async function returnToNigeriaMap() {
  const loading =
    document.getElementById(
      'mapLoading'
    );

  if (loading) {
    loading.textContent =
      'Loading Nigeria map...';

    loading.classList.remove('hidden');
  }

  try {
    const response = await fetch(
      '/api/map-data'
    );

    if (!response.ok) {
      throw new Error(
        `Map API failed: ${response.status}`
      );
    }

    mapData = await response.json();

    currentMapLevel = 'state';
    selectedLayer = null;

    document
      .getElementById(
        'stateFilter'
      ).value = '';

    clearCurrentMapLayer();

    renderNigeriaMap(
      nationalGeoJson
    );

    renderStateRanking();
    renderReports();

    updateMapHeadingForStateView();
    hideBackToNigeriaButton();

    setText(
      'selectedStateLabel',
      'All locations'
    );
  } catch (error) {
    console.error(
      'Unable to return to Nigeria map:',
      error
    );

    if (loading) {
      loading.textContent =
        'Unable to reload Nigeria map.';
    }
  }
}

  function selectStateFromQuery() {
    const queryState =
      new URLSearchParams(window.location.search).get('state');

    if (!queryState || !geoJsonLayer) return;

    geoJsonLayer.eachLayer(layer => {
      const stateName = geoJsonStateName(layer.feature);

      if (
        normalizeStateName(stateName) ===
        normalizeStateName(queryState)
      ) {
        const stats = stateStatsByName(stateName);
        selectMapState(layer, stateName, stats);
      }
    });
  }

  async function loadNigeriaBoundaries() {
    try {
      const response = await fetch(
        'assets/data/nigeria-states.geojson'
      );

      if (!response.ok) {
        throw new Error(
          `Boundary file failed: ${response.status}`
        );
      }

      nationalGeoJson = await response.json();

      renderNigeriaMap(nationalGeoJson);
    } catch (error) {
      console.error('Nigeria boundary error:', error);

      const loading = document.getElementById('mapLoading');

      if (loading) {
        loading.textContent =
          'Unable to load Nigeria state boundaries.';
      }
    }
  }

  async function loadLgaBoundaries() {

    if (lgaGeoJson) return;

    const response = await fetch(
      "assets/data/nigeria-lgas.geojson"
    );

    if (!response.ok) {
      throw new Error("Unable to load LGA boundaries");
    }

    lgaGeoJson = await response.json();

  }

  function renderStateRanking() {
    const container = document.getElementById('stateRanking');

    if (!mapData.states.length) {
      container.innerHTML =
        '<div class="empty-state">No state report data yet.</div>';
      return;
    }

    const max = Math.max(
      ...mapData.states.map(state => Number(state.total || 0)),
      1
    );

    container.innerHTML = mapData.states.map((state, index) => {
      const total = Number(state.total || 0);
      const width = Math.max(6, Math.round((total / max) * 100));

      return `
        <button
          type="button"
          class="state-row"
          data-state-id="${state.state_id ?? ''}"
          data-state-name="${escapeHtml(state.state_name || 'Unknown')}"
        >
          <span class="state-rank">${index + 1}</span>

          <span class="state-name">
            ${escapeHtml(state.state_name || 'Unknown')}
          </span>

          <span class="state-bar" style="--w:${width}%;">
            <span></span>
          </span>

          <span class="state-total">${total}</span>
        </button>
      `;
    }).join('');

    container.querySelectorAll('.state-row').forEach(row => {
      row.addEventListener('click', () => {
        const stateId = row.dataset.stateId;
        const stateName = row.dataset.stateName;

        document.getElementById('stateFilter').value = stateId;

        setText('selectedStateLabel', stateName);

        container.querySelectorAll('.state-row').forEach(item => {
          item.classList.remove('active');
        });

        row.classList.add('active');

        renderReports();

        if (geoJsonLayer) {
          geoJsonLayer.eachLayer(layer => {
            const boundaryName = geoJsonStateName(layer.feature);

            if (
              normalizeStateName(boundaryName) ===
              normalizeStateName(stateName)
            ) {
              const stats = stateStatsByName(boundaryName);
              selectMapState(layer, boundaryName, stats);
            }
          });
        }
      });
    });
  }

  function getFilteredReports() {
    const stateId = document.getElementById('stateFilter').value;
    const selectedLgaId = mapData.selected_lga?.id || '';
    const category = document.getElementById('categoryFilter').value;
    const severity = document.getElementById('severityFilter').value;

    const search = document
      .getElementById('reportSearch')
      .value
      .toLowerCase()
      .trim();

    return mapData.reports.filter(report => {
      const matchState =
        !stateId ||
        String(report.state_id || '') === String(stateId);
      const matchLga =
        !selectedLgaId ||
        String(report.lga_id || '') ===
        String(selectedLgaId);

      const matchCategory =
        !category || report.category === category;

      const matchSeverity =
        !severity ||
        String(report.severity || '').toLowerCase() === severity;

      const haystack = [
        report.state_name,
        report.lga_name,
        report.category,
        report.description,
        report.reference
      ]
        .filter(Boolean)
        .join(' ')
        .toLowerCase();

      const matchSearch =
        !search || haystack.includes(search);

      return (
        matchState &&
         matchLga &&
        matchCategory &&
        matchSeverity &&
        matchSearch
      );
    });
  }

  function renderReports() {
    const container = document.getElementById('mapReportList');
    const stateFilter = document.getElementById('stateFilter');
    const reports = getFilteredReports();

    const selectedStateName =
      stateFilter.options[stateFilter.selectedIndex]?.text ||
      'All locations';

    setText(
      'selectedStateLabel',
      stateFilter.value ? selectedStateName : 'All locations'
    );

    if (!reports.length) {
      container.innerHTML = `
        <div class="empty-state">
          No verified reports match these filters.
        </div>
      `;
      return;
    }

    container.innerHTML = reports.map(report => `
      <article class="report-card">
        <div class="report-card-top">
          <div class="report-location">
            📍 ${escapeHtml(
              report.state_name || 'Location unknown'
            )}
            ${
              report.lga_name
                ? ` · ${escapeHtml(report.lga_name)}`
                : ''
            }
          </div>

          <span class="severity-pill ${severityClass(report.severity)}">
            ${escapeHtml(report.severity || 'low')}
          </span>
        </div>

        <span class="report-category">
          ${escapeHtml(report.category || 'Election issue')}
        </span>

        <p>${escapeHtml(report.description || '')}</p>

        <div class="report-meta">
          <span>${escapeHtml(report.reference || '')}</span>

          <span>
            ${formatDate(
              report.incident_date || report.created_at
            )}
          </span>
        </div>
      </article>
    `).join('');
  }

  function setupFilters() {
    const stateFilter = document.getElementById('stateFilter');

    stateFilter.addEventListener(
  'change',
  async () => {
    const stateId =
      stateFilter.value;

    if (!stateId) {
      await returnToNigeriaMap();
      return;
    }

    const stateData =
      mapData.states.find(
        state =>
          String(state.state_id) ===
          String(stateId)
      );

    if (!stateData) {
      return;
    }

    await switchToLgaView(
      stateData.state_id,
      stateData.state_name
    );
  }
);

    ['categoryFilter', 'severityFilter'].forEach(id => {
      document
        .getElementById(id)
        .addEventListener('change', renderReports);
    });

    document
      .getElementById('reportSearch')
      .addEventListener('input', renderReports);

    document
      .getElementById('resetFilters')
      .addEventListener('click', () => {
        document.getElementById('stateFilter').value = '';
        document.getElementById('categoryFilter').value = '';
        document.getElementById('severityFilter').value = '';
        document.getElementById('reportSearch').value = '';

        document
          .querySelectorAll('.state-row')
          .forEach(row => row.classList.remove('active'));

        if (selectedLayer && geoJsonLayer) {
          geoJsonLayer.resetStyle(selectedLayer);
          selectedLayer = null;
        }

        if (leafletMap && geoJsonLayer) {
          leafletMap.fitBounds(geoJsonLayer.getBounds(), {
            padding: [20, 20]
          });
        }

        renderReports();
      });

      document
  .getElementById(
    'backToNigeriaMap'
  )
  ?.addEventListener(
    'click',
    returnToNigeriaMap
  );
  }

  async function loadMapData() {
    try {
      const response = await fetch('/api/map-data');

      if (!response.ok) {
        throw new Error(`Map API failed: ${response.status}`);
      }

      mapData = await response.json();

      updateSummary();
      populateFilters();
      renderStateRanking();
      setupFilters();
      renderReports();

      await loadNigeriaBoundaries();

      if (window.AOS) {
        window.AOS.refresh();
      }
    } catch (error) {
      console.error('Map page error:', error);

      document.getElementById('stateRanking').innerHTML =
        '<div class="empty-state">Unable to load state data.</div>';

      document.getElementById('mapReportList').innerHTML =
        '<div class="empty-state">Unable to load reports.</div>';

      const loading = document.getElementById('mapLoading');

      if (loading) {
        loading.textContent = 'Unable to load map data.';
      }
    }
  }

  document.addEventListener('DOMContentLoaded', loadMapData);
})();
