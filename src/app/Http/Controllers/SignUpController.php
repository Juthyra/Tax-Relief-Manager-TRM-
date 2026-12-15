<?php

namespace App\Http\Controllers;

use App\Services\Account\SignUp;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** SRS-F5-01: POST /sign-up. The screen comes with the front-end PR. */
class SignUpController extends Controller
{
    public function store(Request $request, SignUp $signUp): JsonResponse
    {
        $signUp->register([
            'invitation_code' => $request->input('invitation_code'),
            'email' => $request->input('email'),
            'password' => $request->input('password'),
            'language' => $request->input('language'),
            'consent' => $request->boolean('consent'),
        ]);

        return response()->json(['status' => 'check_your_email']);
    }
}
