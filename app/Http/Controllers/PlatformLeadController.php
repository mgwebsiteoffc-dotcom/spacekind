<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Super-admin follow-up of project briefs captured by the website popup and brief page. */
class PlatformLeadController extends Controller
{
    public const STATUSES = ['new' => 'New', 'contacted' => 'Contacted', 'qualified' => 'Qualified', 'proposal' => 'Shortlist shared', 'won' => 'Won', 'lost' => 'Lost'];

    public const SOURCES = ['popup' => 'Website popup', 'page' => 'Project brief page'];

    public function index(Request $r)
    {
        $filters = $this->filters($r);
        $counts = DB::table('platform_briefs')->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return view('admin.leads', [
            'leads' => $this->query($filters)->paginate(20)->withQueryString(),
            'filters' => $filters,
            'counts' => $counts,
            'total' => (int) $counts->sum(),
            'due' => $this->query(['due' => '1'])->count(),
        ]);
    }

    public function export(Request $r)
    {
        $query = $this->query($this->filters($r));
        Audit::record('admin.platform_leads_exported');

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Received', 'Name', 'Phone', 'City', 'Area (sq ft)', 'Scope', 'Budget', 'Source', 'Status', 'Follow up on'], escape: '');
            foreach ($query->cursor() as $lead) {
                $row = [$lead->consented_at, $lead->name, $lead->phone, $lead->city, $lead->floor_area, $lead->scope, $lead->budget, self::SOURCES[$lead->source] ?? $lead->source, self::STATUSES[$lead->status] ?? $lead->status, $lead->follow_up_on];
                // Visitor-supplied text must never be run as a spreadsheet formula.
                fputcsv($out, array_map(fn ($cell) => preg_match('/^[=+\-@\t\r]/', (string) $cell) ? "'".$cell : $cell, $row), escape: '');
            }
            fclose($out);
        }, 'spacekind-website-leads-'.today()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(int $lead)
    {
        return view('admin.lead', [
            'lead' => $this->find($lead),
            'notes' => DB::table('platform_brief_notes')->leftJoin('users', 'users.id', '=', 'platform_brief_notes.user_id')->where('platform_brief_id', $lead)->orderByDesc('platform_brief_notes.id')->get(['platform_brief_notes.body', 'platform_brief_notes.created_at', 'users.name']),
        ]);
    }

    public function update(Request $r, int $lead)
    {
        $current = $this->find($lead);
        $v = $r->validate(['status' => ['required', Rule::in(array_keys(self::STATUSES))], 'follow_up_on' => 'nullable|date_format:Y-m-d']);
        DB::transaction(function () use ($current, $v) {
            $date = $v['follow_up_on'] ?? null;
            DB::table('platform_briefs')->where('id', $current->id)->update(['status' => $v['status'], 'follow_up_on' => $date]);
            $changes = [];
            if ($current->status !== $v['status']) {
                $changes[] = 'Status: '.self::STATUSES[$current->status].' → '.self::STATUSES[$v['status']];
            }
            if (substr((string) $current->follow_up_on, 0, 10) !== (string) $date) {
                $changes[] = $date ? 'Follow-up set for '.$date : 'Follow-up date cleared';
            }
            if ($changes) {
                $this->addNote($current->id, implode('. ', $changes).'.');
            }
        });
        Audit::record('admin.platform_lead_updated');

        return back()->with('success', 'Lead updated.');
    }

    public function note(Request $r, int $lead)
    {
        $this->find($lead);
        $v = $r->validate(['body' => 'required|string|min:2|max:3000']);
        $this->addNote($lead, $v['body']);

        return back()->with('success', 'Note added.');
    }

    public function destroy(int $lead)
    {
        $this->find($lead);
        DB::table('platform_briefs')->where('id', $lead)->delete();
        Audit::record('admin.platform_lead_deleted');

        return redirect('/admin/leads')->with('success', 'Lead permanently deleted.');
    }

    private function addNote(int $lead, string $body): void
    {
        DB::table('platform_brief_notes')->insert(['platform_brief_id' => $lead, 'user_id' => auth()->id(), 'body' => $body, 'created_at' => now()]);
    }

    private function find(int $lead): object
    {
        return DB::table('platform_briefs')->where('id', $lead)->first() ?? abort(404);
    }

    private function filters(Request $r): array
    {
        return $r->validate(['q' => 'nullable|string|max:100', 'status' => ['nullable', Rule::in(array_keys(self::STATUSES))], 'city' => ['nullable', Rule::in(config('spacekind.cities'))], 'due' => 'nullable|in:1']);
    }

    private function query(array $filters)
    {
        return DB::table('platform_briefs')
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['city'] ?? null, fn ($q, $city) => $q->where('city', $city))
            ->when(filled($filters['q'] ?? null), function ($q) use ($filters) {
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filters['q']).'%';
                $q->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$like])->orWhereRaw("phone LIKE ? ESCAPE '!'", [$like]));
            })
            ->when($filters['due'] ?? null, fn ($q) => $q->whereNotIn('status', ['won', 'lost'])->whereDate('follow_up_on', '<=', today()))
            ->orderByDesc('id');
    }
}
