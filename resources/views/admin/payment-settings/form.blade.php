@extends('admin.layout')

@section('title', $title)

@section('content')
    <div class="page-heading">
        <div><h1>{{ $title }}</h1></div>
        <a class="btn btn-outline-secondary" href="{{ route('admin.payment-settings.index') }}">Back to payment methods</a>
    </div>
    <form class="panel p-4" method="POST" action="{{ $action }}" enctype="multipart/form-data" style="max-width: 760px">
        @csrf
        @if ($method !== 'POST')
            @method($method)
        @endif
        <div class="mb-3">
            <label class="form-label" for="name">Payment method name</label>
            <input class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $paymentSetting->name ?: $paymentSetting->bank_name) }}" required maxlength="100">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="type">Payment type</label>
            <select class="form-select @error('type') is-invalid @enderror" id="type" name="type" required>
                @foreach ([
                    'bank_transfer' => 'Bank transfer',
                    'e_wallet' => 'E-wallet',
                    'qris' => 'QRIS',
                    'other' => 'Other',
                ] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $paymentSetting->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <div class="form-text">Choose the payment channel. Uploading a QR image does not make the method QRIS.</div>
            @error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        @php($selectedCurrencies = old('currencies', $selectedCurrencies))
        <div class="mb-3">
            <span class="form-label d-block">Currencies accepted</span>
            <div class="d-flex flex-wrap gap-3">
                @foreach ($currencyOptions as $value => $label)
                    <div class="form-check">
                        <input class="form-check-input" id="currency-{{ $value }}" name="currencies[]" type="checkbox" value="{{ $value }}" @checked(is_array($selectedCurrencies) && in_array($value, $selectedCurrencies, true))>
                        <label class="form-check-label" for="currency-{{ $value }}">{{ $label }}</label>
                    </div>
                @endforeach
            </div>
            @error('currencies')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            @error('currencies.*')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            <div class="form-text">Select every currency this payment method accepts. QRIS is IDR-only.</div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="logo">Payment provider logo</label>
            <input class="form-control @error('logo') is-invalid @enderror" id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp" data-preserve-image-format>
            <div class="form-text">Optional. PNG, JPG, or WEBP, up to 2 MB. This logo appears in the checkout payment selector and store footer.</div>
            @error('logo')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if ($paymentSetting->logo_path)
                <img class="mt-3 rounded border" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($paymentSetting->logo_path) }}" alt="Current payment provider logo" style="height: 56px; max-width: 120px; object-fit: contain; width: auto">
            @endif
        </div>
        <div class="mb-3">
            <label class="form-label" for="account_name">Account holder</label>
            <input class="form-control @error('account_name') is-invalid @enderror" id="account_name" name="account_name" value="{{ old('account_name', $paymentSetting->account_name) }}" maxlength="255">
            @error('account_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="account_number">Payment to (account number, email, or ID)</label>
            <input class="form-control @error('account_number') is-invalid @enderror" id="account_number" name="account_number" value="{{ old('account_number', $paymentSetting->account_number) }}" maxlength="100">
            @error('account_number')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label class="form-label" for="qr_code">QR payment image</label>
            <input class="form-control @error('qr_code') is-invalid @enderror" id="qr_code" name="qr_code" type="file" accept="image/png,image/jpeg,image/webp" data-preserve-image-format>
            <div class="form-text">Optional. Use a static QR image for manual payments. PNG, JPG, or WEBP, up to 4 MB.</div>
            @error('qr_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if ($paymentSetting->qr_code_path)
                <img class="mt-3 rounded border" src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($paymentSetting->qr_code_path) }}" alt="Current payment QR code" style="display: block; height: auto; max-height: 180px; max-width: 100%; object-fit: contain; width: auto">
                <div class="form-check mt-2">
                    <input class="form-check-input" id="remove_qr_code" name="remove_qr_code" type="checkbox" value="1" @checked(old('remove_qr_code'))>
                    <label class="form-check-label" for="remove_qr_code">Remove current QR image from this payment method</label>
                </div>
                <div class="form-text">Existing orders keep their saved QR instructions.</div>
            @endif
        </div>
        <div class="mb-3">
            <label class="form-label" for="instructions">Payment instructions</label>
            <textarea class="form-control @error('instructions') is-invalid @enderror" id="instructions" name="instructions" rows="4" maxlength="2000">{{ old('instructions', $paymentSetting->instructions) }}</textarea>
            @error('instructions')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <input type="hidden" name="is_active_present" value="1">
        <div class="form-check mb-4">
            <input class="form-check-input" id="is_active" name="is_active" type="checkbox" value="1" @checked(old('is_active', $paymentSetting->is_active))>
            <label class="form-check-label" for="is_active">Available to customers at checkout</label>
        </div>
        <button class="btn btn-accent" type="submit">Save payment method</button>
    </form>
@endsection
