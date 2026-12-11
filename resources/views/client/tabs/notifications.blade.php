<section id="tab-notifications" class="tabpane">
  <div class="section-title">Notifications</div>
  <div class="list">
    {{-- @forelse($notifications as $n)
      <div class="rowcard">
        <div class="ic yellow"><i class="fa-regular fa-bell"></i></div>
        <div>
          <div class="title">{{ $n->title }}</div>
          <div class="sub">{{ $n->created_at?->format('Y-m-d') }}</div>
        </div>
      </div>
    @empty
      <div class="text-muted">No notifications available.</div>
    @endforelse --}}

    <div class="text-muted">No notifications available.</div>
  </div>
</section>
