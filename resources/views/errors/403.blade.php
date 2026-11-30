@include('errors.layout', [
    'code' => '403',
    'title' => __('ui.errors.forbidden_title'),
    'text' => __('ui.errors.forbidden_text'),
    'tone' => 'danger',
    'icon' => 'lock',
    'panel' => false,
])
