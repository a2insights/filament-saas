<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Support;

use Illuminate\Support\HtmlString;

final class RelatedResourceLink
{
    public static function render(?string $url, string $label = 'Abrir registro relacionado'): HtmlString
    {
        if (blank($url)) {
            return new HtmlString('</span>');
        }

        $url = e($url);
        $label = e($label);

        return new HtmlString(<<<HTML
            <span role="link" tabindex="0" data-related-resource-url="{$url}" aria-label="{$label}" title="{$label}"
                onclick="event.preventDefault(); event.stopPropagation(); window.open(this.dataset.relatedResourceUrl, '_blank')"
                onkeydown="if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); event.stopPropagation(); window.open(this.dataset.relatedResourceUrl, '_blank') }"
                class="absolute left-full top-1/2 ml-4 inline-flex h-7 w-7 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md p-1.5 text-gray-500 opacity-0 transition-opacity hover:bg-gray-100 hover:text-primary-600 focus:opacity-100 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-primary-500 dark:text-gray-400 dark:hover:bg-white/10 dark:hover:text-primary-400 group-hover/related-resource:opacity-100">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H18m0 0v4.5M18 6l-7.5 7.5M6 8.25v9.75h9.75v-4.5" />
                </svg>
            </span></span>
            HTML);
    }
}
