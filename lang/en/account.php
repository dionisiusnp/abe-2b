<?php

return [

    'title' => 'Account',
    'security_link' => 'Account security',

    'profile_heading' => 'Profile',
    'profile_intro' => 'The name and email used throughout the application.',
    'field_name' => 'Name',
    'field_email' => 'Email',
    'field_email_hint' => 'Changing the email requires verification again.',
    'save_profile' => 'Save profile',
    'toasts' => [
        'profile_saved' => 'Profile updated.',
        'preferences_saved' => 'Preferences saved.',
        'password_saved' => 'Password updated. Other sessions were revoked.',
        'two_factor_enabled' => 'Two-factor authentication enabled.',
        'two_factor_disabled' => 'Two-factor authentication disabled.',
        'sessions_revoked' => 'Other sessions revoked.',
    ],

    'security_heading' => 'Account security',
    'security_intro' => 'Change your password regularly. The minimum is currently :min characters and must include upper case, lower case, and a number.',
    'field_current_password' => 'Current password',
    'field_new_password' => 'New password',
    'field_password_confirm' => 'Repeat new password',
    'save_password' => 'Change password',

    'two_factor_heading' => 'Two-factor authentication',
    'two_factor_intro' => 'Ask for a code from an authenticator app when signing in. Optional, but strongly recommended.',
    'two_factor_active' => 'Two-factor authentication is active on this account.',
    'two_factor_scan' => 'Scan the QR code with an authenticator app (Google Authenticator, Authy, or similar), then enter the 6-digit code.',
    'two_factor_manual' => 'Cannot scan? Enter this key manually:',
    'field_code' => '6-digit code',
    'two_factor_confirm' => 'Enable two-factor authentication',
    'two_factor_start' => 'Start setup',
    'two_factor_disable' => 'Disable two-factor authentication',
    'two_factor_disable_title' => 'Disable two-factor authentication?',
    'two_factor_disable_text' => 'Your account will be protected by the password alone after this.',
    'recovery_heading' => 'Recovery codes',
    'recovery_hint' => 'Save these codes now. Each code works once and will not be shown again.',

    'sessions_heading' => 'Active sessions',
    'sessions_intro' => 'Devices currently signed in to your account. Revoke any you do not recognise.',
    'column_device' => 'Device',
    'column_ip' => 'IP address',
    'column_last_activity' => 'Last activity',
    'session_current' => 'This session',
    'sessions_empty' => 'No sessions recorded.',
    'sessions_revoke' => 'Revoke other sessions',

    'preferences_heading' => 'Preferences',
    'preferences_intro' => 'Language, time zone, and notifications.',
    'field_locale' => 'Language',
    'field_timezone' => 'Time zone',
    'follow_platform' => 'Follow platform default',
    'field_help_button' => 'Show the floating help button',
    'field_notify_invitation' => 'Email me about user invitations',
    'field_notify_recommendation' => 'Email me when a recommendation needs approval',
    'save_preferences' => 'Save preferences',

    'data_heading' => 'Personal data',
    'data_intro' => 'Download a copy of your account data as JSON. Passwords and secret keys are not included.',
    'data_export' => 'Download my data',

    'danger_heading' => 'Danger zone',
    'danger_intro' => 'Deleting your account removes your access. Case and recommendation data stays for the audit trail.',
    'delete_title' => 'Delete your account?',
    'delete_text' => 'You will be signed out and cannot sign in with this account again.',
    'delete_submit' => 'Delete my account',

    'errors' => [
        'two_factor_already' => 'Two-factor authentication is already active.',
        'two_factor_expired' => 'The setup session expired. Start the setup again.',
        'two_factor_code' => 'The code did not match. Check the device clock and try again.',
    ],

];
