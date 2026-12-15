<?php

namespace App\Modules\Users\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get();

        return view('users::addresses.index', compact('addresses'));
    }

    public function create()
    {
        return view('users::addresses.create', ['address' => null]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedAddress($request);
        $makeDefault = $request->boolean('is_default');
        unset($data['is_default']);

        DB::transaction(function () use ($request, $data, $makeDefault) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $hasDefault = $user->addresses()->where('is_default', true)->exists();
            $shouldBeDefault = $makeDefault || ! $hasDefault;

            if ($shouldBeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            $user->addresses()->create($data + ['is_default' => $shouldBeDefault]);
        });

        return redirect()->route('account.addresses.index')->with('success', 'Address added.');
    }

    public function edit(Request $request, int $address)
    {
        $address = $request->user()->addresses()->findOrFail($address);

        return view('users::addresses.edit', compact('address'));
    }

    public function update(Request $request, int $address)
    {
        $data = $this->validatedAddress($request);
        $makeDefault = $request->boolean('is_default');
        unset($data['is_default']);

        DB::transaction(function () use ($request, $address, $data, $makeDefault) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $address = $user->addresses()->lockForUpdate()->findOrFail($address);
            $otherDefaultExists = $user->addresses()
                ->where('is_default', true)
                ->where('id', '!=', $address->id)
                ->exists();
            $shouldBeDefault = $makeDefault || $address->is_default || ! $otherDefaultExists;

            if ($shouldBeDefault) {
                $user->addresses()
                    ->where('id', '!=', $address->id)
                    ->update(['is_default' => false]);
            }

            $address->update($data + ['is_default' => $shouldBeDefault]);
        });

        return redirect()->route('account.addresses.index')->with('success', 'Address updated.');
    }

    public function setDefault(Request $request, int $address)
    {
        DB::transaction(function () use ($request, $address) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $address = $user->addresses()->lockForUpdate()->findOrFail($address);

            $user->addresses()
                ->where('id', '!=', $address->id)
                ->update(['is_default' => false]);
            $address->update(['is_default' => true]);
        });

        return redirect()->route('account.addresses.index')->with('success', 'Default address updated.');
    }

    public function destroy(Request $request, int $address)
    {
        DB::transaction(function () use ($request, $address) {
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $user->addresses()->lockForUpdate()->findOrFail($address)->delete();

            $hasDefault = $user->addresses()->where('is_default', true)->exists();
            if (! $hasDefault) {
                $replacement = $user->addresses()->orderByDesc('id')->first();
                if ($replacement) {
                    $replacement->update(['is_default' => true]);
                }
            }
        });

        return redirect()->route('account.addresses.index')->with('success', 'Address deleted.');
    }

    private function validatedAddress(Request $request): array
    {
        return $request->validate([
            'recipient' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'street' => ['required', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'province' => ['required', 'string', 'max:255'],
            'region' => ['nullable', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'is_default' => ['sometimes', 'boolean'],
        ]);
    }
}
