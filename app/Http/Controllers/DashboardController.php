<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardChartsService;
use App\Services\DashboardQueryService;
use App\Services\MaternalQueryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Rows per register preview panel on the midwife dashboard.
     */
    private const PREVIEW_LIMIT = 15;

    public function index(Request $request): View
    {
        $user = auth()->user();
        $today = Carbon::today();

        $role = $user->role;
        $roleName = strtolower(trim((string) ($role->role_name ?? $user->healthWorker->role ?? '')));

        return match ($roleName) {
            'bhw' => $this->bhwDashboard($request, $user, $today),
            'midwife' => $this->midwifeDashboard($request, $user, $today),
            'nurse' => $this->nurseDashboard($request, $user, $today),
            'doctor' => $this->doctorDashboard($request, $user, $today),
            default => $this->adminDashboard($request, $user, $today),
        };
    }

    private function bhwDashboard(Request $request, User $user, Carbon $today): View
    {
        $handoutData = $this->handoutData($request, $user);

        return view('dashboard_bhw', [
            'totalPatients' => DashboardQueryService::totalPatients($user),
            'consultationsToday' => DashboardQueryService::consultationsToday($today, $user),
            'pendingConsultations' => DashboardQueryService::activeConsultations($user),
            'pendingQueue' => DashboardQueryService::pendingQueue($user),
            'recentPatients' => DashboardQueryService::recentPatients($user),
            'showResultsReady' => $user->canViewDashboardHandouts(),
            ...$handoutData,
        ]);
    }

    private function midwifeDashboard(Request $request, User $user, Carbon $today): View
    {
        $maternal = app(MaternalQueryService::class);
        $counts = $maternal->overviewCounts();

        return view('dashboard_midwife_v2', [
            'activePregnancies' => $counts['activePregnancies'],
            'postnatalMothers' => $counts['postnatalMothers'],
            'fpClients' => $counts['fpClients'],
            'followUpsDue' => $counts['followUpsDue'],
            ...($user->hasPermission('maternal') ? [
                // Preview rows for the expandable register panels; totals come
                // from overviewCounts() so KPI numbers and panel totals match.
                'prenatalPreview' => $maternal->activePregnancies()->take(self::PREVIEW_LIMIT),
                'fpPreview' => $maternal->familyPlanningClients()->take(self::PREVIEW_LIMIT),
                'postnatalPreview' => $maternal->postnatalRecords()->take(self::PREVIEW_LIMIT),
            ] : []),
        ]);
    }

    private function nurseDashboard(Request $request, User $user, Carbon $today): View
    {
        [
            'pendingValidationCount' => $pendingValidationCount,
            'intakePipelineCount' => $intakePipelineCount,
        ] = DashboardQueryService::nurseCounts();

        $handoutData = $this->handoutData($request, $user, limit: 8, defaultToToday: true);

        return view('dashboard_nurse', [
            'consultationsToday' => DashboardQueryService::consultationsToday($today),
            'pendingValidationCount' => $pendingValidationCount,
            'intakePipelineCount' => $intakePipelineCount,
            'validationQueue' => DashboardQueryService::validationQueue(),
            'showResultsReady' => $user->canViewDashboardHandouts(),
            ...$handoutData,
        ]);
    }

    private function doctorDashboard(Request $request, User $user, Carbon $today): View
    {
        [
            'pendingDoctorCount' => $pendingDoctorCount,
            'completedConsultationsToday' => $completedConsultationsToday,
            'consultationsToday' => $consultationsToday,
        ] = DashboardQueryService::doctorCounts($today);

        $pendingReferrals = DashboardQueryService::pendingReferrals();
        $handoutData = $this->handoutData($request, $user, limit: 8, defaultToToday: true);

        return view('dashboard_doctor', [
            'consultationsToday' => $consultationsToday,
            'pendingDoctorCount' => $pendingDoctorCount,
            'completedConsultationsToday' => $completedConsultationsToday,
            'followUpConsultationsToday' => DashboardQueryService::followUpsToday($today),
            'doctorQueue' => DashboardQueryService::doctorQueue(),
            'pendingReferralsCount' => $pendingReferrals['count'],
            'pendingReferrals' => $pendingReferrals['referrals'],
            'showResultsReady' => $user->canViewDashboardHandouts(),
            ...$handoutData,
        ]);
    }

    private function adminDashboard(Request $request, User $user, Carbon $today): View
    {
        $volumeStart = $today->copy()->subDays(6)->startOfDay();
        $illnessStart = $today->copy()->subDays(29)->startOfDay();
        $rangeEnd = $today->copy()->endOfDay();

        $patientVolumeChartModel = DashboardChartsService::patientVolumeChart(
            $today,
            DashboardQueryService::patientVolumeByDay($volumeStart, $rangeEnd)
        );

        $topPresentingIllnesses = DashboardQueryService::topIllnesses($illnessStart, $rangeEnd);
        $presentingIllnessesChartModel = DashboardChartsService::presentingIllnessesChart($topPresentingIllnesses);

        [
            'doctorsOnDuty' => $doctorsOnDuty,
            'onDutyStaff' => $onDutyStaff,
        ] = DashboardQueryService::onDuty();

        $handoutData = $this->handoutData($request, $user, limit: 10);

        return view('dashboard', [
            'totalPatients' => DashboardQueryService::totalPatients(),
            'pendingAppointments' => DashboardQueryService::activeConsultations(),
            'overdueImmunizations' => DashboardQueryService::overdueImmunizations($today),
            'followUpConsultationsToday' => DashboardQueryService::followUpsToday($today),
            'doctorsOnDuty' => $doctorsOnDuty,
            'onDutyStaff' => $onDutyStaff,
            'recentActivity' => DashboardQueryService::recentActivity()->all(),
            'patientVolumeChartModel' => $patientVolumeChartModel,
            'presentingIllnessesChartModel' => $presentingIllnessesChartModel,
            'topPresentingIllnesses' => $topPresentingIllnesses,
            'illnessColors' => DashboardChartsService::PIE_COLORS,
            'showResultsReady' => $user->canViewDashboardHandouts(),
            ...$handoutData,
        ]);
    }

    /**
     * @return array{resultsReady: Collection, resultsReadyCount: int, resultsFilters: array{query: string, from: string, to: string}}
     */
    private function handoutData(Request $request, User $user, int $limit = 15, bool $defaultToToday = false): array
    {
        if (! $user->canViewDashboardHandouts()) {
            return [
                'resultsReady' => collect(),
                'resultsReadyCount' => 0,
                'resultsFilters' => ['query' => '', 'from' => '', 'to' => ''],
            ];
        }

        return DashboardQueryService::resultsReady([
            'query' => $request->input('results_query'),
            'from' => $request->input('results_from'),
            'to' => $request->input('results_to'),
        ], $limit, $defaultToToday, $user);
    }
}
