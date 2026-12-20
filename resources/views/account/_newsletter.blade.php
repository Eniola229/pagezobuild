<form method="POST" action="{{ route('newsletter.preference') }}" class="card">
    @csrf
    <div class="card-body">
        <h2 class="h5">Newsletter</h2>
        <input type="hidden" name="marketing_opt_in" value="0">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="marketing_opt_in" name="marketing_opt_in" value="1" @checked(auth()->user()->marketing_opt_in)>
            <label class="form-check-label" for="marketing_opt_in">Email me news and blog posts</label>
        </div>
        <button class="btn btn-primary btn-sm" type="submit">Save</button>
    </div>
</form>
