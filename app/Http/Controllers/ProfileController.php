<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Update username (name)
     */
    public function updateUsername(Request $request)
    {
        $request->validate([
            'name' => 'required|string|min:3|max:50|alpha_dash|unique:users,name,' . Auth::id(),
        ]);

        Auth::user()->update(['name' => $request->name]);

        return response()->json(['success' => true, 'message' => 'Username berhasil diubah.']);
    }

    /**
     * Update password
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'old_password'              => 'required',
            'new_password'              => 'required|min:6|confirmed',
        ]);

        if (!Hash::check($request->old_password, Auth::user()->password)) {
            return response()->json(['success' => false, 'message' => 'Password lama tidak sesuai.'], 422);
        }

        Auth::user()->update(['password' => Hash::make($request->new_password)]);

        return response()->json(['success' => true, 'message' => 'Password berhasil diubah.']);
    }
}