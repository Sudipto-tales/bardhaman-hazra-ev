{{-- Flash → demo toast. 'toast' from our controllers, 'status' from Fortify. --}}
@php
    $statusText = [
        'profile-information-updated' => ['Profile saved', 'check_circle'],
        'password-updated' => ['Password changed', 'lock'],
        'recovery-codes-generated' => ['New recovery codes made', 'key'],
        'two-factor-authentication-confirmed' => ['Two-step sign-in is on', 'verified_user'],
    ];
    $flash = session('toast') ? [session('toast'), session('toast_icon', 'check_circle')] : ($statusText[session('status')] ?? null);
@endphp
@if ($flash)
<script>document.addEventListener("DOMContentLoaded", () => Admin.toast(@json($flash[0]), @json($flash[1])));</script>
@endif
