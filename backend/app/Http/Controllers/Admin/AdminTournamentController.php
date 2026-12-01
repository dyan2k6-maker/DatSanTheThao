<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tournament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminTournamentController extends Controller
{
    public function index(): View
    {
        $tournaments = Tournament::with('owner')->latest('id')->paginate(15);

        return view('admin.tournaments.index', compact('tournaments'));
    }

    public function show(Tournament $tournament): View
    {
        $tournament->load(['owner', 'teams', 'matches', 'standings']);

        return view('admin.tournaments.show', compact('tournament'));
    }

    public function approve(Tournament $tournament): RedirectResponse
    {
        $tournament->update([
            'status' => 'approved',
            'approved_at' => now(),
            'reject_reason' => null,
        ]);

        return back()->with('success', "Đã duyệt giải đấu {$tournament->name}.");
    }

    public function reject(Request $request, Tournament $tournament): RedirectResponse
    {
        $request->validate(['reject_reason' => ['required', 'string', 'max:500']]);
        $tournament->update([
            'status' => 'rejected',
            'reject_reason' => $request->input('reject_reason'),
        ]);

        return back()->with('success', "Đã từ chối giải đấu {$tournament->name}.");
    }
}

