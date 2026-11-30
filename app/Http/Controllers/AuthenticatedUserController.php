<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use Illuminate\Http\Request;

class AuthenticatedUserController extends Controller
{
    public function __invoke(Request $request): UserResource
    {
        $user = $request->user()->loadMissing(['persona', 'rol']);

        return UserResource::make($user);
    }
}
