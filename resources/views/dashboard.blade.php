@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-5 lg:space-y-6">
    <div class="animate-in opacity-0 delay-1">
        <x-page-header
            :title="'Welcome back, ' . (auth()->user()?->name ?? 'Admin')"
            subtitle="Ania ang kinatibuk-ang impormasyon bahin sa imong health center."
            icon="fa-solid fa-gauge-high"
        >
            <x-slot name="actions">
                @include('dashboard.partials.date-chip')
            </x-slot>
        </x-page-header>
    </div>

    <x-flash />

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 lg:gap-4">
        <x-kpi-card
            label="Total Patients"
            :value="$totalPatients"
            icon="fa-solid fa-users"
            tone="primary"
            :href="route('patients.index')"
            :hrefLabel="$totalPatients === 0 ? null : 'View patients'"
            :zeroState="$totalPatients === 0 ? 'No patients registered' : null"
            :animateDelay="2"
        />

        <x-kpi-card
            label="Pending check-ups"
            :value="$pendingAppointments"
            icon="fa-solid fa-circle-check"
            tone="primary"
            :href="route('consultations.index')"
            :hrefLabel="$pendingAppointments === 0 ? null : 'Manage queue'"
            :zeroState="$pendingAppointments === 0 ? 'All caught up' : null"
            :animateDelay="3"
        />

        <x-kpi-card
            label="Overdue Immunizations"
            :value="$overdueImmunizations"
            icon="fa-solid fa-circle-exclamation"
            :tone="$overdueImmunizations > 0 ? 'amber' : 'primary'"
            :href="route('immunizations.index')"
            :hrefLabel="$overdueImmunizations === 0 ? null : 'View immunizations'"
            :zeroState="$overdueImmunizations === 0 ? 'On track' : null"
            :animateDelay="4"
        />

        <x-kpi-card
            label="Follow-up today"
            :value="$followUpConsultationsToday"
            icon="fa-solid fa-calendar-check"
            tone="amber"
            :href="route('consultations.index')"
            :hrefLabel="$followUpConsultationsToday === 0 ? null : 'Review visits'"
            :zeroState="$followUpConsultationsToday === 0 ? 'None scheduled' : null"
            :animateDelay="5"
        />
    </div>

    <section class="animate-in opacity-0 delay-6 rounded-xl border overflow-hidden"
             aria-label="Clinic insights"
             style="background: var(--bg-surface); border-color: var(--border); box-shadow: var(--shadow-sm);">
        <div class="grid grid-cols-1 lg:grid-cols-3">
            <div class="lg:col-span-2 flex flex-col p-4 lg:p-5 border-b lg:border-b-0 lg:border-r" style="border-color: var(--border);">
                <div class="min-w-0">
                    <h2 class="font-display font-semibold text-base lg:text-lg" style="color: var(--ink);">Patient volume</h2>
                    <p class="text-xs mt-0.5" style="color: var(--ink-muted);">Visits over the last 7 days</p>
                </div>

                <div class="dashboard-chart__plot mt-3 flex-1 min-h-[15rem]">
                    <livewire:livewire-line-chart
                        key="{{ $patientVolumeChartModel->reactiveKey() }}"
                        :line-chart-model="$patientVolumeChartModel"
                    />
                </div>
            </div>

            <div class="p-4 lg:p-5">
                <div class="min-w-0">
                    <h2 class="font-display font-semibold text-base lg:text-lg" style="color: var(--ink);">Top illnesses</h2>
                    <p class="text-xs mt-0.5" style="color: var(--ink-muted);">Diagnoses in the last 30 days</p>
                </div>

                @if ($topPresentingIllnesses->isEmpty())
                    <div class="mt-3">
                        <x-empty-state
                            icon="fa-solid fa-notes-medical"
                            title="No diagnoses yet"
                            description="Populates once consultations are completed."
                        />
                    </div>
                @else
                    <div class="mt-2 h-40 sm:h-44">
                        <livewire:livewire-pie-chart
                            key="{{ $presentingIllnessesChartModel->reactiveKey() }}"
                            :pie-chart-model="$presentingIllnessesChartModel"
                        />
                    </div>

                    <ul class="mt-2 divide-y divide-[var(--border)]">
                        @foreach ($topPresentingIllnesses as $illness)
                            <li class="flex items-center justify-between gap-2 py-1.5 text-xs">
                                <span class="flex items-center gap-2 min-w-0">
                                    <span class="h-2 w-2 shrink-0 rounded-full"
                                          style="background: {{ $illnessColors[$loop->index % count($illnessColors)] }};"
                                          aria-hidden="true"></span>
                                    <span class="truncate font-medium" style="color: var(--ink);">{{ $illness->name }}</span>
                                </span>
                                <span class="shrink-0 font-semibold tabular-nums" style="color: var(--ink-muted);">{{ $illness->total }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 lg:gap-4">
        <div class="lg:col-span-8">
            <div class="animate-in opacity-0 delay-6 rounded-xl border p-4 lg:p-5"
                 style="background: var(--bg-surface); border-color: var(--border); box-shadow: var(--shadow-sm);">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="font-display font-semibold text-base lg:text-lg" style="color: var(--ink);">Recent activity</h2>
                        <p class="text-xs mt-0.5" style="color: var(--ink-muted);">Latest clinical and administrative changes.</p>
                    </div>
                    @if (auth()->user()?->hasPermission('users'))
                        <a href="{{ route('activity-logs.index') }}"
                           class="shrink-0 text-xs font-semibold hover:underline"
                           style="color: var(--primary);">View all</a>
                    @endif
                </div>

                <ul class="mt-2 divide-y divide-[var(--border)]">
                    @forelse($recentActivity as $log)
                        @php
                            $time = \Carbon\Carbon::parse($log->created_at)->format('M d, Y H:i');
                        @endphp

                        <li class="py-3 flex items-center justify-between gap-3 rounded-lg px-2 -mx-2 text-sm transition-colors hover:bg-black/[0.03]">
                            <div class="flex items-center gap-3 min-w-0">
                                <x-audit-badge :log="$log" />

                                <span class="min-w-0" style="color: var(--ink-muted);">
                                    <strong class="font-semibold" style="color: var(--ink);">{{ $log->username ?: 'System' }}</strong>
                                    {{ in_array($log->action, ['created', 'updated', 'deleted'], true) ? '' : '-' }}
                                    {{ \App\Support\AuditTaxonomy::describeEvent($log->action, $log->table_name, $log->record_id) }}
                                </span>
                            </div>

                            <time class="text-xs font-medium shrink-0" style="color: var(--ink-muted);">
                                {{ $time }}
                            </time>
                        </li>
                    @empty
                        <li class="py-8 text-center text-sm" style="color: var(--ink-muted);">
                            No activity has been recorded yet.
                        </li>
                    @endforelse
                </ul>
            </div>
        </div>

        <div class="lg:col-span-4 space-y-4">
            <div class="animate-in opacity-0 delay-6 rounded-xl border p-4 lg:p-5"
                 style="background: var(--bg-surface); border-color: var(--border); box-shadow: var(--shadow-sm);">
                <div class="flex items-baseline justify-between gap-3">
                    <h2 class="font-display font-semibold text-base" style="color: var(--ink);">On-duty staff</h2>
                    <span class="text-xs" style="color: var(--ink-muted);">Today</span>
                </div>

                <div class="mt-3 max-h-60 overflow-y-auto space-y-3">
                    @forelse ($onDutyStaff as $staff)
                        <div class="flex items-center gap-3">
                            <div class="h-9 w-9 rounded-full flex items-center justify-center text-xs font-semibold flex-shrink-0"
                                 style="background: var(--teal-soft); color: var(--primary);">
                                {{ $staff['initials'] }}
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold truncate" style="color: var(--ink);">{{ $staff['name'] }}</div>
                                <div class="text-xs truncate" style="color: var(--ink-muted);">{{ $staff['role'] }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="py-6 text-center">
                            <i class="fa-solid fa-user-nurse text-2xl" style="color: var(--ink-subtle);" aria-hidden="true"></i>
                            <p class="mt-2 text-sm font-semibold" style="color: var(--ink);">No staff data</p>
                            <p class="text-xs mt-1" style="color: var(--ink-muted);">Add health workers to see them here.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="animate-in opacity-0 delay-6 rounded-xl border p-4 lg:p-5"
                 style="background: var(--bg-surface); border-color: var(--border); box-shadow: var(--shadow-sm);">
                <h2 class="font-display font-semibold text-base" style="color: var(--ink);">Quick actions</h2>
                <div class="mt-3 space-y-2">
                    <a href="{{ route('patients.create') }}"
                       class="w-full inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg text-xs font-semibold text-white transition-[transform,box-shadow] duration-200 hover:shadow-sm hover:scale-[1.01]"
                       style="background: var(--primary); box-shadow: var(--shadow-sm);">
                        <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                        Register patient
                    </a>
                    <a href="{{ route('consultations.index') }}"
                       class="w-full inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg text-xs font-semibold border transition hover:bg-black/[0.02]"
                       style="border-color: var(--border); color: var(--primary);">
                        <i class="fa-solid fa-stethoscope" aria-hidden="true"></i>
                        Log consultation
                    </a>
                    <a href="{{ route('immunizations.index') }}"
                       class="w-full inline-flex items-center justify-center gap-2 px-3 py-2.5 rounded-lg text-xs font-semibold border transition hover:bg-black/[0.02]"
                       style="border-color: var(--border); color: var(--primary);">
                        <i class="fa-solid fa-syringe" aria-hidden="true"></i>
                        View immunizations
                    </a>
                </div>
            </div>
        </div>
    </div>

    @if ($showResultsReady ?? false)
        @include('dashboard.partials.results-ready', [
            'panelTitle' => 'Ready-to-Print Results',
            'panelSubtitle' => 'Finalized consultations by RHU doctors that are ready for printing and distribution to patients',
            'showFilters' => true,
            'filterAction' => route('dashboard'),
        ])
    @endif
</div>
@endsection

@push('scripts')
    @vite('resources/js/charts.js')
@endpush
