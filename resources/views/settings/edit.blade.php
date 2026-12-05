@extends('layouts.admin')

@section('title', 'Settings')
@section('content-header', 'Settings')

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('settings.store') }}" method="POST">
            @csrf

            <div class="form-row">
                <div class="form-group col-md-6">
                    <label for="app_name">Store / App Name</label>
                    <input type="text" name="app_name" class="form-control @error('app_name') is-invalid @enderror" id="app_name" placeholder="Store name" value="{{ old('app_name', config('settings.app_name', config('app.name'))) }}" required>
                    @error('app_name')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <div class="form-group col-md-3">
                    <label for="currency_symbol">Currency Symbol</label>
                    <input type="text" name="currency_symbol" class="form-control @error('currency_symbol') is-invalid @enderror" id="currency_symbol" placeholder="₱" value="{{ old('currency_symbol', config('settings.currency_symbol', '₱')) }}" maxlength="10" required>
                    @error('currency_symbol')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>

                <div class="form-group col-md-3">
                    <label for="warning_quantity">Low-Stock Threshold</label>
                    <input type="number" min="0" step="1" name="warning_quantity" class="form-control @error('warning_quantity') is-invalid @enderror" id="warning_quantity" placeholder="10" value="{{ old('warning_quantity', config('settings.warning_quantity', 10)) }}">
                    @error('warning_quantity')
                    <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                    @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="app_description">Description</label>
                <textarea name="app_description" rows="3" class="form-control @error('app_description') is-invalid @enderror" id="app_description" placeholder="Optional store description">{{ old('app_description', config('settings.app_description')) }}</textarea>
                @error('app_description')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
                @enderror
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-primary">Save Settings</button>
            </div>
        </form>
    </div>
</div>
@endsection
