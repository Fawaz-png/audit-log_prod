<script setup>
import { computed } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import AuthenticatedLayout from '@/layouts/AuthenticatedLayout.vue'

const props = defineProps({
    summary: { type: Object, required: true },
    departmentExposure: { type: Array, required: true },
    riskBreakdown: { type: Array, required: true },
    statusBreakdown: { type: Array, required: true },
    reportScope: { type: String, required: true },
})

const maxDepartmentFindings = computed(() => Math.max(1, ...props.departmentExposure.map(item => Number(item.finding_count))))
const maxRiskTotal = computed(() => Math.max(1, ...props.riskBreakdown.map(item => Number(item.total))))

const barWidth = (value, maximum) => `${Math.max(6, Math.round((Number(value) / maximum) * 100))}%`
const label = (value) => value?.replaceAll('_', ' ').toLocaleLowerCase().replace(/\b\w/g, character => character.toUpperCase())
</script>

<template>
    <Head title="Reports & Insights" />

    <AuthenticatedLayout>
        <template #header>Reports &amp; Insights</template>

        <div class="mx-auto max-w-[1500px] space-y-8">
            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="app-section-kicker">ASSURANCE INTELLIGENCE / {{ reportScope }}</p>
                    <h2 class="app-page-title mt-1 text-xl font-semibold text-gray-900">Reports &amp; Insights</h2>
                    <p class="mt-1 text-sm text-gray-600">Portfolio exposure, remediation pressure, and workflow distribution.</p>
                </div>
                <Link :href="route('audits.index')" class="report-action-link">Open audit register <span aria-hidden="true">↗</span></Link>
            </header>

            <section aria-label="Portfolio indicators" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                <Link :href="route('audits.index')" class="report-metric report-metric--interactive"><span>Active audits</span><strong>{{ summary.active_audits }}</strong><small>Explore the audit register <span aria-hidden="true">↗</span></small></Link>
                <Link :href="route('findings.index', { open: 1 })" class="report-metric report-metric--interactive"><span>Open findings</span><strong>{{ summary.open_findings }}</strong><small>Review open findings <span aria-hidden="true">↗</span></small></Link>
                <Link :href="route('findings.index', { risk: 'HIGH,CRITICAL', open: 1 })" class="report-metric report-metric--risk report-metric--interactive"><span>High / critical open</span><strong>{{ summary.high_risk_findings }}</strong><small>Filter high-risk findings <span aria-hidden="true">↗</span></small></Link>
                <Link :href="route('findings.index', { overdue: 1 })" class="report-metric report-metric--overdue report-metric--interactive"><span>Past-due actions</span><strong>{{ summary.overdue_actions }}</strong><small>View overdue remediation <span aria-hidden="true">↗</span></small></Link>
            </section>

            <section class="grid gap-8 xl:grid-cols-[1.3fr_1fr]">
                <div>
                    <div class="mb-4">
                        <p class="app-section-kicker">DEPARTMENT EXPOSURE</p>
                        <h3 class="mt-1 text-base font-semibold text-gray-900">Findings by audited unit</h3>
                    </div>
                    <div v-if="departmentExposure.length" class="divide-y divide-[#dce3db] border-y border-[#dce3db]">
                        <Link v-for="department in departmentExposure" :key="department.id" :href="route('findings.index', { department: department.id })" class="report-row report-row--interactive">
                            <div class="flex items-baseline justify-between gap-3">
                                <span class="truncate text-sm font-medium text-gray-800">{{ department.department_name }}</span>
                                <span class="shrink-0 text-xs tabular-nums text-gray-500">{{ department.finding_count }} findings · {{ department.high_risk_count }} high risk</span>
                            </div>
                            <div class="report-bar-track"><span class="report-bar-fill" :style="{ width: barWidth(department.finding_count, maxDepartmentFindings) }"></span></div>
                        </Link>
                    </div>
                    <p v-else class="border-y border-[#dce3db] py-6 text-sm text-gray-500">No findings are visible in this report scope.</p>
                </div>

                <div class="space-y-8">
                    <section>
                        <div class="mb-4">
                            <p class="app-section-kicker">RISK DISTRIBUTION</p>
                            <h3 class="mt-1 text-base font-semibold text-gray-900">Findings by rating</h3>
                        </div>
                        <div class="divide-y divide-[#dce3db] border-y border-[#dce3db]">
                            <Link v-for="risk in riskBreakdown" :key="risk.risk_rating" :href="route('findings.index', { risk: risk.risk_rating })" class="report-row report-row--interactive">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-sm font-medium text-gray-800">{{ label(risk.risk_rating) }}</span>
                                    <span class="text-sm font-semibold tabular-nums text-gray-900">{{ risk.total }}</span>
                                </div>
                                <div class="report-bar-track"><span class="report-bar-fill" :class="`is-${risk.risk_rating.toLowerCase()}`" :style="{ width: barWidth(risk.total, maxRiskTotal) }"></span></div>
                            </Link>
                            <p v-if="!riskBreakdown.length" class="py-4 text-sm text-gray-500">No risk-rated findings yet.</p>
                        </div>
                    </section>

                    <section>
                        <div class="mb-4">
                            <p class="app-section-kicker">WORKFLOW HEALTH</p>
                            <h3 class="mt-1 text-base font-semibold text-gray-900">Current finding stages</h3>
                        </div>
                        <div class="divide-y divide-[#dce3db] border-y border-[#dce3db]">
                            <div v-for="stage in statusBreakdown" :key="stage.status" class="flex items-center justify-between gap-4 py-1">
                                <dt class="text-sm text-gray-600"><Link :href="route('findings.index', { status: stage.status })" class="flex min-h-11 items-center hover:text-[#204b3d]">{{ label(stage.status) }}</Link></dt>
                                <dd class="text-sm font-semibold tabular-nums text-gray-900">{{ stage.total }}</dd>
                            </div>
                            <p v-if="!statusBreakdown.length" class="py-4 text-sm text-gray-500">No workflow activity yet.</p>
                        </div>
                    </section>
                </div>
            </section>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
