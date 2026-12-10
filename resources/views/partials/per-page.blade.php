<select name="per_page" class="input w-auto py-1.5" onchange="this.form.submit()">
    @foreach ([10, 25, 50, 100] as $n)
        <option value="{{ $n }}" @selected((int) request('per_page', 25) === $n)>{{ $n }}</option>
    @endforeach
</select>
