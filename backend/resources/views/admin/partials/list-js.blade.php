{{-- Shared list behaviour (18g): row/card click → data-href, delete confirm, remembered List/Grid view. --}}
<script>
(() => {
  const { $$, modal, esc } = Admin;

  // Remember List/Grid per page: no ?view in the URL → reuse the last choice for this page.
  $$("[data-view-key]").forEach(seg => {
    const key = "admin.view." + seg.dataset.viewKey;
    const params = new URLSearchParams(location.search);
    let saved = null;
    try { saved = localStorage.getItem(key); } catch (e) {}
    if (!params.has("view") && saved === "table" && seg.dataset.view !== "table") {
      params.set("view", "table"); params.delete("page");
      location.replace(location.pathname + "?" + params + location.hash);
      return;
    }
    seg.addEventListener("click", ev => {
      const a = ev.target.closest("[data-set-view]");
      if (a) try { localStorage.setItem(key, a.dataset.setView); } catch (e) {}
    });
  });

  // Row / card click → its page (controls inside keep their own behaviour).
  document.addEventListener("click", ev => {
    const el = ev.target.closest("tr[data-href], .ent-card[data-href]");
    if (!el || ev.target.closest("button,a,input,label,select,form,.switch,.row-acts")) return;
    if (ev.ctrlKey || ev.metaKey) window.open(el.dataset.href, "_blank");
    else location.href = el.dataset.href;
  });

  // Delete icons: confirm first.
  document.addEventListener("submit", ev => {
    const f = ev.target.closest("form.row-del");
    if (!f) return;
    ev.preventDefault();
    modal({
      title: "Delete " + esc(f.dataset.name || "this item") + "?",
      body: esc(f.dataset.confirm || "This can't be undone."),
      ok: "Delete", danger: true, onOk: () => f.submit(),
    });
  });

  // Confirm-then-submit for other row forms (e.g. Deactivate): <form data-confirm-title="…" data-confirm="…">
  document.addEventListener("submit", ev => {
    const f = ev.target.closest("form[data-confirm-title]");
    if (!f) return;
    ev.preventDefault();
    modal({ title: esc(f.dataset.confirmTitle), body: esc(f.dataset.confirm || ""), ok: f.dataset.confirmOk || "Confirm",
      danger: f.hasAttribute("data-confirm-danger"), onOk: () => f.submit() });
  });
})();
</script>
