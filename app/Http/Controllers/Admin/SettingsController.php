<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminSettingsRequest;
use App\Http\Requests\Admin\CentreSettingsRequest;
use App\Models\Setting;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $centre = Setting::query()->where('key', 'centre_information')->first()?->value ?? [];
        $preferences = Setting::query()->where('key', 'application_preferences')->first()?->value ?? [];

        return view('admin.settings.index', [
            'admin' => auth()->user(),
            'centre' => $centre + ['name' => config('app.name'), 'address' => '', 'phone' => '', 'email' => '', 'currency_code' => 'MAD'],
            'preferences' => $preferences + ['report_default_months' => 12],
        ]);
    }

    public function updateAdmin(AdminSettingsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $changed = [];
        foreach (['name', 'email'] as $field) {
            if ($user->{$field} !== $data[$field]) {
                $changed[] = $field;
            }
        }
        $user->name = $data['name'];
        $user->email = $data['email'];
        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
            $changed[] = 'password';
        }
        $user->save();
        $audit->record($user, 'admin.profile.updated', $user, $changed, $request);

        return back()->with('status', 'Profil administrateur mis à jour.');
    }

    public function updateCentre(CentreSettingsRequest $request, AuditLogger $audit): RedirectResponse
    {
        $centre = Setting::query()->firstOrNew(['key' => 'centre_information']);
        $centre->value = $request->safe()->only(['name', 'address', 'phone', 'email', 'currency_code']);
        $centre->updated_by = $request->user()->id;
        $centre->save();
        $preferences = Setting::query()->firstOrNew(['key' => 'application_preferences']);
        $preferences->value = ['report_default_months' => (int) $request->validated('report_default_months')];
        $preferences->updated_by = $request->user()->id;
        $preferences->save();
        $audit->record($request->user(), 'centre.settings.updated', $centre, ['name', 'address', 'phone', 'email', 'currency_code', 'report_default_months'], $request);

        return back()->with('status', 'Paramètres du centre enregistrés.');
    }
}
