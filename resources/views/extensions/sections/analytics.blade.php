<section class="ex-card">
    <h2>Daily activity</h2>
    <p class="ex-note">Activity totals are rebuilt every hour. Orders, follows and enquiries come from operational
        records; views and clicks come from captured events.</p>
    <div class="ex-scroll">
        <table class="ex-table">
            <thead>
                <tr>
                    @foreach (['Date', 'Views', 'Clicks', 'Shares', 'Orders', 'Follows', 'Enquiries', 'Notifications', 'Opened'] as $h)
                        <th>{{ $h }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($data['rows'] as $row)
                    <tr>
                        @foreach (['date', 'views', 'clicks', 'shares', 'orders', 'followers', 'enquiries', 'notifications_sent', 'notifications_opened'] as $key)
                            <td>{{ $row->$key }}</td>
                        @endforeach
                    </tr>
                @empty<tr>
                        <td colspan="9">No daily summaries yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>{{ $data['rows']->withQueryString()->links('pagination.growya') }}
</section>
