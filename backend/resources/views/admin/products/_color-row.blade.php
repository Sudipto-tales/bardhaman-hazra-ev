@php $ex = $row['existing_image'] ?? ''; $cut = $row['existing_cut'] ?? ''; @endphp
<div class="row color-row" style="gap:10px;align-items:flex-start">
  <div style="width:64px;height:64px;flex:0 0 auto;background:var(--surface);border:1px solid var(--line);border-radius:10px;display:flex;align-items:center;justify-content:center;overflow:hidden">
    @if ($ex)<img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($ex) }}" alt="" style="width:100%;height:100%;object-fit:contain;padding:6px">@else<span class="ms faint">image</span>@endif
  </div>
  <div class="field" style="flex:1"><label>Colour name</label><input class="input" name="colors[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="e.g. Orange" maxlength="60"></div>
  <div class="field" style="flex:0 0 auto"><label>Swatch</label><input type="color" name="colors[{{ $i }}][hex]" value="{{ ($row['hex'] ?? '') ?: '#888888' }}" style="width:48px;height:40px;padding:2px;border:1px solid var(--line);border-radius:8px;background:none;cursor:pointer"></div>
  <div class="field" style="flex:1"><label>Photo</label><input type="file" accept="image/*" name="colors[{{ $i }}][photo]"><span class="hint">{{ $ex ? 'Replaces the current photo' : 'JPG, PNG or WebP' }}</span></div>
  <div class="field" style="flex:1"><label>Cut-out</label><input type="file" accept="image/png,image/webp" name="colors[{{ $i }}][cut_photo]"><span class="hint">{{ $cut ? 'Has a cut-out · replaces it' : 'Optional, no background · Scooters page' }}</span>
    @if ($cut)<label class="row" style="gap:6px;font-size:12px;margin-top:4px"><input type="checkbox" class="check" name="colors[{{ $i }}][remove_cut]" value="1">Remove</label>@endif</div>
  <input type="hidden" name="colors[{{ $i }}][existing_image]" value="{{ $ex }}">
  <input type="hidden" name="colors[{{ $i }}][existing_cut]" value="{{ $cut }}">
  <button type="button" class="btn btn-icon btn-sm rm-color" aria-label="Remove colour" style="margin-top:22px"><span class="ms">close</span></button>
</div>
