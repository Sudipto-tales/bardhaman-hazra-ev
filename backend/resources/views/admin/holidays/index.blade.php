@extends('admin.layouts.app', ['title' => 'Holidays & leave', 'crumb' => 'Attendance'])

@php
    use App\Models\Holiday;
    $canCreate = auth()->user()->can('create', Holiday::class);
@endphp

@section('content')
  <div class="page-head">
    <div class="lead">A holiday for everyone, or leave for one employee (leave = a holiday for one person). Sundays are off by default. Weekly offs already in force can't be changed — add a new pattern from a future date instead.</div>
    @if ($canCreate)
    <div class="actions"><button class="btn btn-ink" id="newBtn" type="button"><span class="ms">add</span>Add holiday / leave</button></div>
    @endif
  </div>

  @include('admin.partials.form-errors-style')

  <x-admin.table id="tbl" :paginator="$holidays"
    :filters="[['name' => 'type', 'label' => 'Kind', 'options' => Holiday::TYPES + ['leave' => 'Leave']]]"
    :columns="[['label' => 'Reason'], ['label' => 'Kind'], ['label' => 'When'], ['label' => 'Applies to'], ['label' => 'Added by'], ['label' => '', 'align' => 'r']]"
    empty="No holidays or leave yet.">
    @foreach ($holidays as $h)
      @php $locked = $h->isLocked(); @endphp
      <tr>
        <td><b>{{ $h->reason }}</b></td>
        <td>
          @if ($h->employee_id)<span class="badge warn"><span class="ms">person</span>Leave</span>
          @else<span class="badge info"><span class="ms">celebration</span>{{ Holiday::TYPES[$h->type] }}</span>@endif
        </td>
        <td>{{ $h->describe() }}</td>
        <td>{{ $h->employee?->name ?? 'Everyone' }}</td>
        <td><span class="faint">{{ $h->createdBy?->name ?? '—' }}</span></td>
        <td class="r">
          @if ($locked)
            <span class="faint" title="A weekly off already in force can't be changed — it would rewrite past attendance.">Locked</span>
          @else
            <x-admin.row-actions :delete="auth()->user()->can('delete', $h) ? route('admin.holidays.destroy', $h) : null" :name="$h->describe()">
            @can('update', $h)<button class="btn" type="button" title="Edit" aria-label="Edit" data-edit="{{ json_encode([
              'id' => $h->id, 'type' => $h->type, 'day_of_week' => $h->day_of_week, 'weeks' => $h->weeks ?? [],
              'date' => $h->date?->toDateString(), 'valid_from' => $h->valid_from?->toDateString(),
              'employee_id' => $h->employee_id, 'reason' => $h->reason, 'describe' => $h->describe(),
              'update' => route('admin.holidays.update', $h), 'delete' => route('admin.holidays.destroy', $h),
            ]) }}"><span class="ms">edit</span></button>@endcan
            </x-admin.row-actions>
          @endif
        </td>
      </tr>
    @endforeach
  </x-admin.table>

  {{-- drawer form --}}
  <template id="holidayForm">
    <form id="hf" method="POST" action="{{ route('admin.holidays.store') }}">
      @csrf
      <input type="hidden" name="_method" value="POST">
      <input type="hidden" name="_edit" value="{{ old('_edit') }}">
      <div class="form-grid">
        <div class="field full @error('type') bad @enderror">
          <label for="hfType">Kind</label>
          <select class="select" id="hfType" name="type">
            <option value="once" @selected(old('type', 'once') === 'once')>One time (this date only)</option>
            <option value="annual" @selected(old('type') === 'annual')>Every year on this date</option>
            <option value="weekly" @selected(old('type') === 'weekly')>Weekly off (permanent)</option>
          </select>
          <span class="hint" data-hint="once">e.g. Diwali this year, election day. Pick an employee below to make it leave.</span>
          <span class="hint" data-hint="annual" hidden>e.g. 26 January, 15 August. Only the month and day are used.</span>
          <span class="hint" data-hint="weekly" hidden>e.g. every Sunday, or 2nd and 4th Saturday.</span>
          @error('type')<span class="err-msg">{{ $message }}</span>@enderror
        </div>

        <div class="field full @error('day_of_week') bad @enderror" data-when="weekly" hidden>
          <label for="hfDow">Day</label>
          <select class="select" id="hfDow" name="day_of_week">
            @foreach (Holiday::DAYS as $i => $name)<option value="{{ $i }}" @selected((string) old('day_of_week') === (string) $i)>{{ $name }}</option>@endforeach
          </select>
          @error('day_of_week')<span class="err-msg">{{ $message }}</span>@enderror
        </div>

        <div class="field full" data-when="weekly" hidden>
          <label>Only these weeks of the month</label>
          <div class="row" style="gap:14px;flex-wrap:wrap">
            @foreach ([1 => '1st', 2 => '2nd', 3 => '3rd', 4 => '4th', 5 => '5th'] as $n => $lbl)
              <label class="row" style="gap:6px"><input type="checkbox" name="weeks[]" value="{{ $n }}" @checked(in_array($n, old('weeks', []))) data-week>{{ $lbl }}</label>
            @endforeach
          </div>
          <span class="hint">Leave all unticked for every week.</span>
        </div>

        <div class="field full @error('valid_from') bad @enderror" data-when="weekly" hidden>
          <label for="hfFrom">From</label>
          <input class="input" id="hfFrom" type="date" name="valid_from" value="{{ old('valid_from', $tomorrow) }}" min="{{ $tomorrow }}">
          <span class="hint">The newest weekly pattern started on a day applies. To change weekly offs, add every weekly rule of the new pattern with the same From date.</span>
          @error('valid_from')<span class="err-msg">{{ $message }}</span>@enderror
        </div>

        <div class="field full @error('date') bad @enderror" data-when="once,annual">
          <label for="hfDate">Date</label>
          <input class="input" id="hfDate" type="date" name="date" value="{{ old('date') }}">
          @error('date')<span class="err-msg">{{ $message }}</span>@enderror
        </div>

        <div class="field full" data-when="once">
          <label for="hfEmp">Leave for employee</label>
          <select class="select" id="hfEmp" name="employee_id">
            <option value="">Everyone (company holiday)</option>
            @foreach ($employees as $id => $name)<option value="{{ $id }}" @selected((string) old('employee_id') === (string) $id)>{{ $name }}</option>@endforeach
          </select>
          <span class="hint">Pick an employee to record this as leave for them only.</span>
        </div>

        <div class="field full @error('reason') bad @enderror">
          <label for="hfReason">Reason</label>
          <input class="input" id="hfReason" name="reason" value="{{ old('reason') }}" placeholder="Weekly off · Republic Day · Diwali · Sick" required>
          @error('reason')<span class="err-msg">{{ $message }}</span>@enderror
        </div>
      </div>
    </form>
  </template>

  @if ($canCreate)
  <form method="POST" id="deleteForm" hidden>@csrf @method('DELETE')</form>
  @endif
