<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Currency;
use App\Models\Expense;
use App\Models\Setting;
use App\Models\Transaction;
use App\Services\Api\WebAction;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Offline-first sync of the mobile app.
 *
 * pull: everything that changed since the phone's last pull, plus the full list of ids of each
 *       table, so the phone can drop rows deleted on the website.
 * push: the changes made on the phone, in the order they were made. Each carries the uuid the phone
 *       gave it; a change already saved (a retry after a lost connection) is answered, not saved again.
 *
 * The rules are the same as on the website (Admin\AccountsController, TransactionsController,
 * ExpensesController); keep them in step when one of those changes.
 */
class SyncController extends Controller
{
    public function pull(Request $request)
    {
        $request->validate(['since' => 'nullable|date']);
        $serverTime = now();
        // a little overlap, so a row saved in the same second as the last pull is not missed
        $since = $request->filled('since') ? Carbon::parse($request->since)->setTimezone(config('app.timezone'))->subSeconds(5) : null;
        $changed = fn ($query) => $since ? $query->where('updated_at', '>=', $since) : $query;

        return response()->json([
            'server_time' => $serverTime->toIso8601String(),
            'full' => $since === null,
            'currencies' => Currency::orderBy('id')->get(['id', 'name', 'code', 'symbol', 'exchange_rate', 'is_default', 'is_active']),
            'account_categories' => DB::table('account_categories')->orderBy('id')->get(['id', 'name']),
            'account_sub_categories' => DB::table('account_sub_categories')->orderBy('id')->get(['id', 'account_category_id', 'name']),
            'expense_categories' => DB::table('expense_categories')->orderBy('id')->get(['id', 'name']),
            'accounts' => $changed(Account::query())->orderBy('id')
                ->get(['id', 'uuid', 'name', 'code', 'contact', 'address', 'company', 'account_sub_category_id', 'is_active', 'is_safe', 'profile_bg', 'created_at', 'updated_at']),
            'transactions' => $changed(Transaction::query()->where('is_visible', true))->orderBy('id')
                ->get(['id', 'uuid', 'account_id', 'currency_id', 'amount', 'transaction_type', 'is_cash', 'note', 'table_name', 'table_row_id', 'created_by', 'created_at', 'updated_at']),
            'expenses' => $changed(Expense::query())->orderBy('id')
                ->get(['id', 'uuid', 'expense_type', 'expense_category_id', 'project_id', 'employee_id', 'paid_from_account_id', 'vendor_account_id',
                    'currency_id', 'amount', 'expense_date', 'description', 'status', 'transaction_id', 'created_at', 'updated_at']),
            // the other parts of the panel, table by table (small tables whole every time)
            'tables' => collect(self::TABLES)->map(function ($full, $table) use ($changed) {
                $query = DB::table($table)->orderBy('id');

                return ($full ? $query : $changed($query))->get();
            }),
            'company' => $this->company(),
            'ids' => [
                'accounts' => Account::orderBy('id')->pluck('id'),
                'transactions' => Transaction::where('is_visible', true)->orderBy('id')->pluck('id'),
                'expenses' => Expense::orderBy('id')->pluck('id'),
            ] + collect(self::TABLES)->map(fn ($full, $table) => DB::table($table)->orderBy('id')->pluck('id'))->all(),
        ]);
    }

    /** Tables of the panel the app keeps, and whether each is sent whole on every pull (small ones). */
    private const TABLES = [
        'projects' => true,
        'project_employee' => true,
        'project_profit_share_details' => true,
        'materials' => true,
        'employees' => true,
        'salary_payments' => true,
        'project_materials' => false,
        'project_payments' => false,
        'material_purchases' => false,
        'employee_attendances' => false,
    ];

    private function company(): array
    {
        $setting = Setting::first();

        return [
            'name' => $setting->company_name ?? config('app.name'),
            'logo' => ! empty($setting?->logo) ? asset('images/'.$setting->logo) : null,
            'contact' => $setting->contact ?? null,
            'email' => $setting->email ?? null,
            'address' => $setting->address ?? null,
        ];
    }

