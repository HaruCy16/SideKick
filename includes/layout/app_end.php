  </main>
</div>

<div id="toastRegion" class="pointer-events-none fixed bottom-4 right-4 z-[60] flex w-[calc(100%-2rem)] max-w-sm flex-col gap-2" aria-live="polite"></div>
<script>
  document.getElementById('markReadBtn')?.addEventListener('click', async (e) => {
    const res = await SK.api('/SideKick/api/notifications/mark_read.php', { method: 'POST', body: '{}' });
    if (!res || !res.data || !res.data.success) return SK.toast('Could not update notifications', 'error');
    document.getElementById('notifBadge')?.remove();
    document.querySelectorAll('[data-unread-dot]').forEach((d) => d.classList.replace('bg-indigo-500', 'bg-transparent'));
    document.querySelectorAll('[data-notif] p:first-child').forEach((p) => { p.className = 'text-sm text-slate-500 dark:text-slate-400'; });
    e.target.remove();
  });
</script>
