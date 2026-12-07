New Contact Us Submission
=========================
A new inquiry has been received through the website contact form.

Name: {{ $contactSubmission->name }}
Email: {{ $contactSubmission->email }}
Phone: {{ $contactSubmission->phone ?: 'N/A' }}
Service: {{ $contactSubmission->service ?: 'N/A' }}
Subject: {{ $contactSubmission->subject }}

Message:
----------------------------------------
{{ $contactSubmission->message }}
----------------------------------------

--
{{ config('mail.support.name', 'SaaSApps Support') }} · {{ config('mail.support.address') }}