    /**
     * GET of an admin page's data (JSON), for what the app shows only from the server's own
     * calculation, such as payroll: /api/v1/web?path=admin/payroll/generate&month=9&year=1405
     */
    public function web(Request $request)
    {
        $request->validate(['path' => 'required|string']);
        [$status, $body, $message, $code] = WebAction::run('GET', $request->input('path'), $request->except('path'));

        return response()->json($status === 'ok' ? ($body ?? []) : ['message' => $message], $status === 'ok' ? 200 : max(400, $code));
    }

    public function push(Request $request)
    {
        $request->validate([
            'ops' => 'required|array|max:500',
            'ops.*.uuid' => 'required|uuid',
            'ops.*.type' => 'required|string',
            'ops.*.data' => 'nullable|array',
        ]);

        $results = [];
        // uuid of an account made on the phone => its id here, for later changes in the same push
        $accounts = [];

        foreach ($request->input('ops') as $op) {
            try {
                $id = DB::transaction(fn () => $this->apply($op['type'], $op['uuid'], $op['data'] ?? [], $accounts));
                $results[] = ['uuid' => $op['uuid'], 'status' => 'ok', 'id' => $id];
            } catch (ValidationException $e) {
                $results[] = ['uuid' => $op['uuid'], 'status' => 'rejected', 'message' => collect($e->errors())->flatten()->first()];
            } catch (\Throwable $e) {
                report($e);
                // the reason, so the person can see what went wrong; the app keeps the change to try again
                $results[] = ['uuid' => $op['uuid'], 'status' => 'error', 'message' => 'Server error: '.\Illuminate\Support\Str::limit($e->getMessage(), 160)];
            }
        }

        return response()->json(['results' => $results, 'server_time' => now()->toIso8601String()]);
    }

    private function apply(string $type, string $uuid, array $data, array &$accounts): ?int
    {
        return match ($type) {
            'account.create' => $accounts[$uuid] = $this->createAccount($uuid, $data),
            'transaction.create' => $this->createTransaction($uuid, $data, $accounts),
            'transaction.update' => $this->updateTransaction($data, $accounts),
            'transaction.delete' => $this->deleteTransaction($data),
            'expense.create' => $this->createExpense($uuid, $data),
            'web' => $this->web_action($uuid, $data),
            default => throw ValidationException::withMessages(['type' => "Unknown change: $type"]),
        };
    }

    private function allow(string $permission): void
    {
        if (! Auth::user()->can($permission)) {
            throw ValidationException::withMessages(['permission' => __('ui.app_no_permission', ['permission' => $permission])]);
        }
    }

    /** An account given by its id, or by the uuid of an account made on the phone. */
    private function accountId(array $data, array $accounts): int
    {
        if (! empty($data['account_uuid'])) {
            $id = $accounts[$data['account_uuid']] ?? Account::where('uuid', $data['account_uuid'])->value('id');
            if ($id) {
                return $id;
            }
        }
        if (! empty($data['account_id']) && Account::whereKey($data['account_id'])->exists()) {
            return (int) $data['account_id'];
        }
        throw ValidationException::withMessages(['account_id' => 'The account no longer exists.']);
    }

    /** The time the change was made on the phone; never in the future. */
    private function madeAt(array $data): Carbon
    {
        try {
            $at = isset($data['made_at']) ? Carbon::parse($data['made_at'])->setTimezone(config('app.timezone')) : now();
        } catch (\Throwable) {
            $at = now();
        }

        return $at->gt(now()) ? now() : $at;
    }

    // ------------------------------------------------------------------ accounts

