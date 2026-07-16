(function () {
  const SECTION_ICONS = {
    'legal-framework': '⚖️',
    'administrative-readiness': '🏛️',
    'public-communication': '📣',
    'operational-evidence': '🛠️',
    'transparency-accountability': '🔎'
  };

  /**
   * Escape text before inserting it into generated HTML.
   * This prevents submitted or database content from being
   * interpreted as executable HTML.
   */
  function escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  /**
   * Safely update the text content of an element.
   */
  function setText(id, value) {
    const element = document.getElementById(id);

    if (element) {
      element.textContent = value ?? '';
    }
  }

  /**
   * Convert a value to a safe number.
   */
  function num(value) {
    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : 0;
  }

  /**
   * Display whole numbers without decimals and other values
   * with one decimal place.
   */
  function score(value) {
    const numericValue = num(value);

    return Number.isInteger(numericValue)
      ? String(numericValue)
      : numericValue.toFixed(1);
  }

  /**
   * Convert values such as "in_progress" into "In Progress".
   */
  function formatStatus(value) {
    return String(value || 'draft')
      .replace(/_/g, ' ')
      .replace(/\b\w/g, character => character.toUpperCase());
  }

  /**
   * Format API dates for public display.
   */
  function formatDate(value) {
    if (!value) {
      return 'Not available';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
      return String(value);
    }

    return date.toLocaleDateString('en-NG', {
      day: 'numeric',
      month: 'short',
      year: 'numeric'
    });
  }

  /**
   * Read the reform slug from:
   *
   * reform.html?slug=downloadable-pvc
   *
   * It also supports a page named downloadable-pvc.html.
   */
  function getSlug() {
    const querySlug = new URLSearchParams(
      window.location.search
    ).get('slug');

    if (querySlug) {
      return querySlug;
    }

    const currentFile = (
      window.location.pathname.split('/').pop() || ''
    ).replace(/\.html$/i, '');

    return currentFile && currentFile !== 'reform'
      ? currentFile
      : '';
  }

  /**
   * Convert assessment values into their CSS badge class.
   *
   * fully_achieved becomes rating-fully-achieved
   */
  function ratingClass(answer) {
    const value = String(
      answer || 'not_assessed'
    ).replace(/_/g, '-');

    return `rating-${value}`;
  }


  /**
   * Read the selected assessment ID from:
   *
   * reform.html?slug=downloadable-pvc&assessment=7
   */
  function getAssessmentId() {
    const value = new URLSearchParams(
      window.location.search
    ).get('assessment');

    const assessmentId = Number(value);

    return Number.isInteger(assessmentId) &&
      assessmentId > 0
        ? assessmentId
        : null;
  }

  /**
   * Store the selected assessment in the URL without
   * reloading the page.
   */
  function updateAssessmentUrl(assessmentId) {
    const url = new URL(window.location.href);

    if (assessmentId) {
      url.searchParams.set(
        'assessment',
        String(assessmentId)
      );
    } else {
      url.searchParams.delete('assessment');
    }

    window.history.replaceState(
      {
        assessmentId
      },
      '',
      `${url.pathname}${url.search}${url.hash}`
    );
  }


  /**
   * Animate the implementation score ring.
   */
  function updateRing(value) {
    const ring = document.getElementById('scoreRing');

    if (!ring) {
      return;
    }

    const percentage = Math.max(
      0,
      Math.min(100, num(value))
    );

    ring.style.background = `
      conic-gradient(
        #22c55e 0 ${percentage}%,
        rgba(255,255,255,.18) ${percentage}% 100%
      )
    `;
  }

  /**
   * Animate one of the five assessment progress bars.
   */
  function updateBar(id, value, maximum) {
    const bar = document.getElementById(id);

    if (!bar) {
      return;
    }

    const percentage = maximum > 0
      ? Math.max(
          0,
          Math.min(
            100,
            (num(value) / maximum) * 100
          )
        )
      : 0;

    requestAnimationFrame(() => {
      bar.style.width = `${percentage}%`;
    });
  }

  /**
   * Determine which visual icon should be used for an
   * evidence item.
   */
  function evidenceIcon(item) {
    if (item?.file_url) {
      return '📄';
    }

    if (item?.source_url) {
      return '🔗';
    }

    return '🗂️';
  }

  /**
   * Determine the evidence type label displayed publicly.
   */
  function evidenceTypeLabel(item) {
    if (item?.file_url) {
      return 'Document';
    }

    if (item?.source_url) {
      return 'Web source';
    }

    return 'Evidence';
  }

  /**
 * Render the reform hero and overall assessment snapshot.
 */
function renderHero(reform, assessment) {
  const overallScore = num(assessment?.overall_score);
  const assessmentLabel =
  assessment?.event_name ||
  assessment?.label ||
  'National Baseline';

  setText(
  'detailAssessmentLabel',
  assessmentLabel
);

  document.title = `${
    reform?.title || 'Reform Intelligence'
  } | YERP-Naija`;

  setText(
    'detailBreadcrumbTitle',
    reform?.title || 'Reform'
  );

  setText(
    'detailPill',
    reform?.category || 'Reform Intelligence'
  );

  setText(
    'detailTitle',
    reform?.title || 'Untitled Reform'
  );

  setText(
    'detailSummary',
    reform?.summary ||
      reform?.overview ||
      'No summary is currently available.'
  );

  setText(
    'detailStatus',
    reform?.status || 'Not available'
  );

  setText(
    'detailCategory',
    reform?.category || 'Not available'
  );

  setText(
    'detailPriority',
    reform?.priority || 'Not available'
  );

  setText(
    'detailUpdated',
    reform?.updated_at ||
      assessment?.assessed_at ||
      'Not available'
  );

  setText(
    'detailScore',
    `${score(overallScore)}%`
  );

  updateRing(overallScore);

  const assessmentStatus = formatStatus(
    assessment?.status || 'draft'
  );

  const assessmentPeriod =
    assessment?.period || 'the current period';

    setText(
    'detailScoreCaption',
    `${assessmentStatus} · ${assessmentPeriod}. Review the score breakdown and supporting evidence below.`
  );

  setText(
    'footerTitle',
    `Seen a gap in ${
      reform?.title || 'this reform'
    }?`
  );

  setText(
    'footerText',
    'Share what you experienced so YERP-Naija can compare official claims with what is happening on the ground.'
  );
}

/**
 * Render the five weighted assessment areas.
 */
function renderDimensionScores(assessment) {
  const legalScore = num(
    assessment?.legal_score
  );

  const administrativeScore = num(
    assessment?.administrative_score
  );

  const communicationScore = num(
    assessment?.communication_score
  );

  const operationalScore = num(
    assessment?.operational_score
  );

  const transparencyScore = num(
    assessment?.transparency_score
  );

  setText(
    'legalScore',
    `${score(legalScore)} / 20`
  );

  setText(
    'administrativeScore',
    `${score(administrativeScore)} / 25`
  );

  setText(
    'communicationScore',
    `${score(communicationScore)} / 15`
  );

  setText(
    'operationalScore',
    `${score(operationalScore)} / 30`
  );

  setText(
    'transparencyScore',
    `${score(transparencyScore)} / 10`
  );

  setText(
  'miniLegalScore',
  `${score(legalScore)} / 20`
);

setText(
  'miniAdministrativeScore',
  `${score(administrativeScore)} / 25`
);

setText(
  'miniCommunicationScore',
  `${score(communicationScore)} / 15`
);

setText(
  'miniOperationalScore',
  `${score(operationalScore)} / 30`
);

setText(
  'miniTransparencyScore',
  `${score(transparencyScore)} / 10`
);

  updateBar(
    'legalBar',
    legalScore,
    20
  );

  updateBar(
    'administrativeBar',
    administrativeScore,
    25
  );

  updateBar(
    'communicationBar',
    communicationScore,
    15
  );

  updateBar(
    'operationalBar',
    operationalScore,
    30
  );

  updateBar(
    'transparencyBar',
    transparencyScore,
    10
  );

  updateBar(
  'miniLegalBar',
  legalScore,
  20
);

updateBar(
  'miniAdministrativeBar',
  administrativeScore,
  25
);

updateBar(
  'miniCommunicationBar',
  communicationScore,
  15
);

updateBar(
  'miniOperationalBar',
  operationalScore,
  30
);

updateBar(
  'miniTransparencyBar',
  transparencyScore,
  10
);
}

/**
 * Set the width of one of the new intelligence bars.
 */
function updateIntelligenceBar(id, percentage) {
  const bar = document.getElementById(id);

  if (!bar) {
    return;
  }

  const safePercentage = Math.max(
    0,
    Math.min(100, num(percentage))
  );

  requestAnimationFrame(() => {
    bar.style.width = `${safePercentage}%`;
  });
}

/**
 * Return the appropriate visual class for a score change.
 */
function differenceClass(value) {
  const difference = num(value);

  if (difference > 0) {
    return 'positive';
  }

  if (difference < 0) {
    return 'negative';
  }

  return 'neutral';
}

/**
 * Add a plus sign to positive score changes.
 */
function signedScore(value) {
  const difference = num(value);

  if (difference > 0) {
    return `+${score(difference)}`;
  }

  return score(difference);
}

/**
 * Describe whether implementation improved or declined.
 */
function differenceDescription(value) {
  const difference = num(value);

  if (difference > 0) {
    return `Implementation improved by ${score(
      difference
    )} points compared with the national baseline.`;
  }

  if (difference < 0) {
    return `Implementation declined by ${score(
      Math.abs(difference)
    )} points compared with the national baseline.`;
  }

  return 'The selected assessment has the same overall score as the national baseline.';
}

/**
 * Render the baseline and electoral-event selector cards.
 */
function renderAssessmentHistory(
  history = [],
  selectedAssessment = {}
) {
  const container = document.getElementById(
    'assessmentHistoryTrack'
  );

  const items = Array.isArray(history)
  ? [...history].sort((first, second) => {
      const firstIsEvent =
        first?.type === 'event' ||
        first?.context === 'event_final';

      const secondIsEvent =
        second?.type === 'event' ||
        second?.context === 'event_final';

      if (firstIsEvent && !secondIsEvent) {
        return -1;
      }

      if (!firstIsEvent && secondIsEvent) {
        return 1;
      }

      return 0;
    })
  : [];

  if (!container) {
    return;
  }

  if (!items.length) {
    container.innerHTML = `
      <div class="assessment-history-loading">
        No implementation history is available yet.
      </div>
    `;

    return;
  }

  container.innerHTML = items
    .map(item => {
      const isSelected =
        item?.id === selectedAssessment?.id ||
        item?.selected === true;

      const isBaseline =
        item?.type === 'baseline' ||
        item?.context === 'baseline';

      const progress = num(
        item?.completion_percentage
      );

      return `
        <button
          type="button"
          class="assessment-node ${
            isSelected ? 'active' : ''
          }"
          data-assessment-id="${num(item?.id)}"
          aria-pressed="${
            isSelected ? 'true' : 'false'
          }"
        >
          <div class="assessment-node-type">
            ${
              isBaseline
                ? 'National reference point'
                : escapeHtml(
                    item?.state_name ||
                    item?.contest_name ||
                    'Electoral event'
                  )
            }
          </div>

          <div class="assessment-node-title">
            ${escapeHtml(
              item?.label ||
              item?.event_name ||
              'Assessment'
            )}
          </div>

          <div class="assessment-node-score">
            ${score(item?.overall_score)}
            <small>/100</small>
          </div>

          <div class="assessment-node-type">
            ${escapeHtml(
              formatStatus(item?.status || 'draft')
            )}
            ·
            ${score(progress)}% complete
          </div>
          <span class="assessment-node-action">
  ${
    isSelected
      ? 'Currently selected ✓'
      : isBaseline
        ? 'View baseline →'
        : 'View election score →'
  }
</span>
        </button>
      `;
    })
    .join('');

  container
    .querySelectorAll('[data-assessment-id]')
    .forEach(button => {
      button.addEventListener(
        'click',
        async () => {
          const assessmentId = Number(
            button.dataset.assessmentId
          );

          if (
            !Number.isInteger(assessmentId) ||
            assessmentId < 1
          ) {
            return;
          }

          await loadReformPage(
            assessmentId,
            {
              scrollToIntelligence: false
            }
          );
        }
      );
    });
}

/**
 * Render the selected assessment summary cards.
 */
function renderImplementationSummary(
  assessment = {},
  comparison = {}
) {
  const overallScore = num(
    assessment?.overall_score
  );

  const completionPercentage = num(
    assessment?.completion_percentage
  );

  const isBaseline =
    assessment?.context === 'baseline' ||
    !assessment?.event_id;

  const label =
    assessment?.label ||
    assessment?.event_name ||
    'National Baseline';

  setText(
    'selectedAssessmentLabel',
    label
  );

  setText(
    'implementationAssessmentName',
    label
  );

  setText(
    'healthAssessmentName',
    label
  );

  setText(
    'implementationContextBadge',
    isBaseline
      ? 'Baseline'
      : 'Electoral Event'
  );

  setText(
    'implementationOverallScore',
    score(overallScore)
  );

  setText(
    'selectedAnsweredQuestions',
    assessment?.answered_questions ?? 0
  );

  setText(
    'selectedTotalQuestions',
    assessment?.total_questions ?? 0
  );

  setText(
    'selectedAssessmentStatus',
    formatStatus(
      assessment?.status || 'draft'
    )
  );

  setText(
    'selectedAssessmentPeriod',
    assessment?.period || 'Not available'
  );

  updateIntelligenceBar(
    'implementationOverallBar',
    overallScore
  );

  updateIntelligenceBar(
    'assessmentCompletionBar',
    completionPercentage
  );

  const descriptionParts = [];

  if (assessment?.event_name) {
    descriptionParts.push(
      assessment.event_name
    );
  }

  if (assessment?.contest_name) {
    descriptionParts.push(
      assessment.contest_name
    );
  }

  if (assessment?.period) {
    descriptionParts.push(
      assessment.period
    );
  }

  setText(
    'implementationScoreDescription',
    descriptionParts.length
      ? descriptionParts.join(' · ')
      : 'This is the permanent national reference point used to compare implementation across elections.'
  );

  const difference = comparison?.available
    ? num(comparison?.overall_difference)
    : 0;

    const changeValue =
    document.getElementById(
      'overallDifferenceValue'
    );

  if (changeValue) {
    changeValue.classList.remove(
      'positive',
      'negative',
      'neutral'
    );

    changeValue.classList.add(
      comparison?.available
        ? differenceClass(difference)
        : 'neutral'
    );
  }

  setText(
    'overallDifferenceIcon',
    !comparison?.available
      ? '—'
      : difference > 0
        ? '↑'
        : difference < 0
          ? '↓'
          : '→'
  );

  setText(
    'overallDifferenceValue',
    comparison?.available
      ? signedScore(difference)
      : '0.0'
  );

  setText(
    'overallDifferenceText',
    comparison?.available
      ? differenceDescription(difference)
      : 'This is the national baseline. Select an electoral event assessment to compare real-world implementation.'
  );
}

/**
 * Render the baseline-versus-event comparison.
 */
function renderAssessmentComparison(
  comparison = {}
) {
  const comparisonCard =
    document.getElementById(
      'assessmentComparisonCard'
    );

  const grid = document.getElementById(
    'dimensionComparisonGrid'
  );

  const available =
    comparison?.available === true;

  const selectedLabel =
    comparison?.selected_label ||
    'Selected Assessment';

  setText(
    'comparisonSelectedLabel',
    selectedLabel
  );

  setText(
    'comparisonEventName',
    selectedLabel
  );

  setText(
    'comparisonBaselineScore',
    comparison?.baseline_score !== undefined
      ? `${score(comparison.baseline_score)} / 100`
      : '--'
  );

  setText(
    'comparisonSelectedScore',
    comparison?.selected_score !== undefined
      ? `${score(comparison.selected_score)} / 100`
      : '--'
  );

  const overallDifference = num(
    comparison?.overall_difference
  );

  setText(
    'comparisonOverallDifference',
    available
      ? signedScore(overallDifference)
      : '0.0'
  );

  const overallPill =
    document.getElementById(
      'comparisonOverallPill'
    );

  if (overallPill) {
    overallPill.classList.remove(
      'positive',
      'negative',
      'neutral'
    );

    overallPill.classList.add(
      available
        ? differenceClass(overallDifference)
        : 'neutral'
    );
  }

  if (comparisonCard) {
    comparisonCard.classList.toggle(
      'comparison-unavailable',
      !available
    );
  }

  if (!grid) {
    return;
  }

  if (!available) {
    grid.innerHTML = `
      <div class="comparison-empty">
        You are viewing the national baseline. Select an
        electoral-event assessment above to compare how
        implementation changed during that election.
      </div>
    `;

    return;
  }

  const dimensions =
    comparison?.dimensions &&
    typeof comparison.dimensions === 'object'
      ? Object.values(comparison.dimensions)
      : [];

  if (!dimensions.length) {
    grid.innerHTML = `
      <div class="comparison-empty">
        Dimension-level comparison data is not available.
      </div>
    `;

    return;
  }

  grid.innerHTML = dimensions
    .map(dimension => {
      const difference = num(
        dimension?.difference
      );

      return `
        <article class="comparison-dimension">
          <h4>
            ${escapeHtml(
              dimension?.label ||
              'Assessment Area'
            )}
          </h4>

          <div class="scores">
            <div>
              <small>Baseline</small>
              <strong>
                ${score(dimension?.baseline)}
              </strong>
            </div>

            <span>→</span>

            <div>
              <small>Selected</small>
              <strong>
                ${score(dimension?.selected)}
              </strong>
            </div>
          </div>

          <div
            class="diff ${differenceClass(
              difference
            )}"
          >
            ${signedScore(difference)}
            points
          </div>
        </article>
      `;
    })
    .join('');
}

/**
 * Render the assessment status notice.
 *
 * Draft assessments receive an amber warning.
 * Published, verified, or approved assessments receive green styling.
 */
function renderAssessmentStatus(assessment) {
  const statusNote = document.getElementById(
    'assessmentStatusNote'
  );

  const rawStatus = String(
    assessment?.status || 'draft'
  ).toLowerCase();

  const publicStatuses = [
    'published',
    'verified',
    'approved'
  ];

  const isPubliclyApproved =
    publicStatuses.includes(rawStatus);

  if (statusNote) {
    statusNote.classList.toggle(
      'published',
      isPubliclyApproved
    );
  }

  setText(
    'publicAssessmentStatus',
    `${formatStatus(rawStatus)} Assessment`
  );

  const details = [];

  if (assessment?.period) {
    details.push(
      `Period: ${assessment.period}`
    );
  }

  if (assessment?.assessed_at) {
    details.push(
      `Assessed: ${assessment.assessed_at}`
    );
  }

  if (assessment?.verified_at) {
    details.push(
      `Verified: ${assessment.verified_at}`
    );
  }

  if (assessment?.published_at) {
    details.push(
      `Published: ${assessment.published_at}`
    );
  }

  let message = details.join(' · ');

  if (!isPubliclyApproved) {
    message += `${
      message ? '. ' : ''
    }This assessment is still undergoing internal review.`;
  }

  setText(
    'publicAssessmentPeriod',
    message ||
      'Assessment information is not currently available.'
  );
}

/**
 * Populate the summary figures above the audit accordion.
 */
function renderAuditSummary(
  counts,
  assessmentSections
) {
  const sections = Array.isArray(
    assessmentSections
  )
    ? assessmentSections
    : [];

  const fallbackQuestionCount =
    sections.reduce(
      (total, section) =>
        total + num(section?.indicator_count),
      0
    );

  const fallbackEvidenceCount =
    sections.reduce((sectionTotal, section) => {
      const questions = Array.isArray(
        section?.questions
      )
        ? section.questions
        : [];

      return (
        sectionTotal +
        questions.reduce(
          (questionTotal, question) =>
            questionTotal +
            num(question?.evidence_count),
          0
        )
      );
    }, 0);

  setText(
    'auditQuestionCount',
    counts?.assessment_questions ??
      fallbackQuestionCount
  );

  setText(
    'auditEvidenceCount',
    counts?.assessment_evidence ??
      fallbackEvidenceCount
  );

  setText(
    'auditSectionCount',
    counts?.assessment_sections ??
      sections.length
  );
}
/**
 * Build the supporting evidence cards attached to one
 * assessment indicator.
 */
function renderEvidence(evidenceItems) {
  const evidence = Array.isArray(evidenceItems)
    ? evidenceItems
    : [];

  if (!evidence.length) {
    return '';
  }

  return `
    <div class="evidence-block">
      <div class="evidence-title-row">
        <strong>Supporting evidence</strong>

        <span class="evidence-count-badge">
          ${evidence.length}
          item${evidence.length === 1 ? '' : 's'}
        </span>
      </div>

      <div class="evidence-grid">
        ${evidence.map(item => {
          const sourceUrl = item?.source_url
            ? escapeHtml(item.source_url)
            : '';

          const fileUrl = item?.file_url
            ? escapeHtml(item.file_url)
            : '';

          const sourceLink = sourceUrl
            ? `
              <a
                class="evidence-link"
                href="${sourceUrl}"
                target="_blank"
                rel="noopener noreferrer"
              >
                Open source ↗
              </a>
            `
            : '';

          const fileLink = fileUrl
            ? `
              <a
                class="evidence-link"
                href="${fileUrl}"
                target="_blank"
                rel="noopener noreferrer"
              >
                Open file ↗
              </a>
            `
            : '';

          const notes = item?.notes
            ? `
              <p>
                ${escapeHtml(item.notes)}
              </p>
            `
            : '';

          const createdAt = item?.created_at
            ? `
              <span>
                ${escapeHtml(item.created_at)}
              </span>
            `
            : '';

          const verificationLabel = item?.verified
            ? `
              <span class="evidence-verified">
                ✓ Verified
              </span>
            `
            : `
              <span>
                Pending verification
              </span>
            `;

          return `
            <article class="evidence-card">
              <div class="evidence-icon">
                ${evidenceIcon(item)}
              </div>

              <div class="evidence-content">
                <strong>
                  ${escapeHtml(
                    item?.title ||
                    'Supporting evidence'
                  )}
                </strong>

                ${notes}

                <div class="evidence-meta">
                  <span>
                    ${evidenceTypeLabel(item)}
                  </span>

                  ${verificationLabel}

                  ${createdAt}
                </div>

                ${
                  sourceLink || fileLink
                    ? `
                      <div class="evidence-links">
                        ${sourceLink}
                        ${fileLink}
                      </div>
                    `
                    : ''
                }
              </div>
            </article>
          `;
        }).join('')}
      </div>
    </div>
  `;
}

/**
 * Render one assessment indicator, including:
 *
 * - question
 * - rating
 * - score
 * - assessor explanation
 * - evidence
 * - assessment date
 */
function renderIndicator(question, index) {
  const evidence = Array.isArray(
    question?.evidence
  )
    ? question.evidence
    : [];

  const comments = String(
    question?.comments || ''
  ).trim();

  const maximumScore = num(
    question?.maximum_score
  );

  const scoreAwarded = num(
    question?.score_awarded
  );

  const achievementPercentage = num(
    question?.percentage
  );

  const verifiedEvidenceCount = num(
    question?.verified_evidence_count
  );

  const ratingLabel =
    question?.answer_label ||
    formatStatus(
      question?.answer || 'not_assessed'
    );

  const evidenceBadge = `
    <span class="evidence-count-badge">
      ${evidence.length}
      evidence item${evidence.length === 1 ? '' : 's'}
    </span>
  `;

  const verifiedBadge =
    verifiedEvidenceCount > 0
      ? `
        <span class="verified-badge">
          ✓ ${verifiedEvidenceCount}
          verified
        </span>
      `
      : '';

  const commentMarkup = comments
    ? escapeHtml(comments)
    : 'No public assessment explanation has been added yet.';

  const commentClass = comments
    ? 'indicator-comment'
    : 'indicator-comment empty';

  const assessedAt = question?.assessed_at
    ? `Assessed ${escapeHtml(question.assessed_at)}`
    : 'Assessment date unavailable';

  return `
    <article class="indicator-card">
      <div class="indicator-head">
        <div>
          <span class="indicator-number">
            Indicator ${index + 1}
          </span>

          <h4 class="indicator-question">
            ${escapeHtml(
              question?.question ||
              'Assessment question'
            )}
          </h4>

          <div class="indicator-badges">
            <span
              class="rating-badge ${ratingClass(
                question?.answer
              )}"
            >
              ${escapeHtml(ratingLabel)}
            </span>

            ${evidenceBadge}
            ${verifiedBadge}
          </div>
        </div>

        <div class="indicator-score">
          <strong>
            ${score(scoreAwarded)}
            /
            ${score(maximumScore)}
          </strong>

          <span>
            Score awarded
          </span>
        </div>
      </div>

      <div class="${commentClass}">
        ${commentMarkup}
      </div>

      ${renderEvidence(evidence)}

      <div class="indicator-footer">
        <span>
          ${assessedAt}
        </span>

        <span>
          ${score(achievementPercentage)}%
          achievement level
        </span>
      </div>
    </article>
  `;
}

/**
 * Render the five expandable assessment sections.
 */
function renderAssessmentSections(
  sections,
  counts
) {
  const container = document.getElementById(
    'assessmentSectionsList'
  );

  const list = Array.isArray(sections)
    ? sections
    : [];

  renderAuditSummary(
    counts || {},
    list
  );

  if (!container) {
    return;
  }

  if (!list.length) {
    container.innerHTML = `
      <div class="assessment-empty">
        No public assessment questions are
        available for this reform yet.
      </div>
    `;

    return;
  }

  container.innerHTML = list
    .map((section, sectionIndex) => {
      const sectionPercentage = Math.max(
        0,
        Math.min(
          100,
          num(section?.percentage)
        )
      );

      const questions = Array.isArray(
        section?.questions
      )
        ? section.questions
        : [];

      const sectionSlug =
        section?.slug ||
        `section-${sectionIndex + 1}`;

      const sectionName =
        section?.name ||
        'Assessment Area';

      const sectionIcon =
        SECTION_ICONS[sectionSlug] ||
        '📊';

      const openClass =
        sectionIndex === 0
          ? 'open'
          : '';

      const expandedValue =
        sectionIndex === 0
          ? 'true'
          : 'false';

      const assessedCount = num(
        section?.assessed_count
      );

      const indicatorCount = num(
        section?.indicator_count
      );

      const verifiedEvidenceCount = num(
        section?.verified_evidence_count
      );

      const sectionScore = num(
        section?.score
      );

      const maximumScore = num(
        section?.maximum_score
      );

      return `
        <article
          class="audit-section-card ${openClass}"
          id="audit-${escapeHtml(sectionSlug)}"
        >
          <button
            type="button"
            class="audit-section-toggle"
            aria-expanded="${expandedValue}"
            aria-controls="audit-body-${escapeHtml(
              sectionSlug
            )}"
          >
            <span class="audit-section-icon">
              ${sectionIcon}
            </span>

            <span>
              <span class="audit-section-title">
                ${escapeHtml(sectionName)}
              </span>

              <span class="audit-section-meta">
                <span>
                  ${assessedCount}
                  of
                  ${indicatorCount}
                  assessed
                </span>

                <span>•</span>

                <span>
                  ${verifiedEvidenceCount}
                  verified evidence
                </span>

                <span>•</span>

                <span>
                  ${score(sectionPercentage)}%
                </span>
              </span>
            </span>

            <span class="audit-section-score">
              <strong>
                ${score(sectionScore)}
                /
                ${score(maximumScore)}
              </strong>

              <span>
                Section score
              </span>
            </span>

            <span class="audit-chevron">
              ⌄
            </span>
          </button>

          <div class="audit-progress">
            <span
              style="width:${sectionPercentage}%"
            ></span>
          </div>

          <div
            class="audit-section-body"
            id="audit-body-${escapeHtml(
              sectionSlug
            )}"
          >
            ${
              questions.length
                ? `
                  <div class="indicator-list">
                    ${questions
                      .map(
                        (
                          question,
                          questionIndex
                        ) =>
                          renderIndicator(
                            question,
                            questionIndex
                          )
                      )
                      .join('')}
                  </div>
                `
                : `
                  <div class="assessment-empty">
                    No indicators are available
                    for this assessment area.
                  </div>
                `
            }
          </div>
        </article>
      `;
    })
    .join('');

  /**
   * Accordion interactions.
   */
  container
    .querySelectorAll(
      '.audit-section-toggle'
    )
    .forEach(button => {
      button.addEventListener(
        'click',
        () => {
          const card = button.closest(
            '.audit-section-card'
          );

          if (!card) {
            return;
          }

          const willOpen =
            !card.classList.contains('open');

          card.classList.toggle(
            'open',
            willOpen
          );

          button.setAttribute(
            'aria-expanded',
            String(willOpen)
          );
        }
      );
    });

  /**
   * Open a section when the page URL contains a matching hash,
   * for example:
   *
   * reform.html?slug=downloadable-pvc#assessment-public-communication
   */
  openSectionFromHash();
}

/**
 * Open and scroll to a selected assessment section.
 */
function openAuditSection(sectionCard) {
  if (!sectionCard) {
    return;
  }

  const button = sectionCard.querySelector(
    '.audit-section-toggle'
  );

  sectionCard.classList.add('open');

  if (button) {
    button.setAttribute(
      'aria-expanded',
      'true'
    );
  }

  sectionCard.scrollIntoView({
    behavior: 'smooth',
    block: 'start'
  });
}

/**
 * Support both:
 *
 * #audit-public-communication
 *
 * and older links such as:
 *
 * #assessment-public-communication
 */
function openSectionFromHash() {
  const rawHash = String(
    window.location.hash || ''
  ).replace(/^#/, '');

  if (!rawHash) {
    return;
  }

  const normalizedHash = rawHash.replace(
    /^assessment-/,
    'audit-'
  );

  const sectionCard =
    document.getElementById(
      normalizedHash
    );

  if (!sectionCard) {
    return;
  }

  window.setTimeout(
    () => openAuditSection(sectionCard),
    100
  );
}

/**
 * Update the hash-based accordion navigation after
 * all assessment sections have been rendered.
 */
window.addEventListener(
  'hashchange',
  openSectionFromHash
);
/*
|--------------------------------------------------------------------------
| UPDATES
|--------------------------------------------------------------------------
*/

function renderUpdates(updates = []) {
  const container = document.getElementById('updatesList');

  if (!container) return;

  if (!updates.length) {
    container.innerHTML = `
      <div class="list-item">
        <strong>No updates yet</strong>
        <span>YERP has not published any implementation updates.</span>
      </div>
    `;
    return;
  }

  container.innerHTML = updates.map(item => `
    <div class="list-item">
      <strong>${escapeHtml(item.title || 'Implementation Update')}</strong>
      <span>${escapeHtml(item.summary || item.description || '')}</span>
    </div>
  `).join('');
}


/*
|--------------------------------------------------------------------------
| IMPLEMENTATION TIMELINE
|--------------------------------------------------------------------------
*/

function renderTimeline(items = []) {

  const container = document.getElementById('timelineList');

  if (!container) return;

  if (!items.length) {

    container.innerHTML = `
      <div class="timeline-item">
        <strong>No timeline available</strong>
        <span>Timeline information has not been published.</span>
      </div>
    `;

    return;
  }

  container.innerHTML = items.map(item => `

    <div class="timeline-item">

        <strong>${escapeHtml(item.title || '')}</strong>

        <span>

            ${item.date ? formatDate(item.date) + ' • ' : ''}

            ${escapeHtml(item.description || '')}

        </span>

    </div>

  `).join('');

}



/*
|--------------------------------------------------------------------------
| DOCUMENTS
|--------------------------------------------------------------------------
*/

function renderDocuments(documents = []) {

    const container = document.getElementById('documentsList');

    if (!container) return;

    if (!documents.length) {

        container.innerHTML = `
            <div class="list-item">
                <strong>No supporting documents</strong>
                <span>Nothing has been uploaded.</span>
            </div>
        `;

        return;

    }

    container.innerHTML = documents.map(doc => `

        <div class="list-item">

            <strong>${escapeHtml(doc.title || 'Document')}</strong>

            <span>${escapeHtml(doc.description || '')}</span>

            ${doc.file_url ? `
                <br><br>

                <a
                    class="btn-yerp-ghost"
                    target="_blank"
                    href="${doc.file_url}"
                >
                    Open document ↗
                </a>

            ` : ''}

        </div>

    `).join('');

}



/*
|--------------------------------------------------------------------------
| RECOMMENDATIONS
|--------------------------------------------------------------------------
*/

function renderRecommendations(items = []) {

    const container = document.getElementById('recommendationsList');

    if (!container) return;

    if (!items.length) {

        container.innerHTML = `
            <div class="list-item">
                <strong>No recommendations</strong>
                <span>Nothing published yet.</span>
            </div>
        `;

        return;

    }

    container.innerHTML = items.map(item => `

        <div class="list-item">

            <strong>${escapeHtml(item.title || 'Recommendation')}</strong>

            <span>${escapeHtml(item.description || '')}</span>

        </div>

    `).join('');

}



/*
|--------------------------------------------------------------------------
| CITIZEN REPORTS
|--------------------------------------------------------------------------
*/

function renderCitizenReports(reports = []) {

    const container = document.getElementById('latestReportsList');

    if (!container) return;

    setText('reportCount', reports.length);

    if (!reports.length) {

        container.innerHTML = `
            <div class="list-item">
                No citizen reports linked to this reform.
            </div>
        `;

        return;

    }

    container.innerHTML = reports.map(report => `

        <div class="list-item">

            <strong>

                ${escapeHtml(report.category || 'Citizen Report')}

            </strong>

            <span>

                ${escapeHtml(report.description || '')}

            </span>

            <span style="margin-top:.5rem;display:block;">

                ${escapeHtml(report.state_name || 'Nigeria')}

                ${report.incident_date ? ' • ' + formatDate(report.incident_date) : ''}

            </span>

        </div>

    `).join('');

}



/*
|--------------------------------------------------------------------------
| RELATED REFORMS
|--------------------------------------------------------------------------
*/

function renderRelatedReforms(items = []) {

    const container = document.getElementById('relatedReformsList');

    if (!container) return;

    if (!items.length) {

        container.innerHTML='';

        return;

    }

    container.innerHTML = items.map(item => `

        <a

            class="related-card"

            href="reform.html?slug=${encodeURIComponent(item.slug)}"

        >

            <strong>

                ${escapeHtml(item.title)}

            </strong>

            <span>

                ${escapeHtml(item.status)}

                •

                ${score(item.score)}%

            </span>

        </a>

    `).join('');

}



/*
|--------------------------------------------------------------------------
| COUNTERS
|--------------------------------------------------------------------------
*/

function renderCounts(counts={}){

    setText('updatesCount',counts.updates ?? 0);

    setText('documentsCount',counts.documents ?? 0);

    setText('recommendationsCount',counts.recommendations ?? 0);

}

/*
|--------------------------------------------------------------------------
| REFORM BACKGROUND
|--------------------------------------------------------------------------
*/

function renderNarrative(reform = {}) {
  setText(
    'detailOverview',
    reform.overview ||
      'No reform overview has been published yet.'
  );

  setText(
    'detailWhatChanged',
    reform.what_changed ||
      'No additional explanation has been published.'
  );

  setText(
    'detailWhyItMatters',
    reform.why_it_matters ||
      'No impact explanation has been published.'
  );

  setText(
    'detailYouthImpact',
    reform.youth_impact ||
      'No youth impact explanation has been published.'
  );

  setText(
    'detailYerpPosition',
    reform.yerp_position ||
      'No YERP-Naija position has been published.'
  );
}


/*
|--------------------------------------------------------------------------
| COMPLETE PAGE RENDER
|--------------------------------------------------------------------------
*/

function renderPage(data = {}) {
  const reform = data.reform || {};
  const assessment = data.assessment || {};
  const counts = data.counts || {};

  const assessmentHistory = Array.isArray(
    data.assessment_history
  )
    ? data.assessment_history
    : [];

  const assessmentComparison =
    data.assessment_comparison || {};

  const assessmentSections = Array.isArray(
    data.assessment_sections
  )
    ? data.assessment_sections
    : [];

  renderHero(
    reform,
    assessment
  );

  renderAssessmentHistory(
    assessmentHistory,
    assessment
  );

  renderImplementationSummary(
    assessment,
    assessmentComparison
  );

  renderDimensionScores(
    assessment
  );

  renderAssessmentStatus(
    assessment
  );

  renderAssessmentSections(
    assessmentSections,
    counts
  );

  renderNarrative(
    reform
  );

  renderUpdates(
    Array.isArray(data.updates)
      ? data.updates
      : []
  );

  renderTimeline(
    Array.isArray(data.timeline)
      ? data.timeline
      : []
  );

  renderDocuments(
    Array.isArray(data.documents)
      ? data.documents
      : []
  );

  renderRecommendations(
    Array.isArray(data.recommendations)
      ? data.recommendations
      : []
  );

  renderCitizenReports(
    Array.isArray(data.citizen_reports)
      ? data.citizen_reports
      : []
  );

  renderRelatedReforms(
    Array.isArray(data.related_reforms)
      ? data.related_reforms
      : []
  );

  renderCounts(
    counts
  );

  updateAssessmentUrl(
    assessment?.id || null
  );

  if (
    window.AOS &&
    typeof window.AOS.refresh === 'function'
  ) {
    window.AOS.refresh();
  }
}


/*
|--------------------------------------------------------------------------
| LOADING STATE
|--------------------------------------------------------------------------
*/

function showLoadingState() {
  setText(
    'detailBreadcrumbTitle',
    'Loading...'
  );

  setText(
    'detailTitle',
    'Loading Reform...'
  );

  setText(
    'detailSummary',
    'Fetching the latest evidence-backed assessment.'
  );

  const assessmentContainer =
    document.getElementById(
      'assessmentSectionsList'
    );

  if (assessmentContainer) {
    assessmentContainer.innerHTML = `
      <div class="assessment-loading">
        Loading evidence-backed assessment...
      </div>
    `;
  }
}


/*
|--------------------------------------------------------------------------
| ERROR STATE
|--------------------------------------------------------------------------
*/

function showErrorState(
  message = 'Unable to load this reform.'
) {
  setText(
    'detailBreadcrumbTitle',
    'Unavailable'
  );

  setText(
    'detailTitle',
    'Unable to load reform'
  );

  setText(
    'detailSummary',
    'Please check the reform link and try again.'
  );

  setText(
    'detailScore',
    '--%'
  );

  setText(
    'detailStatus',
    'Unavailable'
  );

  setText(
    'detailCategory',
    'Unavailable'
  );

  setText(
    'detailPriority',
    'Unavailable'
  );

  setText(
    'detailUpdated',
    'Unavailable'
  );

  updateRing(0);

  const container =
    document.getElementById(
      'assessmentSectionsList'
    );

  if (container) {
    container.innerHTML = `
      <div
        class="assessment-empty"
        style="
          color:#be123c;
          border-color:#fecdd3;
          background:#fff1f2;
        "
      >
        ${escapeHtml(message)}
      </div>
    `;
  }
}


/*
|--------------------------------------------------------------------------
| API REQUEST
|--------------------------------------------------------------------------
*/

async function fetchReform(
  slug,
  assessmentId = null
) {
  const parameters = new URLSearchParams();

  if (assessmentId) {
    parameters.set(
      'assessment',
      String(assessmentId)
    );
  }

  const queryString = parameters.toString();

  const url = `/api/reforms/${encodeURIComponent(
    slug
  )}${queryString ? `?${queryString}` : ''}`;

  const response = await fetch(
    url,
    {
      method: 'GET',
      headers: {
        Accept: 'application/json'
      },
      cache: 'no-store'
    }
  );

  if (!response.ok) {
    let errorMessage =
      `Request failed with status ${response.status}.`;

    try {
      const errorData =
        await response.json();

      if (errorData?.message) {
        errorMessage =
          errorData.message;
      }
    } catch (error) {
      // Ignore invalid JSON responses.
    }

    throw new Error(errorMessage);
  }

  return response.json();
}


/*
|--------------------------------------------------------------------------
| PAGE INITIALIZATION
|--------------------------------------------------------------------------
*/

async function loadReformPage(
  assessmentId = null,
  options = {}
) {
  const slug = getSlug();

  const {
    scrollToIntelligence = false
  } = options;

  showLoadingState();

  if (!slug) {
    showErrorState(
      'No reform was selected. Open this page using a link such as reform.html?slug=downloadable-pvc.'
    );

    return;
  }

  const historyContainer =
    document.getElementById(
      'assessmentHistoryTrack'
    );

  if (historyContainer) {
    historyContainer.classList.add(
      'is-loading'
    );
  }

  try {
    const data = await fetchReform(
      slug,
      assessmentId
    );

    if (!data?.reform) {
      throw new Error(
        'The reform API returned an invalid response.'
      );
    }

    renderPage(data);

    if (scrollToIntelligence) {
      document
        .getElementById(
          'implementationIntelligence'
        )
        ?.scrollIntoView({
          behavior: 'smooth',
          block: 'start'
        });
    }
  } catch (error) {
    console.error(
      'Reform detail page error:',
      error
    );

    showErrorState(
      error?.message ||
        'Unable to load the evidence-backed assessment.'
    );
  } finally {
    if (historyContainer) {
      historyContainer.classList.remove(
        'is-loading'
      );
    }
  }
}


/*
|--------------------------------------------------------------------------
| START
|--------------------------------------------------------------------------
*/

document.addEventListener(
  'DOMContentLoaded',
  () => {
    loadReformPage(
      getAssessmentId()
    );
  }
);

window.addEventListener(
  'popstate',
  () => {
    loadReformPage(
      getAssessmentId()
    );
  }
);

})();
