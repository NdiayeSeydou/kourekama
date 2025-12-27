<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class SettingsController extends Controller
{
    public function settings()
    {
        return view('settings');
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        // Validation du nom, email et mot de passe (optionnel)
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'current_password' => 'nullable|string',
            'new_password' => 'nullable|string|min:8|confirmed',
        ]);

        // Mise à jour du mot de passe seulement si l'utilisateur a rempli le champ new_password
        if (!empty($data['new_password'])) {
            // Vérifier le mot de passe actuel uniquement si new_password est rempli
            if (!Hash::check($request->current_password, $user->password)) {
                return back()->withErrors(['current_password' => 'Le mot de passe actuel est incorrect.'])->withInput();
            }
            $user->password = Hash::make($data['new_password']);
        }

        // Mise à jour du nom et de l'email
        $user->name = $data['name'];
        $user->email = $data['email'];

        $user->save();

        // Recharge les données pour auth()->user()
        $user->refresh();

        return back()->with('success', 'Profil mis à jour avec succès.');
    }
}
