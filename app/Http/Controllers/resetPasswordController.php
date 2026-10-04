<?php

namespace App\Http\Controllers;

use App\Http\Utils\responseMessage;
use App\Models\user;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

class resetPasswordController extends Controller
{
    public function forgotPassword(Request $req)
    {
        $data = $req->validate(['email' => 'required|email']);
        Password::sendResetLink($data);

        return responseMessage::responseMessage(1, 'If this email matches an account, you will receive password reset instructions.', 200);
    }

    public function checkToken(Request $req)
    {
        $data = $req->validate(['email' => 'required|email', 'token' => 'required|string']);
        $user = user::where('email', $data['email'])->first();
        $valid = $user && Password::tokenExists($user, $data['token']);

        return responseMessage::responseMessage($valid ? 1 : 0, $valid ? 'Success' : 'Invalid or expired reset link', $valid ? 200 : 422);
    }

    public function changePassword(Request $req)
    {
        $data = $req->validate([
            'email' => 'required|email', 'token' => 'required|string',
            'password' => ['required', 'string', PasswordRule::min(8)],
            'confirm_password' => 'required|same:password',
        ]);
        $data['password_confirmation'] = $data['confirm_password'];
        // Serialize resets for the same user so one token cannot succeed twice.
        $status = DB::connection((new user)->getConnectionName())->transaction(function () use ($data) {
            user::where('email', $data['email'])->lockForUpdate()->first();

            return Password::reset($data, function ($user, $password) {
                $user->forceFill(['password' => Hash::make($password), 'remember_token' => Str::random(60)])->save();
                $user->tokens()->delete();
                event(new PasswordReset($user));
            });
        });
        $success = $status === Password::PASSWORD_RESET;

        return responseMessage::responseMessage($success ? 1 : 0, $success ? 'Password updated. Please sign in again.' : 'Invalid or expired reset link', $success ? 200 : 422);
    }
}
