<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Subscription;
use App\Models\User;
use App\Support\Audit;
use App\Support\Tenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** One way to open a studio workspace, shared by self-registration and the super admin. */
class StudioProvisioner
{
    /** @param array{name:string,studio_name:string,city:string,email:string,password:string} $data */
    public function create(array $data, string $auditAction = 'studio.registered'): User
    {
        return DB::transaction(function () use ($data, $auditAction) {
            $slug = Str::slug($data['studio_name']) ?: 'studio';
            if (Business::where('slug', $slug)->exists()) {
                $slug .= '-'.Str::lower(Str::random(6));
            }
            $business = Business::create(['name' => $data['studio_name'], 'slug' => $slug, 'city' => $data['city'], 'initials' => mb_strtoupper(mb_substr($data['studio_name'], 0, 2))]);
            $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->business_id = $business->id;
            $user->role = 'owner';
            $user->is_active = true;
            $user->save();
            app(Tenant::class)->run($business, function () use ($business, $auditAction) {
                Subscription::create(['starts_at' => today(), 'status' => 'pilot']);
                Audit::record($auditAction, $business);
            });

            return $user;
        });
    }
}
