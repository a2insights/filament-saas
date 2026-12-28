@php
    $summaryKey = \A2Insights\FilamentSaas\User\UserPreferences::normalizeSummaryKey();
    $isSummaryVisible = \A2Insights\FilamentSaas\User\UserPreferences::isSummaryVisibleForCurrentUser($summaryKey);
@endphp
<div
    x-data="{
        isVisible: @js($isSummaryVisible)
    }"
    x-on:toggle-summary-visibility.window="isVisible = $event.detail.state"
    class="fi-widgets-collapsible-container grid transition-[grid-template-rows,opacity,visibility] duration-500 ease-[cubic-bezier(0.4,0,0.2,1)]"
    :class="isVisible
        ? 'grid-rows-[1fr] opacity-100 visible'
        : 'grid-rows-[0fr] opacity-0 invisible pointer-events-none'"
>
    <div class="fi-widgets-content-area min-h-0 overflow-hidden">
