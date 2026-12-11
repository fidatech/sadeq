# API of the mobile app (`/api/v1`)

Only users with the **admin** role (the same people who use the admin panel) can sign in.
Each change still needs its own permission (`create customers`, `create transactions`,
`update transactions`, `delete transactions`), as on the website.

| Method | Path | What it does |
|---|---|---|
| POST | `auth/login` | `{username, password, device}` → `{token, user}`. 10 tries a minute. |
| GET | `auth/me` | the user, permissions and company |
| POST | `auth/logout` | ends this token |
| GET | `sync/pull?since=` | changes since `since` (the `server_time` of the last pull), and all ids of each table |
| POST | `sync/push` | `{ops: [{uuid, type, data}]}`, applied in order, each saved once |

Send the token as `Authorization: Bearer <token>`. Tokens are stored as SHA-256 in `api_tokens`.

## Changes the app sends (`sync/push`)

| type | data |
|---|---|
| `account.create` | `name, account_sub_category_id (1,2,3,5), contact, address, company` |
| `transaction.create` | `account_id` or `account_uuid` (an account made offline), `currency_id, amount, transaction_type (credit/debit), note, is_cash, made_at` |
| `transaction.update` | `id` or `transaction_uuid`, and the fields above |
| `transaction.delete` | `id` or `transaction_uuid` |
| `expense.create` | `expense_type (company/personal/project), expense_category_id, expense_date, amount, description` |

Each op is answered `ok` (with the id), `rejected` (with the reason, not retried) or `error`.
An op whose `uuid` was already saved is answered with the saved id: retries are safe.
`made_at` keeps the time a transaction was entered offline (never later than now).
Only transactions entered by hand change from the app; those of an expense, project or payroll
are changed on their own page. The rules copy the website's controllers: keep them in step
(`app/Http/Controllers/Api/V1/SyncController.php`).

## The rest of the admin panel (`type: web`)

Projects (and their employees, attendance, expenses, materials, payments, completion), materials,
material purchases, employees, attendance and payroll are changed through the panel's own actions,
so the website's rules apply unchanged (`app/Services/Api/WebAction.php`):

```json
{"uuid": "...", "type": "web", "data": {"method": "POST", "path": "admin/projects/{ref:<uuid>}/materials",
 "body": {"material_id": "{ref:<uuid>}", "quantity": 20}, "creates": "project_materials"}}
```

- The route's own middleware runs (role, permissions); only the browser CSRF check is skipped.
- Users, roles, permissions, system settings and the audit log are not open to the app.
- `{ref:<uuid>}` is the id of a row an earlier change made (also offline, in the same push).
- `creates` names the table of a new row, so its id comes back and can be referred to.
- Each op is kept in `api_ops`: a retry is answered from there.

`GET /api/v1/web?path=admin/payroll/generate&month=&year=` returns the JSON of a panel page
(used for payroll, which the server works out from attendance in the Shamsi calendar).

`sync/pull` also returns `tables` (projects, project_employee, project_profit_share_details, materials,
employees, salary_payments whole; project_materials, project_payments, material_purchases,
employee_attendances changed since) and `company` (name, logo, contact, address).
