<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.addresses.index', ['addresses' => $request->user()->addresses()->orderByDesc('is_default')->latest('id')->get()]);
    }

    public function create(): View
    {
        return view('account.addresses.form', ['address' => new Address(['country' => 'TZ'])]);
    }

    public function store(StoreAddressRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user) {
            $makeDefault = $request->boolean('is_default') || $user->addresses()->doesntExist();

            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create($request->safe()->except('is_default') + ['is_default' => $makeDefault]);
        });

        return redirect()->route('account.addresses.index')->with('status', __('Address saved.'));
    }

    public function edit(Address $address): View
    {
        Gate::authorize('update', $address);

        return view('account.addresses.form', ['address' => $address]);
    }

    public function update(StoreAddressRequest $request, Address $address): RedirectResponse
    {
        Gate::authorize('update', $address);

        DB::transaction(function () use ($request, $address) {
            if ($request->boolean('is_default')) {
                $request->user()->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->update($request->safe()->except('is_default') + ['is_default' => $request->boolean('is_default') || $address->is_default]);
        });

        return redirect()->route('account.addresses.index')->with('status', __('Address updated.'));
    }

    public function destroy(Request $request, Address $address): RedirectResponse
    {
        Gate::authorize('delete', $address);

        DB::transaction(function () use ($request, $address) {
            $wasDefault = $address->is_default;
            $address->delete();

            if ($wasDefault) {
                $request->user()->addresses()->latest('id')->first()?->update(['is_default' => true]);
            }
        });

        return redirect()->route('account.addresses.index')->with('status', __('Address removed.'));
    }
}
