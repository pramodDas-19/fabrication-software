/**
 * Shared Unsaved Changes & Save-as-Draft Guard for Quotation, Invoice, and Purchase forms.
 * Usage: initDraftGuard({ formSelector: '#quotationForm', draftKey: 'omsai_draft_quotation', addRowSelector: '#add_product', rowSelector: '.product_row' });
 */
(function (window, $) {
    window.initDraftGuard = function (opts) {
        const formEl = document.querySelector(opts.formSelector);
        if (!formEl) return;

        const draftKey = opts.draftKey;
        let isDirty = false;
        let isSubmitting = false;
        let pendingNavUrl = null;
        let pendingIsBack = false;

        // Inject Guard Modal once
        if (!document.getElementById('draftGuardModal')) {
            const modalHtml = `
            <div class="modal fade" id="draftGuardModal" tabindex="-1" aria-hidden="true" style="z-index: 2050;">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content" style="border-radius:14px; overflow:hidden; border:none; box-shadow:0 12px 32px rgba(15,23,42,0.2);">
                        <div class="modal-header" style="background:linear-gradient(135deg,#1E5AA8 0%,#F08A2E 100%); color:#fff;">
                            <h5 class="modal-title mb-0" style="font-size:16px; font-weight:700;">
                                <i class="fas fa-exclamation-triangle me-2"></i> Unsaved Changes
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body" style="padding:20px; font-size:14px; color:#334155;">
                            You have unsaved data on this form. What would you like to do before leaving?
                        </div>
                        <div class="modal-footer justify-content-end" style="background:#f8fafc; border-top:1px solid #e2e8f0; gap:10px; padding:14px 20px;">
                            <button type="button" class="btn btn-light border fw-semibold" data-bs-dismiss="modal">Stay on Page</button>
                            <button type="button" class="btn btn-danger fw-semibold" id="dgDontSaveBtn">
                                <i class="fas fa-trash-alt me-1"></i> Don't Save
                            </button>
                            ${opts.allowDraft !== false ? `<button type="button" class="btn btn-primary fw-semibold" id="dgSaveDraftBtn">
                                <i class="fas fa-save me-1"></i> Save as Draft
                            </button>` : ''}
                        </div>
                    </div>
                </div>
            </div>`;
            $('body').append(modalHtml);
        }

        function serializeDraft() {
            const fields = {};
            const arrayFields = {};
            $(formEl).find('input, select, textarea').each(function () {
                const name = $(this).attr('name');
                if (!name || $(this).is(':button, :submit')) return;
                const val = $(this).val();
                if (name.endsWith('[]')) {
                    const base = name.slice(0, -2);
                    if (!arrayFields[base]) arrayFields[base] = [];
                    arrayFields[base].push(val);
                } else {
                    fields[name] = val;
                }
            });
            return {
                savedAt: new Date().toLocaleString(),
                fields: fields,
                arrayFields: arrayFields,
                extra: typeof opts.getExtraData === 'function' ? opts.getExtraData() : null
            };
        }

        function saveDraftToStorage() {
            try {
                const data = serializeDraft();
                localStorage.setItem(draftKey, JSON.stringify(data));
                return true;
            } catch (e) {
                return false;
            }
        }

        function clearDraftFromStorage() {
            try { localStorage.removeItem(draftKey); } catch (e) {}
        }

        function restoreDraftFromStorage() {
            try {
                const raw = localStorage.getItem(draftKey);
                if (!raw) return;
                const data = JSON.parse(raw);
                if (!data) return;

                // Determine how many rows are needed
                let maxRows = 1;
                Object.values(data.arrayFields || {}).forEach(arr => {
                    if (Array.isArray(arr) && arr.length > maxRows) maxRows = arr.length;
                });

                if (opts.addRowSelector && opts.rowSelector) {
                    while ($(formEl).find(opts.rowSelector).length < maxRows) {
                        $(opts.addRowSelector).trigger('click');
                    }
                }

                // Restore scalar fields
                Object.entries(data.fields || {}).forEach(([name, val]) => {
                    const $el = $(formEl).find(`[name="${name}"]`);
                    if ($el.length) {
                        $el.val(val).trigger('change');
                    }
                });

                // Restore array fields row-by-row
                setTimeout(() => {
                    const arrEntries = Object.entries(data.arrayFields || {});
                    for (let i = 0; i < maxRows; i++) {
                        arrEntries.forEach(([base, arr]) => {
                            const $els = $(formEl).find(`[name="${base}[]"]`);
                            if ($els.eq(i).length && arr[i] !== undefined) {
                                $els.eq(i).val(arr[i]).trigger('change');
                            }
                        });
                    }
                    if (typeof opts.setExtraData === 'function' && data.extra) {
                        opts.setExtraData(data.extra);
                    }
                    isDirty = true;
                }, 120);
            } catch (e) {
                console.error('Draft restore error:', e);
            }
        }

        // Show Restore Draft banner if a saved draft exists
        try {
            const existingRaw = localStorage.getItem(draftKey);
            if (existingRaw) {
                const parsed = JSON.parse(existingRaw);
                if (parsed && parsed.savedAt) {
                    const banner = $(`
                        <div id="draftRestoreBanner" class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 shadow-sm" style="border-radius:10px;">
                            <div>
                                <i class="fas fa-file-alt me-2"></i>
                                <strong>Saved Draft Available</strong> <span class="text-muted small">(saved ${parsed.savedAt})</span>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-primary fw-semibold" id="dgRestoreBtn">
                                    <i class="fas fa-undo me-1"></i> Restore Draft
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" id="dgDiscardSavedBtn">
                                    Discard
                                </button>
                            </div>
                        </div>
                    `);
                    $(formEl).prepend(banner);
                    $('#dgRestoreBtn').on('click', function () {
                        restoreDraftFromStorage();
                        $('#draftRestoreBanner').remove();
                    });
                    $('#dgDiscardSavedBtn').on('click', function () {
                        clearDraftFromStorage();
                        $('#draftRestoreBanner').remove();
                    });
                }
            }
        } catch (e) {}

        // Mark form dirty on user interaction
        $(formEl).on('input change', 'input, select, textarea', function () {
            if (!isSubmitting) isDirty = true;
        });

        // Clear draft & allow navigation on real submit
        window.clearDraftGuard = function () {
            isSubmitting = true;
            isDirty = false;
            clearDraftFromStorage();
        };

        $(formEl).on('submit', function () {
            isSubmitting = true;
            isDirty = false;
            clearDraftFromStorage();
        });

        function proceedNavigation() {
            isDirty = false;
            isSubmitting = true;
            $('#draftGuardModal').modal('hide');
            if (pendingNavUrl) {
                window.location.href = pendingNavUrl;
            } else if (pendingIsBack) {
                window.history.back();
            }
        }

        // Modal button handlers
        $(document).on('click', '#dgSaveDraftBtn', function () {
            saveDraftToStorage();
            proceedNavigation();
        });
        $(document).on('click', '#dgDontSaveBtn', function () {
            clearDraftFromStorage();
            proceedNavigation();
        });

        // Intercept clicks on navigation links
        $(document).on('click', 'a[href]', function (e) {
            if (!isDirty || isSubmitting) return;
            const href = $(this).attr('href');
            const target = $(this).attr('target');
            if (!href || href.startsWith('#') || href.startsWith('javascript:') || target === '_blank') return;

            e.preventDefault();
            pendingNavUrl = href;
            pendingIsBack = false;
            $('#draftGuardModal').modal('show');
        });

        // Intercept browser Back button
        try {
            window.history.pushState({ draftGuard: true }, '');
            window.addEventListener('popstate', function () {
                if (isDirty && !isSubmitting) {
                    window.history.pushState({ draftGuard: true }, '');
                    pendingNavUrl = null;
                    pendingIsBack = true;
                    $('#draftGuardModal').modal('show');
                }
            });
        } catch (e) {}

        // Fallback browser tab close / reload warning
        window.addEventListener('beforeunload', function (e) {
            if (isDirty && !isSubmitting) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    };
})(window, jQuery);
