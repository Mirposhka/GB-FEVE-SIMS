@extends('layouts.admin')

@section('title', 'Sales')

@section('content')
    <div id="cart"></div>
@endsection

@push('scripts')
    <script src="{{ mix('js/app.js') }}"></script>
@endpush