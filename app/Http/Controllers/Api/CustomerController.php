<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search'));

        return CustomerResource::collection(
            Customer::query()
                ->when($search !== '', fn ($q) => $q->whereAny(['name', 'suburb', 'phone'], 'like', "%{$search}%"))
                ->withCount('quotes')
                ->withSum(['quotes' => fn ($q) => $q->where('status', 'accepted')], 'total_cents')
                ->orderBy('name')
                ->paginate(25)
        );
    }

    public function store(Request $request)
    {
        return new CustomerResource(Customer::create($this->validated($request)));
    }

    public function show(Customer $customer)
    {
        return new CustomerResource($customer->load(['quotes' => fn ($q) => $q->with('business')->latest('number')])->loadCount('quotes'));
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($this->validated($request));

        return new CustomerResource($customer);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'street' => ['nullable', 'string', 'max:190'],
            'suburb' => ['nullable', 'string', 'max:120'],
        ], ['name.required' => 'Enter a name.', 'email.email' => 'That email address looks incomplete.']);
    }
}
