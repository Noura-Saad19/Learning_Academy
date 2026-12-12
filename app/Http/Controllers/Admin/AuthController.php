<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login()
    {
        return view('admin.auth.login');
    }

    public function doLogin(Request $request)
    {
        $data = $request->validate([
            'email' => 'required|email|max:191',
            'password' => 'required|string',

        ]);

        if (!auth()->guard('admin')->attempt(['email' => $data['email'], 'password' => $data['password']])) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'These credentials do not match our records.']);
        } else {
            return redirect(route('admin.home'));

        }
    }

    public function logout()
    {

         auth()->guard('admin')->logout();

         return redirect(route('admin.login'));
    }


}
