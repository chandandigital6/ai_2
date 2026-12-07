<p class="ex-note mt-5">
    Post balanced entries for your business. Posted journals are immutable; correct an entry with a reversal. This
    journal is separate from the existing basic finance ledger.</p>
@if ($can('accounting.manage'))
    <div class="ex-grid">
        <section class="ex-card">
            <h2>Add an account</h2>
            <form method="POST" action="{{ route('extensions.accounting.account', $business) }}">@csrf<label
                    class="ex-field">Account code<input name="code" required maxlength="30"
                        placeholder="CASH"></label><label class="ex-field">Name<input name="name" required
                        maxlength="150" placeholder="Cash in hand"></label><label class="ex-field">Type<select
                        name="type">
                        @foreach (['asset', 'liability', 'equity', 'income', 'expense'] as $type)
                            <option value="{{ $type }}">{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </label><input type="hidden" name="is_cash" value="0"><label class="ex-field"><input
                        type="checkbox" name="is_cash" value="1"> Cash or bank account</label><button
                    class="g-btn g-btn-primary">Create account</button></form>
        </section>
        <section class="ex-card">
            <h2>Post a journal</h2>
            <form method="POST" action="{{ route('extensions.accounting.store', $business) }}">@csrf<input
                    type="hidden" name="request_key" value="{{ (string) Str::uuid() }}"><label class="ex-field">Entry
                    date<input name="entry_date" type="date" max="{{ today()->toDateString() }}"
                        value="{{ today()->toDateString() }}" required></label><label class="ex-field">Memo<input
                        name="memo" maxlength="500" required></label>
                <div class="ex-scroll">
                    <table class="ex-table">
                        <thead>
                            <tr>
                                <th>Account</th>
                                <th>Debit ₹</th>
                                <th>Credit ₹</th>
                            </tr>
                        </thead>
                        <tbody>
                            @for ($i = 0; $i < 4; $i++)
                                <tr>
                                    <td><select name="lines[{{ $i }}][account_id]">
                                            <option value="">Unused line</option>
                                            @foreach ($data['accounts'] as $a)
                                                <option value="{{ $a->id }}">{{ $a->code }} ·
                                                    {{ $a->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input name="lines[{{ $i }}][debit_rupees]" type="number"
                                            min="0" step="0.01" value="0" style="width:100px"></td>
                                    <td><input name="lines[{{ $i }}][credit_rupees]" type="number"
                                            min="0" step="0.01" value="0" style="width:100px"></td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div><button class="g-btn g-btn-primary mt-4">Post balanced entry</button>
            </form>
        </section>
    </div>
@endif
<section class="ex-card">
    <h2>Reports</h2>
    <form id="accounting-report" class="ex-row"><label class="ex-field">From<input type="date" name="from"
                value="{{ now()->startOfMonth()->toDateString() }}" required></label><label class="ex-field">To<input
                type="date" name="to" value="{{ today()->toDateString() }}" required></label><button
            class="g-btn g-btn-primary">View trial balance and cash flow</button></form>
    <div id="accounting-report-result" class="ex-scroll" aria-live="polite"></div>
</section>
<section class="ex-card">
    <h2>Journal history</h2>
    @foreach ($data['journals'] as $j)
        <details class="ex-card">
            <summary>#{{ $j->id }} · {{ $j->entry_date }} · {{ $j->memo }}
                {{ $j->reverses_id ? '(reversal)' : '' }}</summary>
            @if ($can('accounting.manage') && !$j->reverses_id)
                <form method="POST" action="{{ route('extensions.accounting.reverse', [$business, $j->id]) }}">
                    @csrf<input type="hidden" name="request_key" value="{{ (string) Str::uuid() }}"><label
                        class="ex-field">Reversal date<input name="entry_date" type="date"
                            value="{{ today()->toDateString() }}" required></label><label class="ex-field">Reason<input
                            name="memo" maxlength="500" required></label><button
                        class="g-btn g-btn-secondary">Reverse entry</button></form>
            @endif
        </details>
    @endforeach {{ $data['journals']->withQueryString()->links('pagination.growya') }}
</section>
<script>
    document.getElementById('accounting-report').addEventListener('submit', async function(e) {
        e.preventDefault();
        const out = document.getElementById('accounting-report-result');
        out.textContent = 'Loading…';
        try {
            const r = await fetch(@json(route('extensions.accounting.reports', $business)) + '?' + new URLSearchParams(new FormData(
                this)), {
                headers: {
                    Accept: 'application/json'
                }
            });
            const j = await r.json();
            if (!r.ok) throw Error(j.message || 'Unable to load report');
            const d = j.data;
            out.replaceChildren();
            const money = v => '₹' + (Number(v) / 100).toFixed(2);
            const p = document.createElement('p');
            p.className = 'ex-output';
            p.textContent = 'Trial debit ' + money(d.trial_debit_paise) + ' · Trial credit ' + money(d
                .trial_credit_paise) + '\nIncome ' + money(d.income_paise) + ' · Expenses ' + money(d
                .expense_paise) + ' · Profit ' + money(d.profit_paise) + '\nCash in ' + money(d
                .cash_in_paise) + ' · Cash out ' + money(d.cash_out_paise) + ' · Net movement ' + money(
                d.net_cash_movement_paise);
            out.append(p);
            const t = document.createElement('table');
            t.className = 'ex-table';
            const tr = t.insertRow();
            ['Account', 'Opening', 'Debits', 'Credits', 'Closing'].forEach(v => {
                const c = document.createElement('th');
                c.textContent = v;
                tr.append(c)
            });
            d.accounts.forEach(a => {
                const row = t.insertRow();
                [a.code + ' · ' + a.name, money(a.opening_paise), money(a.debit_paise), money(a
                    .credit_paise), money(a.closing_paise)].forEach(v => row.insertCell()
                    .textContent = v)
            });
            out.append(t);
        } catch (err) {
            out.textContent = err.message
        }
    });
</script>
