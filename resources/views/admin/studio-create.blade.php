@extends('layouts.admin')
@section('title','Add a studio')
@section('content')
<div class="breadcrumbs"><a href="/admin/studios">Studio management</a><x-icon name="right"/><span>Add a studio</span></div>
<div class="page-heading"><div><h1>Add a studio.</h1><p>Creates the studio workspace and its owner login. The owner signs in at <strong>{{ url('/login') }}</strong>.</p></div></div>
<form class="app-panel form-panel" method="post" action="/admin/studios">@csrf
<h2>Studio</h2>
<div class="form-grid"><label class="field"><span>Studio name</span><input name="studio_name" required minlength="3" maxlength="100" value="{{ old('studio_name') }}"></label><label class="field"><span>City</span><select name="city" required><option value="">Select city</option>@foreach(config('spacekind.cities') as $city)<option @selected(old('city')===$city)>{{ $city }}</option>@endforeach</select></label></div>
<h2>Owner login</h2>
<div class="form-grid"><label class="field"><span>Owner name</span><input name="name" required maxlength="100" value="{{ old('name') }}"></label><label class="field"><span>Login email</span><input type="email" name="email" required maxlength="254" autocomplete="off" value="{{ old('email') }}"></label></div>
<label class="field"><span>Initial password</span><input type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password"><small class="field-help">At least 10 characters with letters and numbers. Share it privately; no email is sent.</small></label>
<label class="consent"><input type="checkbox" name="approve" value="1" @checked(old('approve'))><span>Approve the public listing now (only if you have already checked this studio).</span></label>
<button class="button dark">Create studio and login <x-icon name="arrow"/></button>
</form>
@endsection
