<div class="d-flex gap-2">

    {{-- EDIT BUTTON --}}
    <button
        class="btn btn-sm btn-warning btn-edit"
        data-id="{{ $id }}"
        title="Edit Material"
    >
        <i class="bi bi-pencil-square"></i>
    </button>

    {{-- DELETE BUTTON --}}
    <button
        class="btn btn-sm btn-danger btn-delete"
        data-id="{{ $id }}"
        title="Delete Material"
    >
        <i class="bi bi-trash"></i>
    </button>

</div>
