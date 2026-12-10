<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>LEFTBEHIND · Belongings reminder</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}"><script defer src="{{ asset('js/app.js') }}"></script>
</head>
@php
    $page = in_array($active, ['dashboard', 'items', 'activity', 'camera', 'access', 'members', 'settings'], true) ? $active : 'dashboard';
    $presentCount = $allItems->where('status', 'present')->count();
    $attentionCount = $allItems->count() - $presentCount;
    $today = now()->format('Y-m-d');
    $alertCount = $activities->filter(fn ($event) => $event->created_at?->format('Y-m-d') === $today && preg_match('/alert|missing|departure/i', $event->message))->count();
    $accessResult = session('access_result');
    $pageTitles = ['activity' => 'Reminders', 'camera' => 'Live camera', 'settings' => 'Settings'];
    $pageSubtitles = ['activity' => 'A history of belongings updates and storage reminders.', 'camera' => 'A closer look at your entryway.', 'settings' => 'Manage your household workspace and preferences.'];
    $pageTitle = $pageTitles[$page] ?? ucfirst($page);
    $pageSubtitle = $pageSubtitles[$page] ?? 'Your household essentials, all in one place.';
@endphp
<body data-page="{{ $page }}" data-mode="{{ $settings['mode'] }}">
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brandmark">⬡</span><span><strong>LEFTBEHIND</strong><small>A place for everything.</small></span></a>
        <a class="modebox" href="{{ route('dashboard', ['page' => 'settings']) }}"><span class="mode-icon">⌂</span><span><strong>{{ $settings['mode'] === 'company' ? 'My workspace' : 'My household' }}</strong><small>Home workspace</small></span><span class="mode-chevron">⌄</span></a>
        <div class="navlabel">WORKSPACE</div>
        <nav class="nav">
            @foreach(['dashboard' => ['▦', 'Overview'], 'items' => ['⬡', 'My belongings'], 'activity' => ['♧', 'Reminders'], 'camera' => ['▱', 'Live camera'], 'access' => ['◷', 'Access history'], 'members' => ['♙', 'Household members']] as $key => $link)
                <a class="{{ $page === $key ? 'active' : '' }}" href="{{ route('dashboard', ['page' => $key]) }}"><span class="ico">{{ $link[0] }}</span><span>{{ $link[1] }}</span></a>
            @endforeach
        </nav>
        <div class="sidebar-promo"><span>⬡</span><strong>Less searching.<br>More living.</strong><small>Your essentials, all in one place.</small></div>
        <a class="sidebar-settings {{ $page === 'settings' ? 'active' : '' }}" href="{{ route('dashboard', ['page' => 'settings']) }}"><span>☷</span> Settings</a>
        <div class="sidebar-foot">LEFTBEHIND / HOME EDITION</div>
    </aside>

    <main class="main">
        @if($page === 'dashboard')
            <header class="overview-header"><div class="overview-title"><p class="eyebrow">MY HOUSEHOLD <span>/</span> OVERVIEW</p><h1>Everything in its place.</h1><p>Keep an eye on your essentials before you head out.</p></div><div class="overview-tools"><form class="overview-search" method="get" action="{{ route('dashboard') }}"><input type="hidden" name="page" value="items"><span>⌕</span><input name="q" placeholder="Search belongings…" aria-label="Search belongings"><button type="submit" aria-label="Search">→</button></form><a class="overview-bell" href="{{ route('dashboard', ['page' => 'activity']) }}" aria-label="Reminders">♧@if($attentionCount)<i></i>@endif</a><a class="overview-home" href="{{ route('dashboard', ['page' => 'settings']) }}"><span>⌂</span><span><strong>Home</strong><small>{{ $settings['storage'] }}</small></span><span>⌄</span></a><form method="post" action="{{ route('logout') }}">@csrf<button class="logout-link" type="submit">Log out</button></form></div></header>
        @elseif($page === 'items')
            <header class="overview-header"><div class="overview-title"><p class="eyebrow">MY HOUSEHOLD <span>/</span> MY BELONGINGS</p><h1>My belongings</h1><p>A home for your essentials. Add, organize, and keep track of every item.</p></div><div class="overview-tools"><form class="overview-search" method="get" action="{{ route('dashboard') }}"><input type="hidden" name="page" value="items"><span>⌕</span><input name="q" value="{{ request('q') }}" placeholder="Search belongings…" aria-label="Search belongings"><button type="submit" aria-label="Search">→</button></form><a class="overview-bell" href="{{ route('dashboard', ['page' => 'activity']) }}" aria-label="Reminders">♧@if($attentionCount)<i></i>@endif</a><a class="overview-home" href="{{ route('dashboard', ['page' => 'settings']) }}"><span>⌂</span><span><strong>Home</strong><small>{{ $settings['storage'] }}</small></span><span>⌄</span></a><form method="post" action="{{ route('logout') }}">@csrf<button class="logout-link" type="submit">Log out</button></form></div></header>
        @elseif($page === 'members')
            <header class="overview-header"><div class="overview-title"><p class="eyebrow">MY HOUSEHOLD <span>/</span> HOUSEHOLD MEMBERS</p><h1>Household members</h1><p>Your essentials. Your people. One home.</p></div><div class="overview-tools"><form class="overview-search" method="get" action="{{ route('dashboard') }}"><input type="hidden" name="page" value="members"><span>⌕</span><input name="q" value="{{ request('q') }}" placeholder="Search members…" aria-label="Search members"><button type="submit" aria-label="Search">→</button></form><a class="overview-bell" href="{{ route('dashboard', ['page' => 'activity']) }}" aria-label="Reminders">♧@if($attentionCount)<i></i>@endif</a><a class="overview-home" href="{{ route('dashboard', ['page' => 'settings']) }}"><span>⌂</span><span><strong>Home</strong><small>{{ $settings['storage'] }}</small></span><span>⌄</span></a><form method="post" action="{{ route('logout') }}">@csrf<button class="logout-link" type="submit">Log out</button></form></div></header>
        @elseif($page === 'access')
            <header class="overview-header"><div class="overview-title"><p class="eyebrow">MY HOUSEHOLD <span>/</span> ACCESS HISTORY</p><h1>Access history</h1><p>See who accessed your box and when.</p></div><div class="overview-tools"><form class="overview-search" method="get" action="{{ route('dashboard') }}"><input type="hidden" name="page" value="access"><span>⌕</span><input name="q" value="{{ request('q') }}" placeholder="Search access history…" aria-label="Search access history"><button type="submit" aria-label="Search">→</button></form><a class="overview-bell" href="{{ route('dashboard', ['page' => 'activity']) }}" aria-label="Reminders">♧@if($attentionCount)<i></i>@endif</a><a class="overview-home" href="{{ route('dashboard', ['page' => 'settings']) }}"><span>⌂</span><span><strong>Home</strong><small>{{ $settings['storage'] }}</small></span><span>⌄</span></a><form method="post" action="{{ route('logout') }}">@csrf<button class="logout-link" type="submit">Log out</button></form></div></header>
        @elseif($page === 'camera')
            <header class="overview-header"><div class="overview-title"><p class="eyebrow">MY HOUSEHOLD <span>/</span> LIVE CAMERA</p><h1>Live camera</h1><p>A closer look at your entryway.</p></div><div class="overview-tools"><form class="overview-search" method="get" action="{{ route('dashboard') }}"><input type="hidden" name="page" value="camera"><span>⌕</span><input name="q" placeholder="Search live camera…" aria-label="Search live camera"><button type="submit" aria-label="Search">→</button></form><a class="overview-bell" href="{{ route('dashboard', ['page' => 'activity']) }}" aria-label="Reminders">♧@if($attentionCount)<i></i>@endif</a><a class="overview-home" href="{{ route('dashboard', ['page' => 'settings']) }}"><span>⌂</span><span><strong>Home</strong><small>{{ $settings['storage'] }}</small></span><span>⌄</span></a><form method="post" action="{{ route('logout') }}">@csrf<button class="logout-link" type="submit">Log out</button></form></div></header>
        @else
            <header class="overview-header"><div class="overview-title"><p class="eyebrow">MY HOUSEHOLD <span>/</span> {{ strtoupper($pageTitle) }}</p><h1>{{ $pageTitle }}</h1><p>{{ $pageSubtitle }}</p></div><div class="overview-tools"><form class="overview-search" method="get" action="{{ route('dashboard') }}"><input type="hidden" name="page" value="{{ $page === 'activity' ? 'activity' : 'items' }}"><span>⌕</span><input name="q" value="{{ $page === 'activity' ? request('q') : '' }}" placeholder="{{ $page === 'activity' ? 'Search reminders…' : 'Search belongings…' }}" aria-label="Search {{ $page === 'activity' ? 'reminders' : 'belongings' }}"><button type="submit" aria-label="Search">→</button></form><a class="overview-bell" href="{{ route('dashboard', ['page' => 'activity']) }}" aria-label="Reminders">♧@if($attentionCount)<i></i>@endif</a><a class="overview-home" href="{{ route('dashboard', ['page' => 'settings']) }}"><span>⌂</span><span><strong>Home</strong><small>{{ $settings['storage'] }}</small></span><span>⌄</span></a><form method="post" action="{{ route('logout') }}">@csrf<button class="logout-link" type="submit">Log out</button></form></div></header>
        @endif
        <div class="content">
            @if(session('success'))<div class="flash success" role="status">✓ {{ session('success') }}</div>@endif
            @if(session('warning'))<div class="flash warning" role="status">⚠ {{ session('warning') }}</div>@endif
            @if($errors->any())<div class="flash warning" role="alert">{{ $errors->first() }}</div>@endif

            @if($page === 'dashboard')
                <section class="overview-page">
                    <div class="overview-stats">
                        <article class="overview-stat"><span class="overview-stat-icon">⬡</span><div><small>Registered items</small><strong>{{ str_pad((string) $allItems->count(), 2, '0', STR_PAD_LEFT) }}</strong><em>Your everyday essentials</em></div></article>
                        <article class="overview-stat"><span class="overview-stat-icon sage">✓</span><div><small>Safely in the box</small><strong>{{ str_pad((string) $presentCount, 2, '0', STR_PAD_LEFT) }}</strong><em>Ready when you are</em></div></article>
                        <article class="overview-stat"><span class="overview-stat-icon amber">⚠</span><div><small>Needs your attention</small><strong>{{ str_pad((string) $attentionCount, 2, '0', STR_PAD_LEFT) }}</strong><em>{{ $allItems->firstWhere('status', '!=', 'present')?->name ?? 'Everything is in its place' }}</em></div></article>
                        <article class="overview-stat"><span class="overview-stat-icon member">♧</span><div><small>Household members</small><strong>{{ str_pad((string) ($householdMembers->count() + 1), 2, '0', STR_PAD_LEFT) }}</strong><em>Connected to this storage</em></div></article>
                    </div>

                    <div class="overview-main-grid">
                        <article class="storage-panel">
                            <div class="storage-heading"><div><h2>Your storage box</h2><p>{{ $settings['storage'] }} <span>/</span> Box 01</p></div><button class="small-action" type="button" data-open-item>＋ Add item</button></div>
                            <div class="storage-box">
                                @forelse($allItems->take(6) as $item)
                                    <a class="storage-item {{ $item->status !== 'present' ? 'attention' : '' }}" href="{{ route('dashboard', ['page' => 'items']) }}"><span class="storage-item-icon">{{ $item->icon }}</span><span class="storage-item-info"><strong>{{ $item->name }}</strong><small>{{ $item->updated_at->diffForHumans() }}</small><em class="{{ $item->status === 'present' ? 'in-box' : 'out-box' }}">{{ $item->status === 'present' ? 'In the box' : 'Not in the box' }}</em></span></a>
                                @empty
                                    <div class="storage-empty">Your storage box is empty. Add your first belonging.</div>
                                @endforelse
                            </div>
                            <div class="storage-footer"><span>♙ &nbsp; Box {{ $unlocked ? 'unlocked' : 'locked' }}</span><span>Last synced just now <i></i></span></div>
                        </article>

                        <div class="overview-aside">
                            <article class="reminder-card"><div class="reminder-heading"><span>⚠</span><div><h2>Before you head out</h2><p>{{ $attentionCount === 1 ? '1 essential is away from its spot' : ($attentionCount > 1 ? $attentionCount.' essentials are away from their spots' : 'Everything is in its place') }}</p></div></div>
                                @if($attentionCount)<strong>Don’t leave your {{ Str::lower($allItems->firstWhere('status', '!=', 'present')->name) }} behind.</strong><p class="reminder-time">Last detected outside the box {{ $allItems->firstWhere('status', '!=', 'present')->updated_at->format('g:i A') }}.</p>@else<strong>You’re all set for the day.</strong><p class="reminder-time">All registered essentials are in the box.</p>@endif
                                <div class="reminder-actions"><form method="post" action="{{ route('departure') }}">@csrf<button class="reminder-send" type="submit">Send a reminder <span>→</span></button></form><a href="{{ route('dashboard', ['page' => 'items']) }}">View item <span>→</span></a></div>
                            </article>
                            <article class="peace-card"><div class="peace-title"><h2>A little peace of mind.</h2><span><i></i> Online</span></div><div class="peace-row"><span>⚙ &nbsp; Sensors</span><strong>All connected</strong></div><div class="peace-row"><span>▱ &nbsp; Entryway camera</span><a href="{{ route('dashboard', ['page' => 'camera']) }}">Open live view</a></div><small>Secure connection · Updated just now</small></article>
                        </div>
                    </div>

                    <article class="activity-panel"><div class="activity-heading"><div><h2>Recent activity</h2><p>A small record of your everyday comings and goings.</p></div><div><span class="today-chip">Today</span><a href="{{ route('dashboard', ['page' => 'activity']) }}">View all activity <span>→</span></a></div></div>
                        <div class="activity-table-wrap"><table class="overview-activity-table"><thead><tr><th>Activity</th><th>Item</th><th>Household member</th><th>Time</th><th>Status</th></tr></thead><tbody>
                            @forelse($activities->take(3) as $event)
                                @php $eventMissing = preg_match('/missing|removed|departure alert/i', $event->message); @endphp
                                <tr><td><span class="event-icon {{ $eventMissing ? 'event-out' : '' }}">{{ $eventMissing ? '⇧' : '⇩' }}</span>{{ $event->message }}</td><td>{{ $event->detail ?: '—' }}</td><td>{{ auth()->user()->name }}</td><td>{{ $event->created_at->format('g:i A') }}</td><td><span class="event-status {{ $eventMissing ? 'out' : '' }}"><i></i>{{ $eventMissing ? 'Not in the box' : 'In the box' }}</span></td></tr>
                            @empty<tr><td colspan="5" class="activity-empty">No activity yet. Your recent item updates will appear here.</td></tr>@endforelse
                        </tbody></table></div>
                    </article>
                </section>
            @elseif($page === 'items')
                <section class="inventory-page">
                    <div class="overview-stats inventory-stats">
                        <article class="overview-stat"><span class="overview-stat-icon">⬡</span><div><small>Registered items</small><strong>{{ str_pad((string) $allItems->count(), 2, '0', STR_PAD_LEFT) }}</strong><em>Your everyday essentials</em></div></article>
                        <article class="overview-stat"><span class="overview-stat-icon sage">✓</span><div><small>Safely in the box</small><strong>{{ str_pad((string) $presentCount, 2, '0', STR_PAD_LEFT) }}</strong><em>Ready when you are</em></div></article>
                        <article class="overview-stat"><span class="overview-stat-icon amber">⚠</span><div><small>Needs your attention</small><strong>{{ str_pad((string) $attentionCount, 2, '0', STR_PAD_LEFT) }}</strong><em>{{ $allItems->firstWhere('status', '!=', 'present')?->name ?? 'Everything is in its place' }}</em></div></article>
                    </div>
                    <div class="inventory-layout">
                        <article class="inventory-card">
                            <div class="inventory-heading"><div><h2>Your everyday essentials</h2><p>Manage the items registered to {{ $settings['storage'] }} · Box 01</p></div></div>
                            <div class="inventory-toolbar"><nav class="inventory-filters" aria-label="Filter belongings">
                                <a class="{{ request('status', 'all') === 'all' ? 'active' : '' }}" href="{{ route('dashboard', ['page' => 'items', 'status' => 'all', 'q' => request('q')]) }}">All items <span>{{ $allItems->count() }}</span></a>
                                <a class="{{ request('status') === 'present' ? 'active' : '' }}" href="{{ route('dashboard', ['page' => 'items', 'status' => 'present', 'q' => request('q')]) }}">In the box <span>{{ $presentCount }}</span></a>
                                <a class="{{ request('status') === 'away' ? 'active' : '' }}" href="{{ route('dashboard', ['page' => 'items', 'status' => 'away', 'q' => request('q')]) }}">Away <span>{{ $attentionCount }}</span></a>
                            </nav><form class="inventory-sort" method="get" action="{{ route('dashboard') }}"><input type="hidden" name="page" value="items"><input type="hidden" name="status" value="{{ request('status', 'all') }}"><input type="hidden" name="q" value="{{ request('q') }}"><label class="sr-only" for="inventory-sort">Sort belongings</label><select id="inventory-sort" name="sort" onchange="this.form.submit()"><option value="recent" @selected(request('sort', 'recent') === 'recent')>Sort: Recently seen</option><option value="name" @selected(request('sort') === 'name')>Sort: Name</option></select></form></div>
                            <div class="tablewrap inventory-table-wrap"><table class="inventory-table"><thead><tr><th>Belonging</th><th>Status</th><th>Owner</th><th>Last detected</th><th></th></tr></thead><tbody>
                                @forelse($items as $item)
                                    @php $away = $item->status !== 'present'; $detected = $item->updated_at->isToday() ? 'Today, '.$item->updated_at->format('g:i A') : ($item->updated_at->isYesterday() ? 'Yesterday' : $item->updated_at->diffForHumans()); @endphp
                                    <tr class="{{ $away ? 'away-row' : '' }}"><td><div class="inventory-belonging"><span class="inventory-item-icon">{{ $item->icon }}</span><span><strong>{{ $item->name }}</strong><small>{{ $item->category }}</small></span></div></td><td><span class="inventory-status {{ $away ? 'away' : '' }}"><i></i>{{ $away ? 'Not in the box' : 'In the box' }}</span></td><td>{{ $item->owner ?: auth()->user()->name }}</td><td>{{ $detected }}</td><td><form method="post" action="{{ route('items.destroy', $item) }}" data-confirm="Remove {{ $item->name }} from your belongings?">@csrf @method('DELETE')<button class="remove-item" type="submit">Remove</button></form></td></tr>
                                @empty<tr><td colspan="5" class="inventory-empty">No belongings match this filter.</td></tr>@endforelse
                            </tbody></table></div>
                            <footer class="inventory-footer"><span>Showing {{ $items->count() }} of {{ $allItems->count() }} belongings</span><span>{{ $presentCount }} in the box&nbsp; · &nbsp;{{ $attentionCount }} away</span></footer>
                        </article>
                        <aside class="inventory-aside"><article class="add-belonging-card"><div class="add-card-heading"><span>＋</span><h2>Make room for one more.</h2></div><p>Register a new belonging to your storage.</p>
                            <form class="inline-item-form" method="post" action="{{ route('items.store') }}">@csrf<input type="hidden" name="status" value="present">
                                <label for="new-item-name">Belonging name <b>*</b></label><input id="new-item-name" name="name" placeholder="e.g. Car keys" value="{{ old('name') }}" required maxlength="120">
                                <label for="new-item-category">Category <b>*</b></label><select id="new-item-category" name="category" required><option value="" disabled @selected(!old('category'))>Select a category</option>@foreach(['Keys','Wallet','ID / Access card','Umbrella','Electronics','Accessories','Bag','Documents','Other'] as $category)<option @selected(old('category') === $category)>{{ $category }}</option>@endforeach</select>
                                <label for="new-item-owner">Owner <b>*</b></label><select id="new-item-owner" name="owner" required><option>{{ auth()->user()->name }}</option>@foreach($householdMembers as $member)<option>{{ $member->name }}</option>@endforeach</select>
                                <label for="new-item-sensor">Detection sensor <b>*</b></label><select id="new-item-sensor" name="sensor" required><option>Entryway sensor (demo)</option><option>Storage box sensor (demo)</option></select>
                                <button type="submit">＋ &nbsp; Add belonging</button><small>* Required fields</small>
                            </form>
                        </article><article class="inventory-note"><strong>A little note about managing items</strong><p>Place new items in the box to confirm detection. Removing an item here only stops its tracking.</p></article></aside>
                    </div>
                    <footer class="inventory-page-footer"><span>{{ $settings['storage'] }} · Box 01</span><span>Changes to registered items are saved to your account.</span><span>Last synced just now</span></footer>
                </section>
            @elseif($page === 'activity')
                <section class="reminders-page">
                    <div class="reminder-stats">
                        <article><small>Active reminders</small><strong>{{ str_pad((string) $activeReminderCount, 2, '0', STR_PAD_LEFT) }}</strong><em>Scheduled for your everyday essentials</em></article>
                        <article><small>Needs attention</small><strong>{{ str_pad((string) $attentionReminderCount, 2, '0', STR_PAD_LEFT) }}</strong><em>{{ $attentionReminderCount ? $reminders->firstWhere('belonging.status', '!=', 'present')?->belonging?->name ?? 'Check an item before leaving' : 'Your essentials are in their place' }}</em></article>
                        <article><small>Delivery</small><strong>{{ $reminderDeliveryEnabled ? 'On' : 'Off' }}</strong><em>{{ $reminderDeliveryEnabled ? 'In-app notifications enabled' : 'In-app notifications paused' }}</em></article>
                    </div>
                    <div class="reminders-layout">
                        <article class="reminder-list-card"><div class="reminder-list-heading"><div><h2>A little help remembering.</h2><p>Your routines and one-off reminders, all in one place.</p></div></div>
                            <div class="reminder-list-toolbar"><nav class="reminder-filters" aria-label="Filter reminders"><a class="{{ request('filter', 'all') === 'all' ? 'active' : '' }}" href="{{ route('dashboard', ['page' => 'activity', 'filter' => 'all', 'q' => request('q')]) }}">All reminders <span>{{ $activeReminderCount }}</span></a><a class="{{ request('filter') === 'scheduled' ? 'active' : '' }}" href="{{ route('dashboard', ['page' => 'activity', 'filter' => 'scheduled', 'q' => request('q')]) }}">Scheduled <span>{{ $scheduledReminderCount }}</span></a><a class="{{ request('filter') === 'attention' ? 'active' : '' }}" href="{{ route('dashboard', ['page' => 'activity', 'filter' => 'attention', 'q' => request('q')]) }}">Needs attention <span>{{ $attentionReminderCount }}</span></a></nav></div>
                            <div class="reminder-list">@forelse($reminders as $reminder)
                                @php $reminderAttention = $reminder->enabled && $reminder->belonging && $reminder->belonging->status !== 'present'; @endphp
                                <article class="reminder-row {{ $reminderAttention ? 'needs-attention' : '' }}"><div class="reminder-row-main"><div class="reminder-row-copy"><h3>{{ $reminder->name }}</h3><p>{{ $reminder->belonging ? $reminder->belonging->name.' · '.($reminder->belonging->owner ?: auth()->user()->name) : 'Your everyday essentials' }}</p><small>{{ $reminder->schedule }}</small>@if($reminder->notify_household)<small class="notify-copy">Notify: household members</small>@endif</div><div class="reminder-row-actions"><span class="reminder-state {{ $reminderAttention ? 'attention' : ($reminder->enabled ? 'scheduled' : 'paused') }}">{{ $reminderAttention ? 'Needs attention' : ($reminder->enabled ? 'Scheduled' : 'Paused') }}</span>@if($reminderAttention)<form method="post" action="{{ route('reminders.send', $reminder) }}">@csrf<button class="send-reminder" type="submit">Send reminder</button></form>@else<form method="post" action="{{ route('reminders.toggle', $reminder) }}">@csrf @method('PATCH')<button class="reminder-toggle {{ $reminder->enabled ? 'on' : '' }}" type="submit" aria-label="{{ $reminder->enabled ? 'Pause' : 'Enable' }} {{ $reminder->name }}" aria-pressed="{{ $reminder->enabled ? 'true' : 'false' }}"><span></span></button></form>@endif</div></div></article>
                            @empty<div class="reminder-empty">No reminders match this filter. Create one to get started.</div>@endforelse</div>
                            <p class="reminder-list-foot">Reminders are saved to this account and delivered in the app while they’re enabled.</p>
                        </article>
                        <aside class="reminder-create-column"><article class="reminder-create-card"><div class="reminder-create-heading"><span>＋</span><h2>Set it. Remember it.</h2></div><p>Make a little room for what matters.</p><form class="reminder-create-form" method="post" action="{{ route('reminders.store') }}">@csrf
                                <label for="reminder-name">Reminder name</label><input id="reminder-name" name="name" placeholder="e.g. Before leaving home" value="{{ old('name') }}" required maxlength="120">
                                <label for="reminder-belonging">Belonging</label><select id="reminder-belonging" name="belonging_id"><option value="">Select a belonging</option>@foreach($allItems as $item)<option value="{{ $item->id }}" @selected(old('belonging_id') == $item->id)>{{ $item->name }}</option>@endforeach</select>
                                <label for="reminder-schedule">Schedule</label><select id="reminder-schedule" name="schedule" required><option value="One time">One time</option><option value="Weekdays at 7:30 AM">Weekdays at 7:30 AM</option><option value="Every day at 8:00 PM">Every day at 8:00 PM</option></select>
                                <label class="notify-household"><input type="checkbox" name="notify_household" value="1" checked><span>Notify household members</span></label><button type="submit">＋ &nbsp; Create reminder</button><small>You can edit or pause a reminder at any time.</small>
                            </form></article>
                            <article class="reminder-delivery-card"><div><strong>Gentle nudges, not noise.</strong><p>In-app notifications</p></div><form method="post" action="{{ route('reminders.delivery') }}">@csrf<button class="reminder-toggle {{ $reminderDeliveryEnabled ? 'on' : '' }}" type="submit" aria-label="{{ $reminderDeliveryEnabled ? 'Pause' : 'Enable' }} in-app notifications" aria-pressed="{{ $reminderDeliveryEnabled ? 'true' : 'false' }}"><span></span></button></form><small>Only household members can receive reminders.</small></article>
                        </aside>
                    </div>
                </section>
            @elseif($page === 'camera')
                <section class="camera-page">
                    <div class="overview-stats camera-stats">
                        <article class="overview-stat"><span class="overview-stat-icon">▱</span><div><small>Camera status</small><strong>Offline</strong><em>Waiting for a secure connection</em></div></article>
                        <article class="overview-stat"><span class="overview-stat-icon sage">⬡</span><div><small>Storage box</small><strong>{{ $unlocked ? 'Unlocked' : 'Locked' }}</strong><em>{{ $settings['storage'] }} · Box 01</em></div></article>
                        <article class="overview-stat"><span class="overview-stat-icon amber">◎</span><div><small>Capture mode</small><strong>On access</strong><em>A snapshot for each box access</em></div></article>
                    </div>
                    <div class="camera-layout">
                        <article class="camera-panel">
                            <div class="camera-panel-heading"><div><h2>Entryway camera</h2><p>Box 01 <span>·</span> A secure view of your storage area</p></div><span class="camera-offline-badge">Camera offline</span></div>
                            <div class="camera-stage">
                                <div class="camera-stage-copy">
                                    <svg class="camera-stage-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7.5h9a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2Z"/><path d="m15 10.5 5-2.5v8l-5-2.5"/></svg>
                                    <h3>Your camera is currently offline.</h3>
                                    <p>Check the camera’s power and Wi-Fi connection, then try again.</p>
                                    <a class="camera-reconnect" href="{{ route('dashboard', ['page' => 'camera']) }}">Reconnect camera</a>
                                </div>
                                <small class="camera-stage-note">No live video is being received.</small>
                            </div>
                            <div class="camera-panel-foot"><p>Live view is unavailable until your camera reconnects.</p><p>Snapshots are captured automatically when someone accesses the box.</p></div>
                        </article>
                        <aside class="camera-aside">
                            <article class="camera-info-card">
                                <h2>A little peace of mind.</h2>
                                <p>Connection &amp; capture settings</p>
                                <div class="camera-setting-row"><span>Camera</span><strong>Entryway camera</strong></div>
                                <div class="camera-setting-row"><span>Connection</span><strong class="offline">Offline</strong></div>
                                <div class="camera-setting-row"><span>Video feed</span><strong>Unavailable</strong></div>
                                <div class="camera-setting-row"><span>Storage box</span><strong>{{ $unlocked ? 'Unlocked' : 'Locked' }}</strong></div>
                                <div class="camera-setting-row"><span>Capture trigger</span><strong>Box access</strong></div>
                                <div class="camera-setting-row"><span>Capture storage</span><strong>Access history</strong></div>
                            </article>
                            <article class="camera-privacy-card">
                                <h2>Only your household.</h2>
                                <p>Camera captures are visible only to authorized household members.</p>
                                <strong>Looking for an earlier visit?</strong>
                                <a class="camera-history-btn" href="{{ route('dashboard', ['page' => 'access']) }}">View access history</a>
                            </article>
                        </aside>
                    </div>
                    <footer class="camera-page-footer"><span>{{ $settings['storage'] }} · Box 01</span><span>A place for everything. Peace of mind for everyone.</span><span>Last synced just now</span></footer>
                </section>
            @elseif($page === 'access')
                <section class="access-page">
                    <div class="access-summary"><article><small>Accesses today</small><strong>{{ str_pad((string) $accessesToday->count(), 2, '0', STR_PAD_LEFT) }}</strong><em>All by recognized household members</em></article><article><small>Latest access</small><strong>{{ $latestAccess?->created_at?->format('g:i A') ?? '—' }}</strong><em>{{ $latestAccess ? auth()->user()->name.' · '.Str::after($latestAccess->message, ': ') : 'No access activity yet' }}</em></article><article><small>Camera captures</small><strong>On access</strong><em>Picture slots beside every log · demo</em></article></div>
                    <article class="access-history-card"><div class="access-card-heading"><div><h2>Every access, a little more clarity.</h2><p>A record of who opened the box, with a place for the camera’s captured picture.</p></div><a class="access-export" href="{{ route('access.export') }}">Export log</a></div>
                        <form class="access-filters" method="get" action="{{ route('dashboard') }}"><input type="hidden" name="page" value="access"><input type="hidden" name="q" value="{{ request('q') }}"><label class="sr-only" for="access-date">Date range</label><select id="access-date" name="access_date" onchange="this.form.submit()"><option value="all">All dates</option><option value="today" @selected(request('access_date') === 'today')>Today</option></select><label class="sr-only" for="access-member">Household member</label><select id="access-member" name="member" onchange="this.form.submit()"><option value="all">All members</option><option value="{{ auth()->user()->name }}" @selected(request('member') === auth()->user()->name)>{{ auth()->user()->name }}</option>@foreach($allHouseholdMembers as $member)<option value="{{ $member->name }}" @selected(request('member') === $member->name)>{{ $member->name }}</option>@endforeach</select><label class="sr-only" for="access-event">Event type</label><select id="access-event" name="access_event" onchange="this.form.submit()"><option value="all">All events</option><option value="in_box" @selected(request('access_event') === 'in_box')>In the box</option><option value="away" @selected(request('access_event') === 'away')>Not in the box</option></select></form>
                        <div class="access-table-wrap"><table class="access-history-table"><thead><tr><th>Access log</th><th>Household member</th><th>Date &amp; time</th><th>Camera capture</th><th>Details</th></tr></thead><tbody>
                            @forelse($accessEvents as $event)
                                @php $eventAway = preg_match('/missing|removed|denied/i', $event->message); $accessDescription = preg_replace('/^(Item returned: |Item marked missing: |RFID access (approved|denied): )/i', '', $event->message); @endphp
                                <tr><td><strong>Box accessed</strong><small>{{ $accessDescription }} {{ $eventAway ? 'removed' : 'returned' }}</small><span class="access-box-status {{ $eventAway ? 'away' : '' }}">{{ $eventAway ? 'Not in the box' : 'In the box' }}</span></td><td><strong>{{ auth()->user()->name }}</strong><small>Recognized member</small></td><td><small>{{ $event->created_at->isToday() ? 'Today' : $event->created_at->format('M j') }}</small><strong>{{ $event->created_at->format('g:i A') }}</strong><small>{{ $settings['storage'] }} · Box 01</small></td><td><div class="capture-placeholder"><span>▱</span><strong>Captured picture</strong><small>Snapshot goes here</small></div></td><td><details class="access-log-details"><summary>View log</summary><p>{{ $event->message }}@if($event->detail) · {{ $event->detail }}@endif</p></details></td></tr>
                            @empty<tr><td colspan="5" class="activity-empty">No access history matches these filters.</td></tr>@endforelse
                        </tbody></table></div><footer class="access-history-footer"><span>Showing {{ $accessEvents->count() }} access{{ $accessEvents->count() === 1 ? '' : 'es' }}{{ request('access_date') === 'today' ? ' today' : '' }}</span><span>Camera snapshots are demo placeholders beside the matching access log.</span></footer>
                    </article>
                </section>
            @elseif($page === 'members')
                <section class="members-page"><div class="members-summary"><article><small>Household members</small><strong>{{ str_pad((string) ($allHouseholdMembers->count() + 1), 2, '0', STR_PAD_LEFT) }}</strong><em>People connected to this storage</em></article><article><small>Box access</small><strong>{{ str_pad((string) ($allHouseholdMembers->where('status', 'active')->where('box_access', true)->count() + 1), 2, '0', STR_PAD_LEFT) }}</strong><em>Authorized household members</em></article><article><small>Pending invitations</small><strong>{{ str_pad((string) $allHouseholdMembers->where('status', 'pending')->count(), 2, '0', STR_PAD_LEFT) }}</strong><em>Waiting to be accepted</em></article></div>
                    <div class="members-layout"><article class="members-card"><div class="members-card-heading"><div><h2>The people who belong here.</h2><p>Manage the people connected to your household and storage box.</p></div></div><nav class="member-filters"><a class="{{ request('member_filter', 'all') === 'all' ? 'active' : '' }}" href="{{ route('dashboard', ['page' => 'members', 'member_filter' => 'all']) }}">All members <span>{{ $allHouseholdMembers->count() + 1 }}</span></a><a class="{{ request('member_filter') === 'invitations' ? 'active' : '' }}" href="{{ route('dashboard', ['page' => 'members', 'member_filter' => 'invitations']) }}">Invitations <span>{{ $allHouseholdMembers->where('status', 'pending')->count() }}</span></a></nav><div class="member-table-wrap"><table class="member-table"><thead><tr><th>Member</th><th>Role</th><th>Box access</th><th>Manage</th></tr></thead><tbody><tr><td><strong>{{ auth()->user()->name }} (you)</strong><small>{{ auth()->user()->email }}</small></td><td><span class="member-role owner">Owner</span></td><td><span class="member-access"><i></i> Authorized</span></td><td><span class="member-self-manage">Your account</span></td></tr>
                            @forelse($householdMembers as $member)<tr><td><strong>{{ $member->name }}</strong><small>{{ $member->email }}</small></td><td><span class="member-role">{{ $member->relationship === 'Adult' ? 'Member' : $member->relationship }}</span></td><td><span class="member-access {{ $member->status !== 'active' || ! $member->box_access ? 'pending' : '' }}"><i></i> {{ $member->status === 'pending' ? 'Invitation pending' : ($member->box_access ? 'Authorized' : 'Revoked') }}</span></td><td><details class="member-manage"><summary>Manage</summary><div>@if($member->status === 'pending')<form method="post" action="{{ route('members.accept', $member) }}">@csrf<button type="submit">Mark as authorized</button></form>@else<form method="post" action="{{ route('members.access', $member) }}">@csrf @method('PATCH')<button type="submit">{{ $member->box_access ? 'Revoke box access' : 'Authorize box access' }}</button></form>@endif<form method="post" action="{{ route('members.destroy', $member) }}" data-confirm="Remove {{ $member->name }} from this household?">@csrf @method('DELETE')<button class="manage-remove" type="submit">Remove member</button></form></div></details></td></tr>@empty
                            @if(request('member_filter') === 'invitations')<tr><td colspan="4" class="members-empty">No pending invitations.</td></tr>@else<tr><td colspan="4" class="members-empty">Invite someone to connect them to your household.</td></tr>@endif @endforelse
                        </tbody></table></div><footer class="member-table-footer">{{ $allHouseholdMembers->count() + 1 }} members · All have access to {{ $settings['storage'] }} · Box 01</footer>
                    </article><aside class="member-side-column"><article class="member-add-card"><div class="add-card-heading"><span>＋</span><h2>Make room for someone.</h2></div><p>Invite someone you trust to your household.</p><form class="inline-item-form" method="post" action="{{ route('members.store') }}">@csrf<label for="member-email">Email address <b>*</b></label><input id="member-email" name="email" type="email" placeholder="name@example.com" value="{{ old('email') }}" required><label for="member-relationship">Household role <b>*</b></label><select id="member-relationship" name="relationship" required><option value="Member" @selected(old('relationship', 'Member') === 'Member')>Member</option><option value="Child" @selected(old('relationship') === 'Child')>Child</option><option value="Other" @selected(old('relationship') === 'Other')>Other</option></select><p class="invite-explainer">Member profiles are saved locally. Email invitations are not sent from this local edition.</p><button type="submit">＋ &nbsp; Send invitation</button></form></article><article class="member-roles-note"><strong>A shared home. Clear permissions.</strong><p><b>Owner</b><br>Manages members and household settings.</p><p><b>Member</b><br>Can be assigned to belongings and receive reminders.</p><small>Only add people you trust with your belongings.</small></article></aside></div>
                </section>
            @else
                <section class="settings-page">
                    <div class="heading"><div><p class="eyebrow">PREFERENCES</p><h1>Settings</h1><p>Customize your local LEFTBEHIND workspace.</p></div></div>
                    <article class="panel">
                        <h2>Workspace profile</h2>
                        <form method="post" action="{{ route('settings.save') }}">@csrf
                            <div class="formgrid">
                                <div class="field"><label for="display_name">Display name</label><input id="display_name" name="display_name" value="{{ old('display_name', $settings['name']) }}" maxlength="80" required></div>
                                <div class="field"><label for="workspace_mode">Workspace mode</label><select id="workspace_mode" name="workspace_mode"><option value="household" @selected($settings['mode'] === 'household')>Household</option><option value="company" @selected($settings['mode'] === 'company')>Business / Company</option></select></div>
                                <div class="field full"><label for="storage_name">Storage location name</label><input id="storage_name" name="storage_name" value="{{ old('storage_name', $settings['storage']) }}" maxlength="100" required></div>
                            </div>
                            <button class="btn settings-save" type="submit">Save settings</button>
                        </form>
                    </article>
                    <article class="panel sensor-panel">
                        <div class="sensor-panel-head">
                            <div><h2>Sensor devices &amp; offline testing</h2><p class="muted">Map an ESP32 / HC-SR04 device to this household and simulate scans without hosting Supabase.</p></div>
                            <span class="sensor-mode-pill {{ $sensorMode === 'mock' ? 'mock' : 'live' }}">{{ $sensorMode === 'mock' ? 'Local mock mode' : 'Supabase live mode' }}</span>
                        </div>
                        <div class="sensor-grid">
                            <div class="sensor-block">
                                <h3>Device mapping</h3>
                                <p class="muted">Device ID must match <code>DEVICE_ID</code> in the Wokwi sketch. Leave a belonging empty to update every item using that sensor label.</p>
                                <form method="post" action="{{ route('sensors.map') }}" class="sensor-form">@csrf
                                    <div class="formgrid">
                                        <div class="field"><label for="sensor-device-id">Device ID</label><input id="sensor-device-id" name="device_id" placeholder="Storage box sensor (demo)" value="{{ old('device_id', $sensorMode === 'mock' ? 'Storage box sensor (demo)' : '') }}" required maxlength="120"></div>
                                        <div class="field"><label for="sensor-label">Label (optional)</label><input id="sensor-label" name="label" placeholder="Entryway ultrasonic" value="{{ old('label') }}" maxlength="120"></div>
                                        <div class="field"><label for="sensor-belonging">Belonging (optional)</label><select id="sensor-belonging" name="belonging_id"><option value="">All items with this sensor label</option>@foreach($allItems as $item)<option value="{{ $item->id }}" @selected(old('belonging_id') == $item->id)>{{ $item->name }}</option>@endforeach</select></div>
                                        <div class="field"><label for="sensor-threshold">Threshold cm (optional)</label><input id="sensor-threshold" name="threshold_cm" type="number" min="1" max="500" step="0.1" placeholder="20" value="{{ old('threshold_cm') }}"></div>
                                    </div>
                                    <button class="btn" type="submit">Save mapping</button>
                                </form>
                                @if($sensorDevices->count())
                                    <div class="sensor-mappings">
                                        @foreach($sensorDevices as $device)
                                            <div class="sensor-mapping-row">
                                                <div><strong>{{ $device->device_id }}</strong><small>{{ $device->label ?: 'No label' }} · {{ $device->belonging?->name ?? 'All matching items' }}{{ $device->threshold_cm ? ' · '.$device->threshold_cm.' cm' : '' }}</small></div>
                                                <form method="post" action="{{ route('sensors.destroy', $device) }}" data-confirm="Remove this sensor mapping?">@csrf @method('DELETE')<button class="remove-item" type="submit">Remove</button></form>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <p class="sensor-empty">No explicit mappings yet. Scans fall back to exact sensor-label matching or <code>SUPABASE_SENSOR_FALLBACK_ITEM</code>.</p>
                                @endif
                            </div>
                            <div class="sensor-block">
                                <h3>Simulate a scan</h3>
                                <p class="muted">Queues a local scan and applies it immediately — useful for testing without Wokwi or Supabase.</p>
                                <form method="post" action="{{ route('sensors.simulate') }}" class="sensor-form">@csrf
                                    <div class="formgrid">
                                        <div class="field"><label for="simulate-belonging">Belonging</label><select id="simulate-belonging" name="belonging_id" required>@foreach($allItems as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
                                        <div class="field"><label for="simulate-present">Reading</label><select id="simulate-present" name="present"><option value="0">Missing / not in the box</option><option value="1">Detected / in the box</option></select></div>
                                        <div class="field"><label for="simulate-distance">Distance cm (optional)</label><input id="simulate-distance" name="distance_cm" type="number" min="0" max="1000" step="0.1" placeholder="Auto from threshold"></div>
                                    </div>
                                    <button class="btn secondary" type="submit">Run simulated scan</button>
                                </form>
                                <div class="sensor-commands">
                                    <code>php artisan sensor:simulate "Storage box sensor (demo)" --distance=12</code>
                                    <code>php artisan sensor:sync --mock</code>
                                    <code>POST /api/sensor-scans</code>
                                </div>
                            </div>
                        </div>
                        <div class="sensor-recent">
                            <h3>Recent raw scans</h3>
                            @if($recentSensorScans->count())
                                <div class="sensor-scan-list">
                                    @foreach($recentSensorScans as $scan)
                                        <div class="sensor-scan-row">
                                            <span class="sensor-scan-state {{ $scan->present ? 'present' : 'missing' }}">{{ $scan->present ? 'Present' : 'Missing' }}</span>
                                            <strong>{{ $scan->device_id }}</strong>
                                            <small>{{ $scan->distance_cm !== null ? number_format($scan->distance_cm, 1).' cm' : '—' }} · {{ $scan->source }} · {{ $scan->scanned_at?->format('M j, g:i A') ?? $scan->created_at?->format('M j, g:i A') }}</small>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="sensor-empty">No scans stored locally yet.</p>
                            @endif
                        </div>
                    </article>
                    <article class="panel">
                        <h2>Local data</h2>
                        <p class="muted">Your belongings, settings, and activity are stored in the SQLite database in this project. Nothing is sent to a hosted service.</p>
                        <div class="toolbar data-actions">
                            <form method="post" action="{{ route('data.reset') }}" data-confirm="Replace your belongings and activity with the sample items?">@csrf<button class="btn secondary" type="submit">Restore sample items</button></form>
                            <form method="post" action="{{ route('data.clear') }}" data-confirm="Permanently clear all belongings and activity?">@csrf @method('DELETE')<button class="btn danger" type="submit">Clear belongings and activity</button></form>
                        </div>
                    </article>
                    <article class="panel">
                        <h2>Device integrations</h2>
                        <p class="muted">RFID, camera, electronic lock, notifications, and multi-user accounts need device or account integrations to work in a real installation. The sensor bridge can run live against Supabase or offline in local mock mode.</p>
                    </article>
                </section>
            @endif
        </div>
    </main>
</div>

<dialog class="item-dialog" id="item-dialog"><form method="post" id="item-form" action="{{ route('items.store') }}">@csrf<div id="method-field"></div><div class="modal-head"><div><p class="eyebrow">BELONGING DETAILS</p><h2 id="modal-title">Add an item</h2></div><button class="close" type="button" data-close-dialog aria-label="Close">×</button></div><div class="formgrid"><div class="field full"><label for="item-name">Item name</label><input id="item-name" name="name" required maxlength="120" placeholder="e.g. House keys"></div><div class="field"><label for="item-category">Category</label><select id="item-category" name="category">@foreach(['Keys','Wallet','ID / Access card','Umbrella','Electronics','Bag','Documents','Other'] as $category)<option>{{ $category }}</option>@endforeach</select></div><div class="field"><label for="item-icon">Icon</label><select id="item-icon" name="icon">@foreach(['🔑','👛','🪪','☂️','📱','🎒','📄','📦'] as $icon)<option>{{ $icon }}</option>@endforeach</select></div><div class="field"><label for="item-location">Storage location</label><input id="item-location" name="location" maxlength="120" placeholder="Entryway tray"></div><div class="field"><label for="item-status">Initial status</label><select id="item-status" name="status"><option value="present">Present</option><option value="missing">Missing</option><option value="removed">Removed</option></select></div></div><div class="modal-foot"><button class="btn ghost" type="button" data-close-dialog>Cancel</button><button class="btn" type="submit">Save item</button></div></form></dialog>
</body>
</html>
