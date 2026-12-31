<img src="{{ $image($post) }}" alt="" loading="lazy">
<p><strong>{{ $post->star_name }}</strong>, publié par {{ $post->profile->username }}{{ $post->city ? ', '.$post->city : '' }}</p>
@if ($post->phrase)<p>« {{ $post->phrase }} »</p>@endif
<form method="post" action="{{ $decide }}">
    <input type="hidden" name="id" value="{{ $post->id }}">
    <button class="yes" name="decision" value="keep">Laisser visible</button>
</form>
<form method="post" action="{{ $decide }}">
    <input type="hidden" name="id" value="{{ $post->id }}">
    @include('moderation.reasons')
    <button class="no" name="decision" value="remove">Retirer</button>
</form>
