<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="x-apple-disable-message-reformatting">
    <title>Re: {{ $contactSubmission->subject }}</title>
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
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; background-color: #ffffff; }
        @media only screen and (max-width: 620px) {
            .email-container { width: 100% !important; max-width: 100% !important; }
            .mobile-pad { padding-left: 20px !important; padding-right: 20px !important; }
            .mobile-outer-pad { padding: 16px 12px !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1d2125;">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="background-color: #ffffff;">
        <tr>
            <td align="center" class="mobile-outer-pad" style="padding: 28px 16px;">
                <!--[if mso]>
                <table role="presentation" align="center" border="0" cellspacing="0" cellpadding="0" width="600">
                <tr>
                <td align="center" valign="top" width="600">
                <![endif]-->
                <table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" class="email-container" style="max-width: 600px; width: 100%; background-color: #ffffff; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden;">
                    <!-- Minimal Branded Header -->
                    <tr>
                        <td class="mobile-pad" style="padding: 18px 32px; border-bottom: 1px solid #e5e7eb; background-color: #ffffff;">
                            <img src="{{ isset($message) ? $message->embed(public_path('images/logo.png')) : asset('images/logo.png') }}" alt="{{ config('app.name', 'SaaSApps') }}" height="32" style="display: block; height: 32px; width: auto; border: 0;">
                        </td>
                    </tr>

                    <!-- Direct Reply Body -->
                    <tr>
                        <td class="mobile-pad" style="padding: 28px 32px;">
                            <p style="margin: 0 0 18px 0; font-size: 15px; line-height: 24px; color: #1d2125;">
                                Hello {{ $contactSubmission->name }},
                            </p>

                            <div style="margin: 0 0 24px 0; font-size: 15px; line-height: 24px; color: #1f2937;">
                                {!! nl2br(e($replyMessage)) !!}
                            </div>

                            <p style="margin: 0 0 4px 0; font-size: 15px; line-height: 22px; color: #374151;">
                                Best regards,
                            </p>
                            <p style="margin: 0; font-size: 15px; line-height: 22px; font-weight: 600; color: #1d2125;">
                                {{ config('mail.support.name', 'SaaSApps Support') }}
                            </p>
                        </td>
                    </tr>

                    <!-- Minimal Branded Footer -->
                    <tr>
                        <td class="mobile-pad" style="padding: 16px 32px; border-top: 1px solid #f1f5f9; background-color: #fafafa; font-size: 12px; line-height: 18px; color: #6b7280;">
                            {{ config('app.name', 'SaaSApps') }} &middot; <a href="mailto:{{ config('mail.support.address') }}" style="color: #16a34a; text-decoration: none;">{{ config('mail.support.address') }}</a>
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
