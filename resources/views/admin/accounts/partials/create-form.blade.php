<div class="offcanvas offcanvas-end" tabindex="-1" id="offcanvasAddUser" aria-labelledby="offcanvasAddUserLabel">
    <div class="offcanvas-header border-bottom">
        <h5 id="offcanvasAddUserLabel" class="offcanvas-title">{{ __('ui.add_new_account') }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('ui.close') }}"></button>
    </div>
    <div class="offcanvas-body">
        <form method="POST" id="addNewAccountForm">
            @csrf
            <input type="hidden" name="_method" value="POST" id="form_method">

            <input type="hidden" id="edit_mode" value="0">
            <input type="hidden" id="edit_id" name="edit_id">

            <div class="mb-3">
                <label for="account-name" class="form-label">{{ __('ui.account_name') }}</label>
                <input type="text" class="form-control" name="name" id="account-name" required>
            </div>

            <div class="mb-3">
                <label class="form-label">{{ __('ui.account_type') }}</label>
                <select name="create_account_sub_category_id" id="create_account_sub_category_id" class="form-select" required>
                    <option value="" disabled selected>{{ __('ui.select_account_type') }}</option>
                    @foreach ($accountSubCategories as $sub)
                        <option value="{{ $sub->id }}">{{ $sub->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label for="account-contact" class="form-label">{{ __('ui.contact') }}</label>
                <input type="text" class="form-control" id="account-contact" name="contact" placeholder="+9378400xxxxx" value="+93" required>
            </div>

            <div class="mb-3">
                <label for="account-address" class="form-label">{{ __('ui.address') }}</label>
                <textarea class="form-control" id="account-address" name="address" rows="3"></textarea>
            </div>

            <div class="mb-3">
                <label for="account-company" class="form-label">{{ __('ui.company') }}</label>
                <input type="text" class="form-control" id="account-company" name="company">
            </div>

            <div class="form-check form-switch mb-4">
                <input type="checkbox" class="form-check-input" id="createLoginAccount" name="create_login_account" checked>
                <label class="form-check-label" for="createLoginAccount">{{ __('ui.create_login_account_question') }}</label>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-check-circle me-1"></i> {{ __('ui.submit') }}
                </button>
                <button type="reset" class="btn btn-outline-secondary w-100" data-bs-dismiss="offcanvas">
                    <i class="bi bi-x-circle me-1"></i> {{ __('ui.cancel') }}
                </button>
            </div>
        </form>
    </div>
</div>
