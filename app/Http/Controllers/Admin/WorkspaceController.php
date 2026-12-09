<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class WorkspaceController extends Controller
{
    public function index()
    {
        $workspaces = Workspace::query()
            ->with(['users:id,workspace_id,name,email'])
            ->latest()
            ->get()
            ->map(function (Workspace $workspace) {
                $officeDetails = DB::table('settings')
                    ->where('workspace_id', $workspace->id)
                    ->first(['office_phone', 'office_email', 'address']);

                return [
                    'id' => $workspace->id,
                    'name' => $workspace->name,
                    'status' => $workspace->status,
                    'created_at' => $workspace->created_at->toDateString(),
                    'users' => $workspace->users,
                    'office_details' => $officeDetails,
                    'clients_count' => DB::table('clients')->where('workspace_id', $workspace->id)->count(),
                    'cases_count' => DB::table('cases')->where('workspace_id', $workspace->id)->count(),
                    'payments_count' => DB::table('case_payments')->where('workspace_id', $workspace->id)->count(),
                    'expenses_count' => DB::table('case_expenses')->where('workspace_id', $workspace->id)->count(),
                    'sessions_count' => DB::table('case_sessions')->where('workspace_id', $workspace->id)->count(),
                    'files_count' => DB::table('case_files')->where('workspace_id', $workspace->id)->count(),
                ];
            });

        return Inertia::render('Admin/Workspaces', [
            'workspaces' => $workspaces,
            'statuses' => [
                ['value' => 'paid', 'label' => 'مدفوع'],
                ['value' => 'unpaid', 'label' => 'غير مدفوع'],
                ['value' => 'suspended', 'label' => 'موقوف'],
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'owner_name' => 'required|string|max:255',
            'owner_email' => 'required|email|max:255|unique:users,email',
            'owner_password' => 'required|string|min:8|max:255',
            'status' => 'required|in:paid,unpaid,suspended',
        ]);

        DB::transaction(function () use ($validated) {
            $workspace = Workspace::create([
                'name' => $validated['name'],
                'status' => $validated['status'],
            ]);

            $user = new User([
                'name' => $validated['owner_name'],
                'email' => $validated['owner_email'],
                'password' => $validated['owner_password'],
            ]);
            $user->workspace_id = $workspace->id;
            $user->save();
        });

        return back()->with('success', 'تم إنشاء المكتب وحساب المسؤول بنجاح.');
    }

    public function update(Request $request, Workspace $workspace)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'status' => 'required|in:paid,unpaid,suspended',
        ]);

        $workspace->update($validated);

        return back()->with('success', 'تم تحديث بيانات المكتب.');
    }

    public function addUser(Request $request, Workspace $workspace)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|max:255',
        ]);

        $user = new User($validated);
        $user->workspace_id = $workspace->id;
        $user->save();

        return back()->with('success', 'تمت إضافة المستخدم إلى المكتب.');
    }
}
