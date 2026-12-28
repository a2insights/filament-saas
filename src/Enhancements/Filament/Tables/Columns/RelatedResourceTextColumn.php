<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Enhancements\Filament\Tables\Columns;

use A2Insights\FilamentSaas\Enhancements\Support\RelatedResourceLink;
use Closure;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Support\HtmlString;

class RelatedResourceTextColumn extends TextColumn
{
    public function relatedResourceLink(Closure $url, string $label = 'Abrir registro relacionado'): static
    {
        return $this
            ->url(null)
            ->color(fn (mixed $record): ?string => $this->evaluateUrl($url, $record) !== null ? 'primary' : null)
            ->prefix(new HtmlString('<span class="group/related-resource relative inline-block max-w-full">'))
            ->suffix(fn (mixed $record): HtmlString => RelatedResourceLink::render(
                $this->evaluateUrl($url, $record),
                $label,
            ));
    }

    private function evaluateUrl(Closure $url, mixed $record): ?string
    {
        $evaluated = $this->evaluate($url, ['record' => $record]);

        return is_string($evaluated) && filled($evaluated) ? $evaluated : null;
    }
}
