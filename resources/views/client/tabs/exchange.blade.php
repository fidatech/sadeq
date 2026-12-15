<section id="tab-exchange" class="tabpane" data-reload="exchange">
  <div class="section-title d-flex justify-content-between align-items-center">
    <span>Exchanges</span>
    <button id="toggleExchangeFilters" class="btn btn-sm btn-outline-secondary">
      <i class="fa-solid fa-filter me-1"></i> Filters
    </button>
  </div>

  <div id="xSumBase" class="summary-row mb-2"></div>
  <div id="xSumTarget" class="summary-row mb-3"></div>

  <!-- Hidden Filters Panel -->
  <div id="exchangeFiltersPanel" class="cardx mb-3" style="display:none;">
    <div class="filters">
      <div>
        <label class="form-label small mb-1">Currency</label>
        <select id="xCur" class="form-select form-select-sm">
          <option value="">All</option>
          @foreach($currencies as $c)
            <option value="{{ $c->id }}">{{ $c->code }}</option>
          @endforeach
        </select>
      </div>
      <div>
        <label class="form-label small mb-1">From</label>
        <input id="xFrom" type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" class="form-control form-control-sm">
      </div>
      <div>
        <label class="form-label small mb-1">To</label>
        <input id="xTo" type="text" data-shamsi-date inputmode="numeric" autocomplete="off" dir="ltr" placeholder="1405/01/01" class="form-control form-control-sm">
      </div>
      <div class="wide d-grid">
        <button id="xApply" class="btn btn-sm btn-primary">
          <i class="fa-solid fa-check me-1"></i> Apply Filters
        </button>
      </div>
    </div>
  </div>

  <div id="xList" class="list"></div>
  <div class="d-grid mt-2">
    <button id="xMore" class="btn btn-sm btn-ghost">Load more</button>
  </div>
</section>