.report-metric {
    display: flex;
    min-height: 112px;
    flex-direction: column;
    justify-content: space-between;
    border: 1px solid #dce3db;
    background: #fffefb;
    padding: 16px;
}

.report-metric--interactive {
    color: inherit;
    text-decoration: none;
    transition: border-color 140ms ease, box-shadow 140ms ease, transform 140ms ease;
}

.report-metric--interactive:hover,
.report-metric--interactive:focus-visible,
.report-row--interactive:hover,
.report-row--interactive:focus-visible {
    border-color: #91a996;
    box-shadow: 0 6px 18px rgb(16 42 36 / 7%);
}

.report-metric--interactive:focus-visible,
.report-row--interactive:focus-visible {
    outline: 2px solid #315d47;
    outline-offset: 2px;
}

.report-metric small {
    color: #64716a;
    font-size: 11px;
}

.report-metric span {
    color: #65736a;
    font-size: 12px;
}

.report-metric strong {
    color: #204b3d;
    font-family: 'Instrument Serif', Georgia, serif;
    font-size: 34px;
    font-weight: 400;
    line-height: 1;
}

.report-metric--risk strong {
    color: #a64f3c;
}

.report-metric--overdue strong {
    color: #a96c31;
}

.report-row {
    display: grid;
    gap: 10px;
    padding: 13px 2px;
}

.report-row--interactive {
    color: inherit;
    text-decoration: none;
    transition: background-color 140ms ease;
}

.report-row--interactive:hover {
    background: #f8faf6;
}

.report-bar-track {
    height: 5px;
    overflow: hidden;
    background: #edf0eb;
}

.report-bar-fill {
    display: block;
    height: 100%;
    background: #315d47;
    transition: width 200ms ease;
}

.report-bar-fill.is-low {
    background: #6e927b;
}

.report-bar-fill.is-medium {
    background: #c29445;
}

.report-bar-fill.is-high {
    background: #ce7a48;
}

.report-bar-fill.is-critical {
    background: #a94f3b;
}

.report-action-link {
    display: inline-flex;
    min-height: 38px;
    align-items: center;
    gap: 10px;
    border: 1px solid #dce3db;
    padding: 8px 11px;
    color: #315d47;
    font-size: 12px;
    font-weight: 600;
}
</style>