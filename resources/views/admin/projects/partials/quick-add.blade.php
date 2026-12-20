{{--
    Add a payment (وصولي) or an expense to any project, from outside its page.
    Needs $projects, $safes and $currencies. Saves through the project's own routes, so the books,
    totals and the app are exactly as when it is added on the project page.
--}}
@php($qaProjects = $projects->where('status', '!=', 'completed'))
<div class="modal fade" id="quickPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="quickPaymentForm">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('ui.add_payment') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label">{{ __('ui.project') }}</label>
                    <select class="form-select qa-project" name="__project" required>
                        <option value="">—</option>
                        @foreach ($qaProjects as $p)
                            <option value="{{ $p->id }}" data-client="{{ $p->client_account_id }}" data-currency="{{ $p->currency_id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <input type="hidden" name="client_account_id">
                <input type="hidden" name="currency_id">
                <div class="mb-2">
                    <label class="form-label">{{ __('ui.amount') }} <span class="qa-code text-muted"></span></label>
                    <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('ui.received_in') }}</label>
                    <select class="form-select" name="received_in_account_id">
                        @foreach ($safes as $s)
                            <option value="{{ $s->id }}">[{{ $s->code }}] {{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('ui.payment_date') }}</label>
                    <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" class="form-control" name="payment_date" value="{{ input_date(now()) }}" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('ui.note') }}</label>
                    <textarea class="form-control" name="note" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="quickExpenseModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" id="quickExpenseForm">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('ui.add_expense') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label">{{ __('ui.project') }}</label>
                    <select class="form-select qa-project" name="__project" required>
                        <option value="">—</option>
                        @foreach ($qaProjects as $p)
                            <option value="{{ $p->id }}" data-client="{{ $p->client_account_id }}" data-currency="{{ $p->currency_id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row">
                    <div class="col-7 mb-2">
                        <label class="form-label">{{ __('ui.amount') }}</label>
                        <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                    </div>
                    <div class="col-5 mb-2">
                        <label class="form-label">{{ __('ui.currency') }}</label>
                        <select class="form-select" name="currency_id">
                            @foreach ($currencies as $c)
                                <option value="{{ $c->id }}" @selected($c->id == default_currency_id())>{{ $c->code }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('ui.paid_from') }}</label>
                    <select class="form-select" name="paid_from_account_id">
                        @foreach ($safes as $s)
                            <option value="{{ $s->id }}">[{{ $s->code }}] {{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('ui.expense_date') }}</label>
                    <input type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" class="form-control" name="expense_date" value="{{ input_date(now()) }}" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">{{ __('ui.description') }}</label>
                    <textarea class="form-control" name="description" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const codes = @json($currencies->pluck('code', 'id'));
        // the payment is the project client's, in the project's currency
        $('#quickPaymentForm .qa-project').on('change', function() {
            const o = this.selectedOptions[0];
            const f = this.form;
            f.client_account_id.value = o?.dataset.client || '';
            f.currency_id.value = o?.dataset.currency || '';
            $(f).find('.qa-code').text(codes[f.currency_id.value] ? '(' + codes[f.currency_id.value] + ')' : '');
        });
        $('#quickExpenseForm .qa-project').on('change', function() {
            const o = this.selectedOptions[0];
            if (o?.dataset.currency) this.form.currency_id.value = o.dataset.currency;
        });

        function send(form, path, modal) {
            const project = form.querySelector('.qa-project').value;
            if (!project) return;
            const data = $(form).serializeArray().filter(x => x.name !== '__project');
            $.ajax({
                url: @json(url('admin/projects')) + '/' + project + '/' + path,
                type: 'POST',
                data: $.param(data),
                headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' },
                success: function(res) {
                    bootstrap.Modal.getOrCreateInstance(document.getElementById(modal)).hide();
                    form.reset();
                    Swal.fire({ icon: 'success', title: res.message || @json(__('ui.saved')), timer: 1500, showConfirmButton: false });
                    $('#btnLoad').trigger('click');
                    $('.dataTable').each(function() { $(this).DataTable().ajax.reload(null, false); });
                },
                error: function(xhr) {
                    const e = xhr.responseJSON;
                    const msg = e?.errors ? Object.values(e.errors).flat().join('\n') : (e?.message || 'Error');
                    Swal.fire({ icon: 'error', text: msg });
                }
            });
        }
        $('#quickPaymentForm').on('submit', function(e) { e.preventDefault(); send(this, 'payments', 'quickPaymentModal'); });
        $('#quickExpenseForm').on('submit', function(e) { e.preventDefault(); send(this, 'expenses', 'quickExpenseModal'); });
    });
</script>
