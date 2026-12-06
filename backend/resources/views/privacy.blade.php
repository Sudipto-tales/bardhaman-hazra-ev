<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Privacy notice — {{ config('app.name') }}</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 42rem; margin: 2rem auto; padding: 0 1rem; line-height: 1.6; color: #1f2937; }
        h1 { font-size: 1.6rem; } h2 { font-size: 1.15rem; margin-top: 1.75rem; }
        small { color: #6b7280; }
    </style>
</head>
<body>
    <h1>{{ config('app.name') }} — Privacy notice for field employees</h1>
    <p>This notice explains what the {{ config('app.name') }} field app collects about you, why, and who can see it.</p>

    <h2>What we collect</h2>
    <ul>
        <li>Your GPS location and phone battery level, <strong>only during duty hours</strong> while you are checked in.</li>
        <li>A selfie photo when you check in and check out.</li>
        <li>Photos and details you add to visit reports.</li>
        <li>Your name, phone number and the device you log in from.</li>
    </ul>

    <h2>Why</h2>
    <ul>
        <li>Attendance (check-in / check-out times and place).</li>
        <li>Distance travelled and time spent at stops.</li>
        <li>Proof of customer visits.</li>
    </ul>

    <h2>Who sees it</h2>
    <p>Only company staff whose role gives them permission (for example your manager or admin). We do not sell or share your data with advertisers.</p>

    <h2>How long we keep it</h2>
    <ul>
        <li>Raw location points: {{ config('tracker.retention_days') }} days. Daily totals (distance, stops, attendance) are kept longer for payroll and reports.</li>
        <li>When your account is deactivated, your personal data is purged after {{ config('tracker.purge_after_months') }} months.</li>
    </ul>

    <h2>Contact</h2>
    <p>Questions or requests about your data: <a href="mailto:{{ config('mail.from.address') }}">{{ config('mail.from.address') }}</a></p>

    <p><small>Version {{ config('tracker.privacy_version') }}</small></p>
</body>
</html>
