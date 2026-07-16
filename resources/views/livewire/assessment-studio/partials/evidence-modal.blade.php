@if($evidenceQuestionId)
    <div style="position:fixed; inset:0; background:rgba(0,0,0,.65); z-index:9999; display:flex; align-items:center; justify-content:center; padding:24px;">
        <div style="width:100%; max-width:680px; background:#101a2d; border-radius:22px; padding:24px; box-shadow:0 30px 80px rgba(0,0,0,.55);">

            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
                <div>
                    <h2 style="color:white; font-size:24px; font-weight:900; margin:0;">Add Supporting Evidence</h2>
                    <p style="color:#94a3b8; margin-top:6px;">Attach proof for this assessment indicator.</p>
                </div>

                <button wire:click="cancelEvidenceForm" type="button" style="color:#94a3b8; font-size:24px;">×</button>
            </div>

            <div style="display:grid; gap:14px;">
                <input
                    type="text"
                    wire:model.defer="evidenceForm.title"
                    placeholder="Evidence title"
                    style="background:#0b1220; color:white; border:1px solid rgba(148,163,184,.2); border-radius:12px; padding:13px;"
                >

                <select
                    wire:model.defer="evidenceForm.evidence_type_id"
                    style="background:#0b1220; color:white; border:1px solid rgba(148,163,184,.2); border-radius:12px; padding:13px;"
                >
                    <option value="">Select evidence type</option>
                    @foreach($this->evidenceTypes as $type)
                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                    @endforeach
                </select>

                <input
                    type="url"
                    wire:model.defer="evidenceForm.source_url"
                    placeholder="Source URL"
                    style="background:#0b1220; color:white; border:1px solid rgba(148,163,184,.2); border-radius:12px; padding:13px;"
                >

                <input
                    type="file"
                    wire:model="evidenceFile"
                    style="background:#0b1220; color:#cbd5e1; border:1px solid rgba(148,163,184,.2); border-radius:12px; padding:13px;"
                >

                <textarea
                    wire:model.defer="evidenceForm.notes"
                    rows="4"
                    placeholder="Evidence notes"
                    style="background:#0b1220; color:white; border:1px solid rgba(148,163,184,.2); border-radius:12px; padding:13px;"
                ></textarea>

                <label style="display:flex; align-items:center; gap:10px; color:#cbd5e1; font-weight:800;">
                    <input type="checkbox" wire:model.defer="evidenceForm.verified">
                    Mark as verified
                </label>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:22px;">
                <button wire:click="cancelEvidenceForm" type="button" style="padding:12px 18px; border-radius:12px; background:#1e293b; color:#cbd5e1; font-weight:900;">
                    Cancel
                </button>

                <button wire:click="addEvidence" type="button" style="padding:12px 18px; border-radius:12px; background:#22c55e; color:#052e16; font-weight:900;">
                    Save Evidence
                </button>
            </div>
        </div>
    </div>
@endif
