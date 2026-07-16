(function () {
  async function getDashboard() {
    const response = await fetch('/api/dashboard');

    if (!response.ok) {
      throw new Error('Dashboard API failed: ' + response.status);
    }

    return response.json();
  }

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
    return ['mini-green', 'mini-orange', 'mini-green', 'mini-yellow', 'mini-purple', 'mini-blue'][index % 6];
  }

  function iconSymbol(index) {
    return ['▣', '☷', '▤', '⇧', '⚖', '♚'][index % 6];
  }

  function timeAgo(dateString) {
    if (!dateString) return '';

    const date = new Date(dateString);
    const seconds = Math.floor((new Date() - date) / 1000);

    if (seconds < 60) return 'just now';

    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes}m ago`;

    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h ago`;

    const days = Math.floor(hours / 24);
    return `${days}d ago`;
  }

  function alertIconClass(severity) {
    const value = String(severity || '').toLowerCase();

    if (value.includes('critical')) return 'alert-red';
    if (value.includes('high')) return 'alert-orange';
    if (value.includes('medium')) return 'alert-purple';

    return 'alert-green';
  }

  function updateHomepageStats(data) {
    const stats = data.stats || {};
    const overall = Math.round(stats.overall_score || 0);

    setText('heroOverallScore', `${overall}%`);
    setText('railOverallScore', `${overall}%`);
    setText('railImplemented', stats.implemented || 0);
    setText('railInProgress', stats.in_progress || 0);
    setText('railDelayed', stats.delayed || 0);

    setText('monitorCitizenReports', stats.citizen_reports || 0);
    setText('monitorVerifiedReports', stats.verified_reports || 0);
    setText('monitorStates', 37);

    const rate = stats.citizen_reports > 0
      ? Math.round((stats.verified_reports / stats.citizen_reports) * 100)
      : 0;

    setText('monitorVerificationRate', `${rate}%`);
  }

  function renderFeaturedReforms(data) {
    const grid = document.getElementById('featuredReformsGrid');
    if (!grid) return;

    const reforms = data.featured_reforms || [];

    if (!reforms.length) {
      grid.innerHTML = '<p style="color:#667085;">No featured reforms yet.</p>';
      return;
    }

    grid.innerHTML = reforms.slice(0, 6).map((reform, index) => {
      const title = escapeHtml(reform.title);
      const slug = escapeHtml(reform.slug);
      const summary = escapeHtml(reform.summary || 'No summary available.');
      const status = escapeHtml(reform.status || 'Monitoring');

      return `
        <a href="reforms/${slug}.html" class="mini-reform-card">
          <div class="mini-icon ${iconClass(index)}">${iconSymbol(index)}</div>
          <h3 class="mini-title">${title}</h3>
          <span class="mini-status ${statusClass(status)}">${status}</span>
          <p class="mini-desc">${summary}</p>
        </a>
      `;
    }).join('');
  }

  function renderLatestAlerts(data) {
    const list = document.getElementById('latestAlertsList');
    if (!list) return;

    const reports = data.latest_reports || [];

    if (!reports.length) {
      list.innerHTML = '<p style="color:#667085;">No recent alerts yet.</p>';
      return;
    }

    list.innerHTML = reports.slice(0, 4).map((report) => {
      const severity = escapeHtml(report.severity || 'medium');
      const description = escapeHtml(report.description || report.category || 'Citizen report submitted.');
      const createdAt = report.created_at || report.updated_at;

      return `
        <div class="alert-row">
          <div class="alert-icon ${alertIconClass(severity)}">△</div>
          <div class="alert-copy">${description}</div>
          <div class="alert-time">${timeAgo(createdAt)}</div>
        </div>
      `;
    }).join('');
  }

  document.addEventListener('DOMContentLoaded', async function () {
    try {
      const dashboard = await getDashboard();

      console.log('YERP dashboard loaded:', dashboard);

      updateHomepageStats(dashboard);
      renderFeaturedReforms(dashboard);
      renderLatestAlerts(dashboard);
    } catch (error) {
      console.error(error);
    }
  });
})();
