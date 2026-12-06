<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 1rem;">
            <div class="modal-header border-0 pb-0">
                <h2 class="modal-title fs-5" id="confirmModalTitle" data-cm-title>Please confirm</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-0 text-muted" data-cm-body></p>
                <div class="mt-3 is-hidden" data-cm-reason-wrap>
                    <label class="form-label" for="cmReason" data-cm-reason-label>Reason</label>
                    <textarea class="form-control" id="cmReason" rows="2" maxlength="255" data-cm-reason></textarea>
                    <div class="invalid-feedback">Please enter a reason.</div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Go back</button>
                <button type="button" class="btn btn-danger" data-cm-ok>Confirm</button>
            </div>
        </div>
    </div>
</div>
