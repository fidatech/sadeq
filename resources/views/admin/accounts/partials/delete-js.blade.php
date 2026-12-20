{{-- Deleting an account: first ask; if it still has transactions, the server asks for an admin's approval
     (409 with the count), and only a second, explicit "approve" deletes the account with its transactions. --}}
<script>
    window.erpDeleteAccount = function (url, onDone) {
        const send = (approve) => $.ajax({
            url: url,
            method: 'POST',
            data: { _token: '{{ csrf_token() }}', _method: 'DELETE', approve_transactions: approve ? 1 : 0 },
        });
        const fail = (xhr) => Swal.fire({ icon: 'error', title: @json(__('ui.error')), text: xhr.responseJSON?.message || @json(__('ui.something_went_wrong')) });
        const ok = (res) => Swal.fire({ icon: 'success', title: @json(__('ui.deleted')), text: res?.message || '', timer: 1500, showConfirmButton: false }).then(() => onDone && onDone());

        Swal.fire({
            title: @json(__('ui.are_you_sure')),
            text: @json(__('ui.delete_account_warning')),
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            confirmButtonText: @json(__('ui.delete')),
            cancelButtonText: @json(__('ui.cancel')),
        }).then((r) => {
            if (!r.isConfirmed) return;
            send(false).done(ok).fail((xhr) => {
                if (xhr.status !== 409 || !xhr.responseJSON?.needs_approval) return fail(xhr);
                Swal.fire({
                    title: @json(__('ui.admin_approval')),
                    text: xhr.responseJSON.message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: @json(__('ui.approve_delete')),
                    cancelButtonText: @json(__('ui.cancel')),
                    focusCancel: true,
                }).then((r2) => { if (r2.isConfirmed) send(true).done(ok).fail(fail); });
            });
        });
    };
</script>
