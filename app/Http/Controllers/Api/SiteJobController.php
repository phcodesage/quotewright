<?php

namespace App\Http\Controllers\Api;

use App\Enums\JobStatus;
use App\Http\Resources\SiteJobResource;
use App\Models\SiteJob;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SiteJobController
{
    public function index(Request $request)
    {
        $data = $request->validate(['week' => ['nullable', 'date_format:Y-m-d']]);
        $business = $request->user()->business;

        $monday = (isset($data['week'])
            ? CarbonImmutable::parse($data['week'], $business->timezone)
            : $business->today())->startOfWeek();

        return SiteJobResource::collection(
            SiteJob::with('customer', 'quote')
                ->where('starts_at', '>=', $monday->utc())
                ->where('starts_at', '<', $monday->addWeek()->utc())
                ->orderBy('starts_at')
                ->get()
        )->additional(['meta' => [
            'monday' => $monday->toDateString(),
            'to_book' => SiteJobResource::collection(
                SiteJob::with('customer', 'quote')->where('status', JobStatus::ToBook)->oldest()->get()
            ),
        ]]);
    }

    public function update(Request $request, SiteJob $job)
    {
        $data = $request->validate([
            'status' => ['sometimes', Rule::enum(JobStatus::class)],
            'starts_at_local' => ['sometimes', 'nullable', 'date_format:Y-m-d\TH:i'],
            'crew' => ['sometimes', 'nullable', 'string', 'max:120'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        if (array_key_exists('starts_at_local', $data)) {
            // The form sends the time on the wall at the business; keep it in UTC.
            $job->starts_at = $data['starts_at_local']
                ? CarbonImmutable::parse($data['starts_at_local'], $request->user()->business->timezone)->utc()
                : null;
            $job->status = match (true) {
                $job->starts_at === null => JobStatus::ToBook,
                $job->status === JobStatus::ToBook => JobStatus::Booked,
                default => $job->status,
            };
            unset($data['starts_at_local']);
        }

        $job->fill($data);

        abort_if(
            $job->starts_at === null && $job->status !== JobStatus::ToBook,
            422,
            'Give the job a day and time first.',
        );

        $job->save();

        return new SiteJobResource($job->load('customer', 'quote'));
    }
}
