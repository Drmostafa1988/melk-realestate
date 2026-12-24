<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\LeadStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Lead;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

final class DashboardController extends Controller
{
    public function index(): View
    {
        /** @var User $user */
        $user = auth()->user();
        $canViewAllLeads = $user->isSuperAdmin() || $user->can('leads.view');

        $leadScope = Lead::query();
        if (! $canViewAllLeads) {
            $leadScope->where('assigned_to', $user->id);
        }

        $totalLeads = (clone $leadScope)->count();
        $newLeads = (clone $leadScope)->where('status', LeadStatus::New->value)->count();
        $thisMonthLeads = (clone $leadScope)->where('created_at', '>=', now()->startOfMonth())->count();
        $qualifiedLeads = (clone $leadScope)->whereIn('status', [
            LeadStatus::Qualified->value,
            LeadStatus::MeetingScheduled->value,
            LeadStatus::JoinedUnion->value,
        ])->count();
        $conversionRate = $totalLeads > 0 ? round(($qualifiedLeads / $totalLeads) * 100, 1) : 0.0;

        $activeProjects = Project::query()
            ->where('type', ProjectType::Current->value)
            ->where('status', ProjectStatus::Published->value)
            ->ordered()
            ->get();

        $avgProgress = $activeProjects->count() > 0
            ? (int) round((float) $activeProjects->avg('completion_percentage'))
            : 0;

        $brochureDownloads = (int) Project::query()->sum('brochure_downloads_count');
        $publishedPosts = BlogPost::query()->published()->count();

        // Chart 1: Leads by Budget Tier
        $budgetChart = (clone $leadScope)
            ->select('budget_tier', DB::raw('COUNT(*) as total'))
            ->whereNotNull('budget_tier')
            ->groupBy('budget_tier')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        // Chart 2: Leads by Source / UTM
        $sourceChart = (clone $leadScope)
            ->select(DB::raw("COALESCE(NULLIF(utm_source, ''), source_page, 'مباشر') as label"), DB::raw('COUNT(*) as total'))
            ->groupBy('label')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        // Recent Leads Queue
        $recentLeads = (clone $leadScope)
            ->with(['project:id,title,code', 'assignee:id,name'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'kpis' => [
                'total_leads' => $totalLeads,
                'new_leads' => $newLeads,
                'this_month_leads' => $thisMonthLeads,
                'qualified_leads' => $qualifiedLeads,
                'conversion_rate' => $conversionRate,
                'active_projects_count' => $activeProjects->count(),
                'avg_progress' => $avgProgress,
                'brochure_downloads' => $brochureDownloads,
                'published_posts' => $publishedPosts,
            ],
            'activeProjects' => $activeProjects,
            'recentLeads' => $recentLeads,
            'budgetChart' => [
                'labels' => $budgetChart->pluck('budget_tier')->all(),
                'data' => $budgetChart->pluck('total')->map(static fn ($v) => (int) $v)->all(),
            ],
            'sourceChart' => [
                'labels' => $sourceChart->pluck('label')->all(),
                'data' => $sourceChart->pluck('total')->map(static fn ($v) => (int) $v)->all(),
            ],
        ]);
    }
}
