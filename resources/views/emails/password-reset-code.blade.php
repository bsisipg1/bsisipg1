<x-mail::message>
# Password Reset Code

Hello {{ $userName }},

Use this verification code to reset your i-Baao password:

<x-mail::panel>
**{{ $code }}**
</x-mail::panel>

This code expires in **{{ $expiresInMinutes }} minutes**.

If you did not request a password reset, you can ignore this email. Your account will remain secure.

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
