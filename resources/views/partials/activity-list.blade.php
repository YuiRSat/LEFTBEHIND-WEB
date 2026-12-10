<div class="activity-list">
    @forelse($activities as $event)
        <div class="activity-row"><span class="activity-dot"></span><div><strong>{{ $event->message }}</strong>@if($event->detail)<p>{{ $event->detail }}</p>@endif<small>{{ $event->created_at->format('M j, Y · g:i A') }}</small></div></div>
    @empty
        <div class="empty">No activity recorded yet.</div>
    @endforelse
</div>
