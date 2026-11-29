<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Traits\CsvExportable;
use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Affiliate;
use App\Models\BillableItem;
use App\Models\Client;
use App\Models\ClientFile;
use App\Models\ClientGroup;
use App\Models\ClientNote;
use App\Models\Contact;
use App\Models\Currency;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Domain;
use App\Models\Email;
use App\Models\EmailTemplate;
use App\Models\MarketingConsent;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Project;
use App\Models\Quote;
use App\Models\RegistrarSettings;
use App\Models\Server;
use App\Models\Service;
use App\Models\ServiceAddon;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Enums\ClientStatus;
use App\Enums\DomainStatus;
use App\Enums\ServiceStatus;
use App\Services\AffiliateService;
use App\Services\InvoiceGenerationService;
use App\Services\InvoiceService;
use App\Services\Module\ModuleRegistry;
use App\Services\PasswordResetSender;
use App\Services\ProvisioningService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    use CsvExportable;

    public function index(Request $request)
    {
        $query = Client::with(['group', 'contacts', 'services:id,client_id,domain,status', 'domains:id,client_id,domain'])
            ->withCount([
                'services',
                'services as active_services_count' => fn ($q) => $q->where('status', 'active'),
            ]);

        // Sidebar Advanced Search & legacy ?search= compatibility
        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $searchField = (string) $request->input('search_field', '');
            if ($searchField === 'Company Name') {
                $query->where('company_name', 'like', "%{$term}%");
            } elseif ($searchField === 'Email Address') {
                $query->where('email', 'like', "%{$term}%");
            } else {
                $query->search($term);
            }
        }

        // Top WHMCS Search Bar fields
        if ($request->filled('clientname')) {
            $cn = trim((string) $request->input('clientname'));
            $query->where(function ($q) use ($cn) {
                $q->where('first_name', 'like', "%{$cn}%")
                    ->orWhere('last_name', 'like', "%{$cn}%")
                    ->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", ["%{$cn}%"])
                    ->orWhere('company_name', 'like', "%{$cn}%");
            });
        }

        if ($request->filled('email')) {
            $em = trim((string) $request->input('email'));
            $query->where('email', 'like', "%{$em}%");
        }

        if ($request->filled('phonenumber')) {
            $rawPhone = trim((string) $request->input('phonenumber'));
            $digits = preg_replace('/\D+/', '', $rawPhone);
            $query->where(function ($q) use ($rawPhone, $digits) {
                $q->where('phone_number', 'like', "%{$rawPhone}%");
                if ($digits !== '') {
                    $q->orWhereRaw(
                        "REPLACE(REPLACE(REPLACE(REPLACE(CONCAT(COALESCE(phone_prefix, ''), COALESCE(phone_number, '')), ' ', ''), '-', ''), '(', ''), ')', '') LIKE ?",
                        ["%{$digits}%"]
                    );
                }
            });
        }

        $groupId = $request->input('clientgroupid', $request->input('group_id'));
        if ($groupId !== null && $groupId !== '') {
            $query->where('group_id', (int) $groupId);
        }

        $statusFilter = strtolower(trim((string) $request->input('status', '')));
        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        // WHMCS Hide Inactive Clients switch (ON by default unless toggled OFF or status explicitly chosen)
        $inactiveCount = Client::whereIn('status', ['inactive', 'closed'])->count();
        $hideInactive = $statusFilter !== ''
            ? (! in_array($statusFilter, ['inactive', 'closed'], true) && $request->boolean('hide_inactive', false))
            : ($request->has('hide_inactive') ? $request->boolean('hide_inactive') : true);

        if ($hideInactive && $statusFilter === '') {
            $query->where('status', 'active');
        }

        // 20 WHMCS Advanced Search Filters
        foreach (['address1', 'address2', 'city', 'state', 'postcode'] as $addrCol) {
            if ($request->filled($addrCol)) {
                $val = trim((string) $request->input($addrCol));
                $query->where($addrCol, 'like', "%{$val}%");
            }
        }

        if ($request->filled('country')) {
            $query->where('country', strtoupper(trim((string) $request->input('country'))));
        }

        if ($request->filled('paymentmethod')) {
            $query->where('default_payment_method', trim((string) $request->input('paymentmethod')));
        }

        if ($request->filled('cardtype')) {
            $ct = trim((string) $request->input('cardtype'));
            $query->whereExists(function ($sub) use ($ct) {
                $sub->selectRaw('1')
                    ->from('payment_methods')
                    ->whereColumn('payment_methods.client_id', 'clients.id')
                    ->whereNull('payment_methods.deleted_at')
                    ->where(function ($w) use ($ct) {
                        $w->where('payment_methods.description', 'like', "%{$ct}%")
                            ->orWhere('payment_methods.payment_type', 'like', "%{$ct}%");
                    });
            });
        }

        if ($request->filled('cardlastfour')) {
            $last4 = trim((string) $request->input('cardlastfour'));
            $query->whereExists(function ($sub) use ($last4) {
                $sub->selectRaw('1')
                    ->from('payment_methods')
                    ->whereColumn('payment_methods.client_id', 'clients.id')
                    ->whereNull('payment_methods.deleted_at')
                    ->where('payment_methods.last_four', $last4);
            });
        }

        if ($request->filled('autocc')) {
            $autoCc = strtolower(trim((string) $request->input('autocc')));
            if (in_array($autoCc, ['enabled', '1', 'true'], true)) {
                $query->where('auto_charge', true);
            } elseif (in_array($autoCc, ['disabled', '0', 'false'], true)) {
                $query->where('auto_charge', false);
            }
        }

        if ($request->filled('creditbalance')) {
            $cb = trim((string) $request->input('creditbalance'));
            if (preg_match('/^(>=|<=|>|<|=)\s*(-?\d+(?:\.\d+)?)$/', $cb, $m)) {
                $query->where('credit', $m[1], (float) $m[2]);
            } elseif (is_numeric($cb)) {
                $query->where('credit', (float) $cb);
            }
        }

        if ($request->filled('currency_id')) {
            $query->where('currency_id', (int) $request->input('currency_id'));
        }

        if ($request->filled('signupdate')) {
            $rawSignup = trim((string) $request->input('signupdate'));
            if (str_contains($rawSignup, ' - ')) {
                [$sFrom, $sTo] = array_map('trim', explode(' - ', $rawSignup, 2));
                $dFrom = ReportController::parseFlexibleDate($sFrom);
                $dTo = ReportController::parseFlexibleDate($sTo);
                if ($dFrom) {
                    $query->whereDate('created_at', '>=', $dFrom->toDateString());
                }
                if ($dTo) {
                    $query->whereDate('created_at', '<=', $dTo->toDateString());
                }
            } else {
                $dSingle = ReportController::parseFlexibleDate($rawSignup);
                if ($dSingle) {
                    $query->whereDate('created_at', $dSingle->toDateString());
                }
            }
        }

        if ($request->filled('language')) {
            $query->where('language', trim((string) $request->input('language')));
        }

        if ($request->filled('marketingoptin')) {
            $opt = strtolower(trim((string) $request->input('marketingoptin')));
            if (in_array($opt, ['opted-in', 'optedin', '1'], true)) {
                $query->whereExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('marketing_consents')
                        ->whereColumn('marketing_consents.client_id', 'clients.id')
                        ->where('marketing_consents.email_opt_in', true);
                });
            } elseif (in_array($opt, ['opted-out', 'optedout', '0'], true)) {
                $query->whereNotExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('marketing_consents')
                        ->whereColumn('marketing_consents.client_id', 'clients.id')
                        ->where('marketing_consents.email_opt_in', true);
                });
            }
        }

        if ($request->filled('autostatusupdate')) {
            $asu = strtolower(trim((string) $request->input('autostatusupdate')));
            if ($asu === 'enabled') {
                $query->where('override_auto_suspend', false);
            } elseif ($asu === 'disabled') {
                $query->where('override_auto_suspend', true);
            }
        }

        if ($request->filled('taxexempt')) {
            $te = strtolower(trim((string) $request->input('taxexempt')));
            if ($te === 'exempt') {
                $query->where('tax_exempt', true);
            } elseif (in_array($te, ['non-exempt', 'nonexempt'], true)) {
                $query->where('tax_exempt', false);
            }
        }

        if ($request->filled('latefees')) {
            $lf = strtolower(trim((string) $request->input('latefees')));
            if ($lf === 'enabled') {
                $query->where('late_fee_overide', false);
            } elseif ($lf === 'disabled') {
                $query->where('late_fee_overide', true);
            }
        }

        if ($request->filled('overduenotices') && \Illuminate\Support\Facades\Schema::hasColumn('clients', 'overdue_notices_overide')) {
            $on = strtolower(trim((string) $request->input('overduenotices')));
            if ($on === 'enabled') {
                $query->where('overdue_notices_overide', false);
            } elseif ($on === 'disabled') {
                $query->where('overdue_notices_overide', true);
            }
        }

        if ($request->filled('separateinvoices') && \Illuminate\Support\Facades\Schema::hasColumn('clients', 'separate_invoices')) {
            $si = strtolower(trim((string) $request->input('separateinvoices')));
            if ($si === 'enabled') {
                $query->where('separate_invoices', true);
            } elseif ($si === 'disabled') {
                $query->where('separate_invoices', false);
            }
        }

        // Dynamic Client Custom Fields
        $customFieldFilters = (array) $request->input('customfield', []);
        foreach ($customFieldFilters as $cfId => $cfVal) {
            $cfVal = trim((string) $cfVal);
            $cfId = (int) $cfId;
            if ($cfId > 0 && $cfVal !== '') {
                $query->whereExists(function ($sub) use ($cfId, $cfVal) {
                    $sub->selectRaw('1')
                        ->from('custom_field_values')
                        ->whereColumn('custom_field_values.rel_id', 'clients.id')
                        ->where('custom_field_values.field_id', $cfId)
                        ->where('custom_field_values.value', 'like', "%{$cfVal}%");
                });
            }
        }

        // CSV Export support
        if ($request->input('export') === 'csv') {
            $exportRows = (clone $query)->orderByDesc('id')->get();

            return response()->streamDownload(function () use ($exportRows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['ID', 'First Name', 'Last Name', 'Company Name', 'Email Address', 'Services', 'Created', 'Status']);
                foreach ($exportRows as $c) {
                    $st = is_object($c->status) ? $c->status->value : (string) $c->status;
                    fputcsv($out, [
                        $c->id,
                        csv_cell((string) $c->first_name),
                        csv_cell((string) $c->last_name),
                        csv_cell((string) $c->company_name),
                        csv_cell((string) $c->email),
                        "{$c->active_services_count} ({$c->services_count})",
                        $c->created_at?->format('d/m/Y') ?? '',
                        strtoupper($st),
                    ]);
                }
                fclose($out);
            }, 'clients-'.date('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
        }

        $sortField = (string) $request->input('sort', 'id');
        $sortDir = strtolower((string) $request->input('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        match ($sortField) {
            'first_name' => $query->orderBy('first_name', $sortDir)->orderBy('id', 'desc'),
            'last_name' => $query->orderBy('last_name', $sortDir)->orderBy('id', 'desc'),
            'company_name' => $query->orderBy('company_name', $sortDir)->orderBy('id', 'desc'),
            'email' => $query->orderBy('email', $sortDir)->orderBy('id', 'desc'),
            'services' => $query->orderBy('services_count', $sortDir)->orderBy('id', 'desc'),
            'created_at' => $query->orderBy('created_at', $sortDir)->orderBy('id', 'desc'),
            'status' => $query->orderBy('status', $sortDir)->orderBy('id', 'desc'),
            default => $query->orderBy('id', $sortDir),
        };

        $clients = $query->paginate(50)->withQueryString();
        $groups = ClientGroup::orderBy('name')->get();
        $currencies = Currency::orderByDesc('is_default')->orderBy('code')->get();
        $languages = \App\Models\Language::getActiveLanguages();
        $paymentMethods = $this->paymentMethods();
        $customFields = CustomField::clientFields()->orderBy('sort_order')->orderBy('id')->get();

        $advancedKeys = [
            'address1', 'address2', 'city', 'state', 'postcode', 'country',
            'paymentmethod', 'cardtype', 'cardlastfour', 'autocc', 'creditbalance', 'currency_id',
            'signupdate', 'language', 'marketingoptin', 'autostatusupdate',
            'taxexempt', 'latefees', 'overduenotices', 'separateinvoices',
        ];
        $hasAdvancedFilters = $request->hasAny(array_filter($advancedKeys, fn ($k) => $request->filled($k)))
            || collect($customFieldFilters)->contains(fn ($v) => trim((string) $v) !== '');

        return view('admin.clients.index', compact(
            'clients',
            'groups',
            'currencies',
            'languages',
            'paymentMethods',
            'customFields',
            'inactiveCount',
            'hideInactive',
            'hasAdvancedFilters'
        ));
    }

    public function create(Request $request)
    {
        $groups = ClientGroup::all();
        $currencies = Currency::all();
        $customFields = CustomField::clientFields()->get();
        $paymentMethods = $this->paymentMethods();
        $defaultPaymentMethod = Setting::get('DefaultPaymentMethod', 'banktransfer');
        $languages = \App\Models\Language::getActiveLanguages();

        $defaultCountry = Setting::get('Country') ?: \App\Support\GeoLocale::country($request) ?: \App\Support\GeoLocale::countryFromBrowser($request);
        $defaultLanguage = Setting::get('DefaultLanguage', config('app.locale', 'en'));
        $defaultPhonePrefix = \App\Support\Countries::phonePrefix($defaultCountry);

        return view('admin.clients.create', compact('groups', 'currencies', 'customFields', 'paymentMethods', 'defaultPaymentMethod', 'languages', 'defaultCountry', 'defaultLanguage', 'defaultPhonePrefix'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            // A deleted client stays in the table (its invoices point at it), but
            // its address is free again: the account under it is gone.
            'email' => ['required', 'email', 'max:255', Rule::unique('clients', 'email')->withoutTrashed(), 'unique:users,email'],
            'billing_email' => 'nullable|email|max:255',
            'company_name' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:20',
            // The billing identity. These were displayed on the form and never
            // saved: a field that is not in the array validate() returns never
            // reaches update(), so an admin typed a value, saved, and found
            // the field empty.
            'client_type' => 'nullable|in:individual,company',
            'tax_office' => 'nullable|string|max:100',
            'national_id' => 'nullable|string|max:20',
            'address1' => 'nullable|string|max:255',
            'address2' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'postcode' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:2',
            'phone_number' => 'nullable|string|max:30',
            'phone_prefix' => 'nullable|string|max:4',
            'status' => 'required|in:active,inactive,closed',
            'group_id' => 'nullable|exists:client_groups,id',
            'currency_id' => 'nullable|exists:currencies,id',
            'default_payment_method' => 'nullable|string|max:50',
            'language' => 'nullable|string|max:10',
            'password' => 'nullable|string|min:8|confirmed',
            'tax_exempt' => 'nullable|boolean',
            'auto_charge' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);
        $client = Client::create($validated);

        // A client created by staff gets a login account too, otherwise there
        // is no user to sign the client area in as (or to impersonate with).
        if (! empty($validated['password'])) {
            $user = User::create([
                'first_name' => $client->first_name,
                'last_name' => $client->last_name,
                'email' => $client->email,
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);
            $client->users()->attach($user->id, ['owner' => true]);
        }

        $this->saveCustomFieldValues($client, $request);

        return redirect()->route('admin.clients.show', $client)->with('success', __('messages.success.client_created'));
    }

    /**
     * Every customer's billing identity in one table.
     *
     * While invoices are issued by hand, collecting this customer by customer
     * becomes the day's work. The table shows exactly the fields an official
     * invoice needs, marks the gaps, and the "only incomplete" filter says who
     * to chase at the start of the month.
     */
    public function billingIdentity(Request $request)
    {
        $query = Client::query()->with('users');

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $clients = $query->orderBy('id', 'asc')->get();

        // What is missing is a rule per customer type, not a column query -
        // which is why the filter and the count live here rather than in SQL.
        $missing = $clients->mapWithKeys(fn (Client $c) => [$c->id => $c->missingBillingIdentity()]);

        if ($request->boolean('only_missing')) {
            $clients = $clients->filter(fn (Client $c) => $missing[$c->id] !== [])->values();
        }

        // Read fifty at a time: the customer list is a page, not a report.
        $page = max(1, (int) $request->input('page', 1));
        $clients = new LengthAwarePaginator(
            $clients->forPage($page, 50)->values(),
            $clients->count(),
            50,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.clients.billing-identity', [
            'clients' => $clients,
            'missing' => $missing,
            'missingCount' => $missing->filter(fn (array $m) => $m !== [])->count(),
        ]);
    }

    /** The same table, in a form an accountant can be sent. */
    public function billingIdentityCsv(Request $request): StreamedResponse
    {
        $query = Client::query();

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $clients = $query->orderBy('id', 'asc')->get();

        if ($request->boolean('only_missing')) {
            $clients = $clients->filter(fn (Client $c) => $c->missingBillingIdentity() !== []);
        }

        $rows = $clients->map(fn (Client $c) => [
            $c->id,
            $c->full_name,
            $c->client_type === 'company' ? __('admin.clients.billing_type_company') : ($c->client_type === 'individual' ? __('admin.clients.billing_type_individual') : ''),
            $c->company_name ?? '',
            $c->tax_office ?? '',
            $c->tax_id ?? '',
            $c->national_id ?? '',
            $c->address1 ?? '',
            $c->city ?? '',
            $c->country ?? '',
            $c->full_phone ?? '',
            $c->email,
            implode(' | ', \App\Support\BillingIdentity::labels($c->missingBillingIdentity())),
        ]);

        return $this->streamCsvDownload(
            'billing-identity-'.now()->format('Y-m-d').'.csv',
            ['ID', __('admin.clients.name'), __('admin.clients.billing_type'), __('client.form.company_title'), __('admin.clients.billing_tax_office'), __('common.form.tax_id'), __('admin.clients.billing_national_id'), __('common.form.street_address'), __('common.form.city'), __('common.form.country'), __('client.form.phone'), __('common.form.email_address'), __('admin.clients.billing_missing_column')],
            $rows
        );
    }

    public function show(Request $request, Client $client)
    {
        $tab = (string) $request->get('tab', 'summary');
        if ($tab === 'profile') {
            return redirect()->route('admin.clients.edit', $client);
        }

        $client->load('contacts', 'users', 'group', 'currency');

        $data = ['client' => $client, 'tab' => $tab];

        $data['switcherClients'] = $this->switcherClients();
        $data['notesCount'] = ClientNote::where('client_id', $client->id)->count();

        // Custom fields (shown in the summary tab)
        $data['customFields'] = CustomField::clientFields()
            ->with(['values' => fn ($q) => $q->where('rel_id', $client->id)])
            ->get();

        // Stored cards count and whether card storage request is offered
        $data['storedCardCount'] = PaymentMethod::where('client_id', $client->id)
            ->whereIn('payment_type', ['cc', 'card'])->count();
        $data['cardRequestOffered'] = \App\Support\AutoCharge::cardStorageOffered();

        // Stats always needed across tabs
        $data['serviceCount'] = $client->services()->count();
        $data['domainCount'] = $client->domains()->count();
        $data['invoiceCount'] = $client->invoices()->excludeSettledProformas()->count();
        $data['ticketCount'] = $client->tickets()->count();

        $payments = app(\App\Services\PaymentService::class);
        $openInvoices = $client->invoices()
            ->whereIn('status', ['unpaid', 'overdue', 'partially_paid', 'payment_pending', 'collections'])
            ->get();
        $data['unpaidInvoices'] = $openInvoices->sum(fn ($invoice) => $payments->balance($invoice));

        $byStatus = $client->invoices()->excludeSettledProformas()
            ->selectRaw('LOWER(status) as s, COUNT(*) as c, COALESCE(SUM(total), 0) as sum_total')
            ->groupBy('s')
            ->get()
            ->keyBy('s');

        $paidStat = ['count' => (int) ($byStatus['paid']->c ?? 0), 'amount' => (float) ($byStatus['paid']->sum_total ?? 0)];
        $draftStat = ['count' => (int) ($byStatus['draft']->c ?? 0), 'amount' => (float) ($byStatus['draft']->sum_total ?? 0)];
        $unpaidDueCount = (int) collect(['unpaid', 'overdue', 'partially_paid', 'payment_pending'])
            ->sum(fn ($st) => (int) ($byStatus[$st]->c ?? 0));
        $unpaidDueStat = ['count' => $unpaidDueCount, 'amount' => (float) $data['unpaidInvoices']];
        $cancelledStat = ['count' => (int) ($byStatus['cancelled']->c ?? 0), 'amount' => (float) ($byStatus['cancelled']->sum_total ?? 0)];
        $refundedStat = ['count' => (int) ($byStatus['refunded']->c ?? 0), 'amount' => (float) ($byStatus['refunded']->sum_total ?? 0)];
        $collectionsStat = ['count' => (int) ($byStatus['collections']->c ?? 0), 'amount' => (float) ($byStatus['collections']->sum_total ?? 0)];

        $data['invoiceSummary'] = [
            'paid' => $paidStat['count'],
            'unpaid' => (int) collect(['unpaid', 'partially_paid', 'payment_pending'])->sum(fn ($st) => (int) ($byStatus[$st]->c ?? 0)),
            'overdue' => (int) ($byStatus['overdue']->c ?? 0),
        ];
        $data['invoiceStats'] = [
            'paid' => $paidStat,
            'draft' => $draftStat,
            'unpaid_due' => $unpaidDueStat,
            'cancelled' => $cancelledStat,
            'refunded' => $refundedStat,
            'collections' => $collectionsStat,
        ];

        switch ($tab) {
            case 'users':
                $data['clientUsers'] = $client->users()->orderByDesc('user_client.owner')->get();
                break;
            case 'contacts':
                $data['contacts'] = $client->contacts()->orderByDesc('id')->get();
                $data['editingContact'] = $request->filled('contact')
                    ? $client->contacts()->whereKey($request->integer('contact'))->first()
                    : null;
                break;
            case 'services':
                // WHMCS shows the service management form in this tab, not a list.
                // Sending the operator to the service page renders the same profile
                // header, tab strip and form against that service.
                $ownedServices = $client->services()->orderBy('id', 'desc')->get(['id']);
                if ($ownedServices->isNotEmpty()) {
                    $target = $request->filled('service')
                        ? $ownedServices->firstWhere('id', $request->integer('service'))
                        : $ownedServices->first();

                    return redirect()->route('admin.services.show', $target ?: $ownedServices->first());
                }
                $data['services'] = $client->services()->with('product')->orderBy('id', 'desc')->paginate(15);
                $data['products'] = Product::where('retired', false)->orderBy('name')->get(['id', 'name', 'server_type']);
                $optionService = app(\App\Services\ConfigOptionService::class);
                $data['productOptions'] = $data['products']->mapWithKeys(fn ($p) => [$p->id => $optionService->groupsFor($p)
                    ->flatMap(fn ($g) => $g->options)
                    ->filter(fn ($o) => $o->subs->isNotEmpty() && ($o->isChoice() || $o->isQuantity() || $o->isCheckbox()))
                    ->map(fn ($o) => [
                        'id' => $o->id,
                        'name' => $o->displayName(),
                        'type' => $o->isQuantity() ? 'quantity' : ($o->isCheckbox() ? 'checkbox' : 'choice'),
                        'min' => (int) ($o->qty_minimum ?? 0),
                        'max' => $o->qty_maximum ? (int) $o->qty_maximum : null,
                        'subs' => $o->subs->map(fn ($s) => ['id' => $s->id, 'label' => $s->displayName()])->values(),
                    ])->values()])->filter(fn ($o) => $o->isNotEmpty());
                $data['servers'] = Server::where('active', true)->orderBy('name')->get(['id', 'name', 'type']);
                break;
            case 'domains':
                $data['domains'] = $client->domains()->orderBy('id', 'desc')->paginate(15);
                $data['registrars'] = $this->activeRegistrars();
                break;
            case 'billable-items':
                $data['uninvoicedItems'] = $client->billableItems()->whereNull('invoice_id')->orderByDesc('id')->get();
                $data['invoicedItems'] = $client->billableItems()->whereNotNull('invoice_id')->orderByDesc('id')->get();
                $data['billableItems'] = $data['uninvoicedItems'];
                $data['billableAction'] = in_array($request->get('action'), ['manage', 'timebilling'], true)
                    ? (string) $request->get('action')
                    : null;
                if ($data['billableAction'] !== null) {
                    $data['billableProducts'] = Product::with('group')->orderBy('name')->get(['id', 'name', 'group_id']);
                }
                break;
            case 'invoices':
                $invoiceQuery = $client->invoices()->excludeSettledProformas();

                if ($v = trim((string) $request->get('invoice_num'))) {
                    $invoiceQuery->where('invoice_num', 'like', '%'.$v.'%');
                }
                if ($v = trim((string) $request->get('line_item'))) {
                    $invoiceQuery->whereHas('items', fn ($i) => $i->where('description', 'like', '%'.$v.'%'));
                }
                if ($v = (string) $request->get('payment_method')) {
                    $invoiceQuery->where('payment_method', $v);
                }
                if ($v = (string) $request->get('status')) {
                    $invoiceQuery->where('status', $v);
                }
                if ($request->filled('total_from')) {
                    $invoiceQuery->where('total', '>=', (float) $request->get('total_from'));
                }
                if ($request->filled('total_to')) {
                    $invoiceQuery->where('total', '<=', (float) $request->get('total_to'));
                }
                foreach (['invoice_date' => 'date', 'due_date' => 'due_date', 'date_paid' => 'date_paid'] as $param => $column) {
                    if ($request->filled($param)) {
                        $invoiceQuery->whereDate($column, (string) $request->get($param));
                    }
                }

                $data['invoices'] = $invoiceQuery->orderBy('id', 'desc')->paginate(15)->withQueryString();
                $data['invoicePaymentMethods'] = $client->invoices()
                    ->excludeSettledProformas()
                    ->whereNotNull('payment_method')
                    ->distinct()
                    ->pluck('payment_method')
                    ->filter()
                    ->values();
                break;
            case 'quotes':
                $data['quotes'] = $client->quotes()->orderByDesc('id')->paginate(15);
                break;
            case 'transactions':
                $txQuery = $client->transactions();
                $totalIn = (float) (clone $txQuery)->sum('amount_in');
                $totalFees = (float) (clone $txQuery)->sum('fees');
                $totalOut = (float) (clone $txQuery)->sum('amount_out');
                $data['transactionTotals'] = [
                    'in' => $totalIn,
                    'fees' => $totalFees,
                    'out' => $totalOut,
                    'balance' => $totalIn - $totalFees - $totalOut,
                ];
                $data['transactions'] = $txQuery->orderByDesc('date')->orderByDesc('id')->paginate(20)->withQueryString();

                $gateways = [];
                foreach (app(ModuleRegistry::class)->usableGateways() as $gw) {
                    $gateways[$gw] = payment_method_label((string) $gw);
                }
                foreach ($client->transactions()->whereNotNull('gateway')->where('gateway', '!=', '')->distinct()->pluck('gateway') as $gw) {
                    $gw = trim((string) $gw);
                    if ($gw !== '' && ! isset($gateways[$gw])) {
                        $gateways[$gw] = payment_method_label($gw);
                    }
                }
                $data['gateways'] = $gateways;
                $data['transactionAction'] = $request->get('action') === 'add' ? 'add' : null;
                break;
            case 'tickets':
                $ticketQuery = $client->tickets();
                $data['ticketStats'] = [
                    'month' => (clone $ticketQuery)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
                    'last_month' => (clone $ticketQuery)->whereBetween('created_at', [now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()])->count(),
                    'year' => (clone $ticketQuery)->whereYear('created_at', now()->year)->count(),
                    'last_year' => (clone $ticketQuery)->whereYear('created_at', now()->subYear()->year)->count(),
                ];
                if ($subject = trim((string) $request->get('subject'))) {
                    $ticketQuery->where('title', 'like', '%'.$subject.'%');
                }
                $perPage = (int) $request->get('limit', 10);
                if (! in_array($perPage, [10, 25, 50, 100], true)) {
                    $perPage = 10;
                }
                $data['tickets'] = $ticketQuery->with('department')->orderByDesc('id')->paginate($perPage)->withQueryString();
                break;
            case 'emails':
                $data['emails'] = $client->emails()->orderByDesc('date')->orderByDesc('id')->paginate(20);
                break;
            case 'notes':
                $data['notes'] = ClientNote::where('client_id', $client->id)->orderBy('id', 'desc')->get();
                break;
            case 'log':
                $logQuery = ActivityLog::forClient($client);
                if ($date = $request->get('date')) {
                    $logQuery->whereDate('date', $date);
                }
                if ($user = $request->get('user')) {
                    $logQuery->where('user', $user);
                }
                if ($description = trim((string) $request->get('description'))) {
                    $logQuery->where('description', 'like', '%'.$description.'%');
                }
                if ($ip = trim((string) $request->get('ip'))) {
                    $logQuery->where('ip_address', 'like', '%'.$ip.'%');
                }
                $data['logs'] = $logQuery->orderBy('id', 'desc')->paginate(50)->withQueryString();
                $data['logUsers'] = ActivityLog::forClient($client)
                    ->whereNotNull('user')
                    ->where('user', '!=', '')
                    ->distinct()
                    ->orderBy('user')
                    ->pluck('user');
                break;
            default: // summary
                $data = array_merge($data, $this->buildSummaryTabData($client));
                break;
        }

        return view('admin.clients.show', $data);
    }

    /**
     * Gather all WHMCS Summary tab data cleanly for a client.
     */
    protected function buildSummaryTabData(Client $client): array
    {
        $grossRevenue = (float) Transaction::revenue()->where('client_id', $client->id)->sum('amount_in');
        $clientExpenses = (float) Transaction::where('client_id', $client->id)->sum(DB::raw('COALESCE(fees, 0) + COALESCE(amount_out, 0)'));
        $incomeStats = [
            'gross' => $grossRevenue,
            'expenses' => $clientExpenses,
            'net' => $grossRevenue - $clientExpenses,
        ];

        $allServices = $client->services()->with('product:id,name,type,server_type')->orderByDesc('id')->get();
        $productStats = [
            'hosting' => ['active' => 0, 'total' => 0],
            'reseller' => ['active' => 0, 'total' => 0],
            'server' => ['active' => 0, 'total' => 0],
            'other' => ['active' => 0, 'total' => 0],
        ];
        foreach ($allServices as $svc) {
            $type = strtolower((string) ($svc->product?->type ?: $svc->product?->server_type ?: 'other'));
            $bucket = match ($type) {
                'hostingaccount', 'shared', 'hosting' => 'hosting',
                'reselleraccount', 'reseller' => 'reseller',
                'server', 'vps' => 'server',
                default => 'other',
            };
            $productStats[$bucket]['total']++;
            if (strtolower((string) $svc->status) === 'active') {
                $productStats[$bucket]['active']++;
            }
        }

        $allDomains = $client->domains()->orderByDesc('id')->get();
        $allQuotes = $client->quotes()->orderByDesc('id')->get();
        $allAddons = ServiceAddon::where('client_id', $client->id)->with(['addon:id,name', 'service.product:id,name'])->orderByDesc('id')->get();
        $affiliate = Affiliate::where('client_id', $client->id)->first();
        $affiliateSignupsCount = $affiliate
            ? (int) DB::table('affiliate_accounts')->where('affiliate_id', $affiliate->id)->count()
            : 0;

        $lastUserLogin = $client->users->sortByDesc('last_login')->first(fn ($u) => $u->last_login !== null);
        $lastLoginDate = $lastUserLogin?->last_login;
        $lastLoginIp = $lastUserLogin?->last_login_ip ?: $client->ip_address;

        return [
            'incomeStats' => $incomeStats,
            'productStats' => $productStats,
            'activeDomainCount' => $allDomains->filter(fn ($d) => strtolower((string) $d->status) === 'active')->count(),
            'acceptedQuotesCount' => $allQuotes->filter(fn ($q) => strtolower((string) $q->status) === 'accepted')->count(),
            'quotesCount' => $allQuotes->count(),
            'activeTicketCount' => $client->tickets()->whereRaw('LOWER(status) <> ?', ['closed'])->count(),
            'affiliate' => $affiliate,
            'affiliateSignupsCount' => $affiliateSignupsCount,
            'projectsCount' => Project::where('client_id', $client->id)->count(),
            'files' => ClientFile::where('client_id', $client->id)->orderByDesc('id')->get(),
            'recentEmails' => Email::where('client_id', $client->id)->orderByDesc('date')->orderByDesc('id')->limit(5)->get(),
            'emailTemplates' => EmailTemplate::where('disabled', false)
                ->whereIn('language', ['', 'en'])
                ->orderBy('name')
                ->get(['id', 'name', 'subject', 'type'])
                ->unique('name')
                ->values(),
            'paymentMethodRows' => PaymentMethod::where('client_id', $client->id)->whereNull('deleted_at')->orderByDesc('is_default')->get(),
            'summaryServices' => $allServices,
            'summaryAddons' => $allAddons,
            'summaryDomains' => $allDomains,
            'summaryQuotes' => $allQuotes,
            'paymentMethods' => $this->paymentMethods(),
            'notes' => ClientNote::where('client_id', $client->id)->orderByDesc('id')->get(),
            'clientAge' => $this->formatClientAge($client->created_at),
            'lastLoginDetails' => $lastLoginDate ? [
                'date' => $lastLoginDate->timezone(display_tz())->format('d/m/Y H:i'),
                'ip' => $lastLoginIp ?: '-',
                'host' => $lastLoginIp ?: '-',
            ] : null,
        ];
    }

    protected function formatClientAge($createdAt): string
    {
        if (! $createdAt) {
            return '0 Days';
        }
        $now = now();
        $months = (int) $createdAt->diffInMonths($now);
        if ($months >= 12) {
            $years = (int) floor($months / 12);

            return $years.' '.($years === 1 ? 'Year' : 'Years');
        }
        if ($months >= 1) {
            return $months.' '.($months === 1 ? 'Month' : 'Months');
        }
        $days = max(0, (int) $createdAt->diffInDays($now));

        return $days.' '.($days === 1 ? 'Day' : 'Days');
    }

    protected function switcherClients()
    {
        return Client::query()
            ->orderByRaw("CASE WHEN LOWER(status) = 'active' THEN 0 WHEN LOWER(status) = 'inactive' THEN 1 ELSE 2 END")
            ->orderBy('id')
            ->get(['id', 'first_name', 'last_name', 'company_name', 'email', 'status']);
    }

    public function storeNote(Request $request, Client $client)
    {
        $validated = $request->validate([
            'note' => 'required|string',
            'sticky' => 'boolean',
        ]);

        // client_notes keeps its author as a plain name in `admin`; there is no
        // admin_id column and the model does not accept one, so writing an id
        // here left every note attributed to nobody in particular. The API door
        // has always written the name.
        ClientNote::create([
            'client_id' => $client->id,
            'admin' => auth('admin')->user()?->full_name ?: 'system',
            'note' => $validated['note'],
            'sticky' => $validated['sticky'] ?? false,
        ]);

        return back()->with('success', __('messages.success.note_added'));
    }

    public function updateNote(Request $request, Client $client, ClientNote $note)
    {
        abort_if($note->client_id !== $client->id, 404);

        $validated = $request->validate([
            'note' => 'required|string',
            'sticky' => 'boolean',
        ]);

        // The composer's edit dialog can toggle sticky; the inline editors that
        // post only a note keep the stored value.
        $note->update([
            'note' => $validated['note'],
            'edited_by' => auth('admin')->user()?->full_name ?: 'system',
            'sticky' => array_key_exists('sticky', $validated) ? (bool) $validated['sticky'] : $note->sticky,
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'note' => $note->note,
                'sticky' => (bool) $note->sticky,
            ]);
        }

        return back()->with('success', __('messages.success.note_updated'));
    }

    public function destroyNote(Request $request, Client $client, ClientNote $note)
    {
        abort_if($note->client_id !== $client->id, 404);

        $note->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return back()->with('success', __('messages.success.note_deleted'));
    }

    /**
     * Attach an existing service to a client by hand.
     *
     * This is the migration path the docs describe: a customer already runs on
     * a server (from cPanel/WHMCS/manual setup) and the operator records that
     * service in PNLCS so renewals bill from here. It deliberately does NOT
     * provision anything on the panel — the account already exists — it only
     * writes the billing record, so there is no order and no module call.
     */
    public function storeService(Request $request, Client $client, ProvisioningService $provisioning)
    {
        $cycles = ['Monthly', 'Quarterly', 'Semi-Annually', 'Annually', 'Biennially', 'Triennially', 'One-Time'];

        $validated = $request->validate([
            'product_id' => ['required', Rule::exists('products', 'id')],
            // A server is required when we are going to provision on it.
            'server_id' => [Rule::requiredIf($request->boolean('provision')), 'nullable', Rule::exists('servers', 'id')],
            'domain' => ['nullable', 'string', 'max:255'],
            'billing_cycle' => ['required', Rule::in($cycles)],
            'amount' => ['required', 'numeric', 'min:0'],
            'next_due_date' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_column(ServiceStatus::cases(), 'value'))],
            'provision' => ['boolean'],
            // Link an already-existing server account (migration): the panel user id.
            'link_user_id' => ['nullable', 'string', 'max:100'],
            'config_options' => ['nullable', 'array'],
        ]);

        // Building an account on a server, or taking over one that is already
        // there, is a server action: the permission the module buttons on a
        // service ask for. Writing the billing record alone stays with "edit
        // clients".
        $linkUserId = trim((string) $request->input('link_user_id'));
        if ($request->boolean('provision') || $linkUserId !== '') {
            abort_unless(auth('admin')->user()?->hasPermission(\App\Constants\Permissions::MANAGE_SERVICES), 403);
        }

        // A panel account another live service already manages is not linked
        // a second time (claim() asks the same of a virtual server).
        if (! $request->boolean('provision') && $linkUserId !== '' && ! empty($validated['server_id'])) {
            $linkModule = app(ModuleRegistry::class)->getServerModule((string) Server::find($validated['server_id'])?->type);
            $accountOf = is_callable([$linkModule, 'linkedPanelAccount'])
                ? fn ($s) => (string) $linkModule->linkedPanelAccount($s)
                : fn ($s) => (string) (($s->module_data ?? [])['panelica_user_id'] ?? '');
            $taken = Service::where('server_id', $validated['server_id'])
                ->whereNotIn('status', ['terminated', 'cancelled', 'fraud'])
                ->get(['id', 'module_data'])
                ->first(fn ($s) => $accountOf($s) === $linkUserId);
            if ($taken) {
                return back()->withInput()->with('error', __('admin.clients.link_taken', ['service' => $taken->id]));
            }
        }

        // The product's order options (operating system, memory...), checked
        // against what the product offers before anything is written.
        $optionService = app(\App\Services\ConfigOptionService::class);
        $optionPayload = [];
        if ($request->filled('config_options')) {
            $optionPayload = $optionService->toCartPayload($optionService->normalise(
                Product::findOrFail($validated['product_id']),
                (array) $request->input('config_options'),
                $validated['billing_cycle'],
            ));
        }

        // Two modes, the way WHMCS lets you choose a module command on a manual
        // add: provision on, and we run the server module's Create to build a
        // real account; provision off, and we only write the billing record for
        // a service that already exists (migration). Provisioning starts the
        // service pending; createAccount() activates it when the module says ok.
        $provision = $request->boolean('provision');

        // Linking can be refused (the account is gone, or another service
        // took it): the billing record is then not kept either, or a service
        // linked to nothing stayed behind under the error.
        $linking = ! $provision && $linkUserId !== '';
        if ($linking) {
            DB::beginTransaction();
        }
        try {
            $service = Service::create([
                'client_id' => $client->id,
                'product_id' => $validated['product_id'],
                'server_id' => $validated['server_id'] ?? null,
                'domain' => $validated['domain'] ?? null,
                'qty' => 1,
                'first_payment_amount' => $validated['amount'],
                'amount' => $validated['amount'],
                'billing_cycle' => $validated['billing_cycle'],
                'next_due_date' => $validated['next_due_date'] ?? null,
                'registration_date' => now()->toDateString(),
                'status' => $provision ? ServiceStatus::Pending->value : $validated['status'],
                'auto_renew' => true,
            ]);

            $optionService->attachToService($service, $optionPayload);

            ActivityLog::log(
                $provision
                    ? "Service #{$service->id} added to client #{$client->id} and provisioned on the server"
                    : "Existing service #{$service->id} added to client #{$client->id} (manual migration)",
                auth('admin')->user()?->full_name ?: 'admin',
                $client->id,
            );

            // Migration: link this billing record to an account that already exists
            // on the server so PNLCS can manage it. suspend()/terminate() address the
            // panel user id stored in module_data; we also copy the username for show.
            $linked = false;
            if (! $provision && $linkUserId !== '') {
                // A virtual server is linked by tagging the guest for this service.
                $module = $service->server ? app(ModuleRegistry::class)->getServerModule($service->server->type) : null;
                if ($module instanceof \Modules\Servers\Proxmox\ProxmoxModule) {
                    $claimed = $module->claim($service, (int) $linkUserId);
                    if (! $claimed['success']) {
                        DB::rollBack();

                        return back()->withInput()->with('error', $claimed['message']);
                    }
                    DB::commit();

                    return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'services'])
                        ->with('success', $claimed['message']);
                }
                // A module that records its own account ids (Plesk: subscription
                // and owner) links the service itself.
                if (is_callable([$module, 'linkAccount'])) {
                    $linkResult = $module->linkAccount($service, $linkUserId);
                    if (! $linkResult['success']) {
                        DB::rollBack();

                        return back()->withInput()->with('error', $linkResult['message']);
                    }
                    DB::commit();

                    return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'services'])
                        ->with('success', $linkResult['message']);
                }
                if ($service->server) {
                    $module = app(ModuleRegistry::class)->getServerModule($service->server->type);
                    if ($module && method_exists($module, 'listAccounts')) {
                        foreach ($module->listAccounts($service->server) as $a) {
                            if (($a['id'] ?? '') === $linkUserId) {
                                $service->username = $a['username'] ?? $service->username;
                                break;
                            }
                        }
                    }
                }
                $service->module_data = ['panelica_user_id' => $linkUserId];
                $service->save();
                $linked = true;
                DB::commit();
            }
        } catch (\Throwable $e) {
            if ($linking) {
                DB::rollBack();
            }

            throw $e;
        }

        $redirect = redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'services']);

        if ($provision) {
            $result = $provisioning->createAccount($service);

            return ($result['success'] ?? false)
                ? $redirect->with('success', __('admin.clients.service_provisioned'))
                : $redirect->with('error', __('admin.clients.service_provision_failed', ['error' => $result['message'] ?? '']));
        }

        return $redirect->with('success', __($linked ? 'admin.clients.service_linked' : 'admin.clients.service_added'));
    }

    /**
     * The accounts that already exist on a server, for the "link existing
     * account" picker when adding a service by hand. Returns an empty list for
     * modules that cannot enumerate accounts, so the picker just stays empty.
     */
    public function serverAccounts(Server $server)
    {
        $module = app(ModuleRegistry::class)->getServerModule($server->type);

        $accounts = ($module && method_exists($module, 'listAccounts'))
            ? $module->listAccounts($server)
            : [];

        return response()->json(['accounts' => $accounts]);
    }

    /**
     * The active registrars as [module key => display name], for the client
     * domain form. Matches the registrars screen: a registrar is active when
     * its "visible" setting is on (manual defaults on).
     */
    protected function activeRegistrars(): array
    {
        $registry = app(ModuleRegistry::class);
        $visible = RegistrarSettings::where('setting', 'visible')->pluck('value', 'registrar');

        return collect($registry->getRegistrarModules())
            ->filter(function (string $name) use ($visible): bool {
                return $name === 'manual'
                    ? $visible->get($name, '1') !== '0'
                    : $visible->get($name) === '1';
            })
            ->mapWithKeys(function (string $name) use ($registry): array {
                $module = $registry->getRegistrarModule($name);

                return [$name => $module?->getModuleName() ?? ucfirst($name)];
            })
            ->sort()
            ->toArray();
    }

    /**
     * Record a domain the client already has registered elsewhere as a
     * billing-only entry (migration), the same way storeService links an
     * existing service. No registrar API call is made — this only writes the
     * billing record so PNLCS renews it from next_due_date + recurring_amount.
     */
    public function storeDomainForClient(Request $request, Client $client)
    {
        // Validate what the operator meant, not the raw paste: normalise the
        // scheme, www, path, port and trailing dot away first, then require a
        // real domain name that is not already in the panel for anyone.
        $request->merge(['domain' => Domain::normalise($request->input('domain'))]);

        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:253', function ($attribute, $value, $fail) {
                if (! filter_var($value, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) || ! str_contains((string) $value, '.')) {
                    $fail(__('admin.clients.domain_invalid'));

                    return;
                }
                if (Domain::where('domain', $value)->exists()) {
                    $fail(__('admin.clients.domain_exists'));
                }
            }],
            'registrar' => ['nullable', 'string', 'max:100'],
            'registration_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date'],
            'next_due_date' => ['nullable', 'date'],
            // Renewal only fires when recurring_amount > 0, so it is required —
            // migrating a domain the operator wants billed with a zero price
            // would silently never raise a renewal invoice.
            'recurring_amount' => ['required', 'numeric', 'min:0'],
            'first_payment_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(array_column(DomainStatus::cases(), 'value'))],
        ]);

        $domain = Domain::create([
            'client_id' => $client->id,
            'type' => 'register',
            'domain' => Domain::normalise($validated['domain']),
            'registrar' => $validated['registrar'] ?? null,
            'registration_date' => $validated['registration_date'] ?? null,
            'expiry_date' => $validated['expiry_date'] ?? null,
            'next_due_date' => $validated['next_due_date'] ?? null,
            'recurring_amount' => $validated['recurring_amount'],
            'first_payment_amount' => $validated['first_payment_amount'] ?? $validated['recurring_amount'],
            'payment_method' => ($validated['payment_method'] ?? null) ?: null,
            'status' => $validated['status'],
        ]);

        ActivityLog::log(
            "Existing domain #{$domain->id} ({$domain->domain}) added to client #{$client->id} (manual migration)",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id,
        );

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'domains'])
            ->with('success', __('admin.clients.domain_added'));
    }

    public function edit(Client $client)
    {
        $client->load('contacts', 'group', 'currency');
        $groups = ClientGroup::orderBy('name')->get();
        $currencies = Currency::all();
        $customFields = CustomField::clientFields()->with(['values' => fn ($q) => $q->where('rel_id', $client->id)])->get();
        $paymentMethods = $this->paymentMethods();
        $languages = \App\Models\Language::orderBy('name')->get();
        $switcherClients = $this->switcherClients();
        $notesCount = ClientNote::where('client_id', $client->id)->count();
        $marketingConsent = MarketingConsent::where('client_id', $client->id)->first();
        $marketingHistory = ActivityLog::where('client_id', $client->id)
            ->where('description', 'like', 'Marketing email consent%')
            ->orderByDesc('id')
            ->get();

        $acvVerification = null;
        if (Schema::hasTable('acv_verifications')) {
            $acvVerification = DB::table('acv_verifications')->where('client_id', $client->id)->first();
        }

        return view('admin.clients.edit', compact(
            'client',
            'groups',
            'currencies',
            'customFields',
            'paymentMethods',
            'languages',
            'switcherClients',
            'notesCount',
            'marketingConsent',
            'marketingHistory',
            'acvVerification'
        ));
    }

    /**
     * Payment methods the client's default can be picked from: every usable
     * gateway plus the offline options offered on the invoice form.
     *
     * @return array<int, string>
     */
    protected function paymentMethods(): array
    {
        $gateways = app(ModuleRegistry::class)->usableGateways();

        if (! in_array('banktransfer', $gateways, true)) {
            $gateways[] = 'banktransfer';
        }

        $gateways[] = 'manual';

        return $gateways;
    }

    public function update(Request $request, Client $client)
    {
        // Normalize WHMCS "Default" (empty) or full language name ("english") -> ISO code before validation
        if ($request->has('language')) {
            $rawLang = strtolower(trim((string) $request->input('language')));
            if ($rawLang === '' || $rawLang === 'default') {
                $request->merge(['language' => (string) (Setting::get('DefaultLanguage', 'en') ?: 'en')]);
            } elseif (strlen($rawLang) > 10) {
                $matched = \App\Models\Language::whereRaw('LOWER(name) = ?', [$rawLang])->value('code');
                $request->merge(['language' => $matched ?: substr($rawLang, 0, 10)]);
            } else {
                $matched = \App\Models\Language::whereRaw('LOWER(code) = ? OR LOWER(name) = ?', [$rawLang, $rawLang])->value('code');
                if ($matched) {
                    $request->merge(['language' => $matched]);
                }
            }
        }

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            // Excluding the row being edited: without it a client's own
            // address counted as taken and no change could be saved at all.
            'email' => ['required', 'email', 'max:255', Rule::unique('clients', 'email')->ignore($client->id)->withoutTrashed()],
            'billing_email' => 'nullable|email|max:255',
            'company_name' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:20',
            'client_type' => 'nullable|in:individual,company',
            'tax_office' => 'nullable|string|max:100',
            'national_id' => 'nullable|string|max:20',
            'address1' => 'nullable|string|max:255',
            'address2' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'postcode' => 'nullable|string|max:20',
            // The column will not hold a null, so asking beats a 500.
            'country' => 'required|string|size:2',
            'phone_number' => 'nullable|string|max:30',
            'phone_prefix' => 'nullable|string|max:4',
            'status' => 'required|in:active,inactive,closed',
            'group_id' => 'nullable|exists:client_groups,id',
            'currency_id' => 'nullable|exists:currencies,id',
            'default_payment_method' => 'nullable|string|max:50',
            'billing_contact_id' => ['nullable', 'integer', Rule::exists('contacts', 'id')->where('client_id', $client->id)],
            'language' => 'nullable|string|max:10',
            'password' => 'nullable|string|min:8|confirmed',
            'tax_exempt' => 'sometimes|boolean',
            'override_auto_suspend' => 'sometimes|boolean',
            'late_fee_overide' => 'sometimes|boolean',
            'overdue_notices_overide' => 'sometimes|boolean',
            'separate_invoices' => 'sometimes|boolean',
            'allow_sso' => 'sometimes|boolean',
            'notes' => 'nullable|string',
        ]);

        // WHMCS Email Notifications 6-checkbox matrix
        if ($request->boolean('has_profile_switches')) {
            $types = ['general', 'invoice', 'support', 'product', 'domain', 'affiliate'];
            $submitted = (array) $request->input('email_preferences', []);
            $prefs = [];
            foreach ($types as $t) {
                $prefs[$t] = ! empty($submitted[$t]);
            }
            $validated['email_preferences'] = $prefs;

            // Invert WHMCS "Disable CC Processing" -> auto_charge
            $validated['auto_charge'] = ! $request->boolean('disable_cc_processing');

            // Invert WHMCS "Late Fees ON" / "Overdue Notices ON" -> *_overide=false
            if ($request->has('late_fees_enabled')) {
                $validated['late_fee_overide'] = ! $request->boolean('late_fees_enabled');
            }
            if ($request->has('overdue_notices_enabled')) {
                $validated['overdue_notices_overide'] = ! $request->boolean('overdue_notices_enabled');
            }
            $validated['separate_invoices'] = $request->boolean('separate_invoices');
            $validated['allow_sso'] = $request->boolean('allow_sso');
        }

        // Handle optional phone prefix stripping so saving clean local digits + prefix doesn't double-prefix
        if (! empty($validated['phone_prefix']) && isset($validated['phone_number'])) {
            $p = ltrim((string) $validated['phone_prefix'], '+');
            $num = ltrim((string) $validated['phone_number']);
            if (str_starts_with($num, '+'.$p)) {
                $validated['phone_number'] = ltrim(substr($num, strlen($p) + 1), '. ');
            }
        }

        $login = \App\Services\ClientLoginEmail::loginToMove($client, (string) $client->email, $validated['email']);
        $opensLogin = ! empty($validated['password']) && ! $client->users()->exists();
        if (($login && \App\Services\ClientLoginEmail::takenByAnother($login, $validated['email']))
            || ($opensLogin && User::where('email', $validated['email'])->exists())) {
            return back()->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors(['email' => __('admin.clients.login_email_taken')]);
        }

        $password = $validated['password'] ?? null;
        unset($validated['password'], $validated['password_confirmation']);

        // Only pass columns that exist in current schema (safety during mixed migrations)
        foreach (['email_preferences', 'allow_sso', 'billing_contact_id', 'overdue_notices_overide', 'separate_invoices'] as $optionalCol) {
            if (! Schema::hasColumn('clients', $optionalCol)) {
                unset($validated[$optionalCol]);
            }
        }

        $client->update($validated);
        $this->saveCustomFieldValues($client, $request);

        if ($request->boolean('has_profile_switches') && $request->has('marketing_opt_in')) {
            MarketingConsent::record(
                $client,
                $request->boolean('marketing_opt_in'),
                'admin',
                $request->ip()
            );
        }

        if (! empty($password)) {
            $this->setClientPassword($client, $password);
        }

        if ($login) {
            \App\Services\ClientLoginEmail::move($login, $validated['email']);

            return redirect()->route('admin.clients.show', $client)
                ->with('success', __('admin.clients.updated_login_moved', ['email' => $validated['email']]));
        }

        return redirect()->route('admin.clients.show', $client)->with('success', __('messages.success.client_updated'));
    }

    /**
     * AJAX toggle for WHMCS Summary top-right header pills.
     */
    public function toggleFlag(Request $request, Client $client)
    {
        $validated = $request->validate([
            'flag' => ['required', Rule::in(['tax_exempt', 'auto_charge', 'overdue_notices_overide', 'late_fee_overide'])],
        ]);

        $flag = $validated['flag'];
        if (! Schema::hasColumn('clients', $flag)) {
            return response()->json(['success' => false, 'message' => 'Column unavailable.'], 422);
        }

        $newValue = ! (bool) $client->{$flag};
        $client->forceFill([$flag => $newValue])->save();

        // For tax_exempt & auto_charge: true => "Yes" (green).
        // For *_overide: override=true means DISABLED ("No" red), override=false means ENABLED ("Yes" green).
        $isEnabled = str_ends_with($flag, '_overide') ? ! $newValue : $newValue;

        ActivityLog::log(
            "Updated client flag {$flag} -> ".($isEnabled ? 'Yes' : 'No'),
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id
        );

        return response()->json([
            'success' => true,
            'flag' => $flag,
            'enabled' => $isEnabled,
            'display' => $isEnabled ? 'Yes' : 'No',
        ]);
    }

    /**
     * Save Admin Notes from Summary card.
     */
    public function saveAdminNotes(Request $request, Client $client)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string',
        ]);

        $client->update(['notes' => $validated['notes'] ?? null]);

        return back()->with('success', __('admin.clients.admin_notes_saved'));
    }

    /**
     * Create an Add Funds invoice for this client.
     */
    public function createAddFundsInvoice(Request $request, Client $client, InvoiceService $invoiceService)
    {
        $validated = $request->validate([
            'amount' => 'required|numeric|min:0.01|max:1000000',
            'payment_method' => 'nullable|string|max:50',
        ]);

        $invoice = $invoiceService->createInvoice($client, [
            [
                'type' => 'AddFunds',
                'rel_id' => 0,
                'description' => __('client.add_funds.description', ['default' => 'Add Funds']) ?: 'Add Funds',
                'amount' => round((float) $validated['amount'], 2),
                'taxed' => false,
            ],
        ], [
            'payment_method' => $validated['payment_method'] ?: $client->billingPaymentMethod(),
        ]);

        ActivityLog::log(
            "Created Add Funds invoice #{$invoice->invoice_num} for client #{$client->id}",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id,
            $invoice->id
        );

        return redirect()->route('admin.invoices.show', $invoice)
            ->with('success', __('admin.clients.add_funds_created', ['num' => $invoice->invoice_num]));
    }

    /**
     * Generate any due invoices specifically for this client.
     */
    public function generateDueInvoices(Request $request, Client $client, InvoiceService $invoiceService, InvoiceGenerationService $generator)
    {
        $cutoff = $generator->billingWindow()[0];
        $generated = 0;

        $dueServices = Service::with('client', 'product')
            ->where('client_id', $client->id)
            ->where('status', 'active')
            ->where('auto_renew', true)
            ->whereNotNull('next_due_date')
            ->where('next_due_date', '<=', $cutoff)
            ->where('amount', '>', 0)
            ->whereDoesntHave('client.invoices', fn ($q) => $q
                ->whereNotIn('status', \App\Enums\InvoiceStatus::settled())
                ->whereHas('items', fn ($i) => $i->where('type', 'Hosting')->whereColumn('rel_id', 'services.id')))
            ->get();

        $dueDomains = Domain::where('client_id', $client->id)
            ->whereIn('status', ['active', 'grace'])
            ->where(fn ($q) => $q->whereNull('payment_method')->orWhere('payment_method', '!=', 'none'))
            ->whereNotNull('next_due_date')
            ->where('next_due_date', '<=', $cutoff)
            ->where('recurring_amount', '>', 0)
            ->whereDoesntHave('client.invoices', fn ($q) => $q
                ->whereNotIn('status', \App\Enums\InvoiceStatus::settled())
                ->whereHas('items', fn ($i) => $i->where('type', 'Domain')->whereColumn('rel_id', 'domains.id')))
            ->get();

        $dueCharges = BillableItem::where('client_id', $client->id)
            ->whereNull('invoice_id')
            ->where('recur', false)
            ->where(fn ($q) => $q->whereNull('due_date')->orWhere('due_date', '<=', $cutoff))
            ->get();

        $items = [];
        foreach ($dueServices as $svc) {
            $items[] = [
                'type' => 'Hosting',
                'rel_id' => $svc->id,
                'description' => ($svc->product?->name ?? 'Hosting Service').($svc->domain ? " ({$svc->domain})" : ''),
                'amount' => (float) $svc->amount,
                'taxed' => $svc->product->tax ?? true,
            ];
        }
        foreach ($dueDomains as $dom) {
            $items[] = [
                'type' => 'Domain',
                'rel_id' => $dom->id,
                'description' => "Domain Renewal - {$dom->domain}",
                'amount' => (float) $dom->recurring_amount,
                'taxed' => true,
            ];
        }
        foreach ($dueCharges as $charge) {
            $items[] = [
                'type' => 'BillableItem',
                'rel_id' => $charge->id,
                'description' => $charge->description,
                'amount' => (float) $charge->amount,
                'taxed' => true,
            ];
        }

        if ($items !== []) {
            $invoice = $invoiceService->createInvoice($client, $items);
            if ($dueCharges->isNotEmpty()) {
                BillableItem::whereIn('id', $dueCharges->pluck('id'))->update(['invoice_id' => $invoice->id]);
            }
            $generated = 1;
        }

        return back()->with('success', __('admin.clients.due_invoices_generated', ['count' => $generated]));
    }

    /**
     * Securely store an uploaded client file outside web root.
     */
    public function uploadFile(Request $request, Client $client)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'file' => 'required|file|max:10240|mimes:pdf,png,jpg,jpeg,gif,webp,txt,csv,doc,docx,xls,xlsx,zip',
            'admin_only' => 'boolean',
        ]);

        $uploaded = $request->file('file');
        $safeExt = preg_replace('/[^a-z0-9]/i', '', strtolower((string) ($uploaded->guessExtension() ?: $uploaded->getClientOriginalExtension() ?: 'bin')));
        $storedName = Str::uuid()->toString().($safeExt !== '' ? '.'.$safeExt : '');
        $relativeDir = 'private/client_files/'.$client->id;

        Storage::disk('local')->putFileAs($relativeDir, $uploaded, $storedName);

        ClientFile::create([
            'client_id' => $client->id,
            'title' => $validated['title'],
            'filename' => $relativeDir.'/'.$storedName,
            'admin_only' => $request->boolean('admin_only'),
        ]);

        ActivityLog::log(
            "Uploaded file '{$validated['title']}' for client #{$client->id}",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id
        );

        return back()->with('success', __('admin.clients.file_uploaded'));
    }

    /**
     * Securely download a client file with path traversal verification.
     */
    public function downloadFile(Client $client, ClientFile $file)
    {
        abort_if($file->client_id !== $client->id, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($file->filename), 404);

        $baseDir = realpath($disk->path('private/client_files/'.$client->id));
        $targetPath = realpath($disk->path($file->filename));
        abort_if(! $baseDir || ! $targetPath || ! str_starts_with($targetPath, $baseDir.DIRECTORY_SEPARATOR), 404);

        $downloadName = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename($file->title));
        $ext = pathinfo($targetPath, PATHINFO_EXTENSION);
        if ($ext && ! str_ends_with(strtolower($downloadName), '.'.strtolower($ext))) {
            $downloadName .= '.'.$ext;
        }

        return response()->download($targetPath, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'attachment; filename="'.$downloadName.'"',
        ]);
    }

    /**
     * Delete a client file record and stored file.
     */
    public function deleteFile(Client $client, ClientFile $file)
    {
        abort_if($file->client_id !== $client->id, 404);

        $disk = Storage::disk('local');
        if ($disk->exists($file->filename)) {
            $disk->delete($file->filename);
        }

        $title = $file->title;
        $file->delete();

        ActivityLog::log(
            "Deleted file '{$title}' from client #{$client->id}",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id
        );

        return back()->with('success', __('admin.clients.file_deleted'));
    }

    /**
     * Dispatch email or jump to New Message composer for this client.
     */
    public function sendEmail(Request $request, Client $client)
    {
        $templateId = (string) $request->input('template_id', 'new');
        if ($templateId === 'new' || $templateId === '') {
            return redirect()->route('admin.bulk.mass-email', ['client_ids' => [$client->id]]);
        }

        $template = EmailTemplate::findOrFail((int) $templateId);
        if (! $client->email) {
            return back()->with('error', __('admin.clients.card_request_no_email'));
        }

        $replacements = [
            '{$client_name}' => e($client->full_name),
            '{$client_first_name}' => e($client->first_name),
            '{$client_last_name}' => e($client->last_name),
            '{$client_email}' => e($client->email),
            '{$client_id}' => (string) $client->id,
            '{$company_name}' => e((string) Setting::get('CompanyName', config('app.name'))),
        ];

        $subject = strtr((string) $template->subject, [
            '{$client_name}' => $client->full_name,
            '{$client_first_name}' => $client->first_name,
            '{$client_last_name}' => $client->last_name,
            '{$client_email}' => $client->email,
            '{$client_id}' => (string) $client->id,
            '{$company_name}' => (string) Setting::get('CompanyName', config('app.name')),
        ]);
        $body = strtr((string) $template->message, $replacements);

        Mail::to($client->email)->send(new \App\Mail\BulkMassMail($subject, $body, $client->full_name));

        Email::create([
            'client_id' => $client->id,
            'subject' => $subject,
            'message' => $body,
            'date' => now(),
            'to' => $client->email,
            'pending' => false,
            'failed' => false,
        ]);

        ActivityLog::log(
            "Sent email template '{$template->name}' to client #{$client->id}",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id
        );

        return back()->with('success', __('admin.clients.email_sent_to_client', ['email' => $client->email]));
    }

    /**
     * Activate client as an affiliate and open affiliate record.
     */
    public function activateAffiliate(Client $client, AffiliateService $affiliateService)
    {
        $affiliate = $affiliateService->activateAffiliate($client);

        return redirect()->route('admin.affiliates.show', $affiliate)
            ->with('success', __('messages.success.affiliate_activated'));
    }

    /**
     * Set client status to Closed.
     */
    public function closeAccount(Client $client)
    {
        $client->update(['status' => ClientStatus::Closed->value]);

        ActivityLog::log(
            "Closed client account #{$client->id}",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id
        );

        return back()->with('success', __('admin.clients.client_closed'));
    }

    /**
     * Merge another client into this client (or vice versa) inside a transaction.
     */
    public function mergeClient(Request $request, Client $client)
    {
        $validated = $request->validate([
            'other_client_id' => ['required', 'integer', 'exists:clients,id', Rule::notIn([$client->id])],
            'direction' => ['required', Rule::in(['from_other', 'into_other'])],
        ]);

        $other = Client::findOrFail((int) $validated['other_client_id']);
        $target = $validated['direction'] === 'into_other' ? $other : $client;
        $source = $validated['direction'] === 'into_other' ? $client : $other;

        DB::transaction(function () use ($source, $target) {
            DB::table('services')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('service_addons')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('domains')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('orders')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('invoices')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('quotes')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('transactions')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('tickets')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('credits')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('billable_items')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('contacts')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('client_notes')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('client_files')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('emails')->where('client_id', $source->id)->update(['client_id' => $target->id]);
            DB::table('payment_methods')->where('client_id', $source->id)->update(['client_id' => $target->id]);

            if ((float) $source->credit > 0) {
                $target->increment('credit', (float) $source->credit);
                $source->update(['credit' => 0]);
            }

            foreach ($source->users()->get() as $usr) {
                if (! $target->users()->where('users.id', $usr->id)->exists()) {
                    $target->users()->attach($usr->id, ['owner' => false]);
                }
            }
            $source->users()->detach();
            $source->update(['status' => ClientStatus::Closed->value]);
            $source->delete();

            ActivityLog::log(
                "Merged client #{$source->id} into client #{$target->id}",
                auth('admin')->user()?->full_name ?: 'admin',
                $target->id
            );
        });

        return redirect()->route('admin.clients.show', $target)
            ->with('success', __('admin.clients.clients_merged'));
    }

    /**
     * Add a contact directly from the Client Contacts tab.
     */
    public function storeContact(Request $request, Client $client)
    {
        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'company_name' => 'nullable|string|max:255',
            'address1' => 'nullable|string|max:255',
            'address2' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'postcode' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:2',
            'phone_number' => 'nullable|string|max:30',
        ]);

        $contact = Contact::create($validated + [
            'client_id' => $client->id,
            'general_emails' => $request->boolean('general_emails'),
            'invoice_emails' => $request->boolean('invoice_emails'),
            'support_emails' => $request->boolean('support_emails'),
            'product_emails' => $request->boolean('product_emails'),
            'domain_emails' => $request->boolean('domain_emails'),
        ]);

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'contacts', 'contact' => $contact->id])
            ->with('success', __('messages.success.saved'));
    }

    /**
     * Save the Contacts tab form when an existing contact is selected.
     */
    public function updateContact(Request $request, Client $client, Contact $contact)
    {
        abort_if($contact->client_id !== $client->id, 404);

        $validated = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'company_name' => 'nullable|string|max:255',
            'address1' => 'nullable|string|max:255',
            'address2' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'postcode' => 'nullable|string|max:20',
            'country' => 'nullable|string|max:2',
            'phone_number' => 'nullable|string|max:30',
        ]);

        $contact->update($validated + [
            'general_emails' => $request->boolean('general_emails'),
            'invoice_emails' => $request->boolean('invoice_emails'),
            'support_emails' => $request->boolean('support_emails'),
            'product_emails' => $request->boolean('product_emails'),
            'domain_emails' => $request->boolean('domain_emails'),
        ]);

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'contacts', 'contact' => $contact->id])
            ->with('success', __('messages.success.saved'));
    }

    /**
     * Users tab: attach an existing customer login to this client.
     */
    public function associateUser(Request $request, Client $client)
    {
        $validated = $request->validate(['email' => 'required|email|max:255']);

        $user = User::where('email', $validated['email'])->first();
        if (! $user) {
            return back()->withErrors(['email' => __('admin.clients.user_not_found')])->withInput();
        }

        if ($client->users()->whereKey($user->id)->exists()) {
            return back()->withErrors(['email' => __('admin.clients.user_already_associated')])->withInput();
        }

        $client->users()->attach($user->id, ['owner' => false]);

        ActivityLog::log(
            "Associated user #{$user->id} ({$user->email}) with client #{$client->id}",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id
        );

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'users'])
            ->with('success', __('messages.success.saved'));
    }

    /**
     * Users tab: detach a sub-account login from this client.
     */
    public function detachUser(Client $client, User $user)
    {
        $pivot = $client->users()->whereKey($user->id)->first();
        abort_if(! $pivot, 404);
        abort_if((bool) $pivot->pivot?->owner, 403, __('admin.clients.cannot_remove_owner'));

        $client->users()->detach($user->id);

        ActivityLog::log(
            "Removed user #{$user->id} ({$user->email}) from client #{$client->id}",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id
        );

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'users'])
            ->with('success', __('messages.success.deleted'));
    }

    /**
     * Users tab: set a new password for a sub-account login.
     */
    public function setUserPassword(Request $request, Client $client, User $user)
    {
        abort_if(! $client->users()->whereKey($user->id)->exists(), 404);

        $validated = $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);

        $user->update(['password' => $validated['password']]);

        ActivityLog::log(
            "Changed password for user #{$user->id} ({$user->email}) of client #{$client->id}",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id
        );

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'users'])
            ->with('success', __('admin.clients.password_changed'));
    }

    /**
     * Users tab: email the login its password reset link.
     */
    public function sendUserPasswordReset(Client $client, User $user, PasswordResetSender $sender)
    {
        abort_if(! $client->users()->whereKey($user->id)->exists(), 404);

        $sender->send($user->email);

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'users'])
            ->with('success', __('admin.clients.reset_email_sent'));
    }

    /**
     * Billable Items tab: add an item to this client.
     */
    public function storeBillableItems(Request $request, Client $client)
    {
        $validated = $request->validate([
            'product_id' => 'nullable|integer|exists:products,id',
            'description' => 'required|string|max:255',
            'quantity' => 'nullable|numeric|min:0',
            'unit' => 'nullable|in:hours,qty',
            'amount' => 'required|numeric|min:0',
            'invoice_action' => 'nullable|in:dont_invoice,next_cron,next_invoice,normal_due,recur',
            'recur_interval' => 'nullable|integer|min:0',
            'recur_cycle' => 'nullable|string|max:32',
            'recur_for' => 'nullable|integer|min:0',
            'due_date' => 'nullable|date',
            'invoice_count' => 'nullable|integer|min:0',
        ]);

        $action = $validated['invoice_action'] ?? 'dont_invoice';
        $recurring = $action === 'recur';

        BillableItem::create([
            'client_id' => $client->id,
            'product_id' => $validated['product_id'] ?? null,
            'description' => $validated['description'],
            'quantity' => $validated['quantity'] ?? 0,
            'unit' => $validated['unit'] ?? 'hours',
            'amount' => $validated['amount'],
            'invoice_action' => $action,
            'invoice_count' => $validated['invoice_count'] ?? 0,
            'recur' => $recurring,
            'recur_interval' => $recurring ? ($validated['recur_interval'] ?? 0) : 0,
            'recur_cycle' => $recurring ? ($validated['recur_cycle'] ?? 'never') : null,
            'recur_for' => $recurring ? ($validated['recur_for'] ?? 0) : 0,
            'due_date' => $validated['due_date'] ?? null,
        ]);

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'billable-items'])
            ->with('success', __('messages.success.billable_item_created'));
    }

    /**
     * Billable Items tab: the WHMCS "Add Time Billing Entries" screen. Every
     * filled row becomes one uninvoiced billable item priced at hours x rate.
     */
    public function storeTimeBillingEntries(Request $request, Client $client)
    {
        $validated = $request->validate([
            'entries' => 'required|array',
            'entries.*.product_id' => 'nullable|integer|exists:products,id',
            'entries.*.description' => 'nullable|string|max:255',
            'entries.*.hours' => 'nullable|numeric|min:0',
            'entries.*.rate' => 'nullable|numeric|min:0',
        ]);

        $created = 0;
        $names = Product::whereIn('id', collect($validated['entries'])->pluck('product_id')->filter()->all())->pluck('name', 'id');

        foreach ($validated['entries'] as $row) {
            $description = trim((string) ($row['description'] ?? ''));
            $hours = (float) ($row['hours'] ?? 0);
            $rate = (float) ($row['rate'] ?? 0);
            $productId = isset($row['product_id']) && $row['product_id'] !== '' ? (int) $row['product_id'] : null;

            if ($description === '' && $hours <= 0 && $rate <= 0 && $productId === null) {
                continue;
            }

            if ($description === '') {
                $description = $productId !== null ? (string) ($names[$productId] ?? '') : '';
            }

            BillableItem::create([
                'client_id' => $client->id,
                'product_id' => $productId,
                'description' => $description !== '' ? $description : __('admin.clients.time_billing_entry'),
                'quantity' => $hours,
                'unit' => 'hours',
                'rate' => $rate,
                'amount' => round($hours * $rate, 2),
                'invoice_action' => 'dont_invoice',
            ]);
            $created++;
        }

        if ($created === 0) {
            return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'billable-items', 'action' => 'timebilling'])
                ->withErrors(['entries' => __('admin.clients.no_billable_items_selected')]);
        }

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'billable-items'])
            ->with('success', __('messages.success.billable_item_created'));
    }

    /**
     * Billable Items tab: "Invoice Selected Items".
     */
    public function invoiceBillableItems(Request $request, Client $client, InvoiceService $invoiceService)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));
        $items = $client->billableItems()->whereIn('id', $ids)->whereNull('invoice_id')->get();

        if ($items->isEmpty()) {
            return back()->withErrors(['ids' => __('admin.clients.no_billable_items_selected')]);
        }

        $invoice = $invoiceService->createInvoice($client, $items->map(fn ($item) => [
            'type' => 'BillableItem',
            'rel_id' => $item->id,
            'description' => $item->description,
            'amount' => round((float) $item->amount, 2),
            'taxed' => true,
        ])->all());

        BillableItem::whereIn('id', $items->pluck('id'))->update(['invoice_id' => $invoice->id]);

        ActivityLog::log(
            "Invoiced billable items for client #{$client->id} on invoice #{$invoice->invoice_num}",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id,
            $invoice->id
        );

        return redirect()->route('admin.invoices.show', $invoice)
            ->with('success', __('admin.clients.billable_items_invoiced', ['num' => $invoice->invoice_num]));
    }

    /**
     * Billable Items tab: delete the selected items.
     */
    public function deleteBillableItems(Request $request, Client $client)
    {
        $ids = array_values(array_filter(array_map('intval', (array) $request->input('ids', []))));

        $client->billableItems()->whereIn('id', $ids)->delete();

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'billable-items'])
            ->with('success', __('messages.success.billable_item_deleted'));
    }

    /**
     * Delete a contact from the Client Contacts tab.
     */
    public function destroyContact(Client $client, Contact $contact)
    {
        abort_if($contact->client_id !== $client->id, 404);
        $contact->delete();

        return redirect()->route('admin.clients.show', ['client' => $client, 'tab' => 'contacts'])
            ->with('success', __('messages.success.deleted'));
    }

    /**
     * Handle WHMCS Summary bottom With Selected & Bulk Actions bar.
     */
    public function summaryBulkAction(Request $request, Client $client, InvoiceService $invoiceService, ProvisioningService $provisioning)
    {
        $serviceIds = array_values(array_filter(array_map('intval', (array) $request->input('selproducts', []))));
        $addonIds = array_values(array_filter(array_map('intval', (array) $request->input('seladdons', []))));
        $domainIds = array_values(array_filter(array_map('intval', (array) $request->input('seldomains', []))));

        $services = Service::where('client_id', $client->id)->whereIn('id', $serviceIds)->with('product')->get();
        $addons = ServiceAddon::where('client_id', $client->id)->whereIn('id', $addonIds)->with('addon')->get();
        $domains = Domain::where('client_id', $client->id)->whereIn('id', $domainIds)->get();

        $totalSelected = $services->count() + $addons->count() + $domains->count();
        if ($totalSelected === 0) {
            return back()->with('warning', __('admin.clients.no_items_selected'));
        }

        // Invoice Selected Items
        if ($request->filled('inv')) {
            $items = [];
            foreach ($services as $svc) {
                $items[] = [
                    'type' => 'Hosting',
                    'rel_id' => $svc->id,
                    'description' => ($svc->product?->name ?? 'Service').($svc->domain ? " ({$svc->domain})" : ''),
                    'amount' => (float) $svc->amount,
                    'taxed' => $svc->product->tax ?? true,
                ];
            }
            foreach ($addons as $add) {
                $items[] = [
                    'type' => 'Addon',
                    'rel_id' => $add->id,
                    'description' => $add->label(),
                    'amount' => (float) $add->amount,
                    'taxed' => true,
                ];
            }
            foreach ($domains as $dom) {
                $items[] = [
                    'type' => 'Domain',
                    'rel_id' => $dom->id,
                    'description' => 'Domain - '.$dom->domain,
                    'amount' => (float) $dom->recurring_amount,
                    'taxed' => true,
                ];
            }
            $invoice = $invoiceService->createInvoice($client, $items);

            return redirect()->route('admin.invoices.show', $invoice)
                ->with('success', __('admin.clients.add_funds_created', ['num' => $invoice->invoice_num]));
        }

        // Delete Selected Items
        if ($request->filled('del')) {
            DB::transaction(function () use ($services, $addons, $domains) {
                $addons->each->delete();
                $domains->each->delete();
                $services->each->delete();
            });

            return back()->with('success', __('admin.clients.bulk_action_completed', ['count' => $totalSelected]));
        }

        // Module commands (require manage_services permission)
        foreach (['masscreate' => 'create', 'masssuspend' => 'suspend', 'massunsuspend' => 'unsuspend', 'massterminate' => 'terminate', 'masschangepackage' => 'changepackage', 'masschangepassword' => 'changepassword'] as $param => $action) {
            if ($request->filled($param)) {
                abort_unless(auth('admin')->user()?->hasPermission(\App\Constants\Permissions::MANAGE_SERVICES), 403);
                foreach ($services as $svc) {
                    match ($action) {
                        'create' => $provisioning->createAccount($svc),
                        'suspend' => $provisioning->suspendAccount($svc, 'Admin bulk suspend'),
                        'unsuspend' => $provisioning->unsuspendAccount($svc),
                        'terminate' => $provisioning->terminateAccount($svc),
                        'changepackage' => $svc->product ? $provisioning->changePackage($svc, $svc->product) : null,
                        'changepassword' => $provisioning->changePassword($svc, Str::random(14)),
                    };
                }

                return back()->with('success', __('admin.clients.bulk_action_completed', ['count' => $services->count()]));
            }
        }

        // Mass update fields (status, payment method, suspend override date, pricing, billing cycle)
        $statusVal = strtolower(trim((string) $request->input('status', '')));
        $paymentVal = trim((string) $request->input('paymentmethod', ''));
        $billingCycle = trim((string) $request->input('billingcycle', ''));
        $firstAmt = $request->filled('firstpaymentamount') ? (float) $request->input('firstpaymentamount') : null;
        $recAmt = $request->filled('recurringamount') ? (float) $request->input('recurringamount') : null;
        $nextDue = $request->filled('nextduedate') ? trim((string) $request->input('nextduedate')) : null;
        $suspendUntil = $request->boolean('overideautosuspend') && $request->filled('overidesuspenduntil')
            ? trim((string) $request->input('overidesuspenduntil'))
            : null;

        DB::transaction(function () use ($services, $addons, $domains, $statusVal, $paymentVal, $billingCycle, $firstAmt, $recAmt, $nextDue, $suspendUntil) {
            foreach ($services as $svc) {
                $upd = [];
                if ($statusVal !== '' && in_array($statusVal, ['pending', 'active', 'completed', 'suspended', 'terminated', 'cancelled', 'fraud'], true)) {
                    $upd['status'] = $statusVal === 'completed' ? 'active' : $statusVal;
                }
                if ($paymentVal !== '') {
                    $upd['payment_method'] = $paymentVal;
                }
                if ($billingCycle !== '') {
                    $upd['billing_cycle'] = $billingCycle === 'Free Account' ? 'Free' : $billingCycle;
                }
                if ($firstAmt !== null) {
                    $upd['first_payment_amount'] = $firstAmt;
                }
                if ($recAmt !== null) {
                    $upd['amount'] = $recAmt;
                }
                if ($nextDue !== null) {
                    $upd['next_due_date'] = $nextDue;
                }
                if ($suspendUntil !== null) {
                    $upd['override_auto_suspend_date'] = $suspendUntil;
                }
                if ($upd !== []) {
                    $svc->update($upd);
                }
            }

            foreach ($addons as $add) {
                $upd = [];
                if ($statusVal !== '') {
                    $upd['status'] = $statusVal;
                }
                if ($billingCycle !== '') {
                    $upd['billing_cycle'] = $billingCycle;
                }
                if ($recAmt !== null) {
                    $upd['amount'] = $recAmt;
                }
                if ($nextDue !== null) {
                    $upd['next_due_date'] = $nextDue;
                }
                if ($upd !== []) {
                    $add->update($upd);
                }
            }

            foreach ($domains as $dom) {
                $upd = [];
                if ($statusVal !== '' && in_array($statusVal, array_column(DomainStatus::cases(), 'value'), true)) {
                    $upd['status'] = $statusVal;
                }
                if ($paymentVal !== '') {
                    $upd['payment_method'] = $paymentVal;
                }
                if ($firstAmt !== null) {
                    $upd['first_payment_amount'] = $firstAmt;
                }
                if ($recAmt !== null) {
                    $upd['recurring_amount'] = $recAmt;
                }
                if ($nextDue !== null) {
                    $upd['next_due_date'] = $nextDue;
                }
                if ($upd !== []) {
                    $dom->update($upd);
                }
            }
        });

        return back()->with('success', __('admin.clients.bulk_action_completed', ['count' => $totalSelected]));
    }

    /**
     * Set (or create) the linked login user's password for a client.
     */
    protected function setClientPassword(Client $client, string $password): void
    {
        $user = $client->users()->wherePivot('owner', true)->first()
            ?? $client->users()->first();

        if (! $user) {
            $user = User::create([
                'first_name' => $client->first_name,
                'last_name' => $client->last_name,
                'email' => $client->email,
                'password' => Hash::make($password),
                'is_active' => true,
            ]);

            $client->users()->attach($user->id, ['owner' => true]);

            return;
        }

        $user->password = Hash::make($password);
        $user->save();
    }

    public function destroy(Client $client)
    {
        // Deleting a client cascades their services away, but the accounts
        // themselves are never terminated on the control panel - the hosting
        // would carry on running with nothing left to say it exists or who it
        // belongs to. Terminate first, then delete.
        $live = $client->liveServiceCount();

        if ($live > 0) {
            return back()->with('error', __('admin.messages.client_has_live_services', ['count' => $live]));
        }

        // A registration outlives the panel record: delete the customer and the
        // domain row goes with them, so nothing renews it and nothing says it
        // is theirs, while it stays registered until it quietly lapses.
        $domains = $client->liveDomainCount();

        if ($domains > 0) {
            return back()->with('error', __('admin.messages.client_has_live_domains', ['count' => $domains]));
        }

        $client->delete();

        return redirect()->route('admin.clients.index')->with('success', __('messages.success.client_deleted'));
    }

    /**
     * The customer's personal data as JSON, to answer a GDPR / KVKK request
     * that came by email or post. Same document the account owner can
     * download from the client area.
     */
    public function exportPersonalData(Client $client, \App\Services\PersonalDataExport $export)
    {
        \App\Models\ActivityLog::log('Personal data export downloaded by '.(auth('admin')->user()->username ?? 'admin'), auth('admin')->user()->email ?? null, $client->id);

        return response()->json($export->build($client), 200, [
            'Content-Disposition' => 'attachment; filename="personal-data-'.$client->id.'-'.now()->format('Y-m-d').'.json"',
            'Cache-Control' => 'no-store',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Export clients list as CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $query = Client::query();
        if ($request->filled('search')) {
            $query->search($request->search);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('group_id')) {
            $query->where('group_id', $request->group_id);
        }

        $clients = $query->orderBy('id', 'asc')->get([
            'id', 'first_name', 'last_name', 'email', 'company_name',
            'status', 'country', 'phone_number', 'credit', 'created_at',
        ]);

        $rows = $clients->map(fn ($c) => [
            $c->id,
            $c->first_name,
            $c->last_name,
            $c->email,
            $c->company_name ?? '',
            $c->status->value ?? $c->status,
            $c->country ?? '',
            $c->phone_number ?? '',
            $c->credit ?? '0.00',
            $c->created_at?->format('Y-m-d H:i:s') ?? '',
        ]);

        return $this->streamCsvDownload(
            'clients-'.now()->format('Y-m-d').'.csv',
            ['ID', 'First Name', 'Last Name', 'Email', 'Company', 'Status', 'Country', 'Phone', 'Credit', 'Created At'],
            $rows
        );
    }

    /**
     * Login as a client (impersonation).
     */
    public function impersonate(Client $client)
    {
        // Store admin session info
        session(['impersonating_admin_id' => auth('admin')->id()]);
        session(['impersonating_admin_name' => auth('admin')->user()->username]);

        // Find the user associated with this client
        $user = $client->users()->first();
        if (! $user) {
            return back()->with('error', __('messages.error.no_user_linked'));
        }

        // Login as the client's user
        auth()->login($user);

        // The customer's second factor must not stand in the way of an admin
        // taking the account over: the admin has already authenticated as an
        // admin, carries the edit_clients permission, and cannot hold the
        // customer's TOTP. Without this the client area's 2fa middleware
        // bounced the admin to the customer's 2FA screen with no way through,
        // so a 2FA-enabled client could not be impersonated at all.
        session(['2fa_verified' => true]);

        // The user may belong to more than one account: open the one that was
        // clicked, not whichever happens to come first.
        session(['active_client_id' => $client->id]);

        // r141-trail: leave a record of who was in the account.
        //
        // Nine ordinary events are written to the activity log with the
        // customer's id on them and the customer's own Log tab reads them
        // back; taking the account over wrote nothing at all. Staff could sign
        // in as the customer, place an order, open a ticket, change the
        // account, and there was no record that anyone had been there - so a
        // customer saying "I never ordered that" could not be answered.
        ActivityLog::log(
            "Admin signed in as this client (account #{$client->id})",
            session('impersonating_admin_name'),
            $client->id
        );

        return redirect()->route('client.home')->with('success', __('admin.messages.viewing_as', ['name' => $client->first_name.' '.$client->last_name]));
    }

    /**
     * Email the customer the link to their own Add card page.
     *
     * Staff signed in as the customer cannot store a card for them: the card
     * and the agreement to charge it are the cardholder's
     * (App\Support\Impersonation). This is the way round it that keeps the
     * consent where it belongs. Offered only where the customer's own page
     * would offer a card, so the link never lands on a 404.
     */
    public function sendCardRequest(Client $client)
    {
        if (! \App\Support\AutoCharge::cardStorageOffered()) {
            return back()->with('error', __('admin.clients.card_request_unavailable'));
        }

        if (blank($client->email)) {
            return back()->with('error', __('admin.clients.card_request_no_email'));
        }

        \Illuminate\Support\Facades\Mail::to($client->email)->send(new \App\Mail\CardSetupRequestMail($client));

        ActivityLog::log(
            "Staff emailed client #{$client->id} a link to add a card",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id,
        );

        return back()->with('success', __('admin.clients.card_request_sent', ['email' => $client->email]));
    }

    /**
     * Confirm the account owner's email address on their behalf.
     *
     * Verification is on by default and holds an unverified customer at the
     * payment step. When the email never arrives - a typo fixed by staff, a
     * mailbox that rejects us, an account staff created over the phone - the
     * customer had no way forward and staff had no button. The address is
     * only marked as verified: nobody is signed in and nothing is sent.
     */
    public function verifyEmail(Client $client)
    {
        $login = $client->owner();

        if (! $login) {
            return back()->with('error', __('admin.clients.verify_email_no_login'));
        }

        if ($login->hasVerifiedEmail()) {
            return back()->with('success', __('admin.clients.verify_email_already', ['email' => $login->email]));
        }

        $login->markEmailAsVerified();

        ActivityLog::log(
            "Staff marked the email address of client #{$client->id} ({$login->email}) as verified",
            auth('admin')->user()?->full_name ?: 'admin',
            $client->id,
        );

        return back()->with('success', __('admin.clients.verify_email_done', ['email' => $login->email]));
    }

    /**
     * Stop impersonation and return to admin.
     */
    public function stopImpersonation()
    {
        $adminId = session('impersonating_admin_id');
        if (! $adminId) {
            return redirect()->route('admin.dashboard');
        }

        // Logout client
        auth()->logout();

        // Login back as admin
        $admin = Admin::find($adminId);
        if ($admin) {
            auth('admin')->login($admin);
        }

        // The other half of the record: when they stopped.
        if ($clientId = session('active_client_id')) {
            ActivityLog::log(
                "Admin stopped signing in as this client (account #{$clientId})",
                session('impersonating_admin_name'),
                (int) $clientId
            );
        }

        // Clear impersonation session, including the 2FA pass impersonation
        // granted itself: leaving it set would let the next real client login
        // in this browser skip its own second factor.
        session()->forget(['impersonating_admin_id', 'impersonating_admin_name', 'active_client_id', '2fa_verified']);

        return redirect()->route('admin.clients.index')->with('success', __('messages.success.impersonation_stopped'));
    }

    /**
     * Persist the submitted custom field values for a client.
     */
    protected function saveCustomFieldValues(Client $client, Request $request)
    {
        $fields = CustomField::clientFields()->get()->keyBy('id');

        foreach ($fields as $id => $field) {
            $raw = $request->input("custom_fields.$id");

            $value = is_array($raw) ? implode(', ', array_filter((array) $raw)) : (string) $raw;

            if ($value === '') {
                CustomFieldValue::where('field_id', $id)->where('rel_id', $client->id)->delete();

                continue;
            }

            CustomFieldValue::updateOrCreate(
                ['field_id' => $id, 'rel_id' => $client->id],
                ['value' => $value]
            );
        }
    }
}
