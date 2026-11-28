<?php

namespace App\Services;

use Asantibanez\LivewireCharts\Models\LineChartModel;
use Asantibanez\LivewireCharts\Models\PieChartModel;
use Carbon\Carbon;
use Illuminate\Support\Collection;

final class DashboardChartsService
{
    /**
     * On-brand slice/legend palette (DOH green, teal, sky, amber, mid green,
     * slate). ApexCharts needs literal colors, so these mirror the project's
     * semantic green/blue/amber tones rather than referencing CSS variables.
     */
    public const PIE_COLORS = ['#0d4a3c', '#0f766e', '#0284c7', '#b45309', '#2f9e7d', '#64748b'];

    /**
     * @param  Collection<int, object{day: string, total: int}>  $rows
     */
    public static function patientVolumeChart(Carbon $today, Collection $rows): LineChartModel
    {
        $volumeByDay = [];

        foreach ($rows as $row) {
            $volumeByDay[Carbon::parse($row->day)->toDateString()] = (int) $row->total;
        }

        $chart = (new LineChartModel)
            // The dashboard panel already renders the title and subtitle; a
            // chart-internal title would duplicate them.
            ->setTitle('')
            ->singleLine()
            ->setDataLabelsEnabled(true)
            ->setAnimated(false)
            // Mid-tone green reads on both light and dark cards (first visit
            // before the theme cookie exists); ApexCharts axes follow theme mode.
            ->setColors(['#15803d'])
            ->setThemeMode(self::chartThemeMode());

        for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
            $date = $today->copy()->subDays($daysAgo);
            $chart->addPoint($date->format('D'), $volumeByDay[$date->toDateString()] ?? 0);
        }

        return $chart;
    }

    /**
     * @param  Collection<int, object{name: string, total: int}>  $rows
     */
    public static function presentingIllnessesChart(Collection $rows): PieChartModel
    {
        $colors = self::PIE_COLORS;

        $chart = (new PieChartModel)
            // Panel header supplies the title; keep the plot itself clean.
            ->setTitle('')
            ->asDonut()
            ->withoutLegend()
            ->setDataLabelsEnabled(false)
            ->setColors($colors)
            ->setThemeMode(self::chartThemeMode());

        foreach ($rows->values() as $index => $illness) {
            $chart->addSlice(
                $illness->name,
                (int) $illness->total,
                $colors[$index % count($colors)]
            );
        }

        return $chart;
    }

    /**
     * Resolved theme from the unencrypted cookie written by the app JS
     * ("light" or "dark"; preference "system" is resolved client-side).
     */
    private static function chartThemeMode(): string
    {
        return ($_COOKIE['bhcis-theme'] ?? null) === 'dark' ? 'dark' : 'light';
    }
}
