<?php

namespace App\Http\Controllers;

use App\Models\UserAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/**
 * « Mon compte » : chacun consulte son profil et change lui-même son mot de
 * passe (le mot de passe provisoire donné par l'administrateur, notamment).
 */
class CompteController extends Controller
{
    public function edit()
    {
        return view('compte.edit', ['user' => auth()->user()]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8), 'different:current_password'],
        ], [
            'current_password.required' => __('Saisissez votre mot de passe actuel.'),
            'current_password.current_password' => __('Le mot de passe actuel est incorrect.'),
            'password.required' => __('Saisissez le nouveau mot de passe.'),
            'password.confirmed' => __('La confirmation ne correspond pas au nouveau mot de passe.'),
            'password.min' => __('Le nouveau mot de passe doit contenir au moins 8 caractères.'),
            'password.different' => __('Le nouveau mot de passe doit être différent de l\'actuel.'),
        ]);

        $user->update(['password' => Hash::make($request->password)]);

        UserAuditLog::create([
            'actor_id' => $user->id,
            'actor_name' => $user->name,
            'target_user_id' => $user->id,
            'target_name' => $user->name,
            'action' => 'password_changed',
            'details' => 'Mot de passe changé par le titulaire du compte.',
        ]);

        return redirect()->route('compte.edit')->with('success', __('Votre mot de passe a été changé.'));
    }
}
