(function () {
  const form = document.getElementById('citizenReportForm');
  const panels = document.querySelectorAll('.step-panel');
  const prevBtn = document.getElementById('prevBtn');
  const nextBtn = document.getElementById('nextBtn');

  const stepLabel = document.getElementById('stepLabel');
  const stepPercent = document.getElementById('stepPercent');
  const progressFill = document.getElementById('progressFill');

  let currentStep = 1;
  let submitting = false;

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el) el.textContent = value;
  }

  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function showMessage(message, type = 'error') {
    const box = document.getElementById('formMessage');
    if (!box) return;

    const isSuccess = type === 'success';

    box.style.display = 'block';
    box.style.marginTop = '1rem';
    box.style.padding = '1rem';
    box.style.borderRadius = '16px';
    box.style.fontWeight = '800';
    box.style.lineHeight = '1.55';
    box.style.background = isSuccess ? '#f0fdf4' : '#fff1f2';
    box.style.border = isSuccess
      ? '1px solid #bbf7d0'
      : '1px solid #fecdd3';
    box.style.color = isSuccess ? '#166534' : '#be123c';
    box.innerHTML = message;
  }

  function clearMessage() {
    const box = document.getElementById('formMessage');
    if (!box) return;

    box.style.display = 'none';
    box.innerHTML = '';
  }

  function showStep(step) {
    currentStep = step;

    panels.forEach(panel => {
      panel.classList.toggle(
        'active',
        Number(panel.dataset.step) === currentStep
      );
    });

    const percentage = currentStep * 25;

    setText('stepLabel', `Step ${currentStep} of 4`);
    setText('stepPercent', `${percentage}%`);

    if (progressFill) {
      progressFill.style.width = `${percentage}%`;
    }

    if (prevBtn) {
      prevBtn.style.visibility = currentStep === 1 ? 'hidden' : 'visible';
    }

    if (nextBtn) {
      nextBtn.textContent =
        currentStep === 4 ? 'Submit Report →' : 'Next Step →';
    }

    clearMessage();
  }

  function validateStep(step) {
    const panel = document.querySelector(
      `.step-panel[data-step="${step}"]`
    );

    if (!panel) return true;

    const requiredFields = panel.querySelectorAll(
      'input[required], select[required], textarea[required]'
    );

    for (const field of requiredFields) {
      if (!field.checkValidity()) {
        field.reportValidity();
        field.focus();
        return false;
      }
    }

    if (step === 1) {
      const state = document.getElementById('reportState');
      const lga = document.getElementById('reportLga');

      if (!state?.value) {
        showMessage('Please select the state where the issue occurred.');
        state?.focus();
        return false;
      }

      if (!lga?.value) {
        showMessage('Please select the LGA where the issue occurred.');
        lga?.focus();
        return false;
      }
    }

    return true;
  }

  function updateReview() {
    const stateSelect = document.getElementById('reportState');
    const lgaSelect = document.getElementById('reportLga');

    const stateName =
      stateSelect?.options[stateSelect.selectedIndex]?.text || '';

    const lgaName =
      lgaSelect?.options[lgaSelect.selectedIndex]?.text || '';

    setText(
      'reviewCategory',
      document.getElementById('issueCategory')?.value || 'Not selected'
    );

    setText(
      'reviewLocation',
      [lgaName, stateName]
        .filter(value => value && !value.startsWith('Select'))
        .join(', ') || 'Not selected'
    );

    setText(
      'reviewSeverity',
      document.getElementById('severity')?.value || 'Not selected'
    );

    const description =
      document.getElementById('description')?.value.trim() || '';

    setText(
      'reviewDescription',
      description
        ? description.slice(0, 220) +
            (description.length > 220 ? '…' : '')
        : 'Not provided'
    );
  }

  async function loadReportPageData() {
    try {
      const response = await fetch('/api/dashboard');

      if (!response.ok) {
        throw new Error(`Dashboard API failed: ${response.status}`);
      }

      const data = await response.json();
      const stats = data.stats || {};
      const reports = data.latest_reports || [];
      renderPublicVoices(reports, stats);

      setText('reportTotalReceived', stats.citizen_reports || 0);
      setText('reportTotalVerified', stats.verified_reports || 0);
      setText('reportTotalPending', stats.pending_reports || 0);
      setText('reportTotalResolved', stats.resolved_reports || 0);

      const list = document.getElementById('recentReportsList');

      if (!list) return;

      if (!reports.length) {
        list.innerHTML =
          '<p style="color:#667085;">No recent reports yet.</p>';
        return;
      }

      list.innerHTML = reports.slice(0, 3).map(report => `
        <div class="recent-item">
          <div class="recent-top">
            <strong>${escapeHtml(report.category || 'Citizen Report')}</strong>
            <span>${escapeHtml(report.severity || 'new')}</span>
          </div>

          <p>${escapeHtml(report.description || '')}</p>

          <span class="status-pill ${
            report.verification_status === 'verified'
              ? 'status-verified'
              : 'status-pending'
          }">
            ${escapeHtml(
              String(report.verification_status || 'pending_review')
                .replaceAll('_', ' ')
            )}
          </span>
        </div>
      `).join('');
    } catch (error) {
      console.error('Report page dashboard error:', error);
    }
  }

  async function loadStates() {
    const stateSelect = document.getElementById('reportState');
    const lgaSelect = document.getElementById('reportLga');

    if (!stateSelect || !lgaSelect) return;

    try {
      const response = await fetch('/api/states');

      if (!response.ok) {
        throw new Error(`States API failed: ${response.status}`);
      }

      const states = await response.json();

      stateSelect.innerHTML =
        '<option value="">Select state</option>' +
        states.map(state => `
          <option value="${state.id}">
            ${escapeHtml(state.name)}
          </option>
        `).join('');

      stateSelect.addEventListener('change', async () => {
        lgaSelect.innerHTML =
          '<option value="">Loading LGAs...</option>';
        lgaSelect.disabled = true;

        if (!stateSelect.value) {
          lgaSelect.innerHTML =
            '<option value="">Select LGA</option>';
          return;
        }

        try {
          const response = await fetch(
            `/api/states/${encodeURIComponent(stateSelect.value)}/lgas`
          );

          if (!response.ok) {
            throw new Error(`LGAs API failed: ${response.status}`);
          }

          const lgas = await response.json();

          lgaSelect.innerHTML =
            '<option value="">Select LGA</option>' +
            lgas.map(lga => `
              <option value="${lga.id}">
                ${escapeHtml(lga.name)}
              </option>
            `).join('');

          lgaSelect.disabled = false;
        } catch (error) {
          console.error('LGA loading error:', error);

          lgaSelect.innerHTML =
            '<option value="">Unable to load LGAs</option>';
        }
      });
    } catch (error) {
      console.error('State loading error:', error);

      stateSelect.innerHTML =
        '<option value="">Unable to load states</option>';
    }
  }

  async function loadReforms() {
    const reformSelect = document.getElementById('reformId');
    if (!reformSelect) return;

    try {
      const response = await fetch('/api/reforms');

      if (!response.ok) {
        throw new Error(`Reforms API failed: ${response.status}`);
      }

      const json = await response.json();

      const reforms = Array.isArray(json)
        ? json
        : Array.isArray(json.data)
          ? json.data
          : [];

      reformSelect.innerHTML =
        '<option value="">Not sure / General electoral issue</option>' +
        reforms.map(reform => `
          <option value="${reform.id}">
            ${escapeHtml(reform.title)}
          </option>
        `).join('');

      const slug = new URLSearchParams(window.location.search).get('reform');

      if (slug) {
        const matchedReform = reforms.find(
          reform => reform.slug === slug
        );

        if (matchedReform) {
          reformSelect.value = matchedReform.id;
        }
      }
    } catch (error) {
      console.error('Reform loading error:', error);
    }
  }

  function setupGeolocation() {
    const button = document.getElementById('detectLocationBtn');

    if (!button) return;

    button.addEventListener('click', () => {
      if (!navigator.geolocation) {
        showMessage('Location detection is not supported by this browser.');
        return;
      }

      button.disabled = true;
      button.textContent = 'Detecting…';
      setText('locationStatus', 'Requesting location permission…');

      navigator.geolocation.getCurrentPosition(
        position => {
          const latitude = position.coords.latitude.toFixed(7);
          const longitude = position.coords.longitude.toFixed(7);

          document.getElementById('latitude').value = latitude;
          document.getElementById('longitude').value = longitude;

          setText(
            'locationStatus',
            `Location captured: ${latitude}, ${longitude}`
          );

          button.textContent = '✓ Location Captured';
          button.disabled = false;
        },
        error => {
          console.error('Geolocation error:', error);

          setText('locationStatus', 'Location was not captured.');
          button.textContent = '📍 Detect Location';
          button.disabled = false;

          showMessage(
            'We could not access your location. You can still submit the report.'
          );
        },
        {
          enableHighAccuracy: true,
          timeout: 12000,
          maximumAge: 60000
        }
      );
    });
  }

  function buildPayload() {
    const formData = new FormData(form);
    const payload = {};

    for (const [key, value] of formData.entries()) {
      if (key === 'consent') continue;

      if (value !== '') {
        payload[key] = value;
      }
    }

    payload.anonymous =
      document.getElementById('anonymous')?.value === '1';

    const witnessValue =
      document.getElementById('hasWitnesses')?.value;

    if (witnessValue === '1') {
      payload.has_witnesses = true;
    } else if (witnessValue === '0') {
      payload.has_witnesses = false;
    } else {
      delete payload.has_witnesses;
    }

    if (payload.people_affected) {
      payload.people_affected = Number(payload.people_affected);
    }

    if (payload.state_id) {
      payload.state_id = Number(payload.state_id);
    }

    if (payload.lga_id) {
      payload.lga_id = Number(payload.lga_id);
    }

    if (payload.reform_id) {
      payload.reform_id = Number(payload.reform_id);
    }

    return payload;
  }

  function formatValidationErrors(errors) {
    if (!errors || typeof errors !== 'object') {
      return 'Please review the report and try again.';
    }

    return Object.values(errors)
      .flat()
      .map(message => `<div>• ${escapeHtml(message)}</div>`)
      .join('');
  }

  async function submitReport() {
    if (submitting) return;

    const consent = document.getElementById('reportConsent');

    if (!consent?.checked) {
      showMessage(
        'Please confirm the consent statement before submitting.'
      );
      consent?.focus();
      return;
    }

    submitting = true;
    clearMessage();

    const originalText = nextBtn.textContent;

    nextBtn.disabled = true;
    nextBtn.textContent = 'Submitting Report…';

    try {
      const response = await fetch('/api/citizen-reports', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json'
        },
        body: JSON.stringify(buildPayload())
      });

      const data = await response.json();

      if (!response.ok) {
        if (response.status === 422) {
          throw new Error(formatValidationErrors(data.errors));
        }

        throw new Error(
          data.message || `Submission failed: ${response.status}`
        );
      }

      showMessage(
        `
          <strong>Report submitted successfully.</strong><br>
          Your reference number is
          <strong>${escapeHtml(data.reference)}</strong>.<br>
          Please save this reference for future follow-up.
        `,
        'success'
      );

      form.reset();

      const lgaSelect = document.getElementById('reportLga');

      if (lgaSelect) {
        lgaSelect.innerHTML =
          '<option value="">Select LGA</option>';
        lgaSelect.disabled = true;
      }

      document.getElementById('latitude').value = '';
      document.getElementById('longitude').value = '';

      setText('locationStatus', 'Use current location');

      await loadReportPageData();

      setTimeout(() => {
        showStep(1);

        document.getElementById('report-form')?.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      }, 4500);
    } catch (error) {
      console.error('Report submission error:', error);

      showMessage(
        error.message ||
        'Unable to submit the report. Please try again.'
      );
    } finally {
      submitting = false;
      nextBtn.disabled = false;
      nextBtn.textContent = originalText;
    }
  }

  function setupWizard() {
    if (!form || !prevBtn || !nextBtn) return;

    prevBtn.addEventListener('click', () => {
      if (currentStep > 1) {
        showStep(currentStep - 1);
      }
    });

    nextBtn.addEventListener('click', async () => {
      if (currentStep < 4) {
        if (!validateStep(currentStep)) return;

        if (currentStep === 3) {
          updateReview();
        }

        showStep(currentStep + 1);
        return;
      }

      await submitReport();
    });

    document.querySelectorAll('.issue-chip').forEach(chip => {
      chip.addEventListener('click', () => {
        const categorySelect =
          document.getElementById('issueCategory');

        if (categorySelect) {
          categorySelect.value = chip.dataset.category || '';
        }

        showStep(2);

        document.getElementById('report-form')?.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      });
    });

    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', event => {
        const selector = anchor.getAttribute('href');

        if (!selector || selector === '#') return;

        const target = document.querySelector(selector);

        if (!target) return;

        event.preventDefault();

        target.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
      });
    });

    showStep(1);
  }

  document.addEventListener('DOMContentLoaded', () => {
    setupWizard();
    setupGeolocation();
    loadStates();
    loadReforms();
    loadReportPageData();
  });
  function formatRelativeTime(value) {
  if (!value) return 'recently';

  const date = new Date(value);
  const seconds = Math.floor((Date.now() - date.getTime()) / 1000);

  if (seconds < 60) return 'just now';
  if (seconds < 3600) return `${Math.floor(seconds / 60)}m ago`;
  if (seconds < 86400) return `${Math.floor(seconds / 3600)}h ago`;
  if (seconds < 604800) return `${Math.floor(seconds / 86400)}d ago`;

  return date.toLocaleDateString('en-NG', {
    day: 'numeric',
    month: 'short'
  });
}

