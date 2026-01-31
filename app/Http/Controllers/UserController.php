<?php

namespace App\Http\Controllers;

use App\Domains\User\Services\UserService;
use App\Http\Requests\User\UserRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UserController extends Controller
{
    function __construct(private UserService $userService) {}

    function index()
    {
        abort_if(auth()->user()->role !== 'Admin', 404);

        return inertia("User/Index", [
            'LOCATIONS' => config('locations')
        ]);
    }

    function all(Request $req): Response
    {
        abort_if(auth()->user()->role !== 'Admin', 404);

        return response($this->userService->all($req));
    }

    function create(UserRequest $req)
    {
        abort_if(auth()->user()->role !== 'Admin', 404);

        $this->userService->create($req->validated());
        return response(null, 201);
    }

    function update($id, Request $req): Response
    {
        abort_if(auth()->user()->role !== 'Admin', 404);

        $validated = $req->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users,email,' . $id,
            'role' => 'required|string',
            'branch' => 'required|string',
        ]);
        $this->userService->update($id, $validated);
        return response()->noContent();
    }

    function updatePassword($id, Request $req): Response
    {
        abort_if(auth()->user()->role !== 'Admin', 404);

        $validated = $req->validate([
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(16)
                ->mixedCase()      // at least 1 uppercase + 1 lowercase
                ->numbers()        // at least 1 number
                ->symbols()],
        ]);

        $this->userService->updatePassword($id, $validated['password']);
        return response()->noContent();
    }

    function expiredPasswordUpdate(Request $req)
    {
        $validated = $req->validate([
            'password' => ['required', 'confirmed', \Illuminate\Validation\Rules\Password::min(16)
                ->mixedCase()      // at least 1 uppercase + 1 lowercase
                ->numbers()        // at least 1 number
                ->symbols()],
        ]);

        $this->userService->updatePassword(auth()->user()->id, $validated['password']);
        return redirect()->route(auth()->user()->role === 'Admin' ? 'user.index' : 'truck.index');
    }

    function expiredPassword()
    {
        return inertia('Auth/UpdatePassword');
    }

    function delete($id): Response
    {
        abort_if(auth()->user()->role !== 'Admin', 404);

        $this->userService->delete($id);
        return response()->noContent();
    }
}
