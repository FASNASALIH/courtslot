<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CourtSlot - Dashboard</title>
    <style>
        :root {
            --bg: #f4f6f8; --card: #ffffff; --ink: #14202b; --muted: #5d6b79; --line: #e3e8ee;
            --brand: #0b7a6f; --brand-ink: #ffffff; --brand-soft: #d9f1ee;
            --ok-bg: #dcfce7; --ok-ink: #166534; --warn-bg: #fef3c7; --warn-ink: #854d0e;
            --bad-bg: #fee2e2; --bad-ink: #991b1b; --info-bg: #dbeafe; --info-ink: #1e40af;
        }
        @media (prefers-color-scheme: dark) {
            :root {
                --bg: #0e151b; --card: #17212a; --ink: #e8eef3; --muted: #9aa8b5; --line: #26333f;
                --brand: #2bb3a4; --brand-ink: #06231f; --brand-soft: #123a36;
                --ok-bg: #12351f; --ok-ink: #86efac; --warn-bg: #3a2d0b; --warn-ink: #fcd34d;
                --bad-bg: #3b1515; --bad-ink: #fca5a5; --info-bg: #14264d; --info-ink: #93c5fd;
            }
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--ink); font: 15px/1.5 system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; }
        a { color: var(--brand); }
        .wrap { max-width: 1120px; margin: 0 auto; padding: 0 16px 56px; }

        /* header */
        header.top { background: var(--card); border-bottom: 1px solid var(--line); margin-bottom: 20px; }
        header.top .wrap { display: flex; gap: 12px; align-items: center; justify-content: space-between; flex-wrap: wrap; padding-top: 14px; padding-bottom: 14px; }
        .logo { font-weight: 800; font-size: 1.15rem; letter-spacing: .01em; }
        .logo span { color: var(--brand); }
        .tag { color: var(--muted); font-size: .85rem; }

        /* filter bar */
        form.filters { display: flex; flex-wrap: wrap; gap: 10px; align-items: end; background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 12px 14px; margin-bottom: 20px; }
        label { display: flex; flex-direction: column; gap: 4px; font-size: .75rem; color: var(--muted); font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
        input, select, button, .btn { font: inherit; color: var(--ink); background: var(--card); border: 1px solid var(--line); border-radius: 8px; padding: 8px 10px; }
        input[type=number] { width: 92px; }
        button.primary, .btn.primary { background: var(--brand); border-color: var(--brand); color: var(--brand-ink); font-weight: 600; cursor: pointer; }
        .btn { display: inline-block; text-decoration: none; cursor: pointer; }
        .btn.disabled { opacity: .45; pointer-events: none; }

        /* cards */
        h2 { font-size: 1.05rem; margin: 0 0 12px; }
        .section { margin-top: 26px; }
        .card { background: var(--card); border: 1px solid var(--line); border-radius: 12px; padding: 16px; }
        .grid { display: grid; gap: 14px; }
        .kpis { grid-template-columns: repeat(4, 1fr); }
        .two { grid-template-columns: 1.4fr 1fr; }
        @media (max-width: 860px) { .kpis { grid-template-columns: repeat(2, 1fr); } .two { grid-template-columns: 1fr; } }
        @media (max-width: 480px) { .kpis { grid-template-columns: 1fr; } }
        .kpi .label { color: var(--muted); font-size: .78rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
        .kpi .value { font-size: 1.9rem; font-weight: 800; line-height: 1.2; margin-top: 4px; font-variant-numeric: tabular-nums; }
        .kpi .note { color: var(--muted); font-size: .8rem; }

        /* category chips */
        .chips { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .chip { display: flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: 999px; border: 1px solid var(--line); background: var(--card); font-size: .85rem; }
        .chip strong { font-variant-numeric: tabular-nums; }

        /* badges and pills */
        .badge, .pill { display: inline-block; text-align: center; border-radius: 999px; font-weight: 700; font-size: .78rem; padding: 2px 10px; }
        .badge { min-width: 26px; }
        .cat-A, .pill.confirmed { background: var(--ok-bg); color: var(--ok-ink); }
        .cat-B { background: var(--info-bg); color: var(--info-ink); }
        .cat-C { background: var(--warn-bg); color: var(--warn-ink); }
        .cat-D, .pill.cancelled { background: var(--bad-bg); color: var(--bad-ink); }

        /* bar chart */
        .bars { display: grid; gap: 10px; }
        .bar-row { display: grid; grid-template-columns: 150px 1fr 40px; gap: 10px; align-items: center; }
        .bar-row .name { white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-size: .9rem; }
        .track { height: 12px; background: var(--line); border-radius: 6px; overflow: hidden; }
        .fill { height: 100%; background: var(--brand); border-radius: 6px; }
        .bar-row .num { text-align: right; font-weight: 700; font-variant-numeric: tabular-nums; }
        @media (max-width: 480px) { .bar-row { grid-template-columns: 100px 1fr 32px; } }

        /* top / bottom lists */
        .rank-list { list-style: none; margin: 0 0 14px; padding: 0; }
        .rank-list li { display: flex; justify-content: space-between; gap: 8px; padding: 8px 0; border-bottom: 1px solid var(--line); }
        .rank-list li:last-child { border-bottom: 0; }
        .sub { color: var(--muted); font-size: .72rem; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; margin: 0 0 4px; }

        /* tables */
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 520px; }
        th, td { padding: 10px 12px; text-align: left; border-bottom: 1px solid var(--line); white-space: nowrap; }
        th { font-size: .72rem; text-transform: uppercase; letter-spacing: .05em; color: var(--muted); background: var(--bg); }
        tr:last-child td { border-bottom: 0; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        .empty { color: var(--muted); padding: 18px 12px; text-align: center; }

        /* pager */
        .pager { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-top: 12px; color: var(--muted); font-size: .85rem; }
        .pager .buttons { display: flex; gap: 8px; }

        /* reserve form */
        form.book { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 12px; align-items: end; }
        .msg { margin: 12px 0 0; min-height: 1.4em; font-weight: 600; }
        .msg.ok { color: var(--ok-ink); }
        .msg.err { color: var(--bad-ink); }
        .hint { color: var(--muted); font-size: .8rem; margin: 0 0 12px; }
    </style>
</head>
<body>

<header class="top">
    <div class="wrap">
        <div>
            <div class="logo">Court<span>Slot</span> dashboard</div>
            <div class="tag">Confirmed bookings only in the report numbers - {{ $periodLabel }}</div>
        </div>
    </div>
</header>

<div class="wrap">

    {{-- ===================== FILTERS ===================== --}}
    <form class="filters" method="GET" action="{{ route('reports.dashboard') }}">
        <label>Month
            <input type="number" name="month" min="1" max="12" value="{{ $month }}">
        </label>
        <label>Year
            <input type="number" name="year" min="2000" max="2100" value="{{ $year }}">
        </label>
        <label>Venue
            <select name="venue_id">
                <option value="">All venues</option>
                @foreach ($venueOptions as $option)
                    <option value="{{ $option->id }}" @selected($venueId === (int) $option->id)>{{ $option->name }}</option>
                @endforeach
            </select>
        </label>
        <label>Booking status
            <select name="status">
                <option value="">All</option>
                <option value="confirmed" @selected($status === 'confirmed')>Confirmed</option>
                <option value="cancelled" @selected($status === 'cancelled')>Cancelled</option>
            </select>
        </label>
        <button type="submit" class="primary">Apply</button>
        <a class="btn" href="{{ route('reports.dashboard') }}">Reset</a>
    </form>

    @if ($errors->any())
        <div class="card" style="border-color: var(--bad-ink); margin-bottom: 20px;">
            @foreach ($errors->all() as $error)
                <div class="msg err" style="margin:0">{{ $error }}</div>
            @endforeach
        </div>
    @endif

    {{-- ===================== SUMMARY CARDS ===================== --}}
    @php
        $busiest = $highest->first();
        $maxCount = max(1, (int) $venues->max('booking_count'));
    @endphp

    <div class="grid kpis">
        <div class="card kpi">
            <div class="label">Confirmed bookings</div>
            <div class="value">{{ $totals['confirmed'] }}</div>
            <div class="note">{{ $periodLabel }}{{ $venueId ? ' (selected venue)' : '' }}</div>
        </div>
        <div class="card kpi">
            <div class="label">Cancelled bookings</div>
            <div class="value">{{ $totals['cancelled'] }}</div>
            
        </div>
        <div class="card kpi">
            <div class="label">Venues</div>
            <div class="value">{{ $ranking->count() }}</div>
            <div class="note">{{ $ranking->where('bookingCount', 0)->count() }} with no bookings</div>
        </div>
        <div class="card kpi">
            <div class="label">Busiest venue</div>
            <div class="value" style="font-size:1.25rem">{{ $busiest && $busiest->booking_count > 0 ? $busiest->name : '-' }}</div>
            <div class="note">{{ $busiest ? (int) $busiest->booking_count : 0 }} bookings</div>
        </div>
    </div>

    <div class="chips" aria-label="Venues per category">
        @foreach (['A' => 'more than 15', 'B' => '10-15', 'C' => '5-9', 'D' => 'under 5'] as $letter => $rule)
            <div class="chip">
                <span class="badge cat-{{ $letter }}">{{ $letter }}</span>
                <span>{{ $rule }} bookings</span>
                <strong>{{ $categoryCounts[$letter] ?? 0 }}</strong>
            </div>
        @endforeach
    </div>

    {{-- ===================== BOOKINGS PER VENUE + TOP / BOTTOM ===================== --}}
    <div class="section grid two">
        <div class="card">
            <h2>Bookings per venue</h2>
            <div class="bars">
                @forelse ($venues as $venue)
                    <div class="bar-row">
                        <div class="name" title="{{ $venue->name }}">{{ $venue->name }}</div>
                        <div class="track"><div class="fill" style="width: {{ round(((int) $venue->booking_count / $maxCount) * 100) }}%"></div></div>
                        <div class="num">{{ (int) $venue->booking_count }}</div>
                    </div>
                @empty
                    <div class="empty">No venues found.</div>
                @endforelse
            </div>
        </div>

        <div class="card">
            <h2>Highest and lowest</h2>
            <p class="sub">Highest booked</p>
            <ul class="rank-list">
                @forelse ($highest as $venue)
                    <li><span>{{ $venue->name }}</span><strong>{{ (int) $venue->booking_count }}</strong></li>
                @empty
                    <li class="empty">No data.</li>
                @endforelse
            </ul>
            <p class="sub">Lowest booked</p>
            <ul class="rank-list">
                @forelse ($lowest as $venue)
                    <li><span>{{ $venue->name }}</span><strong>{{ (int) $venue->booking_count }}</strong></li>
                @empty
                    <li class="empty">No data.</li>
                @endforelse
            </ul>
        </div>
    </div>

    {{-- ===================== RANKING ===================== --}}
    <div class="section card">
        <h2>Performance ranking <span class="tag">(dense rank: ties share a rank)</span></h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr><th class="num">Rank</th><th>Venue</th><th class="num">Bookings</th><th>Category</th></tr>
                </thead>
                <tbody>
                @forelse ($ranking as $row)
                    <tr>
                        <td class="num">{{ $row->rank }}</td>
                        <td>{{ $row->venueName }}</td>
                        <td class="num">{{ $row->bookingCount }}</td>
                        <td><span class="badge cat-{{ $row->category->value }}">{{ $row->category->value }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">No venues found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===================== BOOKINGS ===================== --}}
    <div class="section card">
        <h2>Bookings <span class="tag">({{ $periodLabel }}{{ $status ? ', '.$status : '' }})</span></h2>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>Booking reference</th><th>Date</th><th>Time</th><th>Venue</th><th>Court</th><th>Booked by</th><th>Status</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td>{{ $booking->booking_reference }}</td>
                        <td>{{ \Illuminate\Support\Carbon::parse($booking->booking_date)->format('D, d M Y') }}</td>
                        <td>{{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }}</td>
                        <td>{{ $booking->court->venue->name }}</td>
                        <td>{{ $booking->court->name }}</td>
                        <td>{{ $booking->user->name }}</td>
                        <td><span class="pill {{ $booking->status->value }}">{{ $booking->status->value }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty">No bookings match these filters.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="pager">
            <span>Page {{ $bookings->currentPage() }} of {{ max(1, $bookings->lastPage()) }} - {{ $bookings->total() }} bookings</span>
            <span class="buttons">
                @if ($bookings->onFirstPage())
                    <span class="btn disabled">Previous</span>
                @else
                    <a class="btn" href="{{ $bookings->previousPageUrl() }}">Previous</a>
                @endif
                @if ($bookings->hasMorePages())
                    <a class="btn" href="{{ $bookings->nextPageUrl() }}">Next</a>
                @else
                    <span class="btn disabled">Next</span>
                @endif
            </span>
        </div>
    </div>

   
</div>


</body>
</html>