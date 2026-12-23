@extends('layouts.admin')
@section('title','Manage '.$business->name)
@section('content')
<div class="breadcrumbs"><a href="/admin/studios">Studio management</a><x-icon name="right"/><span>{{ $business->name }}</span></div>
<div class="page-heading"><div><h1>{{ $business->name }}</h1><p>{{ Str::headline($business->approval_status) }} listing · {{ $business->account_status==='pilot'?'Active pilot':'Suspended workspace' }}</p></div><div>@if($business->approval_status==='approved' && $business->account_status==='pilot')<a class="button outline" href="/studios/{{ $business->slug }}" target="_blank" rel="noopener">Public profile</a>@endif</div></div>
<div class="dashboard-columns">
<div>
<section class="app-panel form-panel"><h2>Studio logins</h2>
@forelse($logins as $login)<details class="studio-proof-editor"><summary>{{ $login->name }} · {{ $login->email }} · {{ Str::headline($login->role) }} · {{ $login->is_active?'Active':'Disabled' }}</summary>
@if(config('spacekind.demo'))<p class="fine-print">Password reset is unavailable on a shared demo installation.</p>@else<form method="post" action="/admin/studios/{{ $business->slug }}/logins/{{ $login->id }}">@csrf @method('PATCH')<input type="hidden" name="action" value="password"><label class="field"><span>New password</span><input type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password"></label><button class="button dark small-button">Reset password</button></form>@endif
<form method="post" action="/admin/studios/{{ $business->slug }}/logins/{{ $login->id }}" data-confirm="{{ $login->is_active?'Disable':'Enable' }} this login?">@csrf @method('PATCH')<input type="hidden" name="action" value="toggle"><button class="text-link {{ $login->is_active?'danger':'' }}">{{ $login->is_active?'Disable login':'Enable login' }}</button></form>
</details>@empty<p>No logins yet. Add an owner below.</p>@endforelse
</section>
<section class="app-panel form-panel"><h2>Add a login</h2><form method="post" action="/admin/studios/{{ $business->slug }}/logins">@csrf
<div class="form-grid"><label class="field"><span>Name</span><input name="name" required maxlength="100" value="{{ old('name') }}"></label><label class="field"><span>Role</span><select name="role"><option value="staff" @selected(old('role')==='staff')>Staff</option><option value="owner" @selected(old('role')==='owner')>Owner</option></select></label></div>
<div class="form-grid"><label class="field"><span>Login email</span><input type="email" name="email" required maxlength="254" autocomplete="off" value="{{ old('email') }}"></label><label class="field"><span>Initial password</span><input type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password"></label></div>
<button class="button dark">Create login</button></form></section>
</div>
<aside>
<section class="app-panel form-panel"><h2>Studio details</h2><form method="post" action="/admin/studios/{{ $business->slug }}">@csrf @method('PATCH')
<label class="field"><span>Studio name</span><input name="studio_name" required minlength="3" maxlength="100" value="{{ old('studio_name',$business->name) }}"></label>
<label class="field"><span>City</span><select name="city" required>@foreach(config('spacekind.cities') as $city)<option @selected(old('city',$business->city)===$city)>{{ $city }}</option>@endforeach</select></label>
<label class="field"><span>Locality</span><input name="locality" maxlength="120" value="{{ old('locality',$business->locality) }}"></label>
<button class="button dark">Save details</button></form></section>
<section class="app-panel form-panel"><h2>Listing &amp; access</h2><form method="post" action="/admin/studios/{{ $business->slug }}/review">@csrf @method('PATCH')<label class="field"><span>Listing decision</span><select name="decision">@foreach(['pending','approved','rejected'] as $v)<option value="{{ $v }}" @selected($business->approval_status===$v)>{{ Str::headline($v) }}</option>@endforeach</select></label><button class="button outline">Save decision</button></form>
<form method="post" action="/admin/studios/{{ $business->slug }}/access" data-confirm="{{ $business->account_status==='pilot'?'Suspend':'Restore' }} this workspace?">@csrf @method('PATCH')<button class="text-link {{ $business->account_status==='pilot'?'danger':'' }}">{{ $business->account_status==='pilot'?'Suspend workspace':'Restore workspace' }}</button></form></section>
</aside>
</div>
@endsection
