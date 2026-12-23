@extends('layouts.admin')
@section('title','Studio management')
@section('content')
<div class="page-heading"><div><div class="eyebrow section-kicker">THE STUDIO COLLECTION</div><h1>Studio management.</h1><p>Open a new studio with its owner login, or manage details and sign-ins for an existing one.</p></div><a class="button dark" href="/admin/studios/create">Add a studio <x-icon name="plus"/></a></div>
<section class="app-panel">
<form class="lead-filters" method="get" action="/admin/studios"><label class="field"><span>Studio, city or login email</span><input name="q" maxlength="100" value="{{ $search }}"></label><button class="button dark">Search</button></form>
<div class="data-table-wrap"><table class="data-table"><thead><tr><th>Studio</th><th>Owner login</th><th>Listing</th><th>Workspace</th><th></th></tr></thead><tbody>
@forelse($businesses as $business)<tr><td><strong>{{ $business->name }}</strong><br>{{ $business->city }} · {{ $business->users_count }} {{ Str::plural('login',$business->users_count) }}</td><td>{{ $business->users->first()?->email ?? 'No owner login' }}</td><td><span class="status-chip {{ $business->approval_status==='approved'?'available':'upcoming' }}">{{ Str::headline($business->approval_status) }}</span></td><td><span class="status-chip neutral">{{ $business->account_status==='pilot'?'Active pilot':'Suspended' }}</span></td><td><a class="text-link" href="/admin/studios/{{ $business->slug }}/edit" aria-label="Manage {{ $business->name }}">Manage <x-icon name="arrow"/></a></td></tr>
@empty<tr><td colspan="5">No studios found.</td></tr>@endforelse
</tbody></table></div>
<div class="panel-padding"><x-pagination :items="$businesses"/></div>
</section>
@endsection
