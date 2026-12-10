@extends('layouts.app')
@section('title', __('Generate Position'))
@section('content')
<div class="card">
    <div class="card-h"><h3 class="font-semibold">{{ __('Generate GPA & Merit Position') }}</h3></div>
    <div class="card-b text-sm text-slate-600">{{ __('After entering marks of all subjects, generate the result. GPA uses the 5.00 scale; 4th subject adds points above 2.00; any F in a main subject makes the result fail.') }}</div>
    <table class="table">
        <thead><tr><th>{{ __('Exam') }}</th><th>{{ __('Class') }}</th><th>{{ __('Session') }}</th><th>{{ __('Results') }}</th><th>{{ __('Published') }}</th><th></th></tr></thead>
        <tbody>
        @forelse ($exams as $e)
            <tr><td class="font-medium">{{ $e->name }}</td><td>{{ $e->schoolClass?->name }}</td><td>{{ $e->academicSession?->name }}</td><td>{{ $counts[$e->id] ?? 0 }}</td><td>{!! $e->is_published ? '<span class="badge-green">'.__('Yes').'</span>' : '<span class="badge-gray">'.__('No').'</span>' !!}</td>
                <td class="text-right"><form method="POST" action="{{ t_url('result/generate') }}" class="inline-flex items-center gap-2">@csrf<input type="hidden" name="exam_id" value="{{ $e->id }}"><label class="text-xs inline-flex items-center gap-1"><input type="checkbox" name="publish" value="1" class="rounded" @checked($e->is_published)> {{ __('Publish') }}</label><button class="btn-primary btn-sm">{{ __('Generate') }}</button></form>
                    <a href="{{ t_url('result/report?exam_id='.$e->id) }}" class="btn-light btn-sm">{{ __('Report') }}</a></td></tr>
        @empty
            <tr><td colspan="6" class="text-center text-slate-400 py-8">{{ __('No exam found. Create one in Exam Setup.') }}</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