    /** As Admin\AccountsController@store. */
    private function createAccount(string $uuid, array $data): int
    {
        $this->allow('create customers');
        if ($id = Account::where('uuid', $uuid)->value('id')) {
            return $id;
        }

        $data = Validator::make($data, [
            'name' => 'required|string|max:255',
            'account_sub_category_id' => 'required|integer|in:1,2,3,5',
            'contact' => 'nullable|string|max:255',
            'address' => 'nullable|string',
            'company' => 'nullable|string|max:255',
        ])->validate();

        $account = new Account;
        $account->uuid = $uuid;
        $account->name = $data['name'];
        $account->account_sub_category_id = $data['account_sub_category_id'];
        $account->code = Account::nextCode();
        $account->contact = $data['contact'] ?? null;
        $account->address = $data['address'] ?? null;
        $account->company = $data['company'] ?? null;
        $safe = (int) $data['account_sub_category_id'] === 2;
        $account->is_safe = $safe;
        $account->bi_icon = $safe ? 'bi-cash' : 'bi-person';
        $account->bi_icon_color = $safe ? 'success' : 'primary';
        $account->created_by = Auth::id();
        $account->save();

        return $account->id;
    }

    // -------------------------------------------------------------- transactions

    private function transactionRules(): array
    {
        return [
            'currency_id' => 'required|exists:currencies,id',
            'amount' => 'required|numeric|min:0.01',
            'transaction_type' => 'required|in:credit,debit',
            'note' => 'nullable|string',
            'is_cash' => 'nullable|boolean',
        ];
    }

    /** As Admin\TransactionsController@store (a new transaction). */
    private function createTransaction(string $uuid, array $data, array $accounts): int
    {
        $this->allow('create transactions');
        if ($id = Transaction::where('uuid', $uuid)->value('id')) {
            return $id;
        }

        $accountId = $this->accountId($data, $accounts);
        $valid = Validator::make($data, $this->transactionRules())->validate();
        if (empty($valid['note'])) {
            $valid['note'] = strtoupper($valid['transaction_type']).' | '.$valid['amount'].' '.Currency::find($valid['currency_id'])->code;
        }

        $at = $this->madeAt($data);
        $transaction = new Transaction([
            'account_id' => $accountId,
            'currency_id' => $valid['currency_id'],
            'amount' => $valid['amount'],
            'transaction_type' => $valid['transaction_type'],
            'is_cash' => (bool) ($valid['is_cash'] ?? false),
            'note' => $valid['note'],
            'status' => 'active',
            'is_visible' => true,
            'created_by' => Auth::id(),
        ]);
        $transaction->uuid = $uuid;
        $transaction->created_at = $at;
        $transaction->save();

        return $transaction->id;
    }

    /**
     * As Admin\TransactionsController@store (an existing transaction). Only transactions entered by
     * hand: the ones of an expense, a project or a payroll are changed in their own page.
     */
    private function updateTransaction(array $data, array $accounts): int
    {
        $this->allow('update transactions');
        $transaction = $this->ownTransaction($data);
        $valid = Validator::make($data, $this->transactionRules())->validate();

        $transaction->fill([
            'account_id' => $this->accountId($data, $accounts),
            'currency_id' => $valid['currency_id'],
            'amount' => $valid['amount'],
            'transaction_type' => $valid['transaction_type'],
            'is_cash' => (bool) ($valid['is_cash'] ?? false),
            'note' => $valid['note'] ?: $transaction->note,
        ])->save();

        return $transaction->id;
    }

    /** As Admin\TransactionsController@destroy, for transactions entered by hand. Deleting twice is fine. */
    private function deleteTransaction(array $data): ?int
    {
        $this->allow('delete transactions');
        $transaction = $this->ownTransaction($data, true);
        $transaction?->delete();

        return null;
    }

    private function ownTransaction(array $data, bool $mayBeGone = false): ?Transaction
    {
        $transaction = ! empty($data['id']) ? Transaction::find($data['id']) : null;
        if (! $transaction && ! empty($data['transaction_uuid'])) {
            $transaction = Transaction::where('uuid', $data['transaction_uuid'])->first();
        }
        if (! $transaction) {
            if ($mayBeGone) {
                return null;
            }
            throw ValidationException::withMessages(['id' => 'The transaction no longer exists.']);
        }
        if ($transaction->table_name) {
            throw ValidationException::withMessages(['id' => __('ui.app_linked_transaction')]);
        }

        return $transaction;
    }

    // ------------------------------------------------------------- admin panel

