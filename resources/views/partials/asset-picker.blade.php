{{-- One shared pop-up for every image / video / file field in the app side. Driven by public/js/pz-assets.js --}}
<div class="pzp" id="pz-picker" hidden role="dialog" aria-modal="true" aria-labelledby="pzp-title">
    <div class="pzp-box">
        <div class="pzp-head">
            <h2 id="pzp-title" data-title>Choose or upload</h2>
            <button type="button" class="pzp-close" data-close aria-label="Close">&times;</button>
        </div>
        <div class="pzp-tabs">
            <button type="button" class="active" data-pane-tab="assets">My assets</button>
            <button type="button" data-pane-tab="files" hidden>My files</button>
            <button type="button" data-pane-tab="upload">Upload new</button>
        </div>
        <div class="pzp-body">
            <div data-pane="assets"><div class="pzp-grid" data-grid></div></div>
            <div data-pane="files" hidden><div class="pzp-rows" data-files></div></div>
            <div data-pane="upload" hidden>
                <div class="pzp-drop" data-drop tabindex="0">
                    <x-icon name="image-plus" />
                    <strong>Drop files here, or click to choose</strong>
                    <span data-accept></span>
                </div>
                <input type="file" data-file hidden>
                <div data-progress></div>
            </div>
            <p class="pzp-msg" data-msg role="status"></p>
        </div>
        <div class="pzp-foot">
            <span data-count>Nothing selected</span>
            <div>
                <button type="button" class="btn btn-outline-secondary" data-close>Cancel</button>
                <button type="button" class="btn btn-primary" data-ok disabled>Use selected</button>
            </div>
        </div>
    </div>
</div>
