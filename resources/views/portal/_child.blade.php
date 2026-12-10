<div class="card card-b mb-4 flex flex-wrap items-center gap-4">
    <img src="{{ $child->photoUrl() }}" class="w-14 h-14 rounded-full object-cover" alt="">
    <div><div class="font-bold text-lg">{{ $child->name }}</div><div class="text-sm text-slate-500">{{ $child->sid }} · {{ $child->enrollment?->label() }} · {{ __('Roll') }} {{ $child->enrollment?->roll }}</div></div>
    @if ($children->count() > 1)
        <div class="ml-auto flex gap-2 flex-wrap">
            @foreach ($children as $k)<a href="{{ t_url('my/child/'.$k->id) }}" class="{{ $k->id === $child->id ? 'btn-primary' : 'btn-light' }} btn-sm">{{ $k->name }}</a>@endforeach
        </div>
    @endif
</div>
