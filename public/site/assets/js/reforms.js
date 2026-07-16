(function () {
  let allReforms = [];

  const grid = document.getElementById('reformGrid');
  const countEl = document.getElementById('trackerCount');
  const emptyState = document.getElementById('emptyState');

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

  function scoreColor(score) {
    if (score >= 75) return '#22c55e';
    if (score >= 50) return '#f97316';
    if (score >= 25) return '#facc15';
    return '#f43f5e';
  }

  function iconClass(index) {
    return ['icon-red', 'icon-orange', 'icon-green', 'icon-yellow', 'icon-purple', 'icon-blue'][index % 6];
  }

  function iconSymbol(index) {
    return ['🪪', '🗳️', '📟', '📡', '⚖️', '🏛️'][index % 6];
  }

  function categorySlug(value) {
    return String(value || '')
      .toLowerCase()
      .replace(/&/g, 'and')
      .replace(/[^a-z0-9]+/g, '-')
      .replace(/^-|-$/g, '');
  }

  function renderReforms(reforms) {
    if (!grid) return;

    if (!reforms.length) {
      grid.innerHTML = '';
      if (emptyState) emptyState.style.display = 'block';
      if (countEl) countEl.textContent = 'Showing 0 priority reforms';
      return;
    }

    grid.innerHTML = reforms.map((reform, index) => {
      const title = escapeHtml(reform.title);
      const slug = escapeHtml(reform.slug);
      const category = escapeHtml(reform.category);
      const status = escapeHtml(reform.status);
      const priority = escapeHtml(reform.priority || 'Medium');
      const summary = escapeHtml(reform.summary || reform.overview || 'No summary available.');
      const score = Math.round(reform.overall_score || 0);
      const catSlug = categorySlug(reform.category);
      const statusSlug = categorySlug(reform.status);

      return `
        <article
          class="reform-card"
          data-category="${catSlug} ${statusSlug}"
          data-title="${title.toLowerCase()} ${summary.toLowerCase()} ${category.toLowerCase()} ${status.toLowerCase()}"
          data-aos="fade-up"
        >
          <div class="reform-head">
            <div class="reform-icon ${iconClass(index)}">${iconSymbol(index)}</div>
            <div class="score-badge" style="--score:${score}%;--score-color:${scoreColor(score)};">
              <span>${score}%</span>
            </div>
          </div>

          <div class="reform-category">${category}</div>
          <h3 class="reform-title">${title}</h3>
          <span class="status-pill ${statusClass(status)}">${status}</span>
          <p class="reform-desc">${summary}</p>

          <div class="metric-list">
            <div class="metric-line"><span>Priority</span><strong>${priority}</strong></div>
            <div class="metric-line"><span>Status</span><strong>${status}</strong></div>
            <div class="metric-line"><span>Score</span><strong>${score}%</strong></div>
          </div>

          <div class="card-actions">
            <a class="view-link" href="reform.html?slug=${slug}">View details ↗</a>
            <span class="last-updated">Updated recently</span>
          </div>
        </article>
      `;
    }).join('');

    if (countEl) {
      countEl.textContent = `Showing ${reforms.length} priority reform${reforms.length === 1 ? '' : 's'}`;
    }

    if (emptyState) emptyState.style.display = 'none';
    if (window.AOS) AOS.refresh();
  }

  async function loadReforms() {
    try {
      const response = await fetch('/api/reforms');

      if (!response.ok) {
        throw new Error('Reforms API failed: ' + response.status);
      }

      const json = await response.json();

      allReforms = Array.isArray(json)
        ? json
        : Array.isArray(json.data)
          ? json.data
          : [];

      renderReforms(allReforms);
      document.dispatchEvent(new Event('yerp:reforms-loaded'));

    } catch (error) {
      console.error(error);
      if (grid) grid.innerHTML = '<p style="color:#e11d48;">Unable to load reforms.</p>';
    }
  }

  function updateTrackerHero(stats) {
    setText('trackerOverallScore', `${Math.round(stats.overall_score || 0)}%`);
    setText('trackerTotalReforms', stats.total_reforms || 0);
    setText('trackerCriticalGaps', stats.delayed || 0);
    setText('trackerActiveMonitoring', (stats.in_progress || 0) + (stats.implemented || 0));
    setText('trackerCitizenEvidence', stats.citizen_reports || 0);
  }

  async function loadTrackerHero() {
    try {
      const response = await fetch('/api/dashboard');

      if (!response.ok) {
        throw new Error('Dashboard API failed: ' + response.status);
      }

      const data = await response.json();
      updateTrackerHero(data.stats || {});

    } catch (error) {
      console.error(error);
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    initFilters();
    loadTrackerHero();
    loadReforms();
  });
  function initFilters() {
  const buttons = document.querySelectorAll('.filter-btn');
  const searchInput = document.getElementById('reformSearch');

  let activeFilter = 'all';

  function updateCards() {
    const cards = document.querySelectorAll('.reform-card');
    const term = (searchInput?.value || '').toLowerCase().trim();

    let visible = 0;

    cards.forEach(card => {
      const categories = card.getAttribute('data-category') || '';
      const title = card.getAttribute('data-title') || '';
      const content = card.textContent.toLowerCase();

      const matchFilter = activeFilter === 'all' || categories.includes(activeFilter);
      const matchSearch = !term || title.includes(term) || content.includes(term);

      if (matchFilter && matchSearch) {
        card.style.display = '';
        visible++;
      } else {
        card.style.display = 'none';
      }
    });

    if (countEl) {
      countEl.textContent = `Showing ${visible} priority reform${visible === 1 ? '' : 's'}`;
    }

    if (emptyState) {
      emptyState.style.display = visible ? 'none' : 'block';
    }
  }

  buttons.forEach(btn => {
    btn.addEventListener('click', () => {
      buttons.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      activeFilter = btn.getAttribute('data-filter') || 'all';
      updateCards();
    });
  });

  if (searchInput) {
    searchInput.addEventListener('input', updateCards);
  }

  document.addEventListener('yerp:reforms-loaded', updateCards);
}
})();
