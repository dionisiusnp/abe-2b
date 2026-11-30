@include('errors.layout', [
    'code' => '419',
    'title' => __('ui.errors.session_expired_title'),
    'text' => __('ui.errors.session_expired_text'),
    'tone' => 'warning',
    'icon' => 'clock',
    'panel' => false,
])
