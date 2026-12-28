<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Settings;

use Spatie\LaravelSettings\Settings;

class PageBehaviorSettings extends Settings
{
    public string $create_mode = 'route';

    public string $edit_mode = 'route';

    public string $view_mode = 'route';

    public string $default_modal_width = '5xl';

    public string $slide_over_position = 'right';

    public string $after_create_redirect = 'view';

    public string $after_edit_redirect = 'view';

    public string $action_group_alignment = 'center';

    public string $table_initial_render_mode = 'immediate';

    public static function group(): string
    {
        return 'page_behavior';
    }
}
