/* Chart.js charts. All numbers come from api/analytics.php. */
(($) => {
  'use strict';
  const BASE = $('meta[name=base]').attr('content');
  const GREEN = '#16A34A';
  // Fixed colour per status, in a colour-blind-checked order
  const STATUS = { Pending: '#f2a600', 'Under Review': '#257de0', Assigned: '#f47230', 'In Progress': '#6a4ce2', Resolved: '#008a17', Rejected: '#ec4647' };
  Chart.defaults.font.family = 'Inter, sans-serif';
  Chart.defaults.color = '#64748B';
  Chart.defaults.maintainAspectRatio = false;
  if (GS_CALM()) Chart.defaults.animation = false;
  function GS_CALM() { return matchMedia('(prefers-reduced-motion: reduce)').matches; }
  const charts = {};
  const whole = { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#EEF2F0' }, border: { display: false } };
  const plain = { grid: { display: false }, border: { color: '#CBD5E1' } };

  const config = (kind, labels, values, name) => {
    if (kind === 'doughnut') {
      return { type: 'doughnut', data: { labels, datasets: [{ data: values, backgroundColor: labels.map((l) => STATUS[l]), borderWidth: 2, borderColor: '#fff' }] },
        options: { cutout: '64%', plugins: { legend: { position: 'right', labels: { usePointStyle: true, padding: 14, generateLabels: (c) => c.data.labels.map((l, i) => ({ text: `${l}  ${values[i]}`, fillStyle: STATUS[l], strokeStyle: STATUS[l], pointStyle: 'circle', index: i, hidden: !c.getDataVisibility(i) })) } } } } };
    }
    if (kind === 'line') {
      return { type: 'line', data: { labels, datasets: [{ label: name, data: values, borderColor: GREEN, borderWidth: 2, cubicInterpolationMode: 'monotone', fill: true, backgroundColor: 'rgba(22,163,74,.1)', pointRadius: 4, pointHoverRadius: 6, pointBackgroundColor: GREEN, pointBorderColor: '#fff', pointBorderWidth: 2 }] },
        options: { interaction: { mode: 'index', intersect: false }, plugins: { legend: { display: false } }, scales: { y: whole, x: plain } } };
    }
    const flat = kind === 'hbar';
    return { type: 'bar', data: { labels, datasets: [{ label: name, data: values, backgroundColor: GREEN, borderRadius: 4, maxBarThickness: 26 }] },
      options: { indexAxis: flat ? 'y' : 'x', plugins: { legend: { display: false } }, scales: flat ? { x: whole, y: plain } : { y: whole, x: plain } } };
  };
  const load = () => {
    $.getJSON(`${BASE}api/analytics.php?${$('.js-chart-filter').serialize()}`, { sets: $('[data-chart]').map((_, el) => el.dataset.chart).get().join(',') })
      .done((r) => $('[data-chart]').each((_, el) => {
        const { labels, values } = r[el.dataset.chart];
        const $box = $(el);
        const empty = !values.some((v) => v > 0);
        charts[el.dataset.chart]?.destroy();
        $box.html(empty ? '<div class="empty h-100"><p class="m-0">No data for this period.</p></div>' : `<canvas role="img" aria-label="${GS.esc($box.data('name'))}. The same data is in the table below."></canvas>`);
        $box.next('.chart-data').remove();
        if (empty) return;
        charts[el.dataset.chart] = new Chart($box.find('canvas')[0], config($box.data('kind'), labels, values, $box.data('name')));
        $box.after(`<details class="chart-data"><summary>View as table</summary><table>${labels.map((l, i) => `<tr><td>${GS.esc(l)}</td><td>${values[i]}</td></tr>`).join('')}</table></details>`);
      }))
      .fail((xhr) => $('[data-chart]').html(`<div class="empty h-100"><p class="m-0">${GS.esc(xhr.responseJSON?.message || 'Charts could not be loaded.')}</p></div>`));
  };
  $('.js-chart-filter').on('change', 'input,select', load).on('submit', (ev) => { ev.preventDefault(); load(); });
  $(load);
})(jQuery);
