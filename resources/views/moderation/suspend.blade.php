<form method="post" action="{{ $decide }}">
    <input type="hidden" name="id" value="{{ $fan->id }}">
    @include('moderation.reasons')
    <button class="no" name="decision" value="suspend">Suspendre</button>
</form>
