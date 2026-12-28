<?php

declare(strict_types=1);

namespace A2Insights\FilamentSaas\User\Http;

use A2Insights\FilamentSaas\User\UserPreferences;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;

class UserPreferenceController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $user = Auth::user();

        if (! $user instanceof Model) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $preferences = $user->getAttribute('preferences');

        if (! $preferences instanceof UserPreferences) {
            $preferences = is_array($preferences)
                ? UserPreferences::from($preferences)
                : new UserPreferences;
        }

        if ($request->has('dismiss_alert')) {
            $alertId = (string) $request->input('dismiss_alert');
            $dismissed = $preferences->dismissed_alerts;

            if ($alertId !== '' && ! in_array($alertId, $dismissed, true)) {
                $dismissed[] = $alertId;
            }

            $preferences->dismissed_alerts = $dismissed;
        }

        if ($request->has('toggle_collapse_alert')) {
            $alertId = (string) $request->input('toggle_collapse_alert');
            $collapsed = $preferences->collapsed_alerts;
            $isCollapsed = (bool) $request->input('is_collapsed', true);

            if ($isCollapsed) {
                if ($alertId !== '' && ! in_array($alertId, $collapsed, true)) {
                    $collapsed[] = $alertId;
                }
            } else {
                $collapsed = array_values(array_filter(
                    $collapsed,
                    static fn (string $id): bool => $id !== $alertId,
                ));
            }

            $preferences->collapsed_alerts = $collapsed;
        }

        if ($request->has('show_alerts_globally')) {
            $preferences->show_alerts_globally = (bool) $request->input('show_alerts_globally');
        }

        if ($request->has('toggle_table_filter')) {
            $moduleKey = UserPreferences::normalizeModuleKey((string) $request->input('toggle_table_filter'));
            $isOpen = (bool) $request->input('is_open', true);

            $open = array_values(array_filter(
                $preferences->open_table_filters,
                static fn (string $k): bool => $k !== $moduleKey,
            ));
            $collapsed = array_values(array_filter(
                $preferences->collapsed_table_filters,
                static fn (string $k): bool => $k !== $moduleKey,
            ));

            if ($isOpen) {
                $open[] = $moduleKey;
            } else {
                $collapsed[] = $moduleKey;
            }

            $preferences->open_table_filters = $open;
            $preferences->collapsed_table_filters = $collapsed;
        }

        if ($request->has('toggle_summary_widget')) {
            $summaryKey = UserPreferences::normalizeSummaryKey((string) $request->input('toggle_summary_widget'));
            $isVisible = (bool) $request->input('is_visible', true);

            $expanded = array_values(array_filter(
                $preferences->expanded_summaries,
                static fn (string $k): bool => $k !== $summaryKey,
            ));
            $collapsed = array_values(array_filter(
                $preferences->collapsed_summaries,
                static fn (string $k): bool => $k !== $summaryKey,
            ));

            if ($isVisible) {
                $expanded[] = $summaryKey;
            } else {
                $collapsed[] = $summaryKey;
            }

            $preferences->expanded_summaries = $expanded;
            $preferences->collapsed_summaries = $collapsed;
        }

        if ($request->has('infolist_font_size')) {
            $size = (int) $request->input('infolist_font_size', 100);
            $preferences->infolist_font_size = max(70, min(150, $size));
        }

        $user->update(['preferences' => $preferences]);

        return response()->json(['success' => true]);
    }
}
