<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Lead;
use App\Support\Sql;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim($request->string('q')->toString());

        return view('pages.admin.customer-index', [
            'customers' => Customer::query()->when($term !== '', function ($query) use ($term) {
                $pattern = Sql::likePattern($term);
                $query->where(fn ($q) => $q->where('name', 'like', $pattern)
                    ->orWhere('organisation_name', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('phone', 'like', $pattern));
            })->withCount(['leads', 'documents'])->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function show(Customer $customer): View
    {
        return view('pages.admin.customer-show', [
            'customer' => $customer,
            'leads' => $customer->leads()->with('service')->latest()->get(),
            'documents' => $customer->documents()->withSum('receipts as paid_cents', 'total_cents')->latest()->get(),
            'invoices' => $customer->documents()->where('type', 'invoice')->withSum('receipts as paid_cents', 'total_cents')->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $customer = Customer::create($this->validated($request));

        return to_route('admin.customers.show', $customer)->with('status', 'Customer created.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($this->validated($request));

        return back()->with('status', 'Customer updated.');
    }

    public function linkLead(Request $request, Lead $lead): RedirectResponse
    {
        $data = $request->validate(['customer_id' => ['nullable', 'exists:customers,id']]);
        $customer = isset($data['customer_id'])
            ? Customer::findOrFail((int) $data['customer_id'])
            : ($lead->customer ?? Customer::create([
                'name' => $lead->name,
                'organisation_name' => $lead->organisation_name,
                'email' => $lead->email,
                'phone' => $lead->phone,
            ]));
        $lead->update(['customer_id' => $customer->id]);

        return to_route('admin.customers.show', $customer)->with('status', 'Enquiry linked to customer.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'organisation_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'billing_address' => ['nullable', 'string', 'max:1000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
