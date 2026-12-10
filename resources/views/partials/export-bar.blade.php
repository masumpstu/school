{{-- Copy / Excel / PDF / Print buttons. $table = id of the html table --}}
@php $qs = request()->except(['page', 'export']); @endphp
<div class="flex flex-wrap items-center gap-1.5 no-print">
    <button type="button" onclick="copyTable('{{ $table ?? 'data-table' }}')" class="btn-light btn-sm"><x-icon name="copy" class="w-4 h-4"/> {{ __('Copy') }}</button>
    @if (!isset($noExcel))
        <a href="{{ url()->current().'?'.http_build_query($qs + ['export' => 'excel']) }}" class="btn-light btn-sm"><x-icon name="excel" class="w-4 h-4"/> {{ __('Excel') }}</a>
    @endif
    <a href="{{ url()->current().'?'.http_build_query($qs + ['export' => 'print', 'autoprint' => 1]) }}" target="_blank" class="btn-light btn-sm"><x-icon name="download" class="w-4 h-4"/> {{ __('PDF') }}</a>
    <a href="{{ url()->current().'?'.http_build_query($qs + ['export' => 'print', 'autoprint' => 1]) }}" target="_blank" class="btn-light btn-sm"><x-icon name="printer" class="w-4 h-4"/> {{ __('Print') }}</a>
</div>
