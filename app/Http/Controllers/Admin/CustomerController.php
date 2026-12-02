<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query()->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $customers = $query->withCount(['packageBookings', 'transferBookings'])->paginate(20)->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(Customer $customer)
    {
        $customer->loadCount(['packageBookings', 'transferBookings']);
        $packageBookings = $customer->packageBookings()->with('package')->latest()->limit(10)->get();
        $transferBookings = $customer->transferBookings()->with('transferRoute')->latest()->limit(10)->get();

        return view('admin.customers.show', compact('customer', 'packageBookings', 'transferBookings'));
    }
}
