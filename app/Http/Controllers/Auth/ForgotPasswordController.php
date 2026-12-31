<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Rules\CloudflareTurnstile;
use App\Utils\TurnstileHelper;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;

class ForgotPasswordController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Password Reset Controller
    |--------------------------------------------------------------------------
    |
    | This controller is responsible for handling password reset emails and
    | includes a trait which assists in sending these notifications from
    | your application to your users. Feel free to explore this trait.
    |
    */

    use SendsPasswordResetEmails;

    /**
     * Validate the email for the given request (with Cloudflare Turnstile if enabled).
     */
    protected function validateEmail(Request $request)
    {
        $rules = ['email' => 'required|email'];
        if (TurnstileHelper::isEnabled()) {
            $rules['cf-turnstile-response'] = ['required', new CloudflareTurnstile];
        }

        $request->validate($rules, [
            'cf-turnstile-response.required' => 'Please complete the Cloudflare security check.',
        ]);
    }
}
