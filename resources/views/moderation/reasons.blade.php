<select name="reason" aria-label="Raison">
    @foreach ($reasons as $reason)
        <option value="{{ $reason }}">{{ $labels[$reason] }}</option>
    @endforeach
</select>
