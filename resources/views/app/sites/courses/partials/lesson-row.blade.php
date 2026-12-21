<div class="border rounded p-3 mb-2 lesson-row">
    <div class="row g-2">
        <div class="col-md-8"><label class="form-label small mb-1">Lesson title</label><input class="form-control form-control-sm" name="lessons[{{ $i }}][title]" maxlength="190" required></div>
        <div class="col-md-4"><label class="form-label small mb-1">Type</label><select class="form-select form-select-sm" name="lessons[{{ $i }}][type]"><option value="video">Video</option><option value="text">Text</option><option value="download">Download file</option></select></div>
        <div class="col-12"><textarea class="form-control form-control-sm" name="lessons[{{ $i }}][body]" rows="2" maxlength="20000" placeholder="Lesson text or notes"></textarea></div>
        <div class="col-md-6"><x-asset-field name="lessons[{{ $i }}][media_key]" label="Upload the course file" kinds="video,file" button="Choose or upload a video or file" /></div>
        <div class="col-md-6"><label class="form-label small mb-1">Or paste a video link (YouTube, Vimeo)</label><input class="form-control form-control-sm" name="lessons[{{ $i }}][video_url]" maxlength="500"></div>
        <div class="col-12 d-flex justify-content-between">
            <label class="form-check-label small"><input class="form-check-input me-1" type="checkbox" name="lessons[{{ $i }}][free_preview]" value="1">Free preview</label>
            <button class="btn btn-sm btn-outline-danger" type="button" data-lesson-remove>Remove lesson</button>
        </div>
    </div>
</div>
