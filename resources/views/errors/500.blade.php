@include('errors.layout', [
    'code' => '500',
    'title' => __('ui.errors.server_title'),
    'text' => __('ui.errors.server_text'),
    'tone' => 'danger',
    'icon' => 'warning',
    'retry' => true,
])
