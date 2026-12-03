// AI Training list — table rows with icon-button actions. Mirrors
// /chatbot-widgets and /devices. The wizard lives on /ai-training/create
// + /ai-training/{id}/edit, not on this page anymore.
export default function init() {
  const csrf  = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const toast = (m, kind = 'success') => (window.toast ? window.toast(m, kind) : null);
  const confirmDialog = (opts) => {
    if (window.confirmDialog) return window.confirmDialog(opts);
    if (window.confirm(opts.message || 'Are you sure?')) opts.onConfirm?.();
  };

  document.querySelectorAll('[data-delete]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      const name = btn.dataset.name || 'this agent';
      if (!id) return;
      confirmDialog({
        eyebrow: 'Delete agent',
        title: `Delete "${name}"?`,
        message: 'The agent and its training sources will be removed. Widgets using it will stop replying with AI until you pick a different agent.',
        confirmText: 'Delete agent',
        cancelText: 'Keep',
        tone: 'danger',
        onConfirm: async () => {
          try {
            const res = await fetch(`/ai-training/api/assistant/${id}`, {
              method: 'DELETE',
              headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
            });
            if (!res.ok) throw new Error('http ' + res.status);
            btn.closest('.ait-row')?.remove();
            toast('Agent deleted.', 'success');
          } catch (e) {
            toast('Delete failed — ' + (e?.message || 'network error'), 'error');
          }
        },
      });
    });
  });

  // Agent status toggle (Active <-> Paused)
  if (!window.__aitIndexScriptLoaded) {
    document.querySelectorAll('.ait-status-toggle').forEach((chk) => {
      chk.addEventListener('change', async function() {
        const id = this.dataset.id;
        const name = this.dataset.name || 'Agent';
        const targetActive = this.checked;
        const prevChecked = !targetActive;
        this.disabled = true;

        try {
          const res = await fetch(`/ai-training/api/assistant/${id}/toggle-status`, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrf,
            },
          });
          const data = await res.json();
          if (!res.ok || !data.ok) {
            throw new Error(data.message || 'Server error ' + res.status);
          }

          const newStatus = data.status || (data.is_active ? 'active' : 'paused');
          this.checked = !!data.is_active;

          const row = this.closest('.ait-row');
          if (row) row.dataset.status = newStatus;

          const badge = document.querySelector(`[data-status-badge="${id}"]`);
          if (badge) {
            const isAct = newStatus === 'active';
            badge.className = `inline-flex items-center gap-1 px-1.5 py-0.5 rounded font-mono text-[9.5px] uppercase tracking-[0.14em] ${isAct ? 'bg-wa-mint text-wa-deep' : 'bg-paper-50 text-ink-500'}`;
            const dot = badge.querySelector('.rounded-full');
            if (dot) dot.className = `w-1.5 h-1.5 rounded-full ${isAct ? 'bg-wa-green' : 'bg-paper-200'}`;
            const lbl = badge.querySelector('.ait-status-label');
            if (lbl) lbl.textContent = isAct ? 'Active' : 'Paused';
          }

          toast(data.message || (data.is_active ? `"${name}" activated.` : `"${name}" paused.`), 'success');
        } catch (err) {
          this.checked = prevChecked;
          toast(err.message || 'Failed to update agent status.', 'error');
        } finally {
          this.disabled = false;
        }
      });
    });
  }

  const search = document.getElementById('ait-search');
  if (search) {
    search.addEventListener('input', () => {
      const q = search.value.trim().toLowerCase();
      document.querySelectorAll('.ait-row').forEach((row) => {
        const hay = row.dataset.searchHaystack || '';
        row.classList.toggle('hidden', q !== '' && !hay.includes(q));
      });
    });
  }
}

