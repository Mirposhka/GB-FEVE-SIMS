@extends('layouts.admin')

@section('title', 'Stock Management')
@section('content-header', 'Stock Management')

@section('content-actions')
    <a href="{{ route('stock.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> Add New Stock</a>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('plugins/sweetalert2/sweetalert2.min.css') }}">
@endsection

@section('content')
<div class="card product-list">
    <div class="card-body">
        <table class="table table-bordered table-hover">
            <thead class="thead-dark">
                <tr>
                    <th>Stock ID</th>
                    <th>Product ID</th>
                    <th>Name</th>
                    <th>Supplier</th>
                    <th>Cost</th>
                    <th>Selling Price</th>
                    <th>Quantity</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($stocks as $stock)
                    <tr>
                        <td>{{$stock->id}}</td>
                        <td>{{ $stock->product_id }}</td>
                        <td>{{ $stock->product->name }}</td> 
                        <td>{{ $stock->supplier->supplier_name ?? 'No Supplier' }}</td>
                        <td>{{ number_format($stock->cost, 2) }}</td>
                        <td>{{ number_format($stock->selling_price, 2) }}</td>
                        <td>{{ $stock->quantity }}</td>
                        <td>
                            <span class="badge badge-{{ $stock->status ? 'success' : 'danger' }}">
                                {{ $stock->status ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>{{ $stock->created_at->format('Y-m-d') }}</td>
                        <td>
                        <a href="{{ route('stocks.edit', $stock->id) }}" class="btn btn-primary"><i class="fas fa-edit"></i></a>

                            <button class="btn btn-danger btn-delete" data-url="{{route('stock.destroy', $stock)}}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('js')
    <script src="{{ asset('plugins/sweetalert2/sweetalert2.min.js') }}"></script>
    <script>
        $(document).ready(function () {
            $(document).on('click', '.btn-delete', function () {
                const $this = $(this);
                const swalWithBootstrapButtons = Swal.mixin({
                    customClass: {
                        confirmButton: 'btn btn-success',
                        cancelButton: 'btn btn-danger'
                    },
                    buttonsStyling: false
                })

                swalWithBootstrapButtons.fire({
                    title: 'Are you sure?',
                    text: "Do you really want to delete this stock?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'No',
                    reverseButtons: true
                }).then((result) => {
                    if (result.value) {
                        $.post($this.data('url'), {_method: 'DELETE', _token: '{{csrf_token()}}'}, function (res) {
                            $this.closest('tr').fadeOut(500, function () {
                                $(this).remove();
                            })
                        })
                    }
                })
            });
        });
    </script>
@endsection
