/* GreenSphere: shared behaviour. Requires jQuery, Bootstrap and SweetAlert2. */
(($) => {
  'use strict';
  const BASE = $('meta[name=base]').attr('content');
  const CSRF = $('meta[name=csrf]').attr('content');
  const calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  $.ajaxSetup({ headers: { 'X-CSRF-Token': CSRF } });
  const esc = (s) => $('<i>').text(s ?? '').html();
  window.GS = { BASE, calm, esc };

  /* ---- Messages ---- */
  const toast = (icon, text) => Swal.fire({ toast: true, position: 'bottom-end', icon, text, timer: 4500, timerProgressBar: true, showConfirmButton: false, showCloseButton: true });
  GS.toast = toast;
  const flash = $('.js-flash');
  if (flash.length) toast(flash.last().data('type'), flash.map((_, el) => el.textContent).get().join(' '));

  const failText = (xhr) => xhr.responseJSON?.message || (xhr.status ? 'Something went wrong. Please try again.' : 'You appear to be offline. Check your connection and try again.');

  /* ---- Forms ---- */
  const showErrors = ($f, errors) => {
    $f.find('.is-invalid').removeClass('is-invalid').removeAttr('aria-invalid');
    $f.find('[data-for]').text('');
    Object.entries(errors).forEach(([name, msg]) => {
      $f.find(`[name="${name}"]`).addClass('is-invalid').attr('aria-invalid', 'true');
      $f.find(`[data-for="${name}"]`).text(msg);
    });
    $f.find('.is-invalid').first().trigger('focus');
  };
  /** Browser-side checks mirror the server, which always has the final say. */
  const clientErrors = (form) => {
    const errors = {};
    for (const el of form.elements) {
      if (el.name && !el.validity.valid) errors[el.name] = el.validationMessage;
      const max = Number(el.dataset?.max);
      if (el.type === 'file' && max && el.files[0]?.size > max) errors[el.name] = 'Images can be up to 5 MB.';
    }
    return errors;
  };
  const send = ($f) => {
    const btn = $f.find('[type=submit]').addClass('busy').attr('aria-busy', 'true');
    $.ajax({ url: $f.attr('action'), method: 'POST', data: new FormData($f[0]), processData: false, contentType: false, dataType: 'json' })
      .done((r) => {
        if (r.redirect) { location.href = r.redirect; return; }
        toast('success', r.message);
        showErrors($f, {});
        if (!$f.is('[data-keep]')) { $f[0].reset(); $f.find('.preview').remove(); }
        const modal = $f.closest('.modal')[0];
        if (modal) bootstrap.Modal.getInstance(modal)?.hide();
        refresh();
      })
      .fail((xhr) => {
        const r = xhr.responseJSON;
        if (r?.redirect) { location.href = r.redirect; return; }
        showErrors($f, r?.errors || {});
        toast('error', failText(xhr));
      })
      .always(() => btn.removeClass('busy').removeAttr('aria-busy'));
  };
  $(document).on('submit', '.js-ajax', function (ev) {
    ev.preventDefault();
    const $f = $(this);
    const errors = clientErrors(this);
    if (Object.keys(errors).length) { showErrors($f, errors); return; }
    const ask = $f.data('confirm');
    if (!ask) { send($f); return; }
    Swal.fire({ icon: 'warning', title: 'Are you sure?', text: ask, showCancelButton: true, confirmButtonText: $f.find('[type=submit]').text().trim() || 'Continue', confirmButtonColor: '#B91C1C', focusCancel: true })
      .then((r) => r.isConfirmed && send($f));
  });
  $(document).on('click', '.js-pw', function () {
    const input = $(this).prev()[0];
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    $(this).attr('aria-label', show ? 'Hide password' : 'Show password').find('i').toggleClass('bi-eye bi-eye-slash');
  });
  $(document).on('change', '[data-preview]', function () {
    $(this).siblings('.preview').remove();
    if (this.files[0]) $('<img class="preview" alt="Selected image">').attr('src', URL.createObjectURL(this.files[0])).insertAfter(this);
  });
  /* Country, province and city work together. Unlisted towns can still be typed. */
  const cities = $('#cities option').map((_, o) => ({ name: o.value, province: o.dataset.province, at: o.dataset.at.split(',').map(Number) })).get();
  $('[data-place]').each((_, el) => {
    const $country = $(el).find('[name=country]');
    const $prov = $(el).find('[name=province]');
    const $city = $(el).find('[name=city]');
    const must = $country.prop('required');
    const inPk = () => $country.val().trim().toLowerCase() === 'pakistan';
    const sync = () => {
      const pk = inPk();
      $(el).find('.js-province').prop('hidden', !pk);
      $prov.prop('disabled', !pk).prop('required', pk && must);
    };
    const list = () => {
      const p = $prov.val();
      $('#cities').html(inPk() ? cities.filter((c) => !p || c.province === p).map((c) => `<option value="${esc(c.name)}">${esc(c.province)}</option>`).join('') : '');
    };
    $country.on('change', () => { sync(); if (!inPk()) $prov.val(''); });
    $city.on('focus', list);
    $prov.on('change', () => {
      const known = cities.find((c) => c.name === $city.val());
      if (known && known.province !== $prov.val()) $city.val('');
    });
    $city.on('change', () => {
      const v = $city.val().trim().toLowerCase();
      const hit = inPk() && (cities.find((c) => c.name.toLowerCase() === v && c.province === $prov.val()) || cities.find((c) => c.name.toLowerCase() === v));
      if (!hit) return;
      $city.val(hit.name);
      $prov.val(hit.province);
      $city.closest('form').trigger('gs:city', [hit.at]);
    });
    $(el).closest('.modal').on('gs:filled', sync);
    sync();
    setTimeout(() => { if ($city.val()) $city.trigger('change'); }, 0);
  });
  /* On phones, table rows become cards; each cell carries its column name */
  const stack = () => $('.table-x').each((_, el) => {
    const heads = $(el).find('th').map((i, th) => th.textContent.trim()).get();
    $(el).addClass('stack').find('table').attr('role', 'table').find('tr').attr('role', 'row').find('td').attr('role', 'cell').each((_i, td) => { td.dataset.label = heads[td.cellIndex] === 'Actions' ? '' : heads[td.cellIndex]; });
  });
  stack();

  /* The account type decides whether an organization name is needed */
  $(document).on('change', '[data-role-select]', function () {
    const on = this.value === 'organization';
    $('.js-org').prop('hidden', !on).find('input').prop('required', on);
  }).find('[data-role-select]').trigger('change');

  /* One modal serves both "add" and "edit"; edit buttons carry the row */
  $('.modal').on('show.bs.modal', function (ev) {
    const form = $(this).find('form')[0];
    if (!form) return;
    const row = $(ev.relatedTarget).data('row');
    form.reset();
    $(form).find('.preview').remove();
    showErrors($(form), {});
    $(form).find('input[name=id]').val(row?.id ?? '');
    $(this).find('.js-new-only').prop('hidden', !!row).find(':input').prop('disabled', !!row);
    $.each(row || {}, (k, v) => {
      const $el = $(form).find(`[name="${k}"],[name="${k}[]"]`);
      if ($el.is('[type=checkbox]')) $el.each((_, c) => { c.checked = Array.isArray(v) ? v.map(String).includes(c.value) : Number(v) === 1; });
      else if (!$el.is('[type=file]')) $el.val(v ?? '');
    });
    $(form).find('[data-role-select]').trigger('change');
    $(this).trigger('gs:filled');
  });

  /* Report status modal: offer only the steps the workflow allows */
  const $flow = $('[data-flow]');
  if ($flow.length) {
    const flow = $flow.data('flow');
    const $status = $flow.find('select');
    const assign = () => $('.js-assign').prop('hidden', $status.val() !== 'Assigned');
    $status.on('change', assign);
    $flow.closest('.modal').on('show.bs.modal', (ev) => {
      const now = $(ev.relatedTarget).data('row').current;
      const steps = now === 'Assigned' ? [...flow[now], 'Assigned'] : flow[now];
      $('.js-current').text(now);
      $status.html(steps.map((x) => `<option value="${esc(x)}">${x === now ? 'Assign to someone else' : esc(x)}</option>`).join(''));
      if (now === 'Assigned') $status.find('option').last().val('Assigned');
      assign();
    });
  }

  /* ---- Filterable lists ---- */
  const $results = $('#results');
  let request;
  const query = () => { const $f = $('.js-filter'); return $f.length ? $f.serializeArray().filter((x) => x.value !== '') : []; };
  const load = (page, quiet) => {
    const $f = $('.js-filter');
    const params = query();
    if (page > 1) params.push({ name: 'page', value: page });
    const qs = $.param(params);
    const api = $f.data('api');
    if (!quiet && api) $results.html('<div class="row g-4">' + '<div class="col-md-6 col-xl-4"><div class="skel skel-card"></div></div>'.repeat(3) + '</div>');
    request?.abort();
    request = $.get((api || location.pathname) + (qs ? `?${qs}` : ''))
      .done((r) => {
        $results.html(api ? r.html : $('<div>').append($.parseHTML(r)).find('#results').html());
        if (!quiet) history.replaceState(null, '', location.pathname + (qs ? `?${qs}` : ''));
        $(document).trigger('gs:list', [qs]);
        bars($results);
        stack();
      })
      .fail((xhr, why) => { if (why !== 'abort') { $results.html('<div class="empty"><h3>We could not load this list</h3><p>Check your connection, then change a filter to try again.</p></div>'); } });
  };
  const refresh = () => { if ($results.length) load(Number(new URLSearchParams(location.search).get('page')) || 1, true); stats(); bell(); };
  let wait;
  $('.js-filter').on('submit', (ev) => { ev.preventDefault(); load(1); })
    .on('change', 'select,input[type=date]', () => load(1))
    .on('input', 'input[type=search]', () => { clearTimeout(wait); wait = setTimeout(() => load(1), 350); });
  $results.on('click', '[data-page]', function (ev) {
    ev.preventDefault();
    load($(this).data('page'));
    $results[0].scrollIntoView({ behavior: calm ? 'auto' : 'smooth', block: 'start' });
  });

  /* ---- Counters and progress bars ---- */
  const seen = new IntersectionObserver((list) => list.forEach(({ isIntersecting, target }) => {
    if (!isIntersecting) return;
    seen.unobserve(target);
    if (target.classList.contains('bar')) { target.classList.remove('wait'); return; }
    const end = Number(target.dataset.count);
    const t0 = performance.now();
    const tick = (t) => {
      const k = Math.min(1, (t - t0) / 1200);
      target.textContent = Math.round(end * (1 - (1 - k) ** 3)).toLocaleString('en');
      if (k < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
  }), { threshold: 0.3 });
  const bars = ($root) => { if (!calm) $root.find('.bar').addClass('wait').each((_, el) => seen.observe(el)); };
  if (!calm) $('[data-count]').each((_, el) => seen.observe(el));
  bars($(document));

  /* ---- Dashboard: live numbers and notifications ---- */
  const stats = () => {
    if (!$('[data-stat]').length) return;
    $.getJSON(`${BASE}api/stats.php`, { scope: location.pathname.includes('/admin/') ? 'admin' : 'user' })
      .done((r) => $.each(r.stats, (k, v) => $(`[data-stat="${k}"]`).text(Number(v).toLocaleString('en'))));
  };
  const bell = () => {
    if (!$('.js-bell').length) return;
    $.getJSON(`${BASE}api/notifications.php`).done((r) => {
      $('.js-unread').text(r.unread > 99 ? '99+' : r.unread).prop('hidden', !r.unread);
      $('.js-bell-list').html(r.items.length ? r.items.map((n) => `<a class="bell-item${n.is_read ? '' : ' new'}" href="${esc(BASE + (n.link || 'user/notifications.php'))}" data-note="${n.id}"><i class="bi ${esc(n.icon)}"></i><span><b>${esc(n.title)}</b>${esc(n.message)}<small> ${esc(n.ago)}</small></span></a>`).join('') : '<p class="text-center p-4 m-0">No notifications yet.</p>');
    });
  };
  $('.js-bell').on('show.bs.dropdown', bell);
  $(document).on('click', '[data-note]', function (ev) {
    ev.preventDefault();
    const go = () => { location.href = this.href; };
    $.post(`${BASE}actions/notification-read.php`, { id: $(this).data('note') }).always(go);
  });
  if ($('.js-bell').length) setInterval(() => { if (!document.hidden) { bell(); stats(); } }, 60000);

  /* ---- Navigation ---- */
  const store = { get: (k) => { try { return localStorage.getItem(k); } catch { return null; } }, set: (k, v) => { try { localStorage.setItem(k, v); } catch { /* private mode */ } } };
  if (store.get('gs-mini') === '1') $('body').addClass('mini');
  $('.js-side').on('click', () => {
    if (innerWidth < 992) { $('body').toggleClass('side-open'); return; }
    $('body').toggleClass('mini');
    store.set('gs-mini', $('body').hasClass('mini') ? '1' : '0');
  });
  // Braces matter: returning false from a jQuery handler would block the key everywhere
  $(document).on('keydown', (ev) => { if (ev.key === 'Escape') $('body').removeClass('side-open'); });
  const nav = $('.site-nav');
  const solid = () => nav.toggleClass('solid', scrollY > 40 || $('#nav').hasClass('show'));
  $(window).on('scroll', solid);
  $('#nav').on('show.bs.collapse', () => nav.addClass('solid')).on('hidden.bs.collapse', solid);
  solid();
})(jQuery);
