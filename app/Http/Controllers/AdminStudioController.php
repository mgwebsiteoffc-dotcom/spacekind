<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\User;
use App\Services\StudioProvisioner;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

/** Super-admin creation of studios and management of their sign-ins. */
class AdminStudioController extends Controller
{
    public function index(Request $r)
    {
        $search = $r->validate(['q' => 'nullable|string|max:100'])['q'] ?? '';
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
        $businesses = Business::query()->with(['users' => fn ($q) => $q->where('role', 'owner')->orderBy('id')])->withCount('users')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->whereRaw("name LIKE ? ESCAPE '!'", [$like])->orWhereRaw("city LIKE ? ESCAPE '!'", [$like])->orWhereHas('users', fn ($q) => $q->whereRaw("email LIKE ? ESCAPE '!'", [$like]))))
            ->latest('id')->paginate(15)->withQueryString();

        return view('admin.studios', compact('businesses', 'search'));
    }

    public function create()
    {
        return view('admin.studio-create');
    }

    public function store(Request $r, StudioProvisioner $studios)
    {
        $data = $r->validate(['studio_name' => 'required|string|min:3|max:100', 'city' => ['required', Rule::in(config('spacekind.cities'))], 'approve' => 'nullable|boolean'] + $this->loginRules());
        $business = DB::transaction(function () use ($data, $studios) {
            $business = $studios->create($data, 'admin.studio_created')->business;
            if (! empty($data['approve'])) {
                $business->forceFill(['approval_status' => 'approved', 'reviewed_at' => now()])->save();
                Audit::record('admin.studio_approved', $business);
            }

            return $business;
        });

        return redirect('/admin/studios/'.$business->slug.'/edit')->with('success', 'Studio and owner login created. Share the password privately; no email was sent.');
    }

    public function edit(Business $business)
    {
        return view('admin.studio-edit', ['business' => $business, 'logins' => $business->users()->orderBy('id')->get()]);
    }

    public function update(Request $r, Business $business)
    {
        $data = $r->validate(['studio_name' => 'required|string|min:3|max:100', 'city' => ['required', Rule::in(config('spacekind.cities'))], 'locality' => 'nullable|string|max:120']);
        // The public URL (slug) stays stable so shared links keep working.
        $business->update(['name' => $data['studio_name'], 'city' => $data['city'], 'locality' => $data['locality'] ?? null]);
        Audit::record('admin.studio_updated', $business);

        return back()->with('success', 'Studio details saved.');
    }

    public function addLogin(Request $r, Business $business)
    {
        $data = $r->validate(['role' => ['required', Rule::in(['owner', 'staff'])]] + $this->loginRules());
        if ($business->users()->count() >= 10) {
            throw ValidationException::withMessages(['email' => 'This pilot supports up to 10 accounts per studio.']);
        }
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->forceFill(['business_id' => $business->id, 'role' => $data['role'], 'is_active' => true])->save();
        Audit::record('admin.studio_login_created', $business, ['user_id' => $user->id, 'role' => $data['role']]);

        return back()->with('success', 'Login created. Share the password privately; no email was sent.');
    }

    public function updateLogin(Request $r, Business $business, int $user)
    {
        // Scoped to this studio, so administrator accounts can never be changed here.
        $login = $business->users()->whereIn('role', ['owner', 'staff'])->findOrFail($user);
        $action = $r->validate(['action' => ['required', Rule::in(['password', 'toggle'])]])['action'];
        if ($action === 'password') {
            abort_if(config('spacekind.demo'), 403, 'Passwords cannot be reset on a shared demo installation.');
            $login->password = $r->validate(['password' => $this->passwordRules()])['password'];
        } else {
            $login->is_active = ! $login->is_active;
        }
        $login->forceFill(['remember_token' => Str::random(60)])->save();
        if ($action === 'password' || ! $login->is_active) {
            $login->tokens()->delete();
        }
        Audit::record($action === 'password' ? 'admin.studio_password_reset' : 'admin.studio_login_access_changed', $business, ['user_id' => $login->id, 'active' => $login->is_active]);

        return back()->with('success', $action === 'password' ? 'Password changed. Share the new password privately.' : ($login->is_active ? 'Login enabled.' : 'Login disabled.'));
    }

    private function loginRules(): array
    {
        return ['name' => 'required|string|max:100', 'email' => 'required|email:rfc|max:254|unique:users,email', 'password' => $this->passwordRules()];
    }

    private function passwordRules(): array
    {
        return ['required', 'string', 'max:72', Password::min(10)->letters()->numbers()];
    }
}
