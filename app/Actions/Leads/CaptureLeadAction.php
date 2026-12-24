<?php

declare(strict_types=1);

namespace App\Actions\Leads;

use App\Enums\LeadPriority;
use App\Enums\LeadStatus;
use App\Enums\PropertyType;
use App\Enums\TargetTimeline;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Project;
use App\Services\AdminNotificationService;
use App\Services\CalculatorService;
use App\Services\MelkMailerService;
use App\Services\MetaCapiService;
use Illuminate\Support\Facades\DB;

final class CaptureLeadAction
{
    public function __construct(
        private readonly CalculatorService $calculator,
        private readonly MelkMailerService $mailer,
        private readonly AdminNotificationService $notifications,
        private readonly MetaCapiService $capi,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{lead: Lead, is_duplicate: bool}
     */
    public function execute(array $data): array
    {
        $rawPhone = trim((string) ($data['phone'] ?? ''));
        $normalizedPhone = $this->normalizePhone($rawPhone);
        $cleanEmail = isset($data['email']) && is_string($data['email']) && trim($data['email']) !== ''
            ? mb_substr(mb_strtolower(trim($data['email'])), 0, 150)
            : null;

        // Guard against forged or unpublished project_id submissions
        $projectId = null;
        if (! empty($data['project_id'])) {
            $project = Project::query()->published()->find((int) $data['project_id']);
            $projectId = $project?->id;
        }

        // Compute authoritative server-side savings if submitted via calculator
        $calcBudget = isset($data['calculator_budget_egp']) && is_numeric($data['calculator_budget_egp'])
            ? (int) $data['calculator_budget_egp']
            : null;
        $calcSaving = null;
        if ($calcBudget !== null && $calcBudget > 0) {
            $eval = $this->calculator->evaluate($calcBudget);
            $calcBudget = $eval['market_price_egp'];
            $calcSaving = $eval['savings_egp'];
        }

        $sourcePage = mb_substr(trim((string) ($data['source_page'] ?? 'landing_form')), 0, 50);

        $result = DB::transaction(function () use ($data, $rawPhone, $normalizedPhone, $cleanEmail, $projectId, $calcBudget, $calcSaving, $sourcePage): array {
            // Prevent accidental double-click duplicates within 10 minutes
            $recentDuplicate = Lead::query()
                ->where('phone_normalized', $normalizedPhone)
                ->where('created_at', '>=', now()->subMinutes(10))
                ->latest('id')
                ->first();

            if ($recentDuplicate !== null) {
                $emailNewlyAdded = false;
                // Enrich existing lead with email if they previously registered via phone-only Hero form
                if ($cleanEmail !== null && empty($recentDuplicate->email)) {
                    $recentDuplicate->update(['email' => $cleanEmail]);
                    $emailNewlyAdded = true;
                }

                LeadActivity::query()->create([
                    'lead_id' => $recentDuplicate->id,
                    'type' => 'note',
                    'body' => "إعادة تسجيل اهتمام من نفس الرقم عبر ({$sourcePage}).",
                    'meta_json' => [
                        'project_id' => $projectId,
                        'budget_tier' => $data['budget_tier'] ?? null,
                        'calculator_budget_egp' => $calcBudget,
                        'email' => $cleanEmail,
                    ],
                ]);

                return [
                    'lead' => $recentDuplicate->fresh(['project', 'assignee']) ?? $recentDuplicate,
                    'is_duplicate' => true,
                    'email_newly_added' => $emailNewlyAdded,
                ];
            }

            $timeline = TargetTimeline::tryFrom((string) ($data['target_timeline'] ?? ''));
            $priority = match ($timeline) {
                TargetTimeline::Soon => LeadPriority::Hot,
                TargetTimeline::WithinYear => LeadPriority::Warm,
                default => LeadPriority::Warm,
            };

            $propertyType = PropertyType::tryFrom((string) ($data['property_type'] ?? '')) ?? PropertyType::Unspecified;

            $lead = Lead::query()->create([
                'project_id' => $projectId,
                'full_name' => mb_substr(trim((string) ($data['full_name'] ?? '')), 0, 150),
                'phone' => mb_substr($rawPhone, 0, 30),
                'phone_normalized' => $normalizedPhone,
                'email' => $cleanEmail,
                'preferred_city' => isset($data['preferred_city']) && trim((string) $data['preferred_city']) !== ''
                    ? mb_substr(trim((string) $data['preferred_city']), 0, 120)
                    : null,
                'budget_tier' => isset($data['budget_tier']) && trim((string) $data['budget_tier']) !== ''
                    ? mb_substr(trim((string) $data['budget_tier']), 0, 60)
                    : null,
                'calculator_budget_egp' => $calcBudget,
                'calculator_estimated_saving_egp' => $calcSaving,
                'property_type' => $propertyType,
                'target_timeline' => $timeline,
                'message' => isset($data['message']) && trim((string) $data['message']) !== ''
                    ? mb_substr(trim((string) $data['message']), 0, 2000)
                    : null,
                'source_page' => $sourcePage,
                'locale' => in_array(($data['locale'] ?? app()->getLocale()), ['ar', 'en'], true)
                    ? (string) ($data['locale'] ?? app()->getLocale())
                    : 'ar',
                'utm_source' => $this->cleanUtm($data['utm_source'] ?? null, 100),
                'utm_medium' => $this->cleanUtm($data['utm_medium'] ?? null, 100),
                'utm_campaign' => $this->cleanUtm($data['utm_campaign'] ?? null, 150),
                'utm_content' => $this->cleanUtm($data['utm_content'] ?? null, 150),
                'utm_term' => $this->cleanUtm($data['utm_term'] ?? null, 150),
                'referrer_url' => $this->cleanUtm($data['referrer_url'] ?? null, 500),
                'ip_address' => isset($data['ip_address']) ? mb_substr((string) $data['ip_address'], 0, 45) : null,
                'status' => LeadStatus::New,
                'priority' => $priority,
            ]);

            LeadActivity::query()->create([
                'lead_id' => $lead->id,
                'type' => 'created',
                'body' => "تم تسجيل اهتمام جديد عبر الموقع ({$sourcePage}).",
                'meta_json' => [
                    'locale' => $lead->locale,
                    'utm_campaign' => $lead->utm_campaign,
                    'project_id' => $projectId,
                    'has_email' => $cleanEmail !== null,
                ],
            ]);

            return ['lead' => $lead->load(['project', 'assignee']), 'is_duplicate' => false];
        });

        // Fire real-time dashboard notifications & fail-safe automated emails outside DB transaction
        /** @var Lead $lead */
        $lead = $result['lead'];
        if ($result['is_duplicate']) {
            $this->notifications->notifyDuplicateLeadActivity($lead, $sourcePage);
            if (! empty($result['email_newly_added'])) {
                $this->mailer->sendLeadWelcomeEmail($lead);
            }
        } else {
            $this->notifications->notifyNewLead($lead);
            $this->mailer->notifyAdminsOfNewLead($lead);
            $this->mailer->sendLeadWelcomeEmail($lead);
            $this->capi->sendLeadEvent(
                $lead,
                'Lead',
                isset($data['pixel_event_id']) && is_string($data['pixel_event_id']) ? $data['pixel_event_id'] : null
            );
        }

        return $result;
    }

    public function normalizePhone(string $phone): string
    {
        // Convert Arabic-Indic digits (٠-٩) to ASCII digits first
        $arabic = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $latin = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $cleaned = str_replace($arabic, $latin, $phone);
        $digits = preg_replace('/\D+/', '', $cleaned) ?? '';

        if (str_starts_with($digits, '0020')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '01') && strlen($digits) === 11) {
            $digits = '2'.$digits;
        }

        return mb_substr($digits, 0, 30);
    }

    private function cleanUtm(mixed $value, int $maxLength): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return mb_substr(trim($value), 0, $maxLength);
    }
}
