<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Cuenta;
use App\Models\Usuario;
use App\Providers\RouteServiceProvider;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use App\Http\Requests\RegistroRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.registro');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(RegistroRequest $request): RedirectResponse
    {
        $cuenta = Cuenta::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'estado' => true,
        ]);

        Usuario::create([
            'nombre' => $request->nombre,
            'id_cuenta' => $cuenta->id,
            'isAdmin' => false,
            'anoNacimiento' => null,
            'avatar' => 'https://via.placeholder.com/200x200.png/004499?text=cats+earum'
        ]);

        event(new Registered($cuenta));

        Auth::login($cuenta);

        return redirect(RouteServiceProvider::USERS);
    }
    /**
     * Destroy the account and associated data.
     *
     * @param  int  $id_cuenta
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id_cuenta)
    {
        $user = Cuenta::findOrFail($id_cuenta);
        $user->delete();
        
        return redirect(RouteServiceProvider::HOME);
    }

}
