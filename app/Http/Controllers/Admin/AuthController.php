<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        if (session()->has('admin_authenticated')) {
            return redirect()->route('admin.rates.index');
        }
        return view('admin.login');
    }

    public function login(LoginRequest $request)
    {
        $login = config('admin.login');
        $hash = config('admin.password_hash');

        if ($request->input('login') === $login && Hash::check($request->input('password'), $hash)) {
            $request->session()->put('admin_authenticated', true);
            return redirect()->route('admin.rates.index');
        }

        return back()->withErrors(['login' => 'Неверный логин или пароль']);
    }

    public function logout(Request $request)
    {
        $request->session()->forget('admin_authenticated');
        return redirect()->route('admin.login');
    }
}
