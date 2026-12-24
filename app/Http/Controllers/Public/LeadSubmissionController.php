<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Actions\Leads\CaptureLeadAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreLeadRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

final class LeadSubmissionController extends Controller
{
    public function __construct(
        private readonly CaptureLeadAction $captureLead
    ) {}

    public function store(StoreLeadRequest $request): JsonResponse|RedirectResponse
    {
        $payload = array_merge($request->validated(), [
            'ip_address' => $request->ip(),
            'referrer_url' => $request->headers->get('referer'),
        ]);

        $result = $this->captureLead->execute($payload);
        $locale = ($payload['locale'] ?? app()->getLocale()) === 'en' ? 'en' : 'ar';

        $message = $locale === 'en'
            ? 'Thank you! Your interest has been registered and our team will contact you shortly.'
            : 'تم تسجيل اهتمامك بنجاح! سيتواصل معك فريق مِلك قريباً بكل التفاصيل.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => $message,
                'is_duplicate' => $result['is_duplicate'],
            ], 201);
        }

        return back()->with('lead_success', $message);
    }
}
