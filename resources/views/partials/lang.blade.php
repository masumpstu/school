<div class="inline-flex rounded-md border border-slate-300 overflow-hidden text-xs font-semibold {{ $class ?? '' }}">
    <a href="{{ route('locale', 'bn') }}" class="px-2.5 py-1 {{ app()->getLocale() === 'bn' ? 'bg-primary text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">বাংলা</a>
    <a href="{{ route('locale', 'en') }}" class="px-2.5 py-1 {{ app()->getLocale() === 'en' ? 'bg-primary text-white' : 'bg-white text-slate-600 hover:bg-slate-50' }}">EN</a>
</div>
