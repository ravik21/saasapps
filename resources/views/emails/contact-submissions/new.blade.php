<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <title>New Contact Us Submission: {{ $contactSubmission->subject }}</title>
    <!--[if mso]>
    <noscript>
        <xml>
            <o:OfficeDocumentSettings>
                <o:PixelsPerInch>96</o:PixelsPerInch>
            </o:OfficeDocumentSettings>
        </xml>
    </noscript>
    <![endif]-->
    <style type="text/css">
        body, table, td, a { -webkit-text-size-adjust: 100%; -ms-text-size-adjust: 100%; }
        table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }
        img { -ms-interpolation-mode: bicubic; border: 0; height: auto; line-height: 100%; outline: none; text-decoration: none; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; background-color: #f3f4f6; }
        @media only screen and (max-width: 620px) {
            .email-container { width: 100% !important; max-width: 100% !important; }
            .mobile-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .mobile-outer-pad { padding: 16px 12px !important; }
            .mobile-heading { font-size: 20px !important; line-height: 28px !important; }
            .detail-label { width: 100% !important; display: block !important; padding-bottom: 2px !important; }
            .detail-value { width: 100% !important; display: block !important; padding-top: 0 !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f6; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1d2125;">
    <!-- Preheader text (hidden) -->
    <div style="display: none; font-size: 1px; line-height: 1px; max-height: 0px; max-width: 0px; opacity: 0; overflow: hidden; mso-hide: all;">
        New contact inquiry from {{ $contactSubmission->name }}: {{ $contactSubmission->subject }}
    </div>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color: #f3f4f6;">
        <tr>
            <td align="center" class="mobile-outer-pad" style="padding: 36px 16px;">
                <!--[if mso]>
                <table role="presentation" align="center" border="0" cellspacing="0" cellpadding="0" width="600">
                <tr>
                <td align="center" valign="top" width="600">
                <![endif]-->
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" class="email-container" style="max-width: 600px; width: 100%; background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden;">
                    <!-- Branded Header -->
                    <tr>
                        <td class="mobile-pad" style="padding: 20px 32px; border-bottom: 2px solid #16a34a; background-color: #ffffff;">
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%">
                                <tr>
                                    <td align="left" valign="middle">
                                        <img src="{{ isset($message) ? $message->embed(public_path('images/logo.png')) : asset('images/logo.png') }}" alt="{{ config('app.name', 'SaaSApps') }}" height="30" style="display: block; height: 30px; width: auto; border: 0;">
                                    </td>
                                    <td align="right" valign="middle" style="font-size: 11px; font-weight: 600; color: #6b7280; letter-spacing: 0.05em; text-transform: uppercase;">
                                        Website Inquiry
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Main Content -->
                    <tr>
                        <td class="mobile-pad" style="padding: 32px 32px 28px 32px;">
                            <h1 class="mobile-heading" style="margin: 0 0 8px 0; font-size: 22px; line-height: 30px; font-weight: 700; color: #1d2125; letter-spacing: -0.02em;">
                                New Contact Us Submission
                            </h1>
                            <p style="margin: 0 0 24px 0; font-size: 14px; line-height: 22px; color: #6b7280;">
                                A new inquiry has been received through the website contact form.
                            </p>

                            <!-- Structured Contact Details Table -->
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin: 0 0 24px 0; border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden; background-color: #ffffff;">
                                <tr>
                                    <td class="detail-label" width="130" valign="top" style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; background-color: #f9fafb; font-size: 12px; font-weight: 600; color: #4b5563; text-transform: uppercase; letter-spacing: 0.04em;">
                                        Name
                                    </td>
                                    <td class="detail-value" valign="top" style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 14px; line-height: 20px; color: #1d2125; font-weight: 500;">
                                        {{ $contactSubmission->name }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="detail-label" width="130" valign="top" style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; background-color: #f9fafb; font-size: 12px; font-weight: 600; color: #4b5563; text-transform: uppercase; letter-spacing: 0.04em;">
                                        Email
                                    </td>
                                    <td class="detail-value" valign="top" style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 14px; line-height: 20px; color: #1d2125;">
                                        <a href="mailto:{{ $contactSubmission->email }}" style="color: #16a34a; text-decoration: none; font-weight: 500;">{{ $contactSubmission->email }}</a>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="detail-label" width="130" valign="top" style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; background-color: #f9fafb; font-size: 12px; font-weight: 600; color: #4b5563; text-transform: uppercase; letter-spacing: 0.04em;">
                                        Phone
                                    </td>
                                    <td class="detail-value" valign="top" style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 14px; line-height: 20px; color: #1d2125;">
                                        @if ($contactSubmission->phone)
                                            <a href="tel:{{ $contactSubmission->phone }}" style="color: #16a34a; text-decoration: none; font-weight: 500;">{{ $contactSubmission->phone }}</a>
                                        @else
                                            <span style="color: #9ca3af;">N/A</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="detail-label" width="130" valign="top" style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; background-color: #f9fafb; font-size: 12px; font-weight: 600; color: #4b5563; text-transform: uppercase; letter-spacing: 0.04em;">
                                        Service
                                    </td>
                                    <td class="detail-value" valign="top" style="padding: 12px 16px; border-bottom: 1px solid #f1f5f9; font-size: 14px; line-height: 20px; color: #1d2125;">
                                        @if ($contactSubmission->service)
                                            {{ $contactSubmission->service }}
                                        @else
                                            <span style="color: #9ca3af;">N/A</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td class="detail-label" width="130" valign="top" style="padding: 12px 16px; background-color: #f9fafb; font-size: 12px; font-weight: 600; color: #4b5563; text-transform: uppercase; letter-spacing: 0.04em;">
                                        Subject
                                    </td>
                                    <td class="detail-value" valign="top" style="padding: 12px 16px; font-size: 14px; line-height: 20px; color: #1d2125; font-weight: 600;">
                                        {{ $contactSubmission->subject }}
                                    </td>
                                </tr>
                            </table>

                            <!-- Highlighted Customer Message Block -->
                            <p style="margin: 0 0 8px 0; font-size: 12px; font-weight: 600; color: #4b5563; text-transform: uppercase; letter-spacing: 0.04em;">
                                Message
                            </p>
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #16a34a; border-radius: 8px;">
                                <tr>
                                    <td style="padding: 18px 20px; font-size: 14px; line-height: 22px; color: #1f2937;">
                                        {!! nl2br(e($contactSubmission->message)) !!}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Minimal Support Footer -->
                    <tr>
                        <td class="mobile-pad" style="background-color: #f9fafb; padding: 18px 32px; border-top: 1px solid #e5e7eb; font-size: 12px; line-height: 18px; color: #6b7280;">
                            {{ config('mail.support.name', 'SaaSApps Support') }} &middot; <a href="mailto:{{ config('mail.support.address') }}" style="color: #16a34a; text-decoration: none;">{{ config('mail.support.address') }}</a>
                        </td>
                    </tr>
                </table>
                <!--[if mso]>
                </td>
                </tr>
                </table>
                <![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
