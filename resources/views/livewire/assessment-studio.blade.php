<div style="display:flex; flex-direction:column; gap:24px;">

    <div style="background:#0f172a; border-radius:24px; padding:28px; box-shadow:0 20px 50px rgba(0,0,0,.35); border:1px solid rgba(148,163,184,.15);">
        <div style="display:grid; grid-template-columns:1fr 420px; gap:28px; align-items:center;">
            <div>
                <div style="color:#22c55e; font-weight:900; font-size:13px;">Assessment Studio</div>
                <h1 style="color:white; font-size:34px; font-weight:900; margin:14px 0 8px;">
                    {{ $reform->title }}
                </h1>
                <p style="color:#94a3b8; font-size:14px;">
                    Score this reform using YERP’s five evidence-based implementation signals.
                </p>

                <div style="display:flex; gap:10px; margin-top:22px; flex-wrap:wrap;">
                    <span style="background:#1e293b; color:#cbd5e1; padding:10px 14px; border-radius:10px; font-weight:800; font-size:12px;">
                        📅 {{ $assessment->assessment_period }}
                    </span>
                    <span style="background:rgba(245,158,11,.12); color:#fbbf24; padding:10px 14px; border-radius:10px; font-weight:800; font-size:12px;">
                        ● {{ strtoupper($assessment->status) }}
                    </span>
                    <span style="background:rgba(14,165,233,.12); color:#38bdf8; padding:10px 14px; border-radius:10px; font-weight:800; font-size:12px;">
                        ☑ {{ $this->answeredQuestions }} / {{ $this->totalQuestions }} indicators completed
                    </span>
                </div>
            </div>

            <div style="background:#111827; border-radius:22px; padding:24px; display:grid; grid-template-columns:160px 1fr; gap:22px; align-items:center;">
                <div style="width:130px; height:130px; border-radius:999px; border:10px solid #22c55e; display:flex; align-items:center; justify-content:center;">
                    <div style="color:white; font-size:34px; font-weight:900;">
                        {{ number_format($assessment->overall_score, 0) }}%
                    </div>
                </div>

                <div>
                    <div style="color:#94a3b8; font-size:12px; font-weight:800;">Overall Score</div>
                    <div style="color:#22c55e; font-size:22px; font-weight:900;">
                        {{ number_format($assessment->overall_score, 1) }} / 100
                    </div>

                    <div style="margin-top:18px; color:#94a3b8; font-size:12px; font-weight:800;">Last Saved</div>
                    <div style="color:white; font-weight:900;">
                        Just now <span style="color:#22c55e; background:rgba(34,197,94,.12); padding:5px 9px; border-radius:999px; font-size:12px;">Auto-saved</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div
    style="
        margin-bottom:1rem;
        padding:1rem 1.1rem;
        border:1px solid #bbf7d0;
        border-radius:18px;
        background:#f0fdf4;
    "
>
    <div
        style="
            color:#15803d;
            font-size:.68rem;
            font-weight:900;
            text-transform:uppercase;
            letter-spacing:.08em;
        "
    >
        Assessment Context
    </div>

    <div
        style="
            margin-top:.45rem;
            color:#071126;
            font-size:1rem;
            font-weight:900;
        "
    >
        {{ $reform->title }}
    </div>

    @if($assessmentContext === 'baseline')
        <div style="margin-top:.3rem;color:#64748b;font-weight:700;">
            National Baseline Assessment
        </div>
    @else
        <div style="margin-top:.3rem;color:#64748b;font-weight:700;">
            {{ $electoralEvent?->name }}

            @if($electoralContest)
                · {{ $electoralContest->name }}
            @endif

            · {{ ucwords(str_replace('_', ' ', $assessmentContext)) }}
        </div>
    @endif
