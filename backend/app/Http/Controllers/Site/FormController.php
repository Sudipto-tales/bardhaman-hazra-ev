<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\CallbackRequest;
use App\Http\Requests\Site\ContactRequest;
use App\Http\Requests\Site\ContestEntryRequest;
use App\Http\Requests\Site\DealerEnquiryRequest;
use App\Http\Requests\Site\EnquiryRequest;
use App\Http\Requests\Site\JobApplicationRequest;
use App\Http\Requests\Site\LeadRequest;
use App\Http\Requests\Site\NewsletterRequest;
use App\Http\Requests\Site\ServiceRequestRequest;
use App\Models\ContactMessage;
use App\Models\ContestEntry;
use App\Models\DealerEnquiry;
use App\Models\Enquiry;
use App\Models\JobApplication;
use App\Models\NewsletterSubscriber;
use App\Models\Product;
use App\Models\ServiceRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;

/**
 * Public website forms (Step 16b; applications + contest entries 16c-3). Contract: html/website/API-INTEGRATION.md.
 * Sent by Hazra.send() (public/scripts/chrome.js) with Accept: application/json → errors are JSON 422 / 429.
 */
class FormController extends Controller
{
    public function enquiry(EnquiryRequest $request): JsonResponse
    {
        $data = $request->validated();
        Enquiry::create([
            'name' => $data['name'],
            'phone' => $data['mobile'],
            'city' => $data['city'],
            'pin' => $data['pin'] ?? null,
            'model' => $data['model_id'] ?? null,
            'product_id' => filled($data['model_id'] ?? null) ? Product::where('slug', $data['model_id'])->value('id') : null,
            'variant' => $data['variant'] ?? null,
            'interest' => $data['interest'] ?? null,
            'source' => 'website',
            ...$request->meta(),
        ]);

        return response()->json((object) []);
    }

    public function lead(LeadRequest $request): JsonResponse
    {
        $data = $request->validated();
        Enquiry::create([
            'name' => $data['name'],
            'phone' => $data['mobile'],
            'city' => $data['city'],
            'interest' => $data['interest'] ?? null,
            'source' => 'popup',
            ...$request->meta(),
        ]);

        return response()->json((object) []);
    }

    public function contact(ContactRequest $request): JsonResponse
    {
        $data = $request->validated();
        ContactMessage::create([
            ...Arr::only($data, ['name', 'email', 'department', 'subject', 'message']),
            'phone' => $data['mobile'],
            ...$request->meta(),
        ]);

        return response()->json((object) []);
    }

    public function dealer(DealerEnquiryRequest $request): JsonResponse
    {
        $data = $request->validated();
        DealerEnquiry::create([
            ...Arr::except($data, ['mobile', 'consent']),
            'phone' => $data['mobile'],
            ...$request->meta(),
        ]);

        return response()->json((object) []);
    }

    public function service(ServiceRequestRequest $request): JsonResponse
    {
        $data = $request->validated();
        $row = ServiceRequest::create([
            'type' => 'service',
            ...Arr::only($data, ['name', 'model', 'category', 'centre', 'issue']),
            'vin' => strtoupper($data['vin']),
            'phone' => $data['mobile'],
            'attachment_path' => $request->file('attachment')?->store('service-requests', 'local'),
            ...$request->meta(),
        ]);

        return response()->json(['reference' => $row->reference]);
    }

    public function callback(CallbackRequest $request): JsonResponse
    {
        $data = $request->validated();
        ServiceRequest::create([
            'type' => 'callback',
            'name' => $data['name'],
            'phone' => $data['mobile'],
            'topic' => $data['topic'] ?? null,
            'preferred_time' => $data['when'] ?? null,
            ...$request->meta(),
        ]);

        return response()->json((object) []);
    }

    public function newsletter(NewsletterRequest $request): JsonResponse
    {
        $data = $request->validated();
        NewsletterSubscriber::firstOrCreate(
            ['email' => strtolower($data['email'])],
            ['source' => $data['source'] ?? null, 'ip' => $request->ip()],
        );

        return response()->json((object) []);
    }

    public function application(JobApplicationRequest $request): JsonResponse
    {
        $data = $request->validated();
        JobApplication::create([
            ...Arr::only($data, ['position', 'name', 'city', 'experience', 'notice', 'note']),
            'email' => strtolower($data['email']),
            'phone' => $data['mobile'],
            'profile_url' => $data['profile_url'] ?? null,
            'resume_path' => $request->file('resume')->store('job-applications', 'local'),
            ...$request->meta(),
        ]);

        return response()->json((object) []);
    }

    public function contestEntry(ContestEntryRequest $request): JsonResponse
    {
        $data = $request->validated();
        ContestEntry::create([
            ...Arr::only($data, ['contest', 'name', 'city', 'post_url', 'handle', 'owner', 'story']),
            'email' => strtolower($data['email']),
            'phone' => $data['mobile'],
            ...$request->meta(),
        ]);

        return response()->json((object) []);
    }
}