@endsection

@push('scripts')
<script>
  const { drawer, modal, $ } = Admin;

  function sync() {
    const t = $("#hfType").value;
    document.querySelectorAll("[data-hint]").forEach(h => h.hidden = h.dataset.hint !== t);
    document.querySelectorAll("[data-when]").forEach(el => {
      el.hidden = !el.dataset.when.split(",").some(w => w.trim().split(" ")[0] === t);
    });
  }

  function form(h, keepOld) {
    drawer({
      title: h ? "Edit holiday / leave" : "Add holiday or leave",
      sub: h ? Admin.esc(h.describe) : "A holiday for everyone, or leave for one employee.",
      body: $("#holidayForm").innerHTML,
      foot: `<button class="btn btn-ghost" type="button" data-close>Cancel</button>
             ${h ? '<button class="btn btn-ghost" type="button" id="delBtn" style="color:var(--alert-t)"><span class="ms">delete</span>Delete</button>' : ''}
             <button class="btn btn-ink" type="submit" form="hf">${h ? "Save" : "Save"}</button>`,
    });
    const f = $("#hf");
    if (h) {
      f.action = h.update; f.elements._method.value = "PUT"; f.elements._edit.value = JSON.stringify(h);
      if (!keepOld) {
        $("#hfType").value = h.type; $("#hfReason").value = h.reason;
        if (h.day_of_week != null) $("#hfDow").value = h.day_of_week;
        $("#hfDate").value = h.date || ""; if (h.valid_from) $("#hfFrom").value = h.valid_from;
        $("#hfEmp").value = h.employee_id || "";
        document.querySelectorAll("[data-week]").forEach(c => c.checked = (h.weeks || []).includes(+c.value));
      }
      const del = $("#delBtn");
      if (del) del.onclick = () => modal({ title: "Delete this entry?", body: "Attendance marks for that day are recalculated.", ok: "Delete", danger: true,
        onOk: () => { const d = $("#deleteForm"); d.action = h.delete; d.submit(); } });
    }
    $("#hfType").onchange = sync;
    sync();
  }

  document.addEventListener("click", ev => { const b = ev.target.closest("[data-edit]"); if (b) form(JSON.parse(b.dataset.edit)); });
  const nb = $("#newBtn"); if (nb) nb.onclick = () => form(null);
  @if ($errors->any())
    document.addEventListener("admin:ready", () => form({!! old('_edit') ? old('_edit') : 'null' !!}, true));
  @endif
</script>
@endpush
