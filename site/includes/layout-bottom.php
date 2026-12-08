<?php
declare(strict_types=1);

$footerText = $footerText ?? 'Maquette HTML statique · Akademia · Données fictives';
?>
<footer><?= e($footerText) ?></footer>
</main>
</div>
<?php if (($navVariant ?? 'app') === 'app'): ?>
<div class="modal" id="ak-modal" hidden>
  <div class="modal-backdrop" data-modal-close></div>
  <div class="modal-panel" role="dialog" aria-modal="true" aria-label="Détail">
    <button type="button" class="modal-close" data-modal-close aria-label="Fermer">&times;</button>
    <iframe class="modal-frame" name="ak-modal-frame" title="Détail" src="about:blank"></iframe>
  </div>
</div>
<?php endif; ?>
<script>
(() => {
  const toggle = document.querySelector('[data-theme-toggle]');
  const applyTheme = (theme) => {
    const nextTheme = theme === 'dark' ? 'dark' : 'light';
    document.documentElement.dataset.theme = nextTheme;
    localStorage.setItem('akademia-theme', nextTheme);
    if (toggle) {
      const isDark = nextTheme === 'dark';
      toggle.setAttribute('aria-pressed', String(isDark));
      toggle.setAttribute('aria-label', isDark ? 'Passer au thème clair' : 'Passer au thème sombre');
      toggle.title = isDark ? 'Passer au thème clair' : 'Passer au thème sombre';
    }
  };
  if (toggle) {
    applyTheme(document.documentElement.dataset.theme);
    toggle.addEventListener('click', () => {
      applyTheme(document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark');
      document.querySelectorAll('.modal-frame').forEach((frame) => {
        frame.contentWindow?.postMessage({
          type: 'akademia:theme-change',
          theme: document.documentElement.dataset.theme
        }, window.location.origin);
      });
    });
  }
  window.addEventListener('message', (event) => {
    if (event.origin !== window.location.origin || event.data?.type !== 'akademia:theme-change') return;
    applyTheme(event.data.theme);
  });
})();
(() => {
  const toggle = document.querySelector('.menu-toggle');
  const sidebar = document.getElementById('sidebar');
  const overlay = document.querySelector('.sidebar-overlay');
  const close = () => { document.body.classList.remove('sidebar-open'); toggle && toggle.setAttribute('aria-expanded','false'); };
  const open = () => { document.body.classList.add('sidebar-open'); toggle && toggle.setAttribute('aria-expanded','true'); };
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => document.body.classList.contains('sidebar-open') ? close() : open());
    overlay && overlay.addEventListener('click', close);
    sidebar.querySelectorAll('a').forEach((a) => a.addEventListener('click', close));
    window.addEventListener('resize', () => { if (window.innerWidth > 991) close(); });
  }
})(); 
(() => {
  const items = Array.from(document.querySelectorAll('.card, .page-head, .stats > *, .table-wrap, .form-card, .section-block, .dashboard-group, .filieres-toolbar, .filieres-list, .profile-hero, .detail-grid'));
  if (!items.length) return;
  document.documentElement.classList.add('reveal-ready');
  items.forEach((el, i) => { el.classList.add('reveal'); el.style.setProperty('--reveal-delay', ((i % 8) * 60) + 'ms'); });
  const show = (el) => el.classList.add('is-visible');
  if (!('IntersectionObserver' in window)) { items.forEach(show); return; }
  const io = new IntersectionObserver((entries) => entries.forEach((e) => { if (e.isIntersecting) { show(e.target); io.unobserve(e.target); } }), { threshold: 0.1, rootMargin: '0px 0px -4% 0px' });
  items.forEach((el) => io.observe(el));
})();
(() => {
  const modal = document.getElementById('ak-modal');
  if (!modal) return;
  const frame = modal.querySelector('.modal-frame');
  let modalReturnUrl = null;
  const isModalLink = (link) => {
    const target = new URL(link.href, window.location.href);
    return link.hasAttribute('data-modal-id')
      || /-(?:create|edit|fiche)\.php$/.test(target.pathname)
      || /\/(?:document-pdf|paiement-recu)\.php$/.test(target.pathname)
      || (target.pathname.endsWith('/modeles-documents.php') && target.searchParams.has('modifier'));
  };
  const modalRequest = (link) => ({
    url: link.href,
    name: link.dataset.modalName || link.textContent.trim() || 'Détail',
    id: link.dataset.modalId || '',
    idKey: link.dataset.modalIdKey || 'id',
    csrf: link.dataset.modalCsrf || ''
  });
  const openModal = ({ url, name, id, idKey, csrf }) => {
    if (modalReturnUrl === null) {
      modalReturnUrl = window.location.href;
    }
    const visibleUrl = new URL(modalReturnUrl);
    ['id', 'modifier', 'session_id', 'apprenant_id', 'inscription_id', 'document_id', 'paiement_id'].forEach((key) => visibleUrl.searchParams.delete(key));
    visibleUrl.searchParams.set('nom', name);
    window.history.replaceState(window.history.state, '', visibleUrl.toString());

    const target = new URL(url, window.location.href);
    ['id', 'modifier', 'inscription_id'].forEach((key) => target.searchParams.delete(key));
    target.searchParams.set('embed', '1');
    frame.src = 'about:blank';
    const panel = modal.querySelector('.modal-panel');
    panel.setAttribute('aria-label', name);
    frame.title = name;
    modal.hidden = false;
    document.body.classList.add('modal-open');

    if (id !== '') {
      const form = document.createElement('form');
      form.method = 'post';
      form.action = target.toString();
      form.target = frame.name;
      [
        ['action', 'ouvrir'],
        [idKey || 'id', id],
        ['_csrf', csrf || '']
      ].forEach(([key, value]) => {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = key;
        input.value = value;
        form.appendChild(input);
      });
      document.body.appendChild(form);
      form.submit();
      form.remove();
    } else {
      frame.src = target.toString();
    }
  };
  const closeModal = () => {
    modal.hidden = true;
    frame.src = 'about:blank';
    document.body.classList.remove('modal-open');
    if (modalReturnUrl !== null) {
      window.history.replaceState(window.history.state, '', modalReturnUrl);
      modalReturnUrl = null;
    }
  };
  const embedded = document.body.classList.contains('embed');

  if (embedded && window.parent !== window) {
    document.addEventListener('click', (event) => {
      const link = event.target.closest('a[href]');
      if (!link || link.closest('.modal')) return;
      if (isModalLink(link) && (link.dataset.modalId || /-create\.php(?:[?#]|$)/.test(link.href))) {
        event.preventDefault();
        window.parent.postMessage({ type: 'akademia:modal-open', request: modalRequest(link) }, window.location.origin);
        return;
      }
      if (link.hasAttribute('data-embed-keep')) return;
      event.preventDefault();
      window.parent.postMessage({ type: 'akademia:modal-close' }, window.location.origin);
    });
    return;
  }

  document.addEventListener('click', (event) => {
    if (event.target.closest('[data-modal-close]')) {
      event.preventDefault();
      closeModal();
      return;
    }
    const link = event.target.closest('a[href]');
    if (!link || link.closest('.modal')) return;
    if (isModalLink(link)) {
      event.preventDefault();
      openModal(modalRequest(link));
    }
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && !modal.hidden) closeModal();
  });
  window.addEventListener('message', (event) => {
    if (event.source !== frame.contentWindow || event.origin !== window.location.origin || !event.data) return;
    if (event.data.type === 'akademia:modal-close') closeModal();
    if (event.data.type === 'akademia:modal-open') openModal(event.data.request);
  });
})();
if (document.body.classList.contains('embed')) {
  document.querySelectorAll('form').forEach((form) => {
    const action = form.getAttribute('action');
    if (!action) return;
    const target = new URL(action, window.location.href);
    target.searchParams.set('embed', '1');
    form.setAttribute('action', target.pathname + target.search);
  });
}
</script>
</body>
</html>
