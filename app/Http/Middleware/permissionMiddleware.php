<?php

namespace App\Http\Middleware;

use App\Http\Utils\responseMessage;
use App\Models\menu_sub_group;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class permissionMiddleware
{
    public function handle(Request $request, Closure $next, string $resource, string $action): Response
    {
        $map = ['view' => 'allow_view', 'create' => 'allow_create', 'update' => 'allow_update',
            'delete' => 'allow_delete', 'print' => 'allow_print'];
        if (! isset($map[$action])) {
            return responseMessage::responseMessage(0, 'Invalid permission action', 400);
        }
        if (! $request->user()) {
            return responseMessage::responseMessage(401, 'Unauthorized', 401);
        }
        $allowed = menu_sub_group::join('user_has_menu_sub_groups as permission', 'menu_sub_groups.id', '=', 'permission.menu_sub_group_id')
            ->where('menu_sub_groups.page_name', $resource)
            ->where('permission.role_id', $request->user()->role_id)
            ->where('permission.'.$map[$action], 1)->exists();
        if (! $allowed) {
            return responseMessage::responseMessage(0, "You don't have permission to perform this action", 403);
        }

        return $next($request);
    }
}
