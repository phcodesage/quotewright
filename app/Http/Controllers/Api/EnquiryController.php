<?php

namespace App\Http\Controllers\Api;

use App\Enums\EnquiryStatus;
use App\Http\Resources\EnquiryResource;
use App\Models\Customer;
use App\Models\Enquiry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EnquiryController
{
    public function index()
    {
        return EnquiryResource::collection(
            Enquiry::with('customer')->where('status', EnquiryStatus::New)->oldest()->paginate(25)
        );
    }

    /** Takes a call down in one go: the customer's name and number, and what they want. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_phone' => ['nullable', 'string', 'max:40'],
            'suburb' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:120'],
            'details' => ['nullable', 'string', 'max:2000'],
            'source' => ['required', 'in:phone,website,referral'],
        ], ['customer_name.required' => 'Enter a name.', 'title.required' => 'Say what they need.']);

        // Looked up before the transaction, not in it. On PHP 8.3 SQLite refuses a
        // transaction that reads and then writes while someone else is writing.
        $known = ['name' => $data['customer_name'], 'phone' => $data['customer_phone'] ?? null];
        $customer = Customer::where($known)->first();

        $enquiry = DB::transaction(function () use ($data, $known, $customer) {
            $customer ??= Customer::create([...$known, 'suburb' => $data['suburb'] ?? null]);

            return $customer->enquiries()->create([
                'title' => $data['title'],
                'details' => $data['details'] ?? null,
                'source' => $data['source'],
            ]);
        });

        return new EnquiryResource($enquiry->load('customer'));
    }

    public function show(Enquiry $enquiry)
    {
        return new EnquiryResource($enquiry->load('customer'));
    }

    public function close(Enquiry $enquiry)
    {
        $enquiry->update(['status' => EnquiryStatus::Closed]);

        return new EnquiryResource($enquiry->load('customer'));
    }
}
