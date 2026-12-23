<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use App\Services\CustomerDecision;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The page a customer opens from their link. No sign-in: the long token is the key. */
class CustomerQuoteController
{
    public function show(string $token): View
    {
        return view('customer-quote', ['quote' => $this->find($token)]);
    }

    public function answer(Request $request, string $token, CustomerDecision $decision): RedirectResponse
    {
        $data = $request->validate([
            'answer' => ['required', 'in:accept,decline'],
            'name' => ['required', 'string', 'max:120'],
            'extras' => ['array'],
            'extras.*' => ['integer'],
        ], ['name.required' => 'Please enter your name.']);

        $quote = $this->find($token);

        $counted = $data['answer'] === 'accept'
            ? $decision->accept($quote, $data['name'], $data['extras'] ?? [])
            : $decision->decline($quote, $data['name']);

        return to_route('customer-quote', $token)
            ->with('message', $counted ? null : 'This quote had already been answered or has run out, so nothing was changed.');
    }

    private function find(string $token): Quote
    {
        return Quote::withoutGlobalScopes()
            ->with(['business', 'lines', 'customer' => fn ($q) => $q->withoutGlobalScopes()])
            ->where('public_token', $token)
            ->whereNotNull('sent_at')
            ->firstOrFail();
    }
}
