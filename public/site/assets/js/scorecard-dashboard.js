(function () {
  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  }

  function escapeHtml(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function safeNumber(value) {
  const parsed = Number(value);

  return Number.isFinite(parsed)
    ? parsed
    : 0;
}

function trendPointLabel(item) {
  return (
    item?.short_label ||
    item?.label ||
    'Assessment'
  );
}

  function percent(value) {
    return Math.round(Number(value || 0));
  }

  function renderReportCategories(charts, stats) {
    const el = document.getElementById('reportsCategoryList');
    if (!el) return;

    const categories = charts.reports_by_category || [];
    const total = Number(stats.citizen_reports || 0);
    const colors = ['#22c55e', '#f59e0b', '#fb923c', '#8b5cf6', '#cbd5e1'];

    if (!categories.length || total === 0) {
      el.innerHTML = '<p style="color:#667085;">No report categories yet.</p>';
      return;
    }

    el.innerHTML = categories.slice(0, 5).map((item, index) => {
      const count = Number(item.total || 0);
      const pct = Math.round((count / total) * 100);

      return `
        <div class="legend-item">
          <span class="legend-dot" style="--dot:${colors[index % colors.length]};"></span>
          <span>${escapeHtml(item.category)}</span>
          <span class="legend-pct">${pct}%</span>
          <span class="legend-count">${count}</span>
        </div>
      `;
    }).join('');
  }

  function updateReportsDonut(charts, stats) {
    const donut = document.getElementById('reportsDonut');
    if (!donut) return;

    const categories = charts.reports_by_category || [];
    const total = Number(stats.citizen_reports || 0);

    if (!categories.length || total === 0) return;

    const colors = ['#22c55e', '#f59e0b', '#fb923c', '#8b5cf6', '#cbd5e1'];

    let start = 0;

    const segments = categories.slice(0, 5).map((item, index) => {
      const count = Number(item.total || 0);
      const pct = (count / total) * 100;
      const end = start + pct;
      const segment = `${colors[index % colors.length]} ${start}% ${end}%`;
      start = end;
      return segment;
    });

    donut.style.background = `conic-gradient(${segments.join(', ')})`;
  }

  function renderPriorityIssues(charts, stats) {
    const grid = document.getElementById('priorityIssuesGrid');
    if (!grid) return;

    const categories = charts.reports_by_category || [];
    const total = Number(stats.citizen_reports || 0);

    if (!categories.length || total === 0) {
      grid.innerHTML = '<p style="color:#667085;">No priority issues yet.</p>';
      return;
    }

    const icons = ['🪪', '📡', '👥', '📟'];
    const colors = [
      ['#22c55e', '#f59e0b'],
      ['#f59e0b', '#f97316'],
      ['#8b5cf6', '#22c55e'],
      ['#16a34a', '#22c55e']
    ];

    grid.innerHTML = categories.slice(0, 4).map((item, index) => {
      const count = Number(item.total || 0);
      const pct = Math.round((count / total) * 100);
      const [c1, c2] = colors[index % colors.length];

      return `
        <article class="issue-card">
          <div class="issue-icon" style="background:#f8fafc;color:${c1};">${icons[index % icons.length]}</div>
          <h3 class="issue-title">${escapeHtml(item.category)}</h3>
          <div class="issue-percent"><strong style="color:${c1};">${pct}%</strong><span>${count} Reports</span></div>
          <div class="bar-track"><span class="bar-fill" style="--w:${pct}%;--c1:${c1};--c2:${c2};"></span></div>
          <p class="issue-desc">Citizen reports linked to ${escapeHtml(item.category)}.</p>
          <span class="impact-pill ${pct >= 20 ? 'impact-high' : 'impact-medium'}">${pct >= 20 ? 'High Impact' : 'Medium Impact'}</span>
        </article>
      `;
    }).join('');
  }

  function scoreTag(score) {
    if (score >= 70) return { label: 'Good', className: 'tag-good' };
    if (score >= 45) return { label: 'Moderate', className: 'tag-mod' };
    return { label: 'Needs Work', className: 'tag-work' };
  }

  function renderAssessmentBreakdown(stats, breakdown) {
  const el = document.getElementById('assessmentBreakdownList');
  if (!el) return;

  const rows = [
    ['⚖️', 'Legal Framework', 'Clarity of laws and regulations', breakdown.legal_score, 20],
    ['📡', 'Administrative Readiness', 'Institutional capacity and preparation', breakdown.administrative_score, 25],
    ['📣', 'Public Communication', 'Voter education and outreach', breakdown.communication_score, 15],
    ['🛠️', 'Operational Evidence', 'Implementation and field performance', breakdown.operational_score, 30],
    ['🕵️', 'Transparency & Accountability', 'Oversight and public accountability', breakdown.transparency_score, 10],
  ];

  el.innerHTML = rows.map(([icon, title, sub, rawScore, max]) => {
    const score = Math.round(Number(rawScore || 0));
    const pct = max > 0 ? Math.round((score / max) * 100) : 0;
    const tag = scoreTag(pct);

    return `
      <div class="score-row">
        <div class="score-row-icon mi-blue">${icon}</div>
        <div class="score-row-title"><strong>${title}</strong><span>${sub}</span></div>
        <div class="small-track" style="--w:${pct}%;--c1:#22c55e;--c2:#16a34a;"><span></span></div>
        <div class="score-val">${score}/${max}</div>
        <div class="tag ${tag.className}">${tag.label}</div>
      </div>
    `;
  }).join('');
}

  function updateReportStatus(stats) {
    setText('reportsVerified', stats.verified_reports || 0);
    setText('reportsPending', stats.pending_reports || 0);
    setText('reportsResolved', stats.resolved_reports || 0);
    setText('reportsRejected', stats.rejected_reports || 0);
  }

  async function loadDashboard() {
    try {
      const res = await fetch('/api/dashboard');
      if (!res.ok) throw new Error('Dashboard API failed');

      const data = await res.json();
      const stats = data.stats || {};
      const charts = data.charts || {};
      const breakdown = data.assessment_breakdown || {};

      setText('dashboardOverallScore', `${percent(stats.overall_score)}%`);
      setText('dashboardTotalReforms', stats.total_reforms || 0);
      setText('dashboardReports', stats.citizen_reports || 0);
      setText('dashboardCriticalGaps', stats.delayed || 0);
      setText('dashboardStates', 37);

      setText('scorecardOverallScore', `${percent(stats.overall_score)}%`);
      setText('reportsTotal', stats.citizen_reports || 0);

      renderPriorityIssues(charts, stats);
      renderAssessmentBreakdown(stats, breakdown);
      renderReportCategories(charts, stats);
      updateReportsDonut(charts, stats);
      updateReportStatus(stats);
      renderTrendChart(
        Array.isArray(charts.reform_event_trend)
          ? charts.reform_event_trend
          : []
      );
      renderStateReports(charts);

      if (window.AOS) AOS.refresh();
    } catch (error) {
      console.error('Scorecard dashboard error:', error);
    }
  }

  document.addEventListener('DOMContentLoaded', loadDashboard);

  function renderTrendChart(items = []) {
  const svg = document.getElementById('trendSvg');
  const axis = document.getElementById('trendAxis');

  if (!svg) {
    return;
  }

  /*
  |--------------------------------------------------------------------------
  | Keep only completed assessment points
  |--------------------------------------------------------------------------
  |
  | Future events must not be plotted as zero because zero means that
  | implementation failed. Events without scores should be excluded from
  | the connected line.
  |
  */

  const assessedItems = Array.isArray(items)
    ? items.filter(item => {
        const hasScore =
          item?.score !== null &&
          item?.score !== undefined &&
          Number.isFinite(Number(item.score));

        return hasScore &&
          String(item?.status || 'assessed') === 'assessed';
      })
    : [];

  /*
  |--------------------------------------------------------------------------
  | Empty state
  |--------------------------------------------------------------------------
  */

  if (!assessedItems.length) {
    svg.innerHTML = `
      <text
        x="300"
        y="105"
        text-anchor="middle"
        fill="#64748b"
        font-size="15"
        font-weight="700"
      >
        No electoral assessment trend is available yet.
      </text>
    `;

    if (axis) {
      axis.innerHTML = '';
    }

    setText('trendCurrentValue', '--');

    return;
  }

  /*
  |--------------------------------------------------------------------------
  | Chart dimensions
  |--------------------------------------------------------------------------
  */

  const width = 600;
  const height = 210;

  /*
   * Add horizontal breathing room so the first and final circles are not
   * clipped against the SVG edges.
   */

  const horizontalPadding = 18;
  const usableWidth = width - (horizontalPadding * 2);

  /*
   * With one point, place it in the centre. With multiple points,
   * distribute them evenly.
   */

  const gap = assessedItems.length > 1
    ? usableWidth / (assessedItems.length - 1)
    : 0;

  /*
  |--------------------------------------------------------------------------
  | Convert assessments into SVG points
  |--------------------------------------------------------------------------
  */

  const points = assessedItems.map((item, index) => {
    const value = Math.max(
      0,
      Math.min(
        100,
        safeNumber(item.score)
      )
    );

    const x = assessedItems.length === 1
      ? width / 2
      : horizontalPadding + (index * gap);

    const y = height - ((value / 100) * height);

    return {
      x,
      y,
      value,
      item
    };
  });

  const pointString = points
    .map(point => `${point.x},${point.y}`)
    .join(' ');

  const firstPoint = points[0];
  const lastPoint = points[points.length - 1];

  /*
  |--------------------------------------------------------------------------
  | Calculate baseline comparison for the final point
  |--------------------------------------------------------------------------
  */

  const baselineItem = assessedItems.find(item =>
    item?.assessment_type === 'baseline' ||
    item?.type === 'baseline'
  );

  const baselineScore = baselineItem
    ? safeNumber(baselineItem.score)
    : null;

  const finalDifference = baselineScore !== null
    ? lastPoint.value - baselineScore
    : null;

  const differenceLabel = finalDifference === null
    ? ''
    : finalDifference > 0
      ? `+${finalDifference.toFixed(1)} pts`
      : finalDifference < 0
        ? `${finalDifference.toFixed(1)} pts`
        : 'No change';

  /*
  |--------------------------------------------------------------------------
  | Create chart line and area
  |--------------------------------------------------------------------------
  */

  const lineMarkup = points.length > 1
    ? `
      <polyline
        points="${pointString}"
        fill="none"
        stroke="#22c55e"
        stroke-width="4"
        stroke-linecap="round"
        stroke-linejoin="round"
      />

      <polygon
        points="
          ${pointString}
          ${lastPoint.x},${height}
          ${firstPoint.x},${height}
        "
        fill="rgba(34,197,94,.09)"
        stroke="none"
      />
    `
    : '';

  /*
  |--------------------------------------------------------------------------
  | Create assessment circles
  |--------------------------------------------------------------------------
  */

  const pointMarkup = points.map((point, index) => {
    const isLastPoint =
      index === points.length - 1;

    const pointRadius =
      isLastPoint ? 8 : 7;

    const title = escapeHtml(
      point.item?.label ||
      point.item?.short_label ||
      'Assessment'
    );

    return `
      <g class="trend-point">
        <title>
          ${title}: ${point.value}%
        </title>

        <circle
          cx="${point.x}"
          cy="${point.y}"
          r="${pointRadius}"
          fill="#ffffff"
          stroke="#22c55e"
          stroke-width="4"
        />
      </g>
    `;
  }).join('');

  /*
  |--------------------------------------------------------------------------
  | Final-point score callout
  |--------------------------------------------------------------------------
  */

  const calloutWidth = 72;
  const calloutHeight = 30;

  const calloutX = Math.min(
    width - calloutWidth,
    Math.max(
      0,
      lastPoint.x - (calloutWidth / 2)
    )
  );

  const calloutY = Math.max(
    0,
    lastPoint.y - 44
  );

  const finalCallout = `
    <rect
      x="${calloutX}"
      y="${calloutY}"
      width="${calloutWidth}"
      height="${calloutHeight}"
      rx="14"
      fill="#22c55e"
    />

    <text
      x="${calloutX + (calloutWidth / 2)}"
      y="${calloutY + 20}"
      text-anchor="middle"
      fill="#ffffff"
      font-size="14"
      font-weight="800"
    >
      ${lastPoint.value}%
    </text>
  `;

  /*
  |--------------------------------------------------------------------------
  | Difference from baseline label
  |--------------------------------------------------------------------------
  */

  const differenceMarkup =
    finalDifference !== null &&
    assessedItems.length > 1
      ? `
        <text
          x="${Math.min(
            width - 5,
            Math.max(
              5,
              lastPoint.x
            )
          )}"
          y="${Math.min(
            height - 8,
            lastPoint.y + 30
          )}"
          text-anchor="${
            lastPoint.x > width - 90
              ? 'end'
              : 'middle'
          }"
          fill="${
            finalDifference > 0
              ? '#15803d'
              : finalDifference < 0
                ? '#dc2626'
                : '#64748b'
          }"
          font-size="11"
          font-weight="800"
        >
          ${escapeHtml(differenceLabel)}
        </text>
      `
      : '';

  svg.innerHTML = `
    ${lineMarkup}
    ${pointMarkup}
    ${finalCallout}
    ${differenceMarkup}
  `;

  /*
  |--------------------------------------------------------------------------
  | Render election labels below the chart
  |--------------------------------------------------------------------------
  */

  if (axis) {
  axis.innerHTML = points
    .map((point, index) => {
      const item = point.item;
      const label = trendPointLabel(item);

      const assessmentCount = safeNumber(
        item?.assessments_count
      );

      const leftPercentage =
        (point.x / width) * 100;

      const positionClass =
        index === 0
          ? 'is-first'
          : index === points.length - 1
            ? 'is-last'
            : '';

      return `
        <span
          class="trend-axis-item ${positionClass}"
          style="left:${leftPercentage}%"
        >
          <strong>
            ${escapeHtml(label)}
          </strong>

          <small>
            ${assessmentCount}
            reform assessment${
              assessmentCount === 1 ? '' : 's'
            }
          </small>
        </span>
      `;
    })
    .join('');
}



  /*
  |--------------------------------------------------------------------------
  | Optional headline value
  |--------------------------------------------------------------------------
  |
  | This only runs when the page has an element with this ID.
  |
  */

  setText(
    'trendCurrentValue',
    `${lastPoint.value}%`
  );
}

function renderStateReports(charts) {
  const container = document.getElementById('stateReportsList');
  if (!container) return;

  const rows = Array.isArray(charts.reports_by_state)
    ? charts.reports_by_state
    : [];

  if (!rows.length) {
    container.innerHTML =
      '<p style="color:#667085;">No state report data yet.</p>';
    return;
  }

  const visibleRows = rows.slice(0, 5);

  const highestTotal = Math.max(
    ...visibleRows.map(item => Number(item.total || 0)),
    1
  );

  container.innerHTML = visibleRows.map((item, index) => {
    const total = Number(item.total || 0);

    const width = Math.max(
      8,
      Math.round((total / highestTotal) * 100)
    );

    return `
      <a
        class="state-row"
        href="map.html?state=${encodeURIComponent(item.state_name || '')}"
      >
        <span class="state-rank">${index + 1}</span>

        <span class="state-name">
          ${escapeHtml(item.state_name || 'Unknown')}
        </span>

        <div class="state-bar" style="--w:${width}%;">
          <span></span>
        </div>

        <span class="state-total">${total}</span>
      </a>
    `;
  }).join('');
}

})();
