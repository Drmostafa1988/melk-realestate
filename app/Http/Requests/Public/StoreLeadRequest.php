<?php

declare(strict_types=1);

namespace App\Http\Requests\Public;

use App\Enums\PropertyType;
use App\Enums\TargetTimeline;
use App\Services\TurnstileService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'min:8', 'max:30', 'regex:/^[\d٠-٩+\s\-\(\)]+$/u'],
            'email' => ['nullable', 'email:rfc', 'max:150'],
            'preferred_city' => ['nullable', 'string', 'max:120'],
            'budget_tier' => ['nullable', 'string', 'max:60'],
            'calculator_budget_egp' => ['nullable', 'integer', 'min:100000', 'max:50000000'],
            'property_type' => ['nullable', Rule::enum(PropertyType::class)],
            'target_timeline' => ['nullable', Rule::enum(TargetTimeline::class)],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'message' => ['nullable', 'string', 'max:2000'],
            'source_page' => ['nullable', 'string', Rule::in(['hero', 'landing_form', 'popup', 'project_page', 'contact', 'calculator', 'transparency_section', 'transparency_popup'])],
            'locale' => ['nullable', 'string', Rule::in(['ar', 'en'])],
            'utm_source' => ['nullable', 'string', 'max:100'],
            'utm_medium' => ['nullable', 'string', 'max:100'],
            'utm_campaign' => ['nullable', 'string', 'max:150'],
            'utm_content' => ['nullable', 'string', 'max:150'],
            'utm_term' => ['nullable', 'string', 'max:150'],
            'pixel_event_id' => ['nullable', 'string', 'max:80'],
            // Invisible Honeypot field — bots fill it, humans leave it blank
            'website_url' => ['nullable', 'max:0'],
            'cf-turnstile-response' => ['nullable', 'string'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $isEn = ($this->input('locale') ?: app()->getLocale()) === 'en';

        return [
            'full_name.required' => $isEn ? 'Please enter your full name.' : 'يرجى كتابة الاسم بالكامل.',
            'phone.required' => $isEn ? 'Please enter your mobile / WhatsApp number.' : 'يرجى إدخال رقم الموبايل أو الواتساب.',
            'phone.regex' => $isEn ? 'Please enter a valid phone number.' : 'يرجى إدخال رقم هاتف صحيح.',
            'email.email' => $isEn ? 'Please enter a valid email address.' : 'يرجى إدخال بريد إلكتروني صحيح.',
            'website_url.max' => $isEn ? 'Invalid submission.' : 'طلب غير صالح.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            /** @var TurnstileService $turnstile */
            $turnstile = app(TurnstileService::class);
            if ($turnstile->isEnabled()) {
                $ok = $turnstile->verify(
                    $this->input('cf-turnstile-response'),
                    $this->ip()
                );
                if (! $ok) {
                    $isEn = ($this->input('locale') ?: app()->getLocale()) === 'en';
                    $v->errors()->add(
                        'cf-turnstile-response',
                        $isEn ? 'Security verification failed. Please try again.' : 'فشل التحقق الأمني، يرجى المحاولة مرة أخرى.'
                    );
                }
            }
        });
    }
}
