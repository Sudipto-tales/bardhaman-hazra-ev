{{-- After invite / reset: the temporary password, shown once (demo toast "temporary password copied"). --}}
@if ($tp = session('temp_password'))
  <div class="callout mt-3" style="align-items:center" id="tempPw">
    <span class="ms">key</span>
    <div style="flex:1"><b>{{ $tp[0] }}</b> ({{ $tp[1] }}) · temporary password <b class="mono" id="tempPwVal" style="letter-spacing:.08em">{{ $tp[2] }}</b><br><span class="faint">Shown once. They must change it at first sign-in.</span></div>
    <button class="btn btn-soft btn-sm" type="button" onclick="navigator.clipboard.writeText(document.getElementById('tempPwVal').textContent).then(() => Admin.toast('Copied', 'content_copy'))"><span class="ms">content_copy</span>Copy</button>
  </div>
@endif
