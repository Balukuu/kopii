/**
 * Kopii Marketplace — Client-Side Progressive Enhancement
 * Built on native Popover API, <dialog>.showModal(), focusgroup tablists,
 * hidden="until-found", <progress>, ResizeObserver, and :user-invalid sync.
 */
(() => {
  'use strict';

  // Lets CSS tell "JavaScript is running" apart from the no-script fallback (e.g. hide Apply buttons).
  document.documentElement.classList.add('js');

  // 1. No third-party polyfills. This site used to import `@oddbird/popover-polyfill@latest` from unpkg
  //    and an unversioned focusgroup polyfill from esm.sh on browsers lacking those features, which
  //    ran unpinned code from other servers on every visitor. Both features are progressive
  //    enhancements: without native popover support the menu simply stays an ordinary visible list,
  //    and without focusgroup support the tab lists use normal Tab / click navigation.

  // 2. Responsive Site Navigation: Measure inline fit via ResizeObserver (navbar guide)
  const initNavbar = () => {
    const header = document.querySelector('.site-header');
    const inner = header?.querySelector('.header-inner');
    const menu = document.getElementById('site-menu');
    if (!header || !inner || !menu) return;
    // Without native popover support the menu stays a plain list (there is no polyfill any more).
    if (!('popover' in HTMLElement.prototype)) return;

    let lastCollapsedWidth = 0;

    const syncLayout = (forceMeasure = false) => {
      const currentlyWide = header.classList.contains('is-wide');
      const currentWidth = inner.clientWidth;

      if (!currentlyWide && !forceMeasure && currentWidth <= lastCollapsedWidth) {
        return;
      }

      const wasOpen = !currentlyWide && menu.matches(':popover-open, .\\:popover-open');

      header.classList.add('is-measuring', 'is-wide');
      menu.removeAttribute('popover');

      const fitsInline = inner.scrollWidth <= inner.clientWidth;

      if (!fitsInline) {
        header.classList.remove('is-wide');
        menu.setAttribute('popover', 'auto');
        lastCollapsedWidth = currentWidth;
        if (wasOpen && typeof menu.showPopover === 'function') {
          try { menu.showPopover(); } catch {}
        }
      } else {
        lastCollapsedWidth = 0;
      }

      requestAnimationFrame(() => {
        header.classList.remove('is-measuring');
      });
    };

    syncLayout(true);

    if ('ResizeObserver' in window) {
      const ro = new ResizeObserver(() => syncLayout(false));
      ro.observe(header);
      ro.observe(menu);
    } else {
      window.addEventListener('resize', () => syncLayout(true));
    }
  };

  // 3. Home hero search: the Services / Products / Opportunities choice changes what the box asks for
  //    and which places it suggests. The form itself goes to /search, which works without this script.
  const initHeroSearch = () => {
    const form = document.querySelector('[data-hero-search]');
    if (!form) return;
    const q = form.querySelector('[data-hero-q]');
    const where = form.querySelector('[data-hero-where]');
    const sync = () => {
      const select = form.querySelector('select[name="find"]');
      const mode = select ? select.selectedOptions[0] : form.querySelector('input[name="find"]:checked');
      if (!mode || !q || !where) return;
      q.placeholder = mode.dataset.qPlaceholder || q.placeholder;
      where.placeholder = mode.dataset.wherePlaceholder || where.placeholder;
      if (mode.dataset.whereList) where.setAttribute('list', mode.dataset.whereList);
    };
    form.addEventListener('change', (event) => {
      if (event.target.name === 'find') sync();
    });
    sync(); // a browser restoring the page (back button) may have kept a different tab checked
  };

  // 4. Verticals Tabbed Showcase (tabs guide: focusgroup="tablist nomemory" + hidden="until-found")
  const initVerticalTabs = () => {
    document.querySelectorAll('[data-vertical-tabs]').forEach((shell) => {
      const tablist = shell.querySelector('.vertical-tablist');
      const tabs = tablist ? [...tablist.querySelectorAll('.vertical-tab')] : [];
      const panels = [...shell.querySelectorAll('[role="tabpanel"]')];
      if (!tablist || !tabs.length || !panels.length) return;

      const selectTab = (selectedTab) => {
        if (!selectedTab) return;
        const activePanelId = selectedTab.getAttribute('data-panel-id');

        for (const tab of tabs) {
          const isSel = tab === selectedTab;
          tab.setAttribute('aria-selected', isSel ? 'true' : 'false');
          tab.toggleAttribute('focusgroupstart', isSel);
        }

        for (const panel of panels) {
          if (panel.id === activePanelId) {
            panel.hidden = false;
          } else {
            panel.hidden = 'until-found';
          }
        }

        selectedTab.scrollIntoView({
          block: 'nearest',
          inline: 'nearest',
          container: 'nearest',
        });
      };

      // Selection follows focus + pointer click
      tabs.forEach((tab) => {
        tab.addEventListener('click', () => selectTab(tab));
        tab.addEventListener('focus', () => selectTab(tab));
      });

      // Offline keyboard fallback if native focusgroup & CDN polyfill are both absent
      if (!Object.hasOwn(HTMLElement.prototype, 'focusGroup')) {
        tablist.addEventListener('keydown', (e) => {
          if (tablist.getAttribute('role') === 'tablist') return; // polyfill active
          const idx = tabs.indexOf(document.activeElement);
          if (idx === -1) return;
          let nextIdx = -1;
          if (e.key === 'ArrowRight') nextIdx = (idx + 1) % tabs.length;
          else if (e.key === 'ArrowLeft') nextIdx = (idx - 1 + tabs.length) % tabs.length;
          else if (e.key === 'Home') nextIdx = 0;
          else if (e.key === 'End') nextIdx = tabs.length - 1;
          if (nextIdx !== -1) {
            e.preventDefault();
            tabs[nextIdx].focus();
          }
        });
      }

      // Sync tab selection when browser find-in-page reveals a hidden="until-found" panel
      panels.forEach((panel) => {
        panel.addEventListener('beforematch', () => {
          const ownerId = panel.getAttribute('aria-labelledby');
          const matchingTab = ownerId ? document.getElementById(ownerId) : null;
          if (matchingTab) selectTab(matchingTab);
        });
      });

      // IntersectionObserver edge-fade fallback when scroll-driven animations are unsupported
      if (!CSS.supports('animation-timeline', 'scroll()') && 'IntersectionObserver' in window) {
        const first = tablist.firstElementChild;
        const last = tablist.lastElementChild;
        if (first && last) {
          const io = new IntersectionObserver(
            (entries) => {
              for (const { target, intersectionRatio } of entries) {
                tablist.classList.toggle(target === first ? 'more-start' : 'more-end', intersectionRatio < 1);
              }
            },
            { root: tablist, threshold: 1, rootMargin: '1px' }
          );
          io.observe(first);
          io.observe(last);
        }
      }
    });
  };

  // 5. Guided Hiring Wizard Step Progression (/hire — updates <progress> + polite status without stealing focus onto <progress>)
  const initHireWizard = () => {
    const form = document.querySelector('[data-hire-wizard]');
    if (!form) return;

    const step1 = form.querySelector('[data-wizard-step="1"]');
    const step2 = form.querySelector('[data-wizard-step="2"]');
    const nextBtn = form.querySelector('[data-wizard-next]');
    const prevBtn = form.querySelector('[data-wizard-prev]');
    const progressEl = document.getElementById('hire-progress');
    const statusEl = document.getElementById('wizard-step-status');
    const step2Heading = document.getElementById('wizard-step2-heading');
    if (!step1 || !step2) return;

    nextBtn?.addEventListener('click', () => {
      step1.hidden = true;
      step2.hidden = false;
      if (progressEl) progressEl.value = 100;
      if (statusEl) statusEl.textContent = 'Step 2 of 2: Where, when and how much?';
      step2Heading?.focus();
    });

    prevBtn?.addEventListener('click', () => {
      step2.hidden = true;
      step1.hidden = false;
      if (progressEl) progressEl.value = 50;
      if (statusEl) statusEl.textContent = 'Step 1 of 2: What do you need?';
      const checkedRadio = step1.querySelector('input[type="radio"]:checked') || step1.querySelector('input');
      checkedRadio?.focus();
    });
  };

  // 6. Modal <dialog> Light-Dismiss Fallback (for browsers without native `closedby="any"`)
  const initDialogs = () => {
    const dialogs = document.querySelectorAll('dialog.modal-box');

    dialogs.forEach((dialog) => {
      dialog.addEventListener('close', () => {
        dialog.returnValue = '';
      });

      if (!('closedBy' in HTMLDialogElement.prototype) && dialog.getAttribute('closedby') === 'any') {
        const outside = (e) => {
          const r = dialog.getBoundingClientRect();
          return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        };
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
          pressedOutside = e.target === dialog && outside(e);
        });
        dialog.addEventListener('pointerup', (e) => {
          if (pressedOutside && e.target === dialog && outside(e)) {
            dialog.close();
          }
          pressedOutside = false;
        });
      }
    });

    // Openers may be links (they work without JavaScript by reloading the page with the form shown in
    // place), so the click is caught on the document and the link is not followed.
    document.addEventListener('click', (event) => {
        const btn = event.target.closest?.('[data-open-modal]');
        if (!btn || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey) return;
        const id = btn.getAttribute('data-open-modal');
        const dialog = id ? document.getElementById(id) : null;
        if (!dialog || typeof dialog.showModal !== 'function') return;
        event.preventDefault();
        if (dialog.open) dialog.close();

        const pkgId = btn.getAttribute('data-package-id');
        const pkgPrice = btn.getAttribute('data-package-price');
        const workTitle = btn.getAttribute('data-work-title');

        const pkgSelect = dialog.querySelector('select[name="package_id"]');
        if (pkgSelect && pkgId) {
          pkgSelect.value = pkgId;
          pkgSelect.closest('details')?.setAttribute('open', '');
        }
        const budgetInput = dialog.querySelector('input[name="budget_ugx"]');
        if (budgetInput && pkgPrice && !budgetInput.value) {
          budgetInput.value = Number(pkgPrice).toLocaleString('en-UG');
        }
        const detailsBox = dialog.querySelector('textarea[name="project_details"]');
        if (detailsBox && workTitle && !detailsBox.value.includes(workTitle)) {
          detailsBox.value = `Hi, I liked "${workTitle}" in your work photos. I would like a price for something similar. `;
        }

        dialog.showModal();
    });

    // Close buttons may be links too (back to the page without the form, for no-script visitors).
    document.addEventListener('click', (event) => {
      const btn = event.target.closest?.('[data-close-modal]');
      const dialog = btn?.closest('dialog');
      if (!btn || !dialog) return;
      event.preventDefault();
      dialog.close();
    });

    // A form that failed validation on the server, or a no-script "?quote=open" link, comes back with
    // its dialog already open in the page: show it as a proper dialog instead.
    document.querySelectorAll('dialog[data-autoopen], dialog.modal-box[data-server-open]').forEach((dialog) => {
      if (typeof dialog.showModal !== 'function') return;
      if (dialog.open) dialog.close();
      dialog.showModal();
    });
  };

  // Things that sit on top of the page on phones (the contact bar, the bottom navigation) step aside
  // while the on-screen keyboard is up, so they never cover the field being typed in.
  const initKeyboardAware = () => {
    const isTextField = (el) => el?.matches?.('input:not([type="checkbox"], [type="radio"], [type="submit"], [type="button"]), textarea, select');
    document.addEventListener('focusin', (e) => { if (isTextField(e.target)) document.body.classList.add('kb-open'); });
    document.addEventListener('focusout', (e) => { if (isTextField(e.target)) document.body.classList.remove('kb-open'); });
  };

  // "Show map": a Google map is loaded only when someone asks for it (it costs data on a phone).
  const initShowMap = () => {
    document.addEventListener('click', (event) => {
      const link = event.target.closest?.('[data-show-map]');
      if (!link) return;
      const slot = link.closest('.visit-box')?.querySelector('[data-map-slot]');
      if (!slot) return;
      event.preventDefault();
      if (!slot.hidden) {
        slot.hidden = true;
        slot.replaceChildren();
        link.textContent = 'Show map';
        return;
      }
      const frame = document.createElement('iframe');
      frame.src = link.getAttribute('data-show-map') || '';
      frame.title = 'Map';
      frame.loading = 'lazy';
      frame.referrerPolicy = 'no-referrer-when-downgrade';
      slot.replaceChildren(frame);
      slot.hidden = false;
      link.textContent = 'Hide map';
    });
  };

  // Share: the phone's own share sheet where there is one; otherwise the small panel (WhatsApp link and
  // Copy link) opens as a native popover. The Verified badge's explanation also opens on hover.
  const initShare = () => {
    document.addEventListener('click', async (event) => {
      const btn = event.target.closest?.('[data-share]');
      if (btn && navigator.share) {
        event.preventDefault();
        try {
          await navigator.share({ title: btn.getAttribute('data-share-title') || document.title, url: btn.getAttribute('data-share-url') || location.href });
        } catch { /* closed the share sheet */ }
        return;
      }
      const copy = event.target.closest?.('[data-copy-link]');
      if (copy) {
        const status = copy.parentElement?.querySelector('[data-copy-status]');
        const url = copy.getAttribute('data-copy-link') || location.href;
        try {
          await navigator.clipboard.writeText(url);
          if (status) status.textContent = 'Link copied.';
        } catch {
          const input = copy.parentElement?.querySelector('[data-share-input]');
          input?.select();
          if (status) status.textContent = 'Press and hold the link above to copy it.';
        }
      }
    });

    if (window.matchMedia('(hover: hover)').matches) {
      document.addEventListener('mouseover', (event) => {
        const btn = event.target.closest?.('[data-hover-popover]');
        const tip = btn ? document.getElementById(btn.getAttribute('popovertarget') || '') : null;
        if (tip && typeof tip.showPopover === 'function' && !tip.matches(':popover-open')) {
          try { tip.showPopover(); } catch {}
          const hide = (e) => {
            if (btn.contains(e.relatedTarget) || tip.contains(e.relatedTarget)) return;
            try { tip.hidePopover(); } catch {}
            btn.removeEventListener('mouseout', hide);
            tip.removeEventListener('mouseout', hide);
          };
          btn.addEventListener('mouseout', hide);
          tip.addEventListener('mouseout', hide);
        }
      });
    }
  };

  // Product photos: a thumbnail swaps the large photo. Without JavaScript the large photo stays
  // the first one and the thumbnails are simply not interactive.
  const initProductGallery = () => {
    document.querySelectorAll('[data-gallery]').forEach((gallery) => {
      const main = gallery.querySelector('[data-gallery-main]');
      const thumbs = gallery.querySelectorAll('[data-gallery-thumb]');
      if (!main || thumbs.length === 0) return;

      thumbs.forEach((thumb) => {
        thumb.addEventListener('click', () => {
          main.setAttribute('src', thumb.getAttribute('data-src') || '');
          // With responsive copies the <picture>'s sources decide what loads, so they change too.
          if (thumb.getAttribute('data-srcset')) main.setAttribute('srcset', thumb.getAttribute('data-srcset')); else main.removeAttribute('srcset');
          const webp = main.parentElement?.tagName === 'PICTURE' ? main.parentElement.querySelector('source[type="image/webp"]') : null;
          if (webp) { if (thumb.getAttribute('data-webp')) webp.setAttribute('srcset', thumb.getAttribute('data-webp')); else webp.remove(); }
          thumbs.forEach((other) => other.removeAttribute('aria-current'));
          thumb.setAttribute('aria-current', 'true');
        });
      });
    });
  };

  // 7. Portfolio Showcase Lightbox Viewer (<dialog closedby="any">). Clicks are caught on the document,
  //    so photos that arrive later (live search results) open it too.
  const initPortfolioLightbox = () => {
    const modal = document.getElementById('portfolio-lightbox');
    if (!modal) return;

    let triggers = [];

    const imgEl = modal.querySelector('[data-lb-img]');
    const titleEl = modal.querySelector('[data-lb-title]');
    const tagEl = modal.querySelector('[data-lb-tag]');
    const descEl = modal.querySelector('[data-lb-desc]');
    const creatorLink = modal.querySelector('[data-lb-creator]');
    const locEl = modal.querySelector('[data-lb-location]');
    const prevBtn = modal.querySelector('[data-lb-prev]');
    const nextBtn = modal.querySelector('[data-lb-next]');
    const quoteBtn = modal.querySelector('[data-lb-quote]');

    let currentIndex = 0;

    const renderSlide = (idx) => {
      currentIndex = (idx + triggers.length) % triggers.length;
      const btn = triggers[currentIndex];
      if (!btn) return;

      if (imgEl) {
        const nextSrc = btn.getAttribute('data-lightbox-src') || '';
        imgEl.alt = btn.getAttribute('data-lightbox-alt') || btn.getAttribute('data-lightbox-title') || 'Photo of work';
        if (imgEl.getAttribute('src') !== nextSrc) {
          // Dim the previous photo until the new one has loaded (full-size files can be slow on mobile data).
          imgEl.classList.add('is-loading');
          imgEl.onload = imgEl.onerror = () => imgEl.classList.remove('is-loading');
          imgEl.src = nextSrc;
        }
      }
      if (titleEl) titleEl.textContent = btn.getAttribute('data-lightbox-title') || '';
      if (tagEl) {
        const tag = btn.getAttribute('data-lightbox-tag') || '';
        tagEl.textContent = tag;
        tagEl.hidden = !tag;
      }
      if (descEl) descEl.textContent = btn.getAttribute('data-lightbox-desc') || '';
      if (locEl) {
        const loc = btn.getAttribute('data-lightbox-loc') || '';
        locEl.textContent = loc ? `Done in ${loc}` : '';
        locEl.hidden = !loc;
      }
      if (creatorLink) {
        const cName = btn.getAttribute('data-lightbox-creator') || '';
        const cHref = btn.getAttribute('data-lightbox-creator-url') || '#';
        creatorLink.textContent = cName ? `See ${cName}` : 'See this business';
        creatorLink.href = cHref;
        creatorLink.hidden = !cName;
      }
      if (quoteBtn) {
        quoteBtn.setAttribute('data-work-title', btn.getAttribute('data-lightbox-title') || '');
      }
    };

    document.addEventListener('click', (event) => {
      const btn = event.target.closest?.('[data-lightbox-src]');
      if (!btn || typeof modal.showModal !== 'function') return;
      triggers = [...document.querySelectorAll('[data-lightbox-src]')];
      renderSlide(Math.max(0, triggers.indexOf(btn)));
      modal.showModal();
    });

    prevBtn?.addEventListener('click', () => renderSlide(currentIndex - 1));
    nextBtn?.addEventListener('click', () => renderSlide(currentIndex + 1));

    modal.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') renderSlide(currentIndex - 1);
      if (e.key === 'ArrowRight') renderSlide(currentIndex + 1);
    });

    quoteBtn?.addEventListener('click', () => {
      const workTitle = quoteBtn.getAttribute('data-work-title') || '';
      modal.close();
      const quoteDialog = document.getElementById('quote-modal');
      if (quoteDialog && typeof quoteDialog.showModal === 'function') {
        const detailsBox = quoteDialog.querySelector('textarea[name="project_details"]');
        if (detailsBox && workTitle) {
          detailsBox.value = `Hi, I saw "${workTitle}" on your Kopii listing. I would like a price for something similar. `;
        }
        quoteDialog.showModal();
      }
    });
  };

  // 8. Accessible Show/Hide Password Toggle & Registration Role Switcher
  const initAuthEnhancements = () => {
    document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const targetId = btn.getAttribute('data-toggle-password');
        const input = targetId ? document.getElementById(targetId) : null;
        if (!input) return;
        const showing = input.type === 'text';
        input.type = showing ? 'password' : 'text';
        btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
        btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
      });
    });

    const roleRadios = document.querySelectorAll('input[name="account_role"]');
    const providerSection = document.getElementById('provider-onboarding-fields');
    if (roleRadios.length && providerSection) {
      const syncRoleFields = () => {
        const selected = document.querySelector('input[name="account_role"]:checked')?.value || 'provider';
        const isProvider = selected === 'provider';
        providerSection.hidden = !isProvider;
        providerSection.inert = !isProvider;
        providerSection.querySelectorAll('[data-provider-required]').forEach((el) => {
          el.required = isProvider;
        });
      };
      roleRadios.forEach((r) => r.addEventListener('change', syncRoleFields));
      syncRoleFields();
    }

    document.querySelectorAll('[data-demo-email]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const emailField = document.getElementById('login-email');
        const passField = document.getElementById('login-password');
        if (emailField) emailField.value = btn.getAttribute('data-demo-email') || '';
        if (passField) passField.value = btn.getAttribute('data-demo-pass') || '';
        emailField?.focus();
      });
    });
  };

  // 9. Provider Shortlist / Compare Tray (LocalStorage powered)
  // Saved businesses and products, kept on this phone (localStorage) so they work without an account.
  // Businesses use the key the old "Compare" shortlist used, so lists people already made are kept, and
  // the Saved page can still compare them side by side. Stored inside try/catch: private browsing and
  // full storage must never break the page.
  const SAVE_KEYS = { business: 'kopii_shortlist_v1', product: 'kopii_saved_products_v1' };
  const readSaved = (kind) => {
    try {
      const parsed = JSON.parse(localStorage.getItem(SAVE_KEYS[kind] || '') || '[]');
      return Array.isArray(parsed) ? parsed.map(Number).filter(Boolean) : [];
    } catch {
      return [];
    }
  };
  const writeSaved = (kind, ids) => {
    try {
      localStorage.setItem(SAVE_KEYS[kind], JSON.stringify([...new Set(ids.map(Number).filter(Boolean))]));
    } catch {}
    document.dispatchEvent(new CustomEvent('kopii:saved', { detail: { kind } }));
  };

  // A signed-in person's saved items are also kept on their account: each change is sent, and once
  // per visit after logging in the phone's lists are merged in and the account's lists come back.
  const signedIn = document.body.hasAttribute('data-signed-in');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
  const syncSaved = async (fields) => {
    if (!signedIn || !csrf) return null;
    try {
      const res = await fetch((document.querySelector('meta[name="base-path"]')?.content || '') + '/saved/sync', {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ csrf_token: csrf, ...fields }),
      });
      return res.ok ? await res.json() : null;
    } catch {
      return null;
    }
  };
  const initSavedSync = async () => {
    if (!signedIn) return;
    try { if (sessionStorage.getItem('kopii_saved_synced') === '1') return; } catch {}
    const data = await syncSaved({ op: 'merge', business: readSaved('business').join(','), product: readSaved('product').join(',') });
    if (!data?.ok) return;
    writeSaved('business', data.business || []);
    writeSaved('product', data.product || []);
    try { sessionStorage.setItem('kopii_saved_synced', '1'); } catch {}
  };

  // Recently viewed businesses and products (the Saved page shows them). Kept on this phone only.
  const RECENT_KEY = 'kopii_recent_v1';
  const readRecent = () => {
    try {
      const parsed = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
      return Array.isArray(parsed) ? parsed.filter((x) => /^[bp]:\d+$/.test(x)) : [];
    } catch {
      return [];
    }
  };
  const initRecent = () => {
    const mark = document.querySelector('[data-recent-kind][data-recent-id]');
    if (!mark) return;
    const entry = `${mark.getAttribute('data-recent-kind') === 'product' ? 'p' : 'b'}:${Number(mark.getAttribute('data-recent-id'))}`;
    try {
      localStorage.setItem(RECENT_KEY, JSON.stringify([entry, ...readRecent().filter((x) => x !== entry)].slice(0, 12)));
    } catch {}
  };

  // The Saved page: what is saved on this phone (and recently viewed) is sent in the address so the
  // server can show those cards, then swapped into the page.
  const initSavedPage = async () => {
    const region = document.querySelector('[data-saved-page]');
    if (!region) return;
    await initSavedSync();
    const recent = readRecent();
    const params = new URLSearchParams();
    const add = (key, ids) => { if (ids.length) params.set(key, ids.join(',')); };
    add('b', readSaved('business'));
    add('p', readSaved('product'));
    add('rb', recent.filter((x) => x.startsWith('b:')).map((x) => x.slice(2)));
    add('rp', recent.filter((x) => x.startsWith('p:')).map((x) => x.slice(2)));
    if ([...params.keys()].length) {
      try {
        const res = await fetch(`${window.location.pathname}?${params}`, { headers: { 'X-Kopii-Partial': '1' }, credentials: 'same-origin' });
        if (res.ok) {
          const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
          const fresh = doc.querySelector('[data-saved-page]');
          if (fresh) region.replaceWith(fresh);
          document.dispatchEvent(new CustomEvent('kopii:content'));
        }
      } catch {}
    }
    document.addEventListener('click', (event) => {
      if (!event.target.closest?.('[data-clear-recent]')) return;
      try { localStorage.removeItem(RECENT_KEY); } catch {}
      event.target.closest('.saved-group')?.remove();
    });
  };

  const initShortlist = () => {
    const tray = document.getElementById('shortlist-tray');
    const countEl = document.getElementById('shortlist-count');
    const compareLink = document.getElementById('shortlist-compare-link');
    const clearBtn = document.getElementById('shortlist-clear-btn');

    // Older cards use .shortlist-btn[data-provider-id]; newer buttons say what they save.
    const target = (btn) => ({
      kind: btn.getAttribute('data-save-kind') || 'business',
      id: Number(btn.getAttribute('data-save-id') || btn.getAttribute('data-provider-id')),
    });

    const refreshUI = () => {
      const saved = { business: readSaved('business'), product: readSaved('product') };
      document.querySelectorAll('.shortlist-btn[data-provider-id], [data-save-kind][data-save-id]').forEach((btn) => {
        const { kind, id } = target(btn);
        const on = (saved[kind] || []).includes(id);
        btn.setAttribute('aria-pressed', on ? 'true' : 'false');
        const label = btn.querySelector('[data-shortlist-label], [data-save-label]');
        if (label) label.textContent = on ? (label.dataset.on || 'Saved') : (label.dataset.off || 'Save');
      });
      document.querySelectorAll('[data-saved-count]').forEach((el) => {
        const n = saved.business.length + saved.product.length;
        el.textContent = n > 0 ? String(n) : '';
        el.hidden = n === 0;
      });

      if (tray && countEl && compareLink) {
        const ids = saved.business;
        tray.hidden = ids.length < 2; // comparing needs at least two
        countEl.textContent = String(ids.length);
        const baseExplore = compareLink.getAttribute('data-explore-url') || '/explore';
        compareLink.href = `${baseExplore}?shortlist=${ids.join(',')}`;
      }
    };

    // Caught on the document, so buttons in results that arrive later work too.
    document.addEventListener('click', (event) => {
      const btn = event.target.closest?.('.shortlist-btn[data-provider-id], [data-save-kind][data-save-id]');
      if (!btn) return;
      event.preventDefault();
      const { kind, id } = target(btn);
      if (!id || !SAVE_KEYS[kind]) return;
      const ids = readSaved(kind);
      const on = !ids.includes(id);
      writeSaved(kind, on ? [id, ...ids] : ids.filter((x) => x !== id));
      syncSaved({ op: on ? 'add' : 'remove', kind, id: String(id) });
    });

    clearBtn?.addEventListener('click', () => writeSaved('business', []));

    document.addEventListener('kopii:content', refreshUI);
    document.addEventListener('kopii:saved', refreshUI);
    window.addEventListener('storage', refreshUI); // saved in another tab
    refreshUI();
  };

  // Live search results (Explore, category pages, work photos, shop, opportunities).
  //
  // The filter form works on its own: it submits to the same page and the chips are plain links.
  // Here, changing a filter fetches only the page body (the server leaves out the layout when it sees
  // X-Kopii-Partial), swaps the parts marked data-live, and keeps the address bar in step so the link
  // can be shared. Typing waits 400ms after the last key, so a slow connection is not flooded.
  const initLiveFilters = () => {
    const form = document.querySelector('form[data-live-filter]');
    if (!form || !('fetch' in window) || !('DOMParser' in window)) return;

    const sheet = form.querySelector('.filter-sheet');
    const phone = window.matchMedia('(max-width: 47.99rem)');
    const defaults = (() => {
      try { return JSON.parse(form.getAttribute('data-defaults') || '{}'); } catch { return {}; }
    })();
    let controller = null;
    let timer = 0;
    let opener = null;

    const urlFromForm = () => {
      const params = new URLSearchParams();
      for (const [key, raw] of new FormData(form)) {
        const value = String(raw).trim();
        if (value === '' || String(defaults[key] ?? '') === value) continue;
        params.append(key, value);
      }
      const qs = params.toString();
      return (form.getAttribute('action') || window.location.pathname) + (qs ? `?${qs}` : '');
    };

    // "Show 12 results" on the sheet's button, from the count the server sent.
    const syncApplyLabel = () => {
      const label = form.querySelector('[data-apply-label]');
      const count = document.querySelector('[data-result-count]');
      const n = count ? parseInt(count.textContent.replace(/,/g, ''), 10) : NaN;
      if (label) label.textContent = Number.isNaN(n) ? 'Show results' : `Show ${n.toLocaleString('en-UG')} ${n === 1 ? 'result' : 'results'}`;
    };

    // Copy the values the server used into the form (after a chip changed them), without replacing the
    // form itself, so focus and an open sheet are not disturbed.
    const syncForm = (freshForm) => {
      if (!freshForm) return;
      freshForm.querySelectorAll('input[name], select[name]').forEach((fresh) => {
        const mine = form.querySelector(`[name="${CSS.escape(fresh.name)}"]${fresh.type === 'checkbox' ? `[value="${CSS.escape(fresh.value)}"]` : ''}`);
        if (!mine) return;
        if (fresh.type === 'checkbox') mine.checked = fresh.checked;
        else if (mine.tagName === 'SELECT') mine.value = fresh.querySelector('option[selected]')?.value ?? '';
        else mine.value = fresh.value;
      });
    };

    const load = async (url, { fromLink = false, focusText = '' } = {}) => {
      controller?.abort();
      controller = new AbortController();
      const results = document.querySelector('[data-live="results"]');
      results?.setAttribute('aria-busy', 'true');
      try {
        const res = await fetch(url, {
          headers: { 'X-Kopii-Partial': '1' },
          credentials: 'same-origin',
          signal: controller.signal,
        });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
        document.querySelectorAll('[data-live]').forEach((old) => {
          const fresh = doc.querySelector(`[data-live="${old.getAttribute('data-live')}"]`);
          if (fresh) old.replaceWith(fresh);
        });
        const freshForm = doc.querySelector('form[data-live-filter]');
        if (fromLink) syncForm(freshForm);
        const toggle = form.querySelector('.filter-toggle');
        const freshToggle = freshForm?.querySelector('.filter-toggle');
        if (toggle && freshToggle) toggle.innerHTML = freshToggle.innerHTML; // "Filters (2)"
        history.replaceState(null, '', url);
        syncApplyLabel();
        syncNearMe();
        document.dispatchEvent(new CustomEvent('kopii:content'));
        if (focusText) {
          // The chip that was tapped was replaced: put focus on its replacement (or the count).
          const same = [...document.querySelectorAll('[data-live="summary"] a, [data-live="summary"] button')]
            .find((el) => el.textContent.trim() === focusText);
          (same || document.querySelector('[data-result-count]'))?.focus?.();
        }
      } catch (err) {
        if (err.name === 'AbortError') return;
        window.location.href = url; // fall back to an ordinary page load
      } finally {
        document.querySelector('[data-live="results"]')?.removeAttribute('aria-busy');
      }
    };

    form.addEventListener('input', (event) => {
      if (!event.target.matches('input[type="search"], input[type="text"]')) return;
      clearTimeout(timer);
      timer = setTimeout(() => load(urlFromForm()), 400);
    });
    form.addEventListener('change', (event) => {
      if (event.target.matches('input[type="search"], input[type="text"]')) return;
      clearTimeout(timer);
      load(urlFromForm());
    });
    form.addEventListener('submit', (event) => {
      event.preventDefault();
      clearTimeout(timer);
      load(urlFromForm());
      document.activeElement?.blur?.(); // closes the phone keyboard
      if (sheet?.open && sheet.matches(':modal')) sheet.close();
    });

    document.addEventListener('click', (event) => {
      const link = event.target.closest?.('a[data-live-link]');
      if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      if (link.origin !== window.location.origin) return;
      event.preventDefault();
      load(link.href, { fromLink: true, focusText: link.textContent.trim() });
    });

    // The sheet: a modal bottom sheet on phones (focus stays inside, Esc closes, focus returns).
    if (sheet && typeof sheet.showModal === 'function') {
      // A page loaded with ?filters=open (the no-script link) shows the sheet in place: tidy that up.
      if (sheet.hasAttribute('data-server-open') && phone.matches) {
        sheet.close();
        sheet.showModal();
      }
      document.addEventListener('click', (event) => {
        const openBtn = event.target.closest?.('[data-filter-open]');
        if (openBtn && phone.matches) {
          event.preventDefault();
          opener = openBtn;
          if (sheet.open) sheet.close();
          syncApplyLabel();
          sheet.showModal();
          return;
        }
        if (event.target.closest?.('[data-filter-close]') && sheet.open) {
          event.preventDefault();
          sheet.close();
        }
      });
      sheet.addEventListener('close', () => {
        (opener && document.contains(opener) ? opener : form.querySelector('[data-filter-open]'))?.focus();
        opener = null;
      });
      phone.addEventListener?.('change', () => {
        if (!phone.matches && sheet.open && sheet.matches(':modal')) sheet.close();
      });
    }

    syncApplyLabel();
  };

  // "Near me": shown only once the visitor has already allowed this site to know their location (we never
  // ask on page load). Tapping it picks the nearest town on the phone itself and filters by it; the
  // position is not sent to Kopii.
  let nearMeAllowed = false;
  const syncNearMe = () => {
    document.querySelectorAll('[data-near-me-item]').forEach((item) => { item.hidden = !nearMeAllowed; });
  };
  const initNearMe = () => {
    if (!navigator.geolocation || !navigator.permissions?.query) return;
    navigator.permissions.query({ name: 'geolocation' }).then((status) => {
      const update = () => { nearMeAllowed = status.state === 'granted'; syncNearMe(); };
      update();
      status.onchange = update;
    }).catch(() => {});

    document.addEventListener('click', (event) => {
      const btn = event.target.closest?.('[data-near-me]');
      if (!btn) return;
      let towns = {};
      try { towns = JSON.parse(btn.getAttribute('data-towns') || '{}'); } catch {}
      btn.setAttribute('aria-busy', 'true');
      navigator.geolocation.getCurrentPosition((pos) => {
        btn.removeAttribute('aria-busy');
        const { latitude, longitude } = pos.coords;
        let best = '';
        let bestDist = Infinity;
        for (const [name, [lat, lng]] of Object.entries(towns)) {
          const d = (lat - latitude) ** 2 + ((lng - longitude) * Math.cos((latitude * Math.PI) / 180)) ** 2;
          if (d < bestDist) { bestDist = d; best = name; }
        }
        if (!best) return;
        const form = document.querySelector('form[data-live-filter]');
        const field = form?.querySelector('[name="city"]');
        if (field) {
          field.value = best;
          field.dispatchEvent(new Event('change', { bubbles: true }));
        } else {
          const url = new URL(window.location.href);
          url.searchParams.set('city', best);
          window.location.href = url.toString();
        }
      }, () => btn.removeAttribute('aria-busy'), { maximumAge: 600000, timeout: 10000 });
    });
  };

  // 10. Sync :user-invalid with ARIA (`aria-invalid` + `aria-describedby` + polite live announcer)
  const initDeferredValidation = () => {
    const announcer = document.createElement('div');
    announcer.setAttribute('aria-live', 'polite');
    announcer.className = 'visually-hidden';
    document.body.append(announcer);

    let announceTimer;
    let announcedField;
    const dirtyState = new WeakMap();
    const flagged = new WeakSet();
    const announced = new WeakSet();
    const supportsUserInvalid = CSS.supports('selector(:user-invalid)');

    const linkError = (el, shown) => {
      const errorId = el.dataset.error;
      if (!errorId) return;
      const ids = (el.getAttribute('aria-describedby') || '')
        .split(/\s+/)
        .filter((id) => id && id !== errorId);
      if (shown) ids.push(errorId);
      if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
      else el.removeAttribute('aria-describedby');
    };

    const announceError = (el) => {
      const errEl = el.dataset.error ? document.getElementById(el.dataset.error) : null;
      if (!errEl) return;
      const labelTxt = el.labels?.[0] ? `${el.labels[0].textContent.trim()}: ` : '';
      clearTimeout(announceTimer);
      announcer.textContent = '';
      announcedField = el;
      announceTimer = setTimeout(() => {
        announcer.textContent = labelTxt + errEl.textContent.replace(/\s+/g, ' ').trim();
      }, 450);
    };

    const syncAria = (el, announce = false) => {
      if (!el.matches?.('input, select, textarea')) return;
      const isInvalid = supportsUserInvalid
        ? el.matches(':user-invalid')
        : el.classList.contains('user-invalid-fallback');

      if (isInvalid) {
        if (announce && !announced.has(el)) {
          announceError(el);
          announced.add(el);
        }
        el.setAttribute('aria-invalid', 'true');
        linkError(el, true);
        flagged.add(el);
      } else if (flagged.has(el) || el.getAttribute('aria-invalid') !== 'true') {
        el.setAttribute('aria-invalid', 'false');
        linkError(el, false);
        flagged.delete(el);
        announced.delete(el);
        if (announcedField === el) {
          clearTimeout(announceTimer);
          announcer.textContent = '';
        }
      }
    };

    document.querySelectorAll('input, select, textarea').forEach((el) => syncAria(el));

    document.addEventListener('blur', (e) => {
      const el = e.target;
      if (!el.matches?.('input, select, textarea')) return;
      if (!supportsUserInvalid) {
        const st = dirtyState.get(el) || { interacted: false, blurred: false };
        st.blurred = true;
        dirtyState.set(el, st);
        if (st.interacted) el.classList.toggle('user-invalid-fallback', !el.validity.valid);
      }
      syncAria(el, true);
    }, true);

    document.addEventListener('input', (e) => {
      const el = e.target;
      if (!el.matches?.('input, select, textarea')) return;
      if (!supportsUserInvalid) {
        const st = dirtyState.get(el) || { interacted: false, blurred: false };
        st.interacted = true;
        dirtyState.set(el, st);
        if (st.blurred) el.classList.toggle('user-invalid-fallback', !el.validity.valid);
      }
      if (el.hasAttribute('aria-invalid')) syncAria(el, false);
    });

    document.addEventListener('invalid', (e) => {
      const el = e.target;
      if (!el.matches?.('input, select, textarea')) return;
      if (!supportsUserInvalid) {
        dirtyState.set(el, { interacted: true, blurred: true });
        el.classList.add('user-invalid-fallback');
      }
      announced.add(el);
      syncAria(el, false);
    }, true);

    // Loading state: once a valid form is submitted, its button shows a spinner and the form is
    // marked busy. The button is disabled so a slow connection cannot send the same request twice
    // (a double-tapped quote request would otherwise reach the provider twice).
    document.querySelectorAll('form').forEach((form) => {
      form.addEventListener('submit', (event) => {
        // A form handled in place (live filters) has no page load to wait for.
        if (event.defaultPrevented || form.hasAttribute('data-live-filter')) return;
        if (!form.checkValidity()) return;

        const submitter = event.submitter instanceof HTMLButtonElement ? event.submitter : null;
        const submitBtn = submitter || form.querySelector('button[type="submit"]');

        form.setAttribute('aria-busy', 'true');
        if (submitBtn) {
          submitBtn.classList.add('is-loading');
          setTimeout(() => { submitBtn.disabled = true; }, 0);
        }
      });
    });

    // Coming back with the browser's Back button can restore the page mid-"loading": reset it.
    window.addEventListener('pageshow', (event) => {
      if (!event.persisted) return;
      document.querySelectorAll('form[aria-busy="true"]').forEach((form) => {
        form.removeAttribute('aria-busy');
        form.querySelectorAll('.btn.is-loading').forEach((btn) => {
          btn.classList.remove('is-loading');
          btn.disabled = false;
        });
      });
    });
  };

  // Two-step confirm for destructive buttons, without a browser dialog. A form with a
  // data-confirm="Label" attribute needs two presses: the first turns its button red and relabels
  // it (e.g. "Yes, delete"), the second sends it. Leaving the form or waiting 5 seconds backs out.
  // Without JavaScript the form simply submits on the first press.
  // Registered before the loading-state handler, which would otherwise disable the button on press one.
  const initConfirmForms = () => {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
      const button = form.querySelector('button[type="submit"]');
      if (!button) return;

      const original = button.textContent;
      const armedLabel = form.getAttribute('data-confirm') || 'Confirm';
      let timer = 0;

      const disarm = () => {
        window.clearTimeout(timer);
        form.removeAttribute('data-armed');
        button.classList.remove('is-armed');
        button.textContent = original;
      };

      form.addEventListener('submit', (event) => {
        if (form.hasAttribute('data-armed')) return; // second press: let it through

        event.preventDefault();
        event.stopImmediatePropagation();
        form.setAttribute('data-armed', '');
        button.classList.add('is-armed');
        button.textContent = armedLabel;
        timer = window.setTimeout(disarm, 5000);
      });

      form.addEventListener('focusout', (event) => {
        if (form.hasAttribute('data-armed') && !form.contains(event.relatedTarget)) disarm();
      });
    });
  };

  // Admin listing page: choosing a plan fills in the end date that plan's length suggests (the free
  // plan has none, so the date is cleared and locked). The date can still be changed by hand.
  const initPlanForm = () => {
    document.querySelectorAll('[data-plan-form]').forEach((form) => {
      const select = form.querySelector('[data-plan-select]');
      const date = form.querySelector('[data-plan-date]');
      if (!select || !date) return;

      const apply = (fromUser) => {
        const option = select.options[select.selectedIndex];
        const free = option.getAttribute('data-free') === '1';
        date.disabled = free;
        if (free) {
          date.value = '';
        } else if (fromUser) {
          date.value = option.getAttribute('data-end') || '';
        }
      };

      select.addEventListener('change', () => apply(true));
      apply(false);
    });
  };

  // Analytics consent. Only rendered when the site uses Google Analytics (which sets cookies): nothing
  // is loaded until the visitor allows it, and the answer is remembered in this browser only.
  const initAnalyticsConsent = () => {
    const banner = document.querySelector('[data-consent]');
    if (!banner) return;
    const gaId = banner.getAttribute('data-ga-id') || '';
    const KEY = 'kopii_analytics_consent';
    const read = () => { try { return localStorage.getItem(KEY); } catch (e) { return null; } };
    const write = (v) => { try { localStorage.setItem(KEY, v); } catch (e) { /* private mode: ask again next time */ } };

    let loaded = false;
    const loadGa = () => {
      if (loaded || !/^G-[A-Z0-9]+$/.test(gaId)) return;
      loaded = true;
      window.dataLayer = window.dataLayer || [];
      window.gtag = function gtag() { window.dataLayer.push(arguments); };
      window.gtag('js', new Date());
      window.gtag('config', gaId, { anonymize_ip: true });
      const s = document.createElement('script');
      s.async = true;
      s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(gaId);
      document.head.appendChild(s);
    };

    const choice = read();
    if (choice === 'granted') loadGa();
    else if (choice !== 'denied') banner.hidden = false;

    banner.querySelector('[data-consent-accept]')?.addEventListener('click', () => {
      write('granted');
      banner.hidden = true;
      loadGa();
    });
    banner.querySelector('[data-consent-decline]')?.addEventListener('click', () => {
      write('denied');
      banner.hidden = true;
    });
    document.querySelectorAll('[data-consent-reopen]').forEach((btn) => {
      btn.addEventListener('click', () => {
        banner.hidden = false;
        banner.querySelector('[data-consent-accept]')?.focus();
      });
    });
  };

  // Simple tabs ([data-tabs] with role="tablist"): without JavaScript every panel shows, one after the
  // other. Arrow keys, Home and End move between tabs (the WAI-ARIA tabs pattern).
  const initTabs = () => {
    document.querySelectorAll('[data-tabs]').forEach((shell) => {
      const tabs = [...shell.querySelectorAll('[role="tab"]')];
      if (!tabs.length) return;
      const select = (tab, focus = false) => {
        tabs.forEach((t) => {
          const on = t === tab;
          t.setAttribute('aria-selected', on ? 'true' : 'false');
          t.tabIndex = on ? 0 : -1;
          const panel = document.getElementById(t.getAttribute('aria-controls') || '');
          if (panel) panel.hidden = !on;
        });
        if (focus) tab.focus();
      };
      tabs.forEach((tab, i) => {
        tab.addEventListener('click', () => select(tab));
        tab.addEventListener('keydown', (e) => {
          const next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
          if (next === undefined) return;
          e.preventDefault();
          select(tabs[(next + tabs.length) % tabs.length], true);
        });
      });
      select(tabs.find((t) => t.getAttribute('aria-selected') === 'true') || tabs[0]);
    });
  };

  // Our own form messages instead of the browser's pop-ups (C5). With JavaScript, forms get novalidate
  // and are checked here: every problem field is marked (aria-invalid), linked to its message
  // (aria-describedby), focus moves to the first one and a summary is read out. Without JavaScript the
  // browser's own checks still stop a bad form. The server checks everything again either way.
  const initFormValidation = () => {
    const live = document.createElement('div');
    live.className = 'visually-hidden';
    live.setAttribute('aria-live', 'assertive');
    document.body.append(live);
    let autoId = 0;

    const messageFor = (el) => {
      let msgEl = el.dataset.error ? document.getElementById(el.dataset.error) : null;
      if (!msgEl) {
        // A field without a written message gets one from the browser's own wording.
        msgEl = document.createElement('div');
        msgEl.className = 'error-msg';
        msgEl.id = `auto-err-${++autoId}`;
        el.dataset.error = msgEl.id;
        (el.closest('.field') || el.parentElement)?.append(msgEl);
      }
      if (!msgEl.textContent.trim()) msgEl.textContent = el.validationMessage;
      return msgEl;
    };
    const mark = (el, bad) => {
      el.classList.toggle('is-invalid', bad);
      el.setAttribute('aria-invalid', bad ? 'true' : 'false');
      const msgEl = bad ? messageFor(el) : (el.dataset.error ? document.getElementById(el.dataset.error) : null);
      if (!msgEl) return;
      msgEl.classList.toggle('is-shown', bad);
      const ids = (el.getAttribute('aria-describedby') || '').split(/\s+/).filter((id) => id && id !== msgEl.id);
      if (bad) ids.push(msgEl.id);
      if (ids.length) el.setAttribute('aria-describedby', ids.join(' '));
      else el.removeAttribute('aria-describedby');
    };

    document.querySelectorAll('form').forEach((form) => {
      if (form.hasAttribute('data-live-filter') || form.method.toLowerCase() !== 'post') return;
      const fields = () => [...form.elements].filter((el) => el.willValidate && el.matches('input, select, textarea'));
      if (!fields().some((el) => el.required || el.pattern || el.minLength > 0 || el.type === 'email')) return;
      form.noValidate = true;

      form.addEventListener('submit', (event) => {
        const bad = fields().filter((el) => !el.checkValidity());
        fields().forEach((el) => mark(el, bad.includes(el)));
        if (!bad.length) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        // A problem inside a folded "more details" section opens it first.
        bad[0].closest('details:not([open])')?.setAttribute('open', '');
        bad[0].focus();
        const first = messageFor(bad[0]).textContent.replace(/\s+/g, ' ').trim();
        live.textContent = '';
        setTimeout(() => {
          live.textContent = bad.length === 1 ? first : `${bad.length} things to fix. First: ${first}`;
        }, 100);
      });
      form.addEventListener('input', (event) => {
        const el = event.target;
        if (el.classList?.contains('is-invalid') && el.checkValidity()) mark(el, false);
      });
    });
  };

  // Sign-up drafts (E2): what is typed in a [data-draft] form is kept on this phone, so a dropped
  // connection or a closed tab loses nothing. Passwords and files are never stored. The "done" page
  // ([data-draft-clear]) removes the drafts.
  const initDrafts = () => {
    const clearPrefix = document.querySelector('[data-draft-clear]')?.getAttribute('data-draft-clear');
    if (clearPrefix) {
      try {
        Object.keys(localStorage).filter((k) => k.startsWith(`kopii_draft_${clearPrefix}`)).forEach((k) => localStorage.removeItem(k));
      } catch {}
    }
    document.querySelectorAll('form[data-draft]').forEach((form) => {
      const key = `kopii_draft_${form.getAttribute('data-draft')}`;
      const fields = () => [...form.elements].filter((el) => el.name && !['password', 'file', 'hidden', 'submit'].includes(el.type) && el.name !== 'csrf_token' && !el.name.endsWith('_hp'));
      let saved = {};
      try { saved = JSON.parse(localStorage.getItem(key) || '{}'); } catch {}
      fields().forEach((el) => {
        if (!(el.name in saved)) return;
        if (el.type === 'radio' || el.type === 'checkbox') {
          if (!form.querySelector(`[name="${CSS.escape(el.name)}"]:checked`)) el.checked = saved[el.name] === el.value;
        } else if (!el.value) {
          el.value = saved[el.name];
        }
      });
      form.addEventListener('input', () => {
        const data = {};
        fields().forEach((el) => {
          if ((el.type === 'radio' || el.type === 'checkbox') && !el.checked) return;
          data[el.name] = el.value;
        });
        try { localStorage.setItem(key, JSON.stringify(data)); } catch {}
      });
    });
  };

  // A list of choices filtered by typing (the category picker): each [data-choice-text] holds the
  // words it matches (name and search keywords). Without JavaScript every choice simply shows.
  const initChoiceFilter = () => {
    document.querySelectorAll('[data-filter-choices]').forEach((input) => {
      const list = document.querySelector(input.getAttribute('data-filter-choices') || '');
      const empty = list.querySelector('[data-filter-empty]') || input.closest('fieldset')?.querySelector('[data-filter-empty]');
      if (!list) return;
      input.addEventListener('input', () => {
        const words = input.value.toLowerCase().trim().split(/\s+/).filter(Boolean);
        let shown = 0;
        list.querySelectorAll('[data-choice-text]').forEach((item) => {
          const text = item.getAttribute('data-choice-text') || '';
          const match = words.every((w) => text.includes(w)) || item.querySelector('input:checked');
          item.hidden = !match;
          if (match) shown++;
        });
        if (empty) empty.hidden = shown > 0;
        // Groups (Help page sections) with nothing left to show are hidden too; matches open up.
        list.querySelectorAll('.help-group').forEach((g) => { g.hidden = !g.querySelector('[data-choice-text]:not([hidden])'); });
        if (words.length) list.querySelectorAll('details[data-choice-text]:not([hidden])').forEach((d) => { d.open = true; });
      });
    });
  };

  // Footer columns fold on phones so the page ends quickly; they stay open on wider screens.
  const initFooter = () => {
    if (!window.matchMedia('(max-width: 47.99rem)').matches) return;
    document.querySelectorAll('details.footer-col[open]').forEach((d) => d.removeAttribute('open'));
  };

  // Business cards: swipe through up to three photos (CSS scroll snap does the swiping). This adds the
  // dots and, for a mouse, arrows. Listeners sit on the document, so cards that live filters swap in
  // work too.
  const initCardPhotos = () => {
    const smooth = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';
    const sync = (track) => {
      const media = track.closest('.lc-media');
      if (!media) return;
      const count = track.children.length;
      const i = Math.round(track.scrollLeft / Math.max(1, track.clientWidth));
      media.querySelectorAll('.lc-dots span').forEach((dot, n) => dot.classList.toggle('is-active', n === i));
      const prev = media.querySelector('[data-lc-step="-1"]');
      const next = media.querySelector('[data-lc-step="1"]');
      if (prev) prev.disabled = i <= 0;
      if (next) next.disabled = i >= count - 1;
    };
    let pending = null;
    document.addEventListener('scroll', (event) => {
      const track = event.target;
      if (!(track instanceof Element) || !track.matches('[data-lc-track]')) return;
      if (pending) cancelAnimationFrame(pending);
      pending = requestAnimationFrame(() => sync(track));
    }, true);
    document.addEventListener('click', (event) => {
      const btn = event.target.closest('[data-lc-step]');
      if (!btn) return;
      const track = btn.closest('.lc-media')?.querySelector('[data-lc-track]');
      if (!track) return;
      track.scrollBy({ left: Number(btn.dataset.lcStep) * track.clientWidth, behavior: smooth });
    });
    document.querySelectorAll('[data-lc-track]').forEach(sync);
  };

  // Home hero: the card is a callout that points at one business on the map, then moves to the next
  // every few seconds; a tap on a pin points it there (a tap on the pin it already points at opens the
  // page). The next photo loads while the card waits, so a change is a cross-fade, never a blank card.
  // It stops while the pointer or keyboard is on the map, while the map is off screen and with the
  // pause button; it never moves by itself for people who ask for less motion or use data saver.
  const initHeroRotator = () => {
    const map = document.querySelector('[data-hero-rotator]');
    if (!map || !window.matchMedia('(min-width: 48rem)').matches) return;
    const card = map.querySelector('[data-hero-card]');
    const pins = [...map.querySelectorAll('.hero-pin[data-feature]')];
    const layers = card ? [...card.querySelectorAll('.hc-layer')] : [];
    if (!card || pins.length < 2 || layers.length < 2) return;

    const DELAY = 6000;
    const still = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const auto = !still && !document.documentElement.classList.contains('data-saver');
    const toggle = card.querySelector('[data-hc-toggle]');
    const h1Img = document.querySelector('.hero-h1-photo img');
    const h1Webp = document.querySelector('.hero-h1-photo source');
    const cluster = map.querySelector('.hero-cluster');
    const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));
    const data = pins.map((p) => { try { return JSON.parse(p.dataset.feature); } catch (e) { return null; } });
    let [front, back] = layers;
    let index = Math.max(0, pins.findIndex((p) => p.classList.contains('is-active')));
    let timer = null;
    let busy = false;
    let hovering = false;
    let stopped = !auto;
    let onScreen = true;

    if (toggle) {
      if (!auto) toggle.hidden = true;
      toggle.addEventListener('click', () => {
        stopped = !stopped;
        toggle.setAttribute('aria-pressed', String(stopped));
        toggle.querySelector('.visually-hidden').textContent = stopped ? 'Play the moving card' : 'Pause the moving card';
        schedule();
      });
    }

    // Where the card goes: beside the pin (right of pins on the left half, left of pins on the right
    // half), inside the map, with its pointer at the pin's height. It moves with translate, so nothing
    // else on the page moves. Pins and the count it would sit on fade while it is there.
    // Pins sit in a centred area (.hero-map-stage); the card is placed in the map. box() gives any of
    // them in map coordinates.
    const stage = map.querySelector('.hero-map-stage') || map;
    const box = (el) => {
      const inStage = stage !== map && el.offsetParent === stage;
      return {
        x: el.offsetLeft + (inStage ? stage.offsetLeft : 0),
        y: el.offsetTop + (inStage ? stage.offsetTop : 0),
        w: el.offsetWidth,
        h: el.offsetHeight,
      };
    };
    const overlaps = (el, left, top, w, h, pad) => {
      const b = box(el);
      return b.x + b.w > left - pad && b.x < left + w + pad && b.y + b.h > top - pad && b.y < top + h + pad;
    };
    const place = (pin, animate) => {
      card.classList.toggle('no-move', !animate || still);
      const sl = box(stage).x;
      const sw = stage.offsetWidth;
      const mh = map.clientHeight;
      const w = card.offsetWidth;
      const h = card.offsetHeight;
      const b = box(pin);
      const px = b.x + b.w / 2;
      const py = b.y + b.h / 2;
      const onLeft = px < sl + sw / 2;
      const gap = pin.offsetWidth * 0.6 + 30; // the active pin is drawn a little larger, plus the pointer
      const clamp = (v, lo, hi) => Math.min(Math.max(v, lo), Math.max(lo, hi));
      const left = clamp(onLeft ? px + gap : px - gap - w, sl + 16, sl + sw - w - 16);
      const top = clamp(py - h * 0.55, 96, mh - h - 30);
      card.style.translate = Math.round(left - card.offsetLeft) + 'px ' + Math.round(top - card.offsetTop) + 'px';
      card.style.setProperty('--tail-y', Math.round(clamp(py - top, 34, h - 34)) + 'px');
      card.dataset.side = onLeft ? 'right' : 'left';
      pins.forEach((p) => p.classList.toggle('is-under', p !== pin && overlaps(p, left, top, w, h, 12)));
      if (cluster) cluster.classList.toggle('is-under', overlaps(cluster, left, top, w, h, 10));
    };

    const setPhoto = (imgEl, sourceEl, set) => {
      if (!imgEl || !set) return;
      if (sourceEl) sourceEl.srcset = set.webp || set.src;
      if (set.jpg) imgEl.srcset = set.jpg; else imgEl.removeAttribute('srcset');
      imgEl.src = set.src;
    };
    // Load a business's photo into the hidden layer (resolves when it is ready to show).
    const prepare = (f) => new Promise((resolve) => {
      const img = back.querySelector('img');
      if (back.dataset.for === f.href && img.complete && img.naturalWidth) { resolve(); return; }
      back.dataset.for = f.href;
      img.loading = 'eager';
      img.addEventListener('load', resolve, { once: true });
      img.addEventListener('error', resolve, { once: true });
      setPhoto(img, back.querySelector('source'), f.photo);
    });
    front.dataset.for = data[index] ? data[index].href : '';

    const setActive = (pin) => pins.forEach((p) => {
      p.classList.toggle('is-active', p === pin);
      if (p === pin) p.setAttribute('aria-current', 'true'); else p.removeAttribute('aria-current');
    });

    const show = async (i) => {
      if (busy) return;
      const next = (i + pins.length) % pins.length;
      const f = data[next];
      if (!f) return;
      busy = true;
      await Promise.race([prepare(f), wait(3000)]);
      index = next;
      const pin = pins[index];
      setActive(pin);
      place(pin, true);
      // Photos cross-fade; the words dip out and back in.
      back.querySelector('img').alt = f.alt || '';
      front.querySelector('img').alt = '';
      back.classList.add('is-front');
      front.classList.remove('is-front');
      [front, back] = [back, front];
      card.classList.add('is-swapping');
      await wait(still ? 0 : 170);
      card.querySelectorAll('[data-hc-link]').forEach((a) => { a.href = f.href; });
      card.querySelector('[data-hc-name]').textContent = f.name;
      card.querySelector('[data-hc-town]').textContent = f.town;
      card.querySelector('[data-hc-cat]').textContent = f.cat;
      card.querySelector('[data-hc-desc]').textContent = f.desc;
      card.querySelector('[data-hc-verified]').hidden = !f.verified;
      card.querySelector('[data-hc-price]').hidden = !f.price;
      card.querySelector('[data-hc-price-text]').textContent = f.price || '';
      card.style.setProperty('--tint', f.tint);
      setPhoto(h1Img, h1Webp, f.small);
      card.classList.remove('is-swapping');
      await wait(still ? 0 : 560);
      busy = false;
    };

    const schedule = () => {
      clearTimeout(timer);
      const running = !stopped && !hovering && onScreen && !document.hidden;
      if (!running) return;
      // Get the next photo ready while this one is on show.
      const upcoming = data[(index + 1) % pins.length];
      if (upcoming) prepare(upcoming);
      timer = setTimeout(() => show(index + 1).then(schedule), DELAY);
    };

    map.classList.add('is-floating');
    place(pins[index], false);
    let resizing = null;
    window.addEventListener('resize', () => {
      cancelAnimationFrame(resizing);
      resizing = requestAnimationFrame(() => place(pins[index], false));
    });
    pins.forEach((pin, i) => pin.addEventListener('click', (event) => {
      if (i === index) return; // the business the card points at: go to its page
      event.preventDefault();
      clearTimeout(timer);
      show(i).then(schedule);
    }));
    map.addEventListener('pointerenter', () => { hovering = true; schedule(); });
    map.addEventListener('pointerleave', () => { hovering = false; schedule(); });
    map.addEventListener('focusin', () => { hovering = true; schedule(); });
    map.addEventListener('focusout', (event) => {
      if (map.contains(event.relatedTarget)) return;
      hovering = false;
      schedule();
    });
    document.addEventListener('visibilitychange', schedule);
    if ('IntersectionObserver' in window) {
      new IntersectionObserver((entries) => {
        onScreen = entries[0].isIntersecting;
        schedule();
      }, { threshold: 0.35 }).observe(card);
    }
    schedule();
  };

  // Photo fields: show small previews of what was chosen (dashboard forms).
  const initPhotoPreview = () => {
    if (!('createImageBitmap' in window)) return;
    document.querySelectorAll('[data-photo-preview]').forEach((input) => {
      const strip = document.createElement('div');
      strip.className = 'photo-preview';
      strip.setAttribute('role', 'status');
      input.after(strip);
      let run = 0;
      input.addEventListener('change', async () => {
        const mine = ++run;
        const files = [...input.files];
        strip.replaceChildren();
        if (!files.length) return;
        const label = document.createElement('p');
        label.textContent = files.length === 1 ? '1 photo chosen' : files.length + ' photos chosen';
        strip.append(label);
        for (const file of files.slice(0, 12)) {
          try {
            const bmp = await createImageBitmap(file);
            if (mine !== run) return;
            const c = document.createElement('canvas');
            c.width = c.height = 144;
            const s = Math.max(144 / bmp.width, 144 / bmp.height);
            c.getContext('2d').drawImage(bmp, (144 - bmp.width * s) / 2, (144 - bmp.height * s) / 2, bmp.width * s, bmp.height * s);
            c.setAttribute('aria-hidden', 'true');
            bmp.close();
            strip.append(c);
          } catch { /* not a photo this browser can read: the server says so on saving */ }
        }
      });
    });
  };

  // Dashboard tabs scroll sideways on a phone: bring the current one into view.
  const tabStrip = document.querySelector('[data-dash-tabs]');
  const tabNow = tabStrip && tabStrip.querySelector('[aria-current]');
  if (tabNow) tabStrip.scrollLeft += tabNow.getBoundingClientRect().left - tabStrip.getBoundingClientRect().left - (tabStrip.clientWidth - tabNow.offsetWidth) / 2;

  initPhotoPreview();
  initAnalyticsConsent();
  initNavbar();
  initCardPhotos();
  initHeroRotator();
  initFooter();
  initDrafts();
  initChoiceFilter();
  initTabs();
  initHeroSearch();
  initVerticalTabs();
  initHireWizard();
  initDialogs();
  initProductGallery();
  initPortfolioLightbox();
  initAuthEnhancements();
  initShortlist();
  initRecent();
  if (document.querySelector('[data-saved-page]')) initSavedPage(); else initSavedSync();
  initLiveFilters();
  initNearMe();
  initKeyboardAware();
  initShowMap();
  initShare();
  initConfirmForms();
  initFormValidation();
  initDeferredValidation();
  initPlanForm();
})();
