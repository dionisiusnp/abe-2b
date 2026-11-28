<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('invitation.mail_subject', ['app' => config('app.name')]) }}</title>
</head>
<body style="margin:0;padding:24px;background:#f9fafb;font-family:Arial,Helvetica,sans-serif;color:#111827;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #e5e7eb;border-radius:8px;padding:24px;">
        <h1 style="margin:0 0 12px;font-size:20px;">
            {{ __('invitation.mail_heading', ['app' => config('app.name')]) }}
        </h1>

        <p style="margin:0 0 12px;line-height:1.6;">
            {{ __('invitation.mail_body', [
                'name' => $invitation->user->name,
                'app' => config('app.name'),
                'role' => $invitation->role,
            ]) }}
        </p>

        <p style="margin:0 0 20px;">
            <a href="{{ $url }}"
               style="display:inline-block;background:#1e3a8a;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:6px;">
                {{ __('invitation.mail_cta') }}
            </a>
        </p>

        <p style="margin:0 0 8px;font-size:13px;color:#6b7280;">
            {{ __('invitation.mail_expiry', [
                'expires' => $invitation->expires_at
                    ->timezone(config('app.display_timezone'))
                    ->isoFormat('D MMM YYYY, HH:mm'),
            ]) }}
        </p>

        <p style="margin:0;font-size:13px;color:#6b7280;">
            {{ __('invitation.mail_ignore') }}
        </p>
    </div>
</body>
</html>
