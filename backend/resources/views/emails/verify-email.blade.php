<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>Verify your Talanta Connect email</title>
</head>
<body style="margin:0; padding:32px 16px; background-color:#f4f8fb; color:#0a2f38; font-family:Arial, Helvetica, sans-serif;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:560px; border-collapse:separate; border-spacing:0; background-color:#ffffff; border-radius:12px; box-shadow:0 12px 32px rgba(10,47,56,0.08);">
                    <tr>
                        <td align="center" style="padding:32px 32px 24px; border-bottom:1px solid #e8eef2;">
                            <a href="{{ $frontendUrl }}" style="display:inline-block; text-decoration:none;">
                                <img src="{{ $logoUrl }}" width="220" alt="Talanta Connect" style="display:block; width:220px; max-width:100%; height:auto; border:0;">
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 12px; color:#1f70ea; font-size:12px; font-weight:700; letter-spacing:1.2px; text-transform:uppercase;">Welcome to Talanta Connect</p>
                            <h1 style="margin:0 0 16px; color:#0a2f38; font-size:26px; line-height:1.25;">Verify your email address</h1>
                            <p style="margin:0 0 12px; color:#34525a; font-size:16px; line-height:1.6;">Hi {{ $name }},</p>
                            <p style="margin:0 0 24px; color:#34525a; font-size:16px; line-height:1.6;">Confirm your email to finish setting up your account and start connecting with brands and creators.</p>
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse;">
                                <tr>
                                    <td align="center" bgcolor="#1f70ea" style="border-radius:7px;">
                                        <a href="{{ $verificationUrl }}" style="display:inline-block; padding:14px 24px; border:1px solid #1f70ea; border-radius:7px; color:#ffffff; font-size:15px; font-weight:700; line-height:1.2; text-decoration:none;">Verify my email</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:24px 0 0; color:#60777d; font-size:13px; line-height:1.6;">This link expires in 60 minutes. If you did not create a Talanta Connect account, you can safely ignore this email.</p>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:18px 24px; border-top:1px solid #e8eef2; color:#71858a; font-size:12px; line-height:1.5;">
                            Talanta Connect &middot; Connecting talent and brands
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
