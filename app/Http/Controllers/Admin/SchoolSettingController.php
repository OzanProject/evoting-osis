<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SchoolLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolSettingRequest;
use App\Models\Election;
use App\Models\SchoolSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SchoolSettingController extends Controller
{
    public function edit(): View
    {
        Gate::authorize('admin-only');

        $setting = SchoolSetting::current() ?? new SchoolSetting([
            'level' => SchoolLevel::Smp->value,
        ]);

        $currentLevel = $setting->level ?: SchoolLevel::Smp->value;
        $isCustomLevel = ! SchoolLevel::isPreset($currentLevel);

        return view('admin.school-settings.edit', [
            'setting' => $setting,
            'groupedLevels' => SchoolLevel::groupedOptions(),
            'currentLevel' => $currentLevel,
            'isCustomLevel' => $isCustomLevel,
            'customOptionValue' => SchoolLevel::CUSTOM_OPTION,
        ]);
    }

    public function update(SchoolSettingRequest $request): RedirectResponse
    {
        Gate::authorize('admin-only');

        $setting = SchoolSetting::current() ?? new SchoolSetting;
        $previousCommitteeChair = $setting->committee_chair_name;
        $data = $request->safe()->except(['logo', 'level_preset', 'custom_level', 'sync_committee_chair']);

        if ($request->hasFile('logo')) {
            if ($setting->logo_path !== null) {
                Storage::disk('public')->delete($setting->logo_path);
            }

            $data['logo_path'] = $request->file('logo')->store('school', 'public');
        }

        $setting->fill($data);
        $setting->save();

        if ($request->boolean('sync_committee_chair')) {
            Election::query()->update(['committee_chair_name' => null]);
        } elseif ($previousCommitteeChair !== null && $previousCommitteeChair !== $setting->committee_chair_name) {
            Election::query()
                ->where('committee_chair_name', $previousCommitteeChair)
                ->update(['committee_chair_name' => null]);
        }

        return redirect()
            ->route('admin.school-settings.edit')
            ->with('success', 'Profil sekolah berhasil diperbarui.');
    }
}