    /**
     * One action of the admin panel (WebAction): {method, path, body, creates}. "{ref:uuid}" in the path
     * or as a value stands for the id of a row made by an earlier change from the phone.
     */
    private function web_action(string $uuid, array $data): ?int
    {
        $done = DB::table('api_ops')->where('uuid', $uuid)->first();
        if ($done) {
            return $done->result_id;
        }

        $method = strtoupper($data['method'] ?? 'POST');
        $path = $this->resolveRefs((string) ($data['path'] ?? ''));
        $body = $this->resolveRefs($data['body'] ?? []);
        $creates = $data['creates'] ?? null;

        $before = WebAction::lastId($creates);
        [$status, $response, $message, $code] = WebAction::run($method, $path, is_array($body) ? $body : []);
        if ($status !== 'ok') {
            // rolled back by DB::transaction around apply()
            throw ValidationException::withMessages(['action' => $message ?: 'Refused.']);
        }
        $after = WebAction::lastId($creates);
        $resultId = $response['id'] ?? $response['data']['id'] ?? (($after && $after !== $before) ? $after : null);
        if (! $resultId && preg_match('#/(\d+)(/[a-z-]+)?$#', $path, $m)) {
            // an update or delete: the row it changed
            $resultId = (int) $m[1];
        }

        DB::table('api_ops')->insert([
            'uuid' => $uuid, 'user_id' => Auth::id(), 'method' => $method, 'path' => mb_substr($path, 0, 250),
            'creates' => $creates, 'result_id' => $resultId, 'status' => $code,
            'response' => json_encode($response), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return $resultId;
    }

    /** {ref:uuid} → the id of the row that change made (an op of this API, or an account, transaction or expense made from the app). */
    private function resolveRefs(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($v) => $this->resolveRefs($v), $value);
        }
        if (! is_string($value) || ! str_contains($value, '{ref:')) {
            return $value;
        }

        return preg_replace_callback('/\{ref:([0-9a-fA-F-]{36})\}/', function ($m) {
            $id = DB::table('api_ops')->where('uuid', $m[1])->value('result_id')
                ?? Account::where('uuid', $m[1])->value('id')
                ?? Transaction::where('uuid', $m[1])->value('id')
                ?? Expense::where('uuid', $m[1])->value('id');
            if (! $id) {
                throw ValidationException::withMessages(['ref' => 'A record this change needs was not saved.']);
            }

            return (string) $id;
        }, $value);
    }

    // ------------------------------------------------------------------ expenses

    /** As Admin\ExpensesController@store (no attachment from the app). */
    private function createExpense(string $uuid, array $data): int
    {
        if ($id = Expense::where('uuid', $uuid)->value('id')) {
            return $id;
        }

        $valid = Validator::make($data, [
            'expense_type' => 'required|in:company,personal,project',
            'expense_category_id' => 'nullable|exists:expense_categories,id',
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string',
        ])->validate();

        $currencyId = Currency::orderBy('id')->first()->id;

        $expense = new Expense([
            'expense_type' => $valid['expense_type'],
            'expense_category_id' => $valid['expense_category_id'] ?? null,
            'project_id' => null,
            'employee_id' => null,
            'vendor_account_id' => null,
            'paid_from_account_id' => 1,
            'currency_id' => $currencyId,
            'amount' => $valid['amount'],
            'expense_date' => $valid['expense_date'],
            'description' => $valid['description'] ?? null,
            'attachment_path' => null,
            'status' => 'approved',
            'created_by' => Auth::id(),
        ]);
        $expense->uuid = $uuid;
        $expense->save();

        $transaction = Transaction::create([
            'table_name' => 'expenses',
            'table_row_id' => $expense->id,
            'account_id' => 1,
            'currency_id' => $currencyId,
            'amount' => $valid['amount'],
            'transaction_type' => 'credit',
            'note' => 'Expense Payment',
            'status' => 'active',
            'is_visible' => true,
            'created_by' => Auth::id(),
        ]);

        $expense->transaction_id = $transaction->id;
        $expense->save();

        return $expense->id;
    }
}
