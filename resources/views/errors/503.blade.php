@include('errors.layout', [
    'code' => '503',
    'title' => __('ui.errors.maintenance_title'),
    'text' => ($message ?? '') !== '' ? $message : __('ui.errors.maintenance_text'),
    'tone' => 'info',
    'icon' => 'clock',
    'note' => __('ui.errors.maintenance_retry'),
    'retry' => true,
])
