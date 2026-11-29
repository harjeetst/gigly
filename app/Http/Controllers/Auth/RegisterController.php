<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domain\Identity\Actions\RegisterUser;
use App\Domain\Identity\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, RegisterUser $register): RedirectResponse
    {
        $user = $register->handle(
            $request->string('name')->toString(),
            $request->string('email')->lower()->toString(),
            $request->string('password')->toString(),
            array_values(array_map(Role::from(...), (array) $request->validated('roles'))),
            $request->string('timezone', 'UTC')->toString() ?: 'UTC',
        );

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
