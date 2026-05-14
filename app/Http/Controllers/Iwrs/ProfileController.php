<?php

namespace App\Http\Controllers\Iwrs;

use App\Http\Controllers\Controller;
use App\Models\IwrsApiRequest;
use App\Models\IwrsAuditTrail;
use App\Models\IwrsNotificationOutbox;
use App\Models\Randomization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $profile = Auth::user();
        $roleLabel = unslugify($profile->role ?? 'user');

        $activity = [
            'randomizations' => Randomization::query()->where('performed_by_user_id', $profile->id)->count(),
            'audit_events' => IwrsAuditTrail::query()->where('actor_user_id', $profile->id)->count(),
            'api_requests' => IwrsApiRequest::query()->count(),
            'pending_notifications' => IwrsNotificationOutbox::query()->where('status', 'pending')->count(),
        ];

        return view('iwrs.profile', compact('profile', 'roleLabel', 'activity'));
    }

    public function updateDetails(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('edc.users', 'email')->ignore($user->id),
            ],
            'mobile' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('edc.users', 'mobile')->ignore($user->id),
            ],
        ]);

        $user->forceFill($data)->save();

        return redirect(admin_route_path('profile'))->with('smsg', 'Profile details updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', Password::min(12)->mixedCase()->numbers()->symbols(), 'confirmed'],
        ]);

        $user = Auth::user();

        if (! Hash::check($data['current_password'], $user->getAuthPassword())) {
            return redirect(admin_route_path('profile'))->with('emsg', 'Current password is incorrect.');
        }

        if (Hash::check($data['password'], $user->getAuthPassword())) {
            return redirect(admin_route_path('profile'))->with('emsg', 'New password must be different from the current password.');
        }

        $user->forceFill([
            'password' => $data['password'],
            'password_changed_at' => now(),
            'failed_login_attempts' => 0,
            'locked_until' => null,
        ])->save();

        return redirect(admin_route_path('profile'))->with('smsg', 'Password updated successfully.');
    }
}
