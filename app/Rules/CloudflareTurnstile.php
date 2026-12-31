<?php

namespace App\Rules;

use App\Utils\TurnstileHelper;
use Illuminate\Contracts\Validation\Rule;

class CloudflareTurnstile implements Rule
{
    /**
     * Determine if the Cloudflare Turnstile token is valid.
     *
     * @param  string  $attribute
     * @param  mixed  $value
     * @return bool
     */
    public function passes($attribute, $value)
    {
        return TurnstileHelper::verify(is_string($value) ? $value : '', request()->ip());
    }

    /**
     * Get the validation error message.
     *
     * @return string
     */
    public function message()
    {
        return 'Cloudflare Turnstile security verification failed. Please complete the challenge and try again.';
    }
}
