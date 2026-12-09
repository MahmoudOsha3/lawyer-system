<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user && $user->workspace_id, 403);

        $workspace = Workspace::query()->find($user->workspace_id);
        abort_unless($workspace, 403);
        abort_if($workspace->status === 'suspended', 403, 'تم إيقاف هذا المكتب. يرجى التواصل مع إدارة النظام.');

        return $next($request);
    }
}
