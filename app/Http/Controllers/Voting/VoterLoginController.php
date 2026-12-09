<?php

namespace App\Http\Controllers\Voting;

use App\Enums\ElectionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\VoterLoginRequest;
use App\Models\Election;
use App\Models\SchoolSetting;
use App\Models\Voter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VoterLoginController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->has('voter_id') && $request->session()->has('voter_election_id')) {
            return redirect()->route('voting.ballot');
        }

        $activeElection = Election::query()
            ->active()
            ->withCount('candidates')
            ->first();

        return view('voting.login', [
            'school' => SchoolSetting::current(),
            'activeElection' => $activeElection,
        ]);
    }

    public function login(VoterLoginRequest $request): RedirectResponse
    {
        $activeElection = Election::query()
            ->where('status', ElectionStatus::Active)
            ->first();

        if ($activeElection === null) {
            return back()
                ->withInput($request->only('nisn'))
                ->withErrors(['nisn' => 'Sesi pemilihan belum dibuka atau telah ditutup oleh panitia.']);
        }

        $nisn = $request->validated('nisn');
        $token = $request->validated('token');

        $voter = Voter::query()
            ->where('election_id', $activeElection->id)
            ->where('nisn', $nisn)
            ->first();

        if ($voter === null) {
            return back()
                ->withInput($request->only('nisn'))
                ->withErrors(['nisn' => 'NISN tidak terdaftar pada DPT pemilihan ini.']);
        }

        if ($voter->has_voted) {
            return back()
                ->withInput($request->only('nisn'))
                ->withErrors(['nisn' => 'Hak suara Anda sudah digunakan sebelumnya dan tidak dapat memilih lagi.']);
        }

        if ($voter->token === null || ! hash_equals(strtoupper($voter->token), $token)) {
            return back()
                ->withInput($request->only('nisn'))
                ->withErrors(['token' => 'Token salah atau belum tersedia. Periksa kembali kartu pemilih Anda.']);
        }

        $request->session()->regenerate();
        $request->session()->put('voter_id', $voter->id);
        $request->session()->put('voter_election_id', $activeElection->id);

        return redirect()->route('voting.ballot');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->forget(['voter_id', 'voter_election_id']);

        return redirect()->route('voting.login');
    }
}
