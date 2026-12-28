<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\Dashboard\Support;

class DashboardTab
{
    protected string $label;

    protected ?string $icon = null;

    protected ?string $badge = null;

    protected ?string $badgeColor = null;

    /**
     * @var array<int|string, class-string|array{widget?: class-string, class?: class-string, columnSpan?: int|string}>
     */
    protected array $widgets = [];

    protected ?string $view = null;

    final public function __construct(protected string $id)
    {
        $this->label = str($id)->headline()->toString();
    }

    public static function make(string $id): static
    {
        return new static($id);
    }

    public function label(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function icon(?string $icon): static
    {
        $this->icon = $icon;

        return $this;
    }

    public function badge(?string $badge): static
    {
        $this->badge = $badge;

        return $this;
    }

    public function badgeColor(?string $color): static
    {
        $this->badgeColor = $color;

        return $this;
    }

    /**
     * @param  array<int|string, class-string|array{widget?: class-string, class?: class-string, columnSpan?: int|string}>  $widgets
     */
    public function widgets(array $widgets): static
    {
        $this->widgets = $widgets;

        return $this;
    }

    public function view(?string $view): static
    {
        $this->view = $view;

        return $this;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function getIcon(): ?string
    {
        return $this->icon;
    }

    public function getBadge(): ?string
    {
        return $this->badge;
    }

    public function getBadgeColor(): ?string
    {
        return $this->badgeColor;
    }

    /**
     * @return array<int|string, class-string|array{widget?: class-string, class?: class-string, columnSpan?: int|string}>
     */
    public function getWidgets(): array
    {
        return $this->widgets;
    }

    public function getView(): ?string
    {
        return $this->view;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'icon' => $this->icon,
            'badge' => $this->badge,
            'badgeColor' => $this->badgeColor,
            'widgets' => $this->widgets,
            'view' => $this->view,
        ];
    }
}