</div>

    @php
        $summaryCards = [
            ['Legal Framework', $assessment->legal_score, 20, '#22c55e'],
            ['Administrative', $assessment->administrative_score, 25, '#a855f7'],
            ['Communication', $assessment->communication_score, 15, '#38bdf8'],
            ['Operational', $assessment->operational_score, 30, '#f59e0b'],
            ['Transparency', $assessment->transparency_score, 10, '#14b8a6'],
        ];
    @endphp

    <div style="display:grid; grid-template-columns:repeat(5, 1fr); gap:14px;">
        @foreach($summaryCards as [$label, $score, $max, $color])
            <div style="background:#111c31; border-radius:18px; padding:20px; box-shadow:0 10px 30px rgba(0,0,0,.25);">
                <div style="color:white; font-weight:900; font-size:14px;">{{ $label }}</div>
                <div style="color:{{ $color }}; font-size:26px; font-weight:900; margin-top:12px;">
                    {{ number_format($score, 1) }} <span style="font-size:16px;">/ {{ $max }}</span>
                </div>
                <div style="color:#94a3b8; margin-top:6px;">
                    {{ $max > 0 ? round(($score / $max) * 100) : 0 }}%
                </div>
            </div>
        @endforeach
    </div>

    <div style="display:grid; grid-template-columns:330px 1fr; gap:20px;">

        <div style="display:flex; flex-direction:column; gap:12px;">
            @foreach($this->sections as $section)
                @php
                    $scoreKey = match ($section->slug) {
                        'legal-framework' => 'legal_score',
                        'administrative-readiness' => 'administrative_score',
                        'public-communication' => 'communication_score',
                        'operational-evidence' => 'operational_score',
                        'transparency-accountability' => 'transparency_score',
                        default => null,
                    };
                    $sectionScore = $scoreKey ? $assessment->{$scoreKey} : 0;
                    $isActive = $activeSection === $section->slug;
                @endphp

                <button
                    type="button"
                    wire:click="setActiveSection('{{ $section->slug }}')"
                    style="text-align:left; padding:18px; border-radius:16px; background:{{ $isActive ? 'rgba(34,197,94,.12)' : '#111c31' }}; border:{{ $isActive ? '1px solid rgba(34,197,94,.45)' : '1px solid transparent' }};"
                >
                    <div style="display:flex; justify-content:space-between; gap:14px;">
                        <div>
                            <div style="color:{{ $isActive ? '#22c55e' : 'white' }}; font-weight:900;">
                                {{ $section->name }}
                            </div>
                            <div style="color:#94a3b8; font-size:12px; margin-top:5px;">
                                {{ $section->questions->count() }} indicators · {{ $section->weight }}%
                            </div>
                        </div>
                        <div style="color:#22c55e; font-weight:900;">
                            {{ number_format($sectionScore, 1) }}
                        </div>
                    </div>
                </button>
            @endforeach
        </div>

        <div style="background:#101a2d; border-radius:24px; padding:24px; box-shadow:0 20px 50px rgba(0,0,0,.3);">
            @if($this->activeSectionModel)
                @php
                    $section = $this->activeSectionModel;
                    $scoreKey = match ($section->slug) {
                        'legal-framework' => 'legal_score',
                        'administrative-readiness' => 'administrative_score',
                        'public-communication' => 'communication_score',
                        'operational-evidence' => 'operational_score',
                        'transparency-accountability' => 'transparency_score',
                        default => null,
                    };
                    $sectionScore = $scoreKey ? $assessment->{$scoreKey} : 0;
                @endphp

                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:22px;">
                    <div>
                        <h2 style="color:white; font-size:28px; font-weight:900; margin:0;">{{ $section->name }}</h2>
                        <p style="color:#94a3b8; font-weight:700; margin-top:6px;">
                            {{ $section->questions->count() }} indicators · {{ $section->weight }}% weight
                        </p>
                    </div>

                    <div style="background:#0b1220; border-radius:16px; padding:14px 20px; text-align:right;">
                        <div style="color:#94a3b8; font-size:12px; font-weight:900;">Section Score</div>
                        <div style="color:#22c55e; font-size:24px; font-weight:900;">
                            {{ number_format($sectionScore, 1) }} / {{ $section->weight }}
                        </div>
                    </div>
                </div>

                <div style="display:flex; flex-direction:column; gap:18px;">
                    @foreach($section->questions as $index => $question)
                        <div style="background:#131f35; border-radius:18px; padding:20px;">
                            <div style="display:flex; gap:14px;">
                                <div style="width:34px; height:34px; border-radius:10px; background:rgba(34,197,94,.18); color:#22c55e; display:flex; align-items:center; justify-content:center; font-weight:900;">
                                    {{ $index + 1 }}
                                </div>

                                <div style="flex:1;">
                                    <div style="display:flex; justify-content:space-between; gap:14px;">
                                        <div>
                                            <div style="color:white; font-weight:900; font-size:15px;">
                                                {{ $question->question }}
                                            </div>
                                            <div style="color:#94a3b8; font-size:12px; margin-top:7px;">
                                                Maximum score: {{ $question->max_score }}
                                            </div>
                                        </div>

                                        @if(!empty($answers[$question->id]['assessment_scale_id']))
                                            <span style="background:rgba(34,197,94,.12); color:#22c55e; padding:7px 10px; border-radius:999px; font-weight:900; font-size:12px;">✓ Rated</span>
                                        @else
                                            <span style="background:rgba(245,158,11,.12); color:#fbbf24; padding:7px 10px; border-radius:999px; font-weight:900; font-size:12px;">Pending</span>
                                        @endif
                                    </div>

                                    <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:10px; margin-top:18px;">
                                        @foreach($this->scales as $scale)
                                            @php
                                                $selected = ($answers[$question->id]['assessment_scale_id'] ?? null) == $scale->id;
                                            @endphp

                                            <button
                                                type="button"
                                                wire:click="saveAnswer({{ $question->id }}, {{ $scale->id }})"
                                                style="padding:14px; border-radius:12px; text-align:left; background:{{ $selected ? 'rgba(34,197,94,.15)' : '#0b1220' }}; color:{{ $selected ? '#bbf7d0' : '#cbd5e1' }}; border:1px solid {{ $selected ? 'rgba(34,197,94,.75)' : 'rgba(148,163,184,.18)' }};"
                                            >
                                                <div style="font-weight:900;">{{ $scale->label }}</div>
                                                <div style="font-size:12px; opacity:.75; margin-top:4px;">
                                                    @if($scale->excluded)
                                                        Excluded from score
                                                    @else
                                                        {{ $scale->percentage }}% of max score
                                                    @endif
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>

                                    <div style="display:grid; grid-template-columns:1fr 310px; gap:14px; margin-top:18px;">
                                        <textarea
                                            wire:model.defer="answers.{{ $question->id }}.comments"
                                            wire:blur="saveAnswer({{ $question->id }})"
                                            rows="4"
                                            style="width:100%; background:#0b1220; color:#e2e8f0; border:1px solid rgba(148,163,184,.18); border-radius:14px; padding:14px; resize:vertical;"
                                            placeholder="Add notes, justification, source references, or evidence summary..."
                                        ></textarea>

                                        <div style="background:#0b1220; border-radius:14px; padding:14px; border:1px solid rgba(148,163,184,.18);">
                                            <div style="color:white; font-weight:900;">Evidence</div>
                                            <p style="color:#94a3b8; font-size:12px; line-height:1.6;">
                                                Uploads, URLs, evidence type and verification will be added next.
                                            </p>
                                            <button
                                                type="button"
                                                wire:click="openEvidenceForm({{ $question->id }})"
                                                style="width:100%; padding:12px; border-radius:12px; border:1px dashed rgba(34,197,94,.7); color:#22c55e; font-weight:900; background:transparent;"
                                                >
                                                + Add Evidence
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

    </div>
    @include('livewire.assessment-studio.partials.evidence-modal')
</div>
