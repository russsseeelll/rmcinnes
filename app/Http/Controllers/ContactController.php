<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use App\Mail\ContactMail;
use App\Models\Profile;

class ContactController extends Controller
{
    public function store(Request $request)
    {

        $validatedData = $request->validate([
            'name' => 'required|string|max:255|regex:/^[a-zA-Z\s]*$/',
            'email' => 'required|email|max:255',
            'message' => 'required|string|min:20',
            'cf-turnstile-response' => 'required|string',
        ], [
            'cf-turnstile-response.required' => 'Please complete the captcha.',
        ]);

        $captcha = Http::asForm()->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
            'secret' => config('services.turnstile.secret'),
            'response' => $validatedData['cf-turnstile-response'],
            'remoteip' => $request->ip(),
        ]);

        if (! $captcha->json('success')) {
            throw ValidationException::withMessages(['cf-turnstile-response' => 'Captcha check failed, please try again.']);
        }

        Mail::to(Profile::current()->email)->send(new ContactMail($validatedData));

        return back()->with('message_sent', 'Your message has been sent successfully!');
    }
}
