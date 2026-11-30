@include('errors.layout', [
    'code' => '429',
    'title' => __('ui.errors.too_many_title'),
    'text' => __('ui.errors.too_many_text'),
    'tone' => 'warning',
    'icon' => 'clock',
])
