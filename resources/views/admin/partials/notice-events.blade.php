<div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mt-4">
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Notice Board') }}</h3></div>
        <div class="card-b divide-y">
            @forelse ($notices as $n)
                <div class="py-2"><div class="font-medium text-sm">{{ $n->title }}</div><div class="text-xs text-slate-500">{{ fmt_date($n->date) }}</div>@if($n->body)<p class="text-sm text-slate-600 mt-1">{{ \Illuminate\Support\Str::limit($n->body, 140) }}</p>@endif</div>
            @empty<p class="text-sm text-slate-400">{{ __('No notice.') }}</p>@endforelse
        </div>
    </div>
    <div class="card"><div class="card-h"><h3 class="font-semibold">{{ __('Upcoming Events') }}</h3></div>
        <div class="card-b divide-y">
            @forelse ($events as $e)
                <div class="py-2 flex justify-between gap-2"><span class="text-sm font-medium">{{ $e->title }}</span><span class="text-xs text-slate-500">{{ fmt_date($e->start_date) }}</span></div>
            @empty<p class="text-sm text-slate-400">{{ __('No upcoming events.') }}</p>@endforelse
        </div>
    </div>
</div>
