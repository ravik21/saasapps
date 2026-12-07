Hello {{ $contactSubmission->name }},

{{ $replyMessage }}

Best regards,
{{ config('mail.support.name', 'SaaSApps Support') }}

--
{{ config('app.name', 'SaaSApps') }} · {{ config('mail.support.address') }}