function renderPublicVoices(reports, stats) {
  const container = document.getElementById('publicVoicesList');
  if (!container) return;

  const verified = reports.filter(
    report => report.verification_status === 'verified'
  );

  setText('communityVerifiedCount', stats.verified_reports || verified.length);
  setText('communityTotalCount', stats.citizen_reports || reports.length);

  const uniqueStates = new Set(
    verified
      .map(report => report.state_name)
      .filter(Boolean)
  );

  setText('communityStatesCount', uniqueStates.size || 0);

  if (!verified.length) {
    container.innerHTML = `
      <article class="voice-card">
        <div class="voice-location">Be the first person to talk</div>
        <p class="voice-text">
          Nobody don share a verified experience yet. Your own fit start the
          conversation.
        </p>
        <a href="#report-form" class="view-more-voices">
          Drop your gist →
        </a>
      </article>
    `;
    return;
  }

  container.innerHTML = verified.slice(0, 6).map(report => `
    <article class="voice-card">
      <div class="voice-top">
        <div class="voice-location">
          📍 ${escapeHtml(report.state_name || 'Nigeria')}
          ${
            report.lga_name
              ? ` · ${escapeHtml(report.lga_name)}`
              : ''
          }
        </div>

        <span class="voice-status">✓ Reviewed</span>
      </div>

      <span class="voice-category">
        ${escapeHtml(report.category || 'Election Matter')}
      </span>

      <p class="voice-text">
        ${escapeHtml(report.description || '')}
      </p>

      <div class="voice-meta">
        <span>
          ${report.anonymous ? 'Anonymous Nigerian' : 'Community voice'}
        </span>

        <span>${formatRelativeTime(report.created_at)}</span>
      </div>
    </article>
  `).join('');
}
})();
