require('./bootstrap');

import React from 'react';
import ReactDOM from 'react-dom';
import Cart from './components/Cart';

const cartEl = document.getElementById('cart');
if (cartEl) {
    ReactDOM.render(<Cart />, cartEl);
}

// Shared destructive delete handler for all CRUD index tables
$(document).on('click', '.btn-delete', function () {
    const $btn = $(this);
    const url = $btn.data('url');
    const label = $btn.data('label') || 'this item';

    const confirmDialog = window.Swal.mixin({
        customClass: {
            confirmButton: 'btn btn-danger ml-2',
            cancelButton: 'btn btn-outline-secondary',
        },
        buttonsStyling: false,
    });

    confirmDialog.fire({
        title: `Delete ${label}?`,
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Delete',
        cancelButtonText: 'Cancel',
        reverseButtons: true,
    }).then((result) => {
        if (!result.value) {
            return;
        }

        $btn.prop('disabled', true);

        window.axios
            .delete(url)
            .then(() => {
                $btn.closest('tr').fadeOut(250, function () {
                    $(this).remove();
                });
            })
            .catch((err) => {
                $btn.prop('disabled', false);
                const message =
                    (err.response && err.response.data && err.response.data.message) ||
                    `Unable to delete ${label}. Please try again.`;
                window.Swal.fire('Cannot Delete', message, 'error');
            });
    });
});
