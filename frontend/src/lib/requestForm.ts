/**
 * Shared submit handler for the transfer, customised-tour and contact forms.
 * <form data-request-form="transfer|custom|contact"> with a sibling [data-success] block.
 * Fields named d_* are not used; arrays (checkbox groups) are collected with getAll.
 */
import { STATIC_PREVIEW, demoRef, url } from './preview';

export function initRequestForms() {
  document.querySelectorAll<HTMLFormElement>('form[data-request-form]').forEach(form => {
    const kind = form.dataset.requestForm!;
    const box = form.closest<HTMLElement>('[data-request-box]') ?? form.parentElement!;
    const err = form.querySelector<HTMLElement>('[data-error]');
    const fail = (m: string) => { if (err) { err.textContent = m; err.classList.remove('hidden'); } };

    form.addEventListener('submit', async e => {
      e.preventDefault(); err?.classList.add('hidden');
      const submitter = (e as SubmitEvent).submitter as HTMLButtonElement | null;
      const missing = [...form.querySelectorAll<HTMLInputElement>('[required]')].find(i => !i.disabled && i.offsetParent !== null && (!i.value.trim() || !i.checkValidity()));
      if (missing) {
        const name = missing.dataset.label || missing.placeholder?.replace(' *', '') || missing.closest('label')?.firstChild?.textContent?.replace('*', '').trim() || 'all required fields';
        fail(`Please fill in ${name} correctly.`); missing.focus(); return;
      }
      const fd = new FormData(form);
      const body: Record<string, any> = { kind };
      for (const [k, v] of fd.entries()) {
        if (form.querySelectorAll(`[name="${k}"][type=checkbox]`).length > 1) body[k] = fd.getAll(k);
        else if (v !== '') body[k] = v;
      }
      if (submitter?.value === 'quote') body.quote = true;
      form.querySelectorAll<HTMLButtonElement>('button[type=submit]').forEach(b => b.disabled = true);
      const label = submitter?.querySelector('[data-label]') ?? submitter; const old = label?.textContent;
      if (label) label.textContent = 'Sending…';
      try {
        let data: any;
        if (STATIC_PREVIEW) { await new Promise(r => setTimeout(r, 600)); data = { ok: true, ref: demoRef('DV'), total: 0 }; }
        else {
          const res = await fetch(url('/api/request'), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
          data = await res.json();
          if (!res.ok || !data.ok) throw new Error(data.error || 'Something went wrong');
        }
        (window as any).dvTrack?.('generate_lead', { form: kind, value: data.total || 0, currency: 'AED' });
        const ok = box.querySelector<HTMLElement>('[data-success]');
        if (ok) {
          form.classList.add('hidden'); ok.classList.remove('hidden');
          ok.querySelector('[data-ref]')!.textContent = data.ref;
          const t = ok.querySelector<HTMLElement>('[data-success-total]');
          if (t) { t.classList.toggle('hidden', !(data.total > 0)); t.textContent = data.total > 0 ? `Estimated total AED ${Math.round(data.total).toLocaleString('en-AE')}` : ''; }
          const wa = ok.querySelector<HTMLAnchorElement>('[data-wa]');
          if (wa) wa.href = `https://wa.me/${wa.dataset.number}?text=${encodeURIComponent(`Hi Desert Voyagers, I just sent a ${kind === 'transfer' ? 'transfer' : kind === 'custom' ? 'customised tour' : ''} request. Ref: ${data.ref}`)}`;
          box.scrollIntoView({ behavior: 'smooth', block: 'start' });
          ok.querySelector('[data-again]')?.addEventListener('click', () => { ok.classList.add('hidden'); form.classList.remove('hidden'); form.reset(); form.dispatchEvent(new Event('change')); }, { once: true });
        }
      } catch (x: any) {
        fail(x.message + '. Please try again or message us on WhatsApp.');
      } finally {
        form.querySelectorAll<HTMLButtonElement>('button[type=submit]').forEach(b => b.disabled = false);
        if (label) label.textContent = old ?? '';
      }
    });
  });
}
