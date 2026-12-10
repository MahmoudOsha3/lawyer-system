<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cases\CaseStoreRequest;
use App\Models\Cases;
use App\Models\CaseSession;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CaseController extends Controller
{

    public function index(Request $request)
    {
        $cases = Cases::query()
            ->when($request->name, function ($q) use ($request) {
                $q->whereHas('client', function ($query) use ($request) {
                    $query->where('name', 'like', "%{$request->name}%");
                });
            })
            ->when($request->case_number, function ($q) use ($request) {
                $q->where('case_number', 'like', "%{$request->case_number}%");
            })
            ->with('client:id,name')
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $stats = [
            'total' => Cases::query()->count(),
            'open' => Cases::query()->where('status', 'open')->count(),
            'pending' => Cases::query()->where('status', 'pending')->count(),
            'closed' => Cases::query()->where('status', 'closed')->count(),
        ];

        return Inertia::render('Cases/Index', [
            'cases'   => $cases,
            'stats'   => $stats,
            'filters' => $request->only(['name', 'case_number']),
            'clients' => \App\Models\Client::select('id', 'name')->orderBy('name')->get(),
        ]);
    }


    public function create()
    {
        //
    }

    public function store(CaseStoreRequest $request)
    {
        $case = Cases::create($request->validated()) ;
        CaseSession::create([
            'case_id' => $case->id ,
            'session_date' => $case->next_session ,
        ]) ;
        return redirect()->back() ;
    }

    public function show($caseId)
    {
        $case = Cases::with([
            'client',
            'payments' => function($query){
                $query->latest() ;
            } ,
            'expenses' => function($query) {
                $query->latest();
            },
            'sessions' => function($query) {
                $query->latest();
            },
            'files'
        ])->findOrfail($caseId) ;

        return Inertia::render('Cases/Show', [
            'legalCase' => $case,
            'stats' => [
                'total_paid' => $case->payments->sum('amount'),
                'total_expenses' => $case->expenses->sum('amount'),
                'remaining' => $case->case_price - $case->payments->sum('amount'),
            ]
        ]);
    }


    public function edit(string $id)
    {
        //
    }

    public function update(Request $request, Cases $case)
    {
        $validated = $request->validate([
            'client_id' => [
                'required',
                Rule::exists('clients', 'id')->where('workspace_id', $request->user()->workspace_id),
            ],
            'case_number' => 'required|string|max:50',
            'case_type' => 'required|string',
            'court' => 'required|string|max:255',
            'opponent' => 'required|string|max:255',
            'start_date' => 'required|date',
            'next_session' => 'required|date',
            'case_price' => 'required|decimal:0,10|min:0',
            'description' => 'required|string|max:500',
            'status' => 'required|string|in:pending,open,closed',
        ], [
            'client_id.required' => 'يجب اختيار موكل للقضية.',
            'client_id.exists' => 'الموكل المحدد غير موجود في هذا المكتب.',
        ]);

        $case->update($validated);
        return redirect()->back();
    }

    public function destroy(Cases $case)
    {
        DB::transaction(function () use ($case) {
            foreach ($case->files as $file) {
                Storage::disk('private_files')->delete($file->file);

                if (Storage::disk('files')->exists($file->file)) {
                    Storage::disk('files')->delete($file->file);
                }
            }

            $case->delete();
        });

        return redirect()->back() ;
    }
}
