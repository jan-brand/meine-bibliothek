<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function show()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Die Zugangsdaten sind nicht korrekt.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('books.index'));
    }

    public function logout(Request $request)
    {
        \Illuminate\Support\Facades\DB::table('scan_pairs')->where('user_id',$request->user()->id)->where(function($q) use($request){
            $hash=hash('sha256',$request->session()->getId());
            $q->where('desktop_session',$hash)->orWhere('phone_session',$hash);
        })->delete();
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
