<?php

namespace App\Http\Middleware;

use App\Http\Utils\responseMessage;
use App\Models\user;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;

class tokenCheck
{
    public function handle(Request $request, Closure $next, string $channel = 'web'): Response
    {
        $bearer = $request->bearerToken();
        $model = Sanctum::$personalAccessTokenModel;
        $token = $bearer ? $model::findToken($bearer) : null;
        $expiration = config('sanctum.expiration');
        if (! $token || ($token->expires_at && $token->expires_at->isPast())
            || ($expiration && $token->created_at->lte(now()->subMinutes((int) $expiration)))) {
            return responseMessage::responseMessage(401, 'Unauthorized', 401);
        }
        $user = $token->tokenable;
        if (! $user instanceof user || ! $user->status) {
            return responseMessage::responseMessage(401, 'Unauthorized', 401);
        }
        if (! in_array('channel:'.$channel, $token->abilities ?? [], true)) {
            return responseMessage::responseMessage(0, 'Token is not permitted for this channel', 403);
        }
        if ($channel === 'web') {
            $sessionUser = Auth::guard('web')->user();
            if (! $sessionUser || (string) $sessionUser->getAuthIdentifier() !== (string) $user->getKey()
                || $request->session()->get('auth_password_hash') !== $user->getAuthPassword()) {
                return responseMessage::responseMessage(401, 'Session expired. Please sign in again.', 401);
            }
        } elseif ($channel !== 'mobile' || ! $user->allow_mobile) {
            return responseMessage::responseMessage(0, 'Mobile access is disabled', 403);
        }
        $user->withAccessToken($token);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('users', $user);
        $token->forceFill(['last_used_at' => now()])->save();

        return $next($request);
    }
}
