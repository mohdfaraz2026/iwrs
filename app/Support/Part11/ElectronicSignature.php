<?php

namespace App\Support\Part11;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ElectronicSignature
{
    public const PASSWORD_FIELD = 'electronic_signature_password';
    public const REASON_FIELD = 'signature_reason';
    public const MEANING_FIELD = 'signature_meaning';

    public static function verify(Request $request, User $user): void
    {
        $data = $request->validate([
            self::PASSWORD_FIELD => ['required', 'string'],
            self::REASON_FIELD => ['required', 'string', 'max:1000'],
            self::MEANING_FIELD => ['required', 'string', 'max:120'],
        ]);

        if (! Hash::check($data[self::PASSWORD_FIELD], $user->password)) {
            throw ValidationException::withMessages([
                self::PASSWORD_FIELD => 'Electronic signature password is incorrect.',
            ]);
        }

        $request->attributes->set('part11_signature_reason', trim($data[self::REASON_FIELD]));
        $request->attributes->set('part11_signature_meaning', trim($data[self::MEANING_FIELD]));
    }
}
