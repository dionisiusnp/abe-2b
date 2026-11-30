@include('errors.layout', [
    'code' => '404',
    'title' => __('ui.errors.not_found_title'),
    'text' => __('ui.errors.not_found_text'),
    'tone' => 'warning',
    'icon' => 'search',
    'panel' => false,
])
