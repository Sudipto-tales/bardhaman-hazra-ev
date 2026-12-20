{{-- Recovery codes box (profile.html #codesBox): codes + download / copy --}}
<div class="codes" id="codes">@foreach ($codes as $code)<span>{{ $code }}</span>@endforeach</div>
<div class="row mt-2"><button class="btn btn-ghost btn-sm" type="button" data-codes="download"><span class="ms">download</span>Download</button><button class="btn btn-ghost btn-sm" type="button" data-codes="copy"><span class="ms">content_copy</span>Copy</button><span class="faint" style="font-size:12px">Keep them somewhere safe, not on the same phone.</span></div>
@push('scripts')
<script>
  document.addEventListener("click", e => {
    const b = e.target.closest("[data-codes]"); if (!b) return;
    const text = Admin.$$("#codes span").map(s => s.textContent).join("\n");
    if (b.dataset.codes === "copy") { navigator.clipboard.writeText(text).then(() => Admin.toast("Copied", "content_copy")); return; }
    const a = Object.assign(document.createElement("a"), { href: URL.createObjectURL(new Blob([text + "\n"], { type: "text/plain" })), download: "recovery-codes.txt" });
    a.click(); URL.revokeObjectURL(a.href); Admin.toast("recovery-codes.txt downloaded", "download");
  });
</script>
@endpush
