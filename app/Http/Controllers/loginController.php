<?php

namespace App\Http\Controllers;

use App\Http\Utils\responseMessage;
use App\Models\menu_group;
use App\Models\menu_sub_group;
use App\Models\user;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class loginController extends Controller
{
    public function login(Request $req)
    {
        return $this->authenticate($req, 'web');
    }

    public function login_mobile(Request $req)
    {
        return $this->authenticate($req, 'mobile');
    }

    private function authenticate(Request $req, string $channel)
    {
        $credentials = $req->validate([
            'username' => 'required|string',
            'password' => 'required|string'
        ]);
        $user = user::where('username', $credentials['username'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password) || ! $user->status) {
            return responseMessage::responseMessage(401, 'Username or password is incorrect', 401);
        }
        if ($channel === 'mobile' && ! $user->allow_mobile) {
            return responseMessage::responseMessage(0, 'Mobile access is disabled', 403);
        }
        if ($channel === 'web') {
            Auth::guard('web')->login($user);
            $req->session()->regenerate();
            $req->session()->put('auth_password_hash', $user->getAuthPassword());
        }
        $tokens = $user->tokens()->where('name', $channel)->orderBy('id')->get();
        foreach ($tokens->take(max(0, $tokens->count() - 4)) as $token) {
            $token->delete();
        }
        $minutes = $channel === 'web' ? config('session.lifetime', 120) : config('sanctum.mobile_expiration', 43200);
        $token = $user->createToken($channel, ['channel:' . $channel], now()->addMinutes((int) $minutes));

        return responseMessage::responseMessageWithData(1, 'Success', 200, [
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at,
            'username' => $user->username,
            'email' => $user->email,
        ]);
    }

    public function login_check(Request $req)
    {
        return responseMessage::responseMessage(1, 'Authorized', 200);
    }

    public function login_mobile_check(Request $req)
    {
        return $this->login_check($req);
    }

    public function logout(Request $req)
    {
        $req->user()->currentAccessToken()->delete();
        if ($req->hasSession()) {
            Auth::guard('web')->logout();
            $req->session()->invalidate();
            $req->session()->regenerateToken();
        }

        return responseMessage::responseMessage(1, 'Signed out', 200);
    }

    public function tokenCheck(Request $req)
    {
        $page = $req->input('page', 'welcome');
        $menu = menu_group::join('menu_sub_groups', 'menu_sub_groups.menu_group_id', '=', 'menu_groups.id')
            ->join('user_has_menu_sub_groups as permission', 'permission.menu_sub_group_id', '=', 'menu_sub_groups.id')
            ->where('permission.role_id', $req->user()->role_id)->where('permission.allow_view', 1)
            ->where('menu_sub_groups.page_name', $page)
            ->select('menu_groups.name as menu_group', 'menu_sub_groups.name as menu_sub')->first();
        if (! $menu && ! in_array($page, ['welcome', 'notFound'], true)) {
            return responseMessage::responseMessage(0, 'Access denied', 403);
        }

        return responseMessage::responseMessageWithData(1, 'Authorized', 200, $menu);
    }

    public function getNavigation(Request $req)
    {
        $navigation = [];
        foreach (menu_group::orderBy('order_no')->get() as $group) {
            $children = menu_sub_group::join('user_has_menu_sub_groups as permission', 'permission.menu_sub_group_id', '=', 'menu_sub_groups.id')
                ->where('permission.role_id', $req->user()->role_id)->where('permission.allow_view', 1)
                ->where('menu_group_id', $group->id)->orderBy('order_no')
                ->select('name', 'page_name')->get();
            if ($children->isNotEmpty()) {
                $navigation[] = ['parent' => $group->name, 'child' => $children, 'icon' => $group->icon];
            }
        }

        return responseMessage::responseMessageWithData(1, 'Success', 200, $navigation);
    }
}
