<?php

return [

    'title' => 'Users',
    'invite_heading' => 'Invite User',
    'invite_hint' => 'An invitation can be used once and expires automatically. Passwords are never sent by email.',
    'name' => 'Name',
    'email' => 'Email',
    'role' => 'Role',
    'invite' => 'Send Invitation',
    'invited' => 'Invitation sent to :email.',
    'column_user' => 'User',
    'column_role' => 'Role',
    'column_status' => 'Status',
    'column_actions' => 'Actions',
    'status_active' => 'Active',
    'status_pending' => 'Awaiting invitation',
    'status_inactive' => 'Deactivated',
    'empty' => 'No users yet.',

    'search_label' => 'Search users',
    'search_placeholder' => 'Name or email',
    'filter_status' => 'Status',
    'filter_all' => 'All statuses',
    'filter_submit' => 'Apply',
    'no_results' => 'No users match the filter.',

    'edit_heading' => 'Edit user',
    'edit_intro' => 'Role changes apply immediately. The last superadmin cannot be demoted.',
    'save' => 'Save changes',
    'cancel' => 'Cancel',

    'action_edit' => 'Edit',
    'action_deactivate' => 'Deactivate',
    'action_activate' => 'Activate',
    'action_resend' => 'Resend invitation',
    'action_reset' => 'Reset password',
    'action_delete' => 'Delete',

    'deactivate_title' => 'Deactivate :name?',
    'deactivate_text' => 'The user is signed out immediately and cannot sign in until re-activated.',
    'delete_title' => 'Delete :name?',
    'delete_text' => 'The account is removed from the list. Case and recommendation data stays.',
    'reset_title' => 'Reset the password for :name?',
    'reset_text' => 'A temporary password is shown once on this page and must be changed at sign-in.',
    'resend_title' => 'Resend the invitation to :name?',
    'resend_text' => 'The previous invitation link stops working immediately.',

    'temporary_password' => 'Temporary password for :name:',
    'temporary_password_hint' => 'Copy it now. This value will not be shown again after the page closes.',

    'toasts' => [
        'updated' => ':name updated.',
        'activated' => ':name activated.',
        'deactivated' => ':name deactivated.',
        'invitation_resent' => 'New invitation sent to :email.',
        'password_reset' => 'Password for :name reset.',
        'deleted' => ':name deleted.',
    ],

    'errors' => [
        'email_taken' => 'That email is already used by another account.',
        'last_superadmin' => 'The last superadmin cannot be deactivated, demoted, or deleted.',
        'cannot_deactivate_self' => 'You cannot deactivate your own account.',
        'cannot_delete_self' => 'You cannot delete your own account.',
        'no_pending_invitation' => 'There is no pending invitation for this user.',
    ],

];
