@extends('layouts.admin')

@section('title', 'Supplier Management')
@section('content-header', 'Supplier Management')

@section('content-actions')
    <a href="{{ route('supplier.create') }}" class="btn btn-success"><i class="fas fa-plus"></i> Add New Supplier</a>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ asset('plugins/sweetalert2/sweetalert2.min.css') }}">
@endsection

@section('content')
<div class="card supplier-list">
    <div class="card-body">
        <table class="table table-bordered table-hover">
            <thead class="thead-dark">
                <tr>
                    <th>Supplier ID</th>
                    <th>Supplier Name</th>
                    <th>Address</th>
                    <th>Contact Info</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($suppliers as $supplier)
                    <tr>
                        <td>{{ $supplier->id }}</td>
                        <td>{{ $supplier->supplier_name }}</td>
                        <td>{{ $supplier->address }}</td>
                        <td>{{ $supplier->contact }}</td>
                        <td>
                            <span class="badge badge-{{ $supplier->status ? 'success' : 'danger' }}">
                                {{ $supplier->status ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>{{ $supplier->created_at->format('Y-m-d') }}</td>
                        <td>
                            <a href="{{ route('supplier.edit', $supplier->id) }}" class="btn btn-primary">
                                <i class="fas fa-edit"></i>
                            </a>
                            <button class="btn btn-danger btn-delete" data-url="{{ route('supplier.destroy', $supplier->id) }}">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $suppliers->links() }} <!-- Pagination links -->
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
                });

                swalWithBootstrapButtons.fire({
                    title: 'Are you sure?',
                    text: "Do you really want to delete this supplier?",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete it!',
                    cancelButtonText: 'No',
                    reverseButtons: true
                }).then((result) => {
                    if (result.value) {
                        $.post($this.data('url'), {
                            _method: 'DELETE',
                            _token: '{{ csrf_token() }}'
                        }, function (response) {
                            $this.closest('tr').fadeOut(500, function () {
                                $(this).remove();
                            });
                            Swal.fire(
                                'Deleted!',
                                'The supplier has been deleted.',
                                'success'
                            );
                        }).fail(function () {
                            Swal.fire(
                                'Error!',
                                'Unable to delete supplier. Please try again.',
                                'error'
                            );
                        });
                    }
                });
            });
        });
    </script>
@endsection
