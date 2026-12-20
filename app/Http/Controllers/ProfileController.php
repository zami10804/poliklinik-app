<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('profile.edit', ['user' => Auth::user()]);
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate(
            [
                'current_password'      => ['required', 'current_password'],
                'password'              => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
                'password_confirmation' => ['required'],
            ],
            [
                'current_password.required'         => 'Password lama wajib diisi.',
                'current_password.current_password' => 'Password lama yang Anda masukkan salah.',
                'password.required'                 => 'Password baru wajib diisi.',
                'password.min'                      => 'Password baru minimal :min karakter.',
                'password.confirmed'                => 'Konfirmasi password baru tidak cocok.',
                'password.different'                => 'Password baru harus berbeda dari password lama.',
                'password_confirmation.required'    => 'Konfirmasi password baru wajib diisi.',
            ]
        );

        $user = $request->user();
        $user->password = Hash::make($validated['password']);
        $user->save();

        $request->session()->regenerate();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Password berhasil diganti.');
    }
}