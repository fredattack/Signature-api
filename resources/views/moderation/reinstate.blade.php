<form method="post" action="{{ $decide }}">
    <input type="hidden" name="id" value="{{ $fan->id }}">
    <button class="yes" name="decision" value="reinstate">Lever la suspension</button>
</form>
