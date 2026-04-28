<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>@yield('title', config('app.name'))</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="color-scheme" content="light">
    <meta name="supported-color-schemes" content="light">
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f5f7fb;
            color: #42506b;
            font-family: Arial, Helvetica, sans-serif;
        }

        table {
            border-collapse: collapse;
        }

        @media only screen and (max-width: 600px) {
            .shell,
            .card,
            .footer {
                width: 100% !important;
            }

            .stack,
            .stack td {
                display: block !important;
                width: 100% !important;
            }

            .px {
                padding-left: 24px !important;
                padding-right: 24px !important;
            }

            .hero-title {
                font-size: 38px !important;
                line-height: 46px !important;
            }

            .button {
                width: 100% !important;
            }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f5f7fb; color: #42506b; font-family: Arial, Helvetica, sans-serif;">
    <span style="display: none !important; visibility: hidden; opacity: 0; color: transparent; height: 0; width: 0; overflow: hidden; mso-hide: all;">
        @yield('preheader', 'A modern invitation to join '.config('app.name'))
    </span>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width: 100%; background: linear-gradient(180deg, #f6f8fc 0%, #eef3fb 100%);">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table role="presentation" width="620" cellpadding="0" cellspacing="0" class="shell" style="width: 620px; max-width: 620px;">
                    <tr>
                        <td align="center" style="padding: 10px 0 22px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    <td align="center" valign="middle" style="width: 44px; height: 44px; border-radius: 14px; background: linear-gradient(135deg, #ff7262 0%, #ff9e67 100%); color: #ffffff; font-size: 20px; font-weight: bold;">
                                        C
                                    </td>
                                    <td valign="middle" style="padding-left: 12px; font-size: 28px; line-height: 32px; font-weight: 700; color: #24355a; letter-spacing: -0.5px;">
                                        {{ config('app.name') }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" class="card" style="width: 100%; background-color: #ffffff; border-radius: 32px; box-shadow: 0 22px 70px rgba(29, 52, 97, 0.12); overflow: hidden;">
                                <tr>
                                    <td class="px" style="padding: 44px 52px 28px; background: radial-gradient(circle at top left, rgba(255, 114, 98, 0.18), transparent 28%), radial-gradient(circle at top right, rgba(96, 163, 255, 0.18), transparent 34%), #ffffff;">
                                        @yield('body')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td align="center" class="footer" style="padding: 22px 24px 0; width: 620px; font-size: 13px; line-height: 22px; color: #7a879f;">
                            <div>{{ config('app.name') }} team</div>
                            <div>If you did not expect this email, you can safely ignore it.</div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
