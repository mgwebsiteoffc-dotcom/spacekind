@extends('layouts.admin')
@section('title','Lead management')
@section('content')
<div class="page-heading"><div><div class="eyebrow section-kicker">WEBSITE ENQUIRIES</div><h1>Lead management.</h1><p>Every project brief sent from the website popup or brief page, from first call to outcome. These are separate from enquiries sent directly to studios.</p></div><div><a class="button outline" href="/admin/leads/export?{{ http_build_query(array_filter($filters)) }}">Export CSV</a> <a class="button outline" href="/admin/project-capture">Popup settings</a></div></div>
<nav class="lead-pipeline" aria-label="Lead pipeline">
<a href="/admin/leads" @class(['active' => ! array_filter($filters)])><strong>{{ $total }}</strong><span>All leads</span></a>
@foreach(\App\Http\Controllers\PlatformLeadController::STATUSES as $key=>$label)<a href="/admin/leads?status={{ $key }}" @class(['active' => ($filters['status'] ?? null) === $key])><strong>{{ $counts[$key] ?? 0 }}</strong><span>{{ $label }}</span></a>@endforeach
<a href="/admin/leads?due=1" @class(['active' => ! empty($filters['due'])])><strong>{{ $due }}</strong><span>Follow-up due</span></a>
</nav>
<section class="app-panel">
<form class="lead-filters" method="get" action="/admin/leads">
<label class="field"><span>Name or phone</span><input name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}"></label>
<label class="field"><span>Status</span><select name="status"><option value="">Any status</option>@foreach(\App\Http\Controllers\PlatformLeadController::STATUSES as $key=>$label)<option value="{{ $key }}" @selected(($filters['status'] ?? null)===$key)>{{ $label }}</option>@endforeach</select></label>
<label class="field"><span>City</span><select name="city"><option value="">Any city</option>@foreach(config('spacekind.cities') as $city)<option @selected(($filters['city'] ?? null)===$city)>{{ $city }}</option>@endforeach</select></label>
<button class="button dark">Filter</button>
</form>
<div class="data-table-wrap"><table class="data-table"><thead><tr><th>Lead</th><th>Project</th><th>Budget</th><th>Source</th><th>Received</th><th>Follow-up</th><th>Status</th><th></th></tr></thead><tbody>
@forelse($leads as $lead)<tr><td><strong>{{ $lead->name }}</strong><br><a href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a></td><td>{{ $lead->scope }}<br>{{ $lead->city }} · {{ $lead->floor_area }} sq ft</td><td>{{ $lead->budget }}</td><td>{{ \App\Http\Controllers\PlatformLeadController::SOURCES[$lead->source] ?? $lead->source }}</td><td>{{ \Illuminate\Support\Carbon::parse($lead->consented_at)->format('d M Y, g:i a') }}</td><td>{{ $lead->follow_up_on ? \Illuminate\Support\Carbon::parse($lead->follow_up_on)->format('d M Y') : '—' }}</td><td><span class="status-chip {{ in_array($lead->status,['won','qualified']) ? 'available' : ($lead->status==='new' ? 'upcoming' : 'neutral') }}">{{ \App\Http\Controllers\PlatformLeadController::STATUSES[$lead->status] ?? $lead->status }}</span></td><td><a class="text-link" href="/admin/leads/{{ $lead->id }}" aria-label="Open lead for {{ $lead->name }}">Open <x-icon name="arrow"/></a></td></tr>
@empty<tr><td colspan="8">{{ $total ? 'No leads match these filters.' : 'No website leads yet. They appear here as soon as a visitor sends the popup form.' }}</td></tr>@endforelse
</tbody></table></div>
<div class="panel-padding"><x-pagination :items="$leads"/></div>
</section>
@endsection
