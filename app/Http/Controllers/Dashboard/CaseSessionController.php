<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\CaseSession;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;

class CaseSessionController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();

        $query = CaseSession::query()
            ->with(['case.client:id,name']);

        // Search
        if ($request->filled('search')) {
            $query->whereHas('case', function ($q) use ($request) {
                $q->where('case_number', 'like', "%{$request->search}%")
                    ->orWhere('court', 'like', "%{$request->search}%")
                    ->orWhere('opponent', 'like', "%{$request->search}%")
                    ->orWhereHas('client', function ($q2) use ($request) {
                        $q2->where('name', 'like', "%{$request->search}%");
                    });
            });
        }

        // From Date
        if ($request->filled('from')) {
            $query->whereDate('session_date', '>=', $request->from);
        }

        // To Date
        if ($request->filled('to')) {
            $query->whereDate('session_date', '<=', $request->to);
        }

        // Statistics (على كل البيانات بعد الفلترة)
        $statsQuery = clone $query;

        $stats = [
            'total_sessions' => (clone $statsQuery)->count(),

            'completed_sessions' => (clone $statsQuery)
                ->whereNotNull('session_result')
                ->where('session_result', '!=', '')
                ->count(),

            'pending_sessions' => (clone $statsQuery)
                ->where(function ($q) {
                    $q->whereNull('session_result')
                        ->orWhere('session_result', '');
                })
                ->count(),
        ];

        // Sessions List
        $sessions = $query
            ->orderByRaw("
                CASE
                    WHEN session_date >= ? THEN 0
                    ELSE 1
                END
            ", [$today])
            ->orderBy('session_date', 'asc')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Sessions/Index', [
            'sessions' => $sessions,
            'stats' => $stats,
            'filters' => $request->only([
                'search',
                'from',
                'to',
            ]),
        ]);
    }

    public function create()
    {
        //
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'case_id' => [
                'required',
                Rule::exists('cases', 'id')->where('workspace_id', $request->user()->workspace_id),
            ],
            'session_date' => 'required|date' ,
            'session_result' => 'nullable|string|max:500' ,
            'next_session' => 'nullable|date|gt:session_date'
        ]) ;
        $alreadySessionCreated = CaseSession::where('case_id' , $request->case_id)
            ->where('session_date' ,$request->session_date )->first();
        if($alreadySessionCreated){
            return redirect()->back()->with(['error' => 'هذة االجلسة تم إنشائها من قبل']) ;
        }
        $session = CaseSession::create($validated) ;
        // update next session
        $case = $session->case;
        $futureSessions = $case->sessions()->where('session_date', '>=', now())->orderBy('session_date')->first();
        $case->next_session = $futureSessions?->session_date;
        $case->save();

        return redirect()->back() ;
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }


    public function update(Request $request, CaseSession $session)
    {
        $validated = $request->validate([
            'session_date' => 'required|date' ,
            'session_result' => 'nullable|string|max:500' ,
            'next_session' => 'nullable|date'
        ]) ;
        $session->update($validated) ;
        if (!empty($validated['next_session'])) {
            $nextSession = CaseSession::where('case_id', $session->case_id)
                ->where('id', '!=', $session->id)
                ->whereDate('session_date', '>', $session->session_date)
                ->orderBy('session_date')
                ->first();

            if ($nextSession) {
                $nextSession->update([
                    'session_date' => $validated['next_session'],
                ]);
            } else {
                CaseSession::create([
                    'case_id'      => $session->case_id,
                    'session_date' => $validated['next_session'],
                ]);
            }
        }
        $case = $session->case;
        $futureSessions = $case->sessions()->where('session_date', '>=', now())->orderBy('session_date')->first();
        $case->next_session = $futureSessions?->session_date;
        $case->save();
        // CaseSession::create([]);
        return redirect()->back()->with('success' , 'تم تعديل بيانات الجلسة بنجاح') ;
    }


    public function destroy(CaseSession $session)
    {
        $case = $session->case;
        $session->delete() ;

        $futureSessions = $case->sessions()->where('session_date', '>=', now())->orderBy('session_date')->first();
        $case->next_session = $futureSessions?->session_date;
        $case->save();

        return redirect()->back()->with('success' , 'تم حذف الجلسة بنجاح') ;
    }
}
