<div class="d-flex justify-content-center align-items-center gap-2">

    {{-- EDIT BUTTON --}}
    <button
        type="button"
        class="btn btn-sm btn-outline-primary btn-edit"
        data-id="{{ $row->id }}"
        data-account-id="{{ $row->account_id }}"
        data-currency-id="{{ $row->currency_id }}"
        data-transaction-type="{{ $row->transaction_type }}"
        data-amount="{{ $row->amount }}"
        data-note="{{ $row->note }}"
        title="Edit Transaction"
    >
        <i class="bi bi-pencil-square"></i>
    </button>

    {{-- DELETE BUTTON --}}
    <button
        type="button"
        class="btn btn-sm btn-outline-danger btn-delete"
        data-id="{{ $row->id }}"
        title="Delete Transaction"
    >
        <i class="bi bi-trash"></i>
    </button>

</div>
