<?php

use App\Models\User;
use App\Support\Part11\ElectronicSignature;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

it('verifies electronic signature password and stores reason and meaning on the request', function () {
    $user = User::factory()->make([
        'password' => Hash::make('StrongPass@123'),
    ]);

    $request = Request::create('/signed-action', 'POST', [
        'electronic_signature_password' => 'StrongPass@123',
        'signature_reason' => 'Corrected source-verified value',
        'signature_meaning' => 'I confirm this correction is accurate',
    ]);

    ElectronicSignature::verify($request, $user);

    expect($request->attributes->get('part11_signature_reason'))->toBe('Corrected source-verified value');
    expect($request->attributes->get('part11_signature_meaning'))->toBe('I confirm this correction is accurate');
});

it('rejects an invalid electronic signature password', function () {
    $user = User::factory()->make([
        'password' => Hash::make('StrongPass@123'),
    ]);

    $request = Request::create('/signed-action', 'POST', [
        'electronic_signature_password' => 'WrongPass@123',
        'signature_reason' => 'Correction',
        'signature_meaning' => 'I confirm this correction is accurate',
    ]);

    ElectronicSignature::verify($request, $user);
})->throws(ValidationException::class);
