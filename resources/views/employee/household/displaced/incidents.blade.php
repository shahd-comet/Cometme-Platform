{{--
    Incidents before / after displacement, one row per old community.
    Included in the index page (tab "Incidents by community"). Loads its data in the background, after the
    page is shown, and also fills the line #dhIncidentLine at the top of the Overview tab.
--}}
<style>
    .dhi { --dhi-1: #cfd0ff; --dhi-2: #9d9fff; --dhi-3: #696cff; --dhi-4: #3b3da8;
           --dhi-zero: rgba(133,146,163,.14); --dhi-line: rgba(133,146,163,.3);
           --dhi-direct: #d92d20; --dhi-comm: #0086c9; }
    .dhi label { margin-top: 0; font-size: .8rem; }
    .dhi-scroll { overflow-x: auto; }
    .dhi-inner { min-width: 860px; }
    .dhi-grid { display: grid; grid-template-columns: 190px minmax(330px, 1fr) 92px 84px 150px 22px;
                column-gap: 16px; align-items: center; }
    .dhi-row { width: 100%; padding: .4rem .5rem; border: 0; border-top: 1px solid var(--dhi-line);
               background: transparent; color: inherit; text-align: left; font: inherit; }
    .dhi-row:hover, .dhi-row[aria-expanded="true"] { background: rgba(105,108,255,.06); }
    .dhi-row:focus-visible { outline: 2px solid #696cff; outline-offset: -2px; }
    .dhi-row[aria-expanded="true"] .bx-chevron-down { transform: rotate(180deg); }
    .dhi-name { font-weight: 600; overflow-wrap: anywhere; line-height: 1.25; }
    .dhi-num { text-align: right; font-variant-numeric: tabular-nums; }

    /* 12 months before | displacement | 6 months after */
    .dhi-strip { display: grid; grid-template-columns: repeat(12, 1fr) 12px repeat(6, 1fr); gap: 2px; align-items: end; }
    .dhi-cell { position: relative; height: 26px; border-radius: 3px; background: var(--dhi-zero); }
    .dhi-cell.s1 { background: var(--dhi-1); } .dhi-cell.s2 { background: var(--dhi-2); }
    .dhi-cell.s3 { background: var(--dhi-3); } .dhi-cell.s4 { background: var(--dhi-4); }
    .dhi-cell.none { background: transparent; box-shadow: inset 0 0 0 1px var(--dhi-line); }
    .dhi-cell.none::after { content: ''; position: absolute; left: 35%; right: 35%; top: 50%; border-top: 1px solid var(--dhi-line); }
    .dhi-legal { position: absolute; left: 50%; top: 50%; width: 9px; height: 9px; background: #fff;
                 border: 2px solid #233446; transform: translate(-50%, -50%) rotate(45deg); }
    .dhi-left { align-self: stretch; justify-self: center; width: 2px; margin: -.4rem 0; background: currentColor; }
    .dhi-avg { display: flex; flex-direction: column; justify-content: flex-end; height: 64px; }
    .dhi-avg > div { background: #696cff; border-radius: 3px 3px 0 0; }
    .dhi-axis small { white-space: nowrap; }

    .dhi-mix { display: flex; gap: 2px; height: 10px; }
    .dhi-mix > span { border-radius: 2px; min-width: 3px; }
    .dhi-key { display: inline-flex; align-items: center; gap: .35rem; margin-right: 1rem; }
    .dhi-sw { width: 14px; height: 14px; border-radius: 3px; display: inline-block; position: relative; flex: none; }
    .dhi-detail { padding: 1rem .5rem 1.25rem; background: rgba(105,108,255,.03); border-top: 1px solid var(--dhi-line); }
    .dhi-detail svg { display: block; }
    .dhi-detail svg text { fill: currentColor; font-size: 11.5px; }
    .dhi-dot { stroke: var(--bs-card-bg, #fff); stroke-width: 1.5; }
    .dhi-tip { position: fixed; z-index: 2000; max-width: 280px; padding: .4rem .6rem; border-radius: .375rem;
               background: #233446; color: #fff; font-size: .8rem; line-height: 1.35; pointer-events: none; }
</style>

<div class="dhi" id="dhIncidents">
    <h6 class="mb-1">What happened in each community before its families left</h6>
    <p class="text-muted small mb-3" id="dhiNote"></p>

    <div class="row g-3 align-items-end mb-3">
        <div class="col-md-4">
            <label for="dhiSearch">Find a community</label>
            <input type="search" class="form-control" id="dhiSearch" placeholder="Community or region">
        </div>
        <div class="col-md-4">
            <label for="dhiSort">Sort by</label>
            <select class="form-select" id="dhiSort">
                <option value="incidents">Most incidents before displacement</option>
                <option value="per100">Most incidents per 100 households</option>
                <option value="households">Most families displaced</option>
                <option value="date">Latest displacement</option>
                <option value="community">Name</option>
            </select>
        </div>
    </div>

    <div class="small mb-3" id="dhiLegend"></div>
    <div class="dhi-scroll"><div class="dhi-inner"><div id="dhiHead"></div><div id="dhiRows"></div></div></div>
    <div class="text-center mt-3"><button type="button" class="btn btn-sm btn-outline-primary d-none" id="dhiMore"></button></div>
</div>

<script type="text/javascript">
$(function () {
    const URL_DATA = "{{ route('displaced-incidents.communities') }}";
    // Same order and colours as the "Pattern" column of the Excel sheet
    const CLASS_COLORS = ['#B42318', '#6D28D9', '#B54708', '#026AA2', '#15803D', '#98A2B3', '#D0D5DD'];
    const MONTH_DAYS = 30.4375, DAY_MS = 86400000;
    const PAGE = 20;
    let data = null, request = 0, showAll = false;
    const open = {}; // community id => details are open

    const esc = s => $('<div>').text(s == null ? '' : s).html().replace(/"/g, '&quot;');
    const num = v => Number(v || 0).toLocaleString();
    const plural = (n, one, many) => `${num(n)} ${n === 1 ? one : many}`;
    const incidents = n => plural(n, 'incident', 'incidents');
    const families = n => plural(n, 'family', 'families');
    const step = n => n >= 5 ? 's4' : n >= 3 ? 's3' : n === 2 ? 's2' : n === 1 ? 's1' : '';
    const utc = d => Date.parse(d + 'T00:00:00Z');
    const niceDate = d => new Date(utc(d)).toLocaleDateString('en-GB', {day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC'});
    const monthName = m => m < 0
        ? (m === -1 ? 'Last month before' : `${-m} months before`)
        : (m === 1 ? 'First month after' : `Month ${m} after`);
    const active = () => $('#dh-incidents').hasClass('active');

    // ---- Tooltip ----------------------------------------------------------
    const $tip = $('<div class="dhi-tip d-none"></div>').appendTo('body');
    const hideTip = () => $tip.addClass('d-none');
    $('#dhIncidents').on('mousemove', '[data-tip]', function (e) {
        $tip.html($(this).attr('data-tip')).removeClass('d-none');
        const w = $tip.outerWidth(), h = $tip.outerHeight();
        $tip.css({
            left: Math.max(4, Math.min(e.clientX + 14, window.innerWidth - w - 8)),
            top: e.clientY + 18 + h > window.innerHeight ? e.clientY - h - 10 : e.clientY + 18,
        });
    }).on('mouseleave', '[data-tip]', hideTip);
    $(window).on('scroll', hideTip);
    // The attribute holds HTML, so text from the database is escaped twice (once for each level).
    const tip = html => `data-tip="${html.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;')}"`;

    // ---- Rows -----------------------------------------------------------
    function visible() {
        const q = $('#dhiSearch').val().trim().toLowerCase();
        const key = $('#dhiSort').val();
        const name = (a, b) => String(a.community).localeCompare(String(b.community));
        return data.communities.filter(c => !q || `${c.community} ${c.region}`.toLowerCase().includes(q))
            .sort((a, b) => key === 'community' ? name(a, b)
                : (key === 'date' ? b.date.localeCompare(a.date) : b[key] - a[key]) || name(a, b));
    }

    function strip(months, cell) {
        const html = months.map(cell);
        html.splice(12, 0, '<span class="dhi-left"></span>');
        return `<div class="dhi-strip">${html.join('')}</div>`;
    }

    function monthCell(m) {
        const text = m.count === null
            ? (m.month < 0 ? 'No data: incident logging had not started' : 'Not over yet')
            : incidents(m.count) + (m.legal ? `, ${m.legal} legal / demolition` : '') +
                (m.complete ? '' : (m.month < 0 ? ' (logging started during this time)' : ' so far'));
        return `<span class="dhi-cell ${m.count === null ? 'none' : step(m.count)}" ${tip(`<strong>${monthName(m.month)}</strong><br>${text}`)}>` +
            (m.legal ? '<span class="dhi-legal"></span>' : '') + '</span>';
    }

    function mixBar(c) {
        return `<div class="dhi-mix">` + c.patterns.map((n, i) => n
            ? `<span style="flex:${n};background:${CLASS_COLORS[i]}" ${tip(`<strong>${esc(data.classes[i])}</strong><br>${plural(n, 'record', 'records')}`)}></span>`
            : '').join('') + '</div>';
    }

    function row(c) {
        return `
            <button type="button" class="dhi-row dhi-grid" data-id="${c.id}" aria-expanded="${!!open[c.id]}">
                <span><span class="dhi-name d-block">${esc(c.community)}</span>
                    <small class="text-muted">${esc(c.region)}, ${niceDate(c.date)}</small></span>
                ${strip(c.months, monthCell)}
                <span class="dhi-num"><strong>${num(c.households)}</strong> <small class="text-muted">of ${num(c.size)}</small></span>
                <span class="dhi-num">${c.covered || c.incidents ? `<strong>${num(c.incidents)}</strong>` : '<small class="text-muted">no data</small>'}</span>
                ${mixBar(c)}
                <i class="bx bx-chevron-down text-muted"></i>
            </button>
            <div class="dhi-detail ${open[c.id] ? '' : 'd-none'}" data-detail="${c.id}"></div>`;
    }

    /** Average per month over the listed communities. Only months with full data count. */
    function head(list) {
        const covered = list.filter(c => c.covered);
        const avg = list[0].months.map((m, i) => {
            const known = covered.filter(c => c.months[i].complete);
            return {month: m.month, n: known.length, value: known.length ? known.reduce((a, c) => a + c.months[i].count, 0) / known.length : null};
        });
        const max = Math.max(...avg.map(a => a.value || 0), 0.01);
        const peak = avg.findIndex(a => a.value === max);
        const bars = strip(avg, (a, i) => `<span class="dhi-avg" ${tip(`<strong>${monthName(a.month)}</strong><br>` +
                (a.value === null ? 'No data' : `${a.value.toFixed(2)} incidents on average<br>${plural(a.n, 'community', 'communities')} with data`))}>` +
            (i === peak ? `<small class="text-center">${a.value.toFixed(1)}</small>` : '') +
            `<div style="height:${a.value ? Math.max(2, Math.round(a.value / max * 44)) : 0}px"></div></span>`);

        return `
            <div class="dhi-grid px-2">
                <small class="text-muted align-self-end">Average incidents per community, ${plural(covered.length, 'community', 'communities')} with 12 months of data</small>
                ${bars}
            </div>
            <div class="dhi-grid px-2 pb-2 small text-muted">
                <span>Community, first displacement</span>
                <div class="d-flex justify-content-between position-relative dhi-axis" style="height:1.3em">
                    <small>12 months before</small>
                    <small class="position-absolute fw-semibold text-body" style="left:calc((100% - 48px) * .6667 + 30px);transform:translateX(-50%)">First families left</small>
                    <small>6 after</small>
                </div>
                <span class="text-end">Families displaced</span>
                <span class="text-end">Incidents before</span>
                <span>Pattern of the records</span><span></span>
            </div>`;
    }

    function legend() {
        const cell = (cls, label) => `<span class="dhi-key"><span class="dhi-sw dhi-cell ${cls}"></span>${label}</span>`;
        $('#dhiLegend').html(
            `<div class="mb-1"><span class="text-muted me-2">Incidents in a month:</span>` +
            cell('', '0') + cell('s1', '1') + cell('s2', '2') + cell('s3', '3 to 4') + cell('s4', '5 or more') + cell('none', 'no data or month not over yet') +
            `<span class="dhi-key"><span class="dhi-sw"><span class="dhi-legal"></span></span>legal / demolition case</span></div>` +
            `<div><span class="text-muted me-2">Pattern:</span>` + data.classes.map((label, i) =>
                data.communities.some(c => c.patterns[i])
                    ? `<span class="dhi-key"><span class="dhi-sw" style="background:${CLASS_COLORS[i]}"></span>${esc(label)}</span>` : '').join('') + '</div>');
    }

    function render() {
        if (!data || !active()) return; // drawn when the tab is opened: the details need the real width
        hideTip();
        const list = visible();
        const shown = showAll ? list : list.slice(0, PAGE);

        $('#dhiNote').text('Each row is lined up on the day the first families left. Darker means more incidents. Select a row for its incidents. ' +
            (data.first_incident ? `Incidents are logged from ${niceDate(data.first_incident)}. ` : '') +
            (data.without_date ? `${plural(data.without_date, 'community is', 'communities are')} not shown because no displacement date is recorded.` : ''));
        legend();
        $('#dhiHead').html(list.length ? head(list) : '');
        $('#dhiRows').html(shown.map(row).join('') || '<p class="text-muted py-4 text-center">No displaced communities match.</p>');
        $('#dhiMore').toggleClass('d-none', list.length <= PAGE).text(showAll ? 'Show fewer' : `Show all ${num(list.length)} communities`);
        shown.filter(c => open[c.id]).forEach(detail);
    }

    // ---- One community: every incident on a calendar ----------------------
    function detail(c) {
        const $box = $(`#dhiRows [data-detail="${c.id}"]`).removeClass('d-none');
        const types = {};
        c.items.forEach(i => (types[i.type] = types[i.type] || []).push(i));
        const lanes = Object.keys(types).sort((a, b) => types[b].length - types[a].length);

        const width = Math.max(600, Math.floor($box.width())), left = 210, right = 24, laneH = 28, top = 46;
        const today = Math.round((utc(data.today) - utc(c.date)) / DAY_MS);
        const from = -365, to = Math.max(1, Math.min(today, c.waves[c.waves.length - 1].day + Math.ceil(6 * MONTH_DAYS)));
        const x = d => left + (d - from) / (to - from) * (width - left - right);
        const bottom = top + Math.max(lanes.length, 1) * laneH;
        let svg = `<rect x="${x(from)}" y="${top}" width="${x(0) - x(from)}" height="${bottom - top}" fill="rgba(133,146,163,.08)"/>`;

        // Calendar ticks: every 1, 2, 3, 6 or 12 months, whichever leaves room for the labels
        const every = [1, 2, 3, 6, 12].find(n => (width - left - right) / ((to - from) / MONTH_DAYS) * n >= 58) || 12;
        const cursor = new Date(utc(c.date) + from * DAY_MS);
        cursor.setUTCDate(1);
        for (;;) {
            cursor.setUTCMonth(cursor.getUTCMonth() + 1);
            const d = (cursor.getTime() - utc(c.date)) / DAY_MS;
            if (d > to) break;
            if (cursor.getUTCMonth() % every) continue;
            svg += `<line x1="${x(d)}" x2="${x(d)}" y1="${top}" y2="${bottom + 4}" stroke="var(--dhi-line)"/>` +
                `<text x="${x(d)}" y="${bottom + 18}" text-anchor="middle" opacity=".7">${cursor.toLocaleDateString('en-GB', {month: 'short', year: '2-digit', timeZone: 'UTC'})}</text>`;
        }

        // Dates on which families left. Dates too close together share one label with their total (hover shows each).
        svg += `<text x="0" y="${top - 18}" font-weight="600">Families leaving</text>`;
        const groups = [];
        c.waves.forEach((w, i) => {
            const px = x(w.day), group = groups[groups.length - 1];
            if (group && px - group.end < (groups.length === 1 ? 44 : 24)) { group.end = px; group.total += w.households; }
            else groups.push({start: px, end: px, total: w.households});
            svg += `<line x1="${px}" x2="${px}" y1="${top - 12}" y2="${bottom}" stroke="currentColor" stroke-width="${i ? 1 : 2}" opacity="${i ? .45 : 1}"/>` +
                `<path d="M${px - 6} ${top - 21}h12l-6 9z" fill="currentColor"/>` +
                `<rect x="${px - 8}" y="${top - 38}" width="16" height="30" fill="transparent" ${tip(`<strong>${niceDate(w.date)}</strong><br>${families(w.households)} displaced`)}/>`;
        });
        groups.forEach((g, i) => {
            const label = i ? num(g.total) : families(g.total), half = label.length * 3.4;
            const px = Math.min((g.start + g.end) / 2, width - half - 2);
            svg += `<text x="${px}" y="${top - 26}" text-anchor="middle" font-weight="600" pointer-events="none">${label}</text>`;
        });

        lanes.forEach((type, n) => {
            const y = top + n * laneH + laneH / 2;
            svg += `<line x1="${left}" x2="${width - right}" y1="${y}" y2="${y}" stroke="var(--dhi-line)"/>` +
                `<text x="0" y="${y + 4}" ${tip(esc(type))}>${esc(type.length > 27 ? type.slice(0, 26) + '…' : type)}</text>` +
                `<text x="${left - 12}" y="${y + 4}" text-anchor="end" opacity=".7">${types[type].length}</text>`;
            const sameDay = {};
            types[type].forEach(i => {
                const k = sameDay[i.day] = (sameDay[i.day] || 0) + 1; // same day: spread up and down
                const py = y + (k === 1 ? 0 : (k % 2 ? 1 : -1) * Math.min(9, Math.floor(k / 2) * 5));
                const when = i.day === 0 ? 'on the day the first families left'
                    : `${plural(Math.abs(i.day), 'day', 'days')} ${i.day < 0 ? 'before' : 'after'} the first families left`;
                const px = x(i.day), look = `class="dhi-dot" style="fill:${i.touched ? 'var(--dhi-direct)' : 'var(--dhi-comm)'}" ` +
                    tip(`<strong>${esc(i.type)}</strong><br>${niceDate(i.date)}, ${when}` +
                        (i.touched ? `<br>Touched ${plural(i.touched, 'displaced family', 'displaced families')} directly` : ''));
                svg += i.legal
                    ? `<rect ${look} x="${px - 5}" y="${py - 5}" width="10" height="10" transform="rotate(45 ${px} ${py})"/>`
                    : `<circle ${look} cx="${px}" cy="${py}" r="5.5"/>`;
            });
        });
        if (!lanes.length) svg += `<text x="${left + 8}" y="${top + laneH / 2 + 4}" opacity=".7">No incidents recorded in this period</text>`;

        const facts = [
            `<strong>${families(c.households)}</strong> displaced of ${num(c.size)}` + (c.waves.length > 1 ? `, on ${c.waves.length} dates` : ''),
            `<strong>${incidents(c.incidents)}</strong> in the 12 months before (${c.per100} per 100 households)` + (c.covered ? '' : ', but logging does not cover all 12 months'),
            c.days_since_last === null ? 'no incident recorded before' : `last incident <strong>${plural(c.days_since_last, 'day', 'days')}</strong> before`,
            `<strong>${num(c.after)}</strong> in the 12 months after${c.after_complete ? '' : ' so far'}`,
        ];
        const pattern = c.patterns.map((n, i) => n ? `<span class="dhi-key"><span class="dhi-sw" style="background:${CLASS_COLORS[i]}"></span><span>${esc(data.classes[i])}: <strong>${num(n)}</strong></span></span>` : '').join('');

        $box.html(`
            <div class="mb-2">${facts.join('<span class="text-muted mx-2">|</span>')}</div>
            <div class="small mb-3">${pattern}</div>
            <svg width="${width}" height="${bottom + 26}" role="img" aria-label="Incidents by type and date; the same data is in the table below">${svg}</svg>
            <div class="small mt-2">
                <span class="dhi-key"><span class="dhi-sw rounded-circle" style="background:var(--dhi-direct)"></span>touched a displaced family directly</span>
                <span class="dhi-key"><span class="dhi-sw rounded-circle" style="background:var(--dhi-comm)"></span>elsewhere in the community</span>
                <span class="dhi-key"><span class="dhi-sw" style="width:10px;height:10px;border-radius:0;transform:rotate(45deg);margin:0 3px;background:#8592a3"></span>diamond: legal / demolition case</span>
            </div>
            ${c.items.length ? `<details class="mt-2 small"><summary>Show as a table</summary>
                <table class="table table-sm mt-2 mb-0"><thead><tr><th>Date</th><th>Incident</th><th class="text-end">Days from displacement</th><th class="text-end">Displaced families touched</th></tr></thead><tbody>` +
                c.items.map(i => `<tr><td>${niceDate(i.date)}</td><td>${esc(i.type)}</td><td class="text-end">${i.day}</td><td class="text-end">${i.touched || '-'}</td></tr>`).join('') +
            '</tbody></table></details>' : ''}`);
    }

    /** One sentence on the Overview tab. Counts only communities whose 12 months before are fully logged. */
    function overviewLine() {
        const covered = data.communities.filter(c => c.covered);
        const hit = covered.filter(c => c.incidents > 0).length;
        $('#dhIncidentLine').toggleClass('d-none', !covered.length).find('span').html(covered.length === 1
            ? `<strong>${esc(covered[0].community)}</strong> had <strong>${incidents(covered[0].incidents)}</strong> in the 12 months before its first families left.`
            : `<strong>${num(hit)} of ${num(covered.length)}</strong> displaced communities had incidents in the 12 months before their first families left.`);
    }

    // ---- Loading: same filters as the rest of the page -----------------------
    function load() {
        const mine = ++request;
        $('#dhIncidents').addClass('dh-loading');
        if (!data) $('#dhiNote').text('Loading...');

        $.getJSON(URL_DATA, {
            filter: $('#filterByOldCommunity').val(),
            second_filter: $('#filterByNewCommunity').val(),
            third_filter: $('#filterBySubRegion').val(),
        }).done(d => {
            if (mine !== request) return; // a newer filter was chosen meanwhile
            data = d;
            overviewLine();
            render();
        }).fail(() => {
            if (mine !== request) return;
            data = null;
            $('#dhiLegend, #dhiHead, #dhiRows').empty();
            $('#dhiMore, #dhIncidentLine').addClass('d-none');
            $('#dhiNote').text('Could not load the incidents. Press Refresh to try again.');
        }).always(() => { if (mine === request) $('#dhIncidents').removeClass('dh-loading'); });
    }

    $(document).on('dh:reload', load);
    $('#dhIncidentLine').on('click', 'button', () => $('a[data-bs-toggle="tab"][href="#dh-incidents"]')[0].click());
    $('a[href="#dh-incidents"]').on('shown.bs.tab', render);
    $('#dhiSearch').on('input', () => { showAll = false; render(); });
    $('#dhiSort').on('change', render);
    $('#dhiMore').on('click', () => { showAll = !showAll; render(); });
    $('#dhiRows').on('click', '.dhi-row', function () {
        const id = $(this).data('id');
        open[id] = !open[id];
        $(this).attr('aria-expanded', open[id]);
        if (open[id]) detail(data.communities.find(c => c.id === id));
        else $(`#dhiRows [data-detail="${id}"]`).addClass('d-none');
    });

    let timer;
    $(window).on('resize', () => { clearTimeout(timer); timer = setTimeout(render, 200); });

    load();
});
</script>