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

  function statusClass(status) {
    const value = String(status || '').toLowerCase();
    if (value.includes('delayed')) return 'status-delayed';
    if (value.includes('progress')) return 'status-progress';
    if (value.includes('implemented')) return 'status-active';
    if (value.includes('partial')) return 'status-partial';
    if (value.includes('monitor')) return 'status-monitoring';
    return 'status-progress';
  }

  function iconClass(index) {
    return ['mini-green', 'mini-orange', 'mini-purple', 'mini-yellow', 'mini-blue', 'mini-green'][index % 6];
  }

  function iconSymbol(index) {
    return ['🪪', '🗳️', '📟', '📡', '⚖️', '🏛️'][index % 6];
  }

  function updateStats(stats) {
    const overall = Math.round(Number(stats.overall_score || 0));
    const verified = Number(stats.verified_reports || 0);
    const reports = Number(stats.citizen_reports || 0);
    const verificationRate = reports > 0 ? Math.round((verified / reports) * 100) : 0;

    setText('heroOverallScore', `${overall}%`);
    setText('railOverallScore', `${overall}%`);
    setText('railImplemented', stats.implemented || 0);
    setText('railInProgress', stats.in_progress || 0);
    setText('railDelayed', stats.delayed || 0);

    setText('monitorCitizenReports', reports);
    setText('monitorVerifiedReports', verified);
    setText('monitorStates', 37);
    setText('monitorVerificationRate', `${verificationRate}%`);
  }

  function renderFeaturedReforms(reforms) {
    const grid = document.getElementById('featuredReformsGrid');
    if (!grid) return;

    if (!reforms.length) {
      grid.innerHTML = '<p style="color:#667085;">No featured reforms yet.</p>';
      return;
    }

    grid.innerHTML = reforms.slice(0, 6).map((reform, index) => `
      <a href="reform.html?slug=${escapeHtml(reform.slug)}" class="mini-reform-card">
        <div class="mini-icon ${iconClass(index)}">${iconSymbol(index)}</div>
        <h3 class="mini-title">${escapeHtml(reform.title)}</h3>
        <span class="mini-status ${statusClass(reform.status)}">${escapeHtml(reform.status)}</span>
        <p class="mini-desc">${escapeHtml(reform.summary || reform.overview || 'Track implementation progress.')}</p>
      </a>
    `).join('');
  }

  function severityLabel(value) {
  const severity = String(value || '')
    .toLowerCase()
    .trim();

  if (severity === 'critical') {
    return 'Urgent';
  }

  if (severity === 'high') {
    return 'Needs Attention';
  }

  if (severity === 'medium') {
    return 'Worth Checking';
  }

  if (severity === 'low') {
    return 'Reported';
  }

  return 'New Report';
}

function severityClass(value) {
  const severity = String(value || '')
    .toLowerCase()
    .trim();

  if (severity === 'critical') {
    return 'alert-critical';
  }

  if (severity === 'high') {
    return 'alert-high';
  }

  if (severity === 'medium') {
    return 'alert-medium';
  }

  return 'alert-low';
}

function timeAgo(value) {
  if (!value) {
    return '';
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return '';
  }

  const seconds = Math.floor(
    (Date.now() - date.getTime()) / 1000
  );

  if (seconds < 60) {
    return 'Just now';
  }

  const minutes = Math.floor(seconds / 60);

  if (minutes < 60) {
    return `${minutes} min${minutes === 1 ? '' : 's'} ago`;
  }

  const hours = Math.floor(minutes / 60);

  if (hours < 24) {
    return `${hours} hour${hours === 1 ? '' : 's'} ago`;
  }

  const days = Math.floor(hours / 24);

  if (days < 7) {
    return `${days} day${days === 1 ? '' : 's'} ago`;
  }

  return date.toLocaleDateString('en-NG', {
    day: 'numeric',
    month: 'short'
  });
}

function renderAlerts(reports = []) {
  const list = document.getElementById(
    'latestAlertsList'
  );

  if (!list) {
    return;
  }

  if (!Array.isArray(reports) || !reports.length) {
    list.innerHTML = `
      <div class="alerts-empty">
        <strong>No fresh reports yet.</strong>
        <span>
          Be the first to tell us what is happening in your area.
        </span>
      </div>
    `;

    return;
  }

  list.innerHTML = reports
    .slice(0, 4)
    .map(report => {
      const severity =
        report?.severity || 'low';

      const description =
        report?.description ||
        report?.category ||
        'A citizen report was submitted.';

      const locationParts = [
        report?.state_name,
        report?.lga_name
      ].filter(Boolean);

      const location = locationParts.length
        ? locationParts.join(', ')
        : 'Nigeria';

      const reportTime = timeAgo(
        report?.created_at ||
        report?.updated_at
      );

      const verificationStatus = String(
        report?.verification_status || ''
      ).toLowerCase();

      const verificationLabel =
        verificationStatus === 'verified'
          ? 'Verified'
          : verificationStatus === 'pending_review'
            ? 'Under review'
            : '';

      const reference = report?.reference
        ? `?reference=${encodeURIComponent(
            report.reference
          )}`
        : '';

      return `
        <a
          class="alert-row citizen-alert-row"
          href="citizen-reports.html${reference}"
        >
          <div
            class="alert-icon ${severityClass(severity)}"
            aria-hidden="true"
          >
            △
          </div>

          <div class="alert-content">
            <div class="alert-copy">
              ${escapeHtml(description)}
            </div>

            <div class="alert-report-meta">
              <span>
                ${escapeHtml(location)}
              </span>

              ${
                reportTime
                  ? `
                    <span aria-hidden="true">•</span>
                    <span>
                      ${escapeHtml(reportTime)}
                    </span>
                  `
                  : ''
              }

              ${
                verificationLabel
                  ? `
                    <span aria-hidden="true">•</span>
                    <span class="${
                      verificationStatus === 'verified'
                        ? 'report-verified'
                        : 'report-review'
                    }">
                      ${escapeHtml(verificationLabel)}
                    </span>
                  `
                  : ''
              }
            </div>
          </div>

          <div
            class="alert-severity ${severityClass(severity)}"
          >
            ${escapeHtml(
              severityLabel(severity)
            )}
          </div>
        </a>
      `;
    })
    .join('');
}

  async function loadHomeDashboard() {
    try {
      const response = await fetch('/api/dashboard');
      if (!response.ok) throw new Error('Dashboard API failed');

      const data = await response.json();

      updateStats(data.stats || {});
      renderFeaturedReforms(data.featured_reforms || []);
      renderAlerts(data.latest_reports || []);

      if (window.AOS) AOS.refresh();
    } catch (error) {
      console.error('Home dashboard error:', error);

      const grid = document.getElementById('featuredReformsGrid');
      if (grid) grid.innerHTML = '<p style="color:#e11d48;">Unable to load reforms.</p>';

      const alerts = document.getElementById('latestAlertsList');
      if (alerts) alerts.innerHTML = '<p style="color:#e11d48;">Unable to load alerts.</p>';
    }
  }

  document.addEventListener('DOMContentLoaded', loadHomeDashboard);
})();
