@extends('layouts.admin')
@section('title','Lead · '.$lead->name)
@section('content')
<div class="breadcrumbs"><a href="/admin/leads">Lead management</a><x-icon name="right"/><span>{{ $lead->name }}</span></div>
<div class="page-heading"><div><div class="eyebrow section-kicker">{{ mb_strtoupper(\App\Http\Controllers\PlatformLeadController::SOURCES[$lead->source] ?? $lead->source) }}</div><h1>{{ $lead->name }}</h1><p>{{ $lead->scope }} in {{ $lead->city }}</p></div><div><a class="button dark" href="tel:{{ $lead->phone }}">Call</a> <a class="button outline" href="https://wa.me/{{ preg_replace('/\D/','', strlen($lead->phone)===10 ? '91'.$lead->phone : $lead->phone) }}" target="_blank" rel="noopener noreferrer">Open WhatsApp</a></div></div>
<div class="dashboard-columns">
<div>
<section class="app-panel form-panel"><h2>Project brief</h2><dl class="lead-facts">
@foreach(['Phone'=>$lead->phone,'City'=>$lead->city,'Approx. area'=>$lead->floor_area.' sq ft','Scope'=>$lead->scope,'Budget'=>$lead->budget,'Received'=>\Illuminate\Support\Carbon::parse($lead->consented_at)->format('d M Y, g:i a'),'Contact permission'=>'Given for this project only, not marketing'] as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ $value }}</dd></div>@endforeach
</dl></section>
<section class="app-panel form-panel"><h2>Notes &amp; history</h2><form method="post" action="/admin/leads/{{ $lead->id }}/notes">@csrf<label class="field"><span>Add a note</span><textarea name="body" rows="3" required minlength="2" maxlength="3000" placeholder="What did you discuss? What happens next?">{{ old('body') }}</textarea></label><button class="button dark">Add note</button></form>
@forelse($notes as $note)<article class="lead-note"><p class="preserve-lines">{{ $note->body }}</p><small>{{ $note->name ?? 'Former administrator' }} · {{ \Illuminate\Support\Carbon::parse($note->created_at)->format('d M Y, g:i a') }}</small></article>@empty<p class="fine-print">No notes yet.</p>@endforelse</section>
</div>
<aside>
<section class="app-panel form-panel"><h2>Stage &amp; follow-up</h2><form method="post" action="/admin/leads/{{ $lead->id }}">@csrf @method('PATCH')<label class="field"><span>Status</span><select name="status">@foreach(\App\Http\Controllers\PlatformLeadController::STATUSES as $key=>$label)<option value="{{ $key }}" @selected($lead->status===$key)>{{ $label }}</option>@endforeach</select></label><label class="field"><span>Next follow-up date</span><input type="date" name="follow_up_on" value="{{ substr((string) $lead->follow_up_on,0,10) }}"></label><button class="button dark">Save</button></form></section>
<section class="app-panel form-panel"><h2>Delete lead</h2><p>Permanently removes the contact details and notes.</p><form method="post" action="/admin/leads/{{ $lead->id }}" data-confirm="Permanently delete this lead and its notes?">@csrf @method('DELETE')<button class="button outline">Delete lead</button></form></section>
</aside>
</div>
@endsection
