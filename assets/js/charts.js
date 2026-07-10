/**
 * Minimal dependency-free line-chart renderer for <canvas>.
 * Used for vitals/labs/diet trend views. No external charting library.
 *
 * drawLineChart(canvas, {
 *   labels: ['Jul 1', 'Jul 2', ...],
 *   series: [{ name: 'Systolic', color: '#2f7a6f', data: [120, 118, ...] }, ...],
 *   yLabel: 'mmHg'
 * })
 */
function drawLineChart(canvas, opts) {
  var ctx = canvas.getContext('2d');
  var dpr = window.devicePixelRatio || 1;
  var cssWidth = canvas.clientWidth || 600;
  var cssHeight = canvas.clientHeight || 260;
  canvas.width = cssWidth * dpr;
  canvas.height = cssHeight * dpr;
  ctx.scale(dpr, dpr);
  ctx.clearRect(0, 0, cssWidth, cssHeight);

  var labels = opts.labels || [];
  var series = opts.series || [];
  var padding = { top: 20, right: 20, bottom: 34, left: 46 };
  var w = cssWidth - padding.left - padding.right;
  var h = cssHeight - padding.top - padding.bottom;

  if (!labels.length || !series.length) {
    ctx.fillStyle = '#5b6b68';
    ctx.font = '14px sans-serif';
    ctx.fillText('Not enough data yet — log a few entries to see a trend.', padding.left, cssHeight / 2);
    return;
  }

  var allValues = series.reduce(function (acc, s) { return acc.concat(s.data.filter(function (v) { return v !== null && v !== undefined; })); }, []);
  var min = Math.min.apply(null, allValues);
  var max = Math.max.apply(null, allValues);
  if (min === max) { min -= 1; max += 1; }
  var pad = (max - min) * 0.15;
  min -= pad; max += pad;

  function xAt(i) { return padding.left + (labels.length === 1 ? w / 2 : (w * i) / (labels.length - 1)); }
  function yAt(v) { return padding.top + h - ((v - min) / (max - min)) * h; }

  // Grid lines + y-axis labels
  ctx.strokeStyle = '#e5eae8';
  ctx.fillStyle = '#5b6b68';
  ctx.font = '11px sans-serif';
  var steps = 4;
  for (var s = 0; s <= steps; s++) {
    var v = min + ((max - min) * s) / steps;
    var y = yAt(v);
    ctx.beginPath();
    ctx.moveTo(padding.left, y);
    ctx.lineTo(padding.left + w, y);
    ctx.stroke();
    ctx.fillText(v.toFixed(1), 4, y + 4);
  }

  // X labels (thin out if crowded)
  var maxLabels = Math.max(2, Math.floor(w / 70));
  var step = Math.ceil(labels.length / maxLabels);
  ctx.fillStyle = '#5b6b68';
  labels.forEach(function (lbl, i) {
    if (i % step !== 0 && i !== labels.length - 1) return;
    ctx.fillText(lbl, xAt(i) - 12, cssHeight - 10);
  });

  // Series lines
  series.forEach(function (s) {
    ctx.strokeStyle = s.color || '#2f7a6f';
    ctx.lineWidth = 2;
    ctx.beginPath();
    var started = false;
    s.data.forEach(function (v, i) {
      if (v === null || v === undefined) return;
      var x = xAt(i), y = yAt(v);
      if (!started) { ctx.moveTo(x, y); started = true; } else { ctx.lineTo(x, y); }
    });
    ctx.stroke();

    ctx.fillStyle = s.color || '#2f7a6f';
    s.data.forEach(function (v, i) {
      if (v === null || v === undefined) return;
      var x = xAt(i), y = yAt(v);
      ctx.beginPath();
      ctx.arc(x, y, 3, 0, Math.PI * 2);
      ctx.fill();
    });
  });

  // Legend
  if (series.length > 1) {
    var lx = padding.left;
    series.forEach(function (s) {
      ctx.fillStyle = s.color || '#2f7a6f';
      ctx.fillRect(lx, 2, 10, 10);
      ctx.fillStyle = '#1f2a28';
      ctx.fillText(s.name, lx + 14, 11);
      lx += ctx.measureText(s.name).width + 40;
    });
  }
}

/** Fetches JSON from an API endpoint and renders it into a canvas via drawLineChart. */
function loadChart(canvasId, url) {
  var canvas = document.getElementById(canvasId);
  if (!canvas) return;
  fetch(url, { credentials: 'same-origin' })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      drawLineChart(canvas, data);
      window.addEventListener('resize', debounce(function () { drawLineChart(canvas, data); }, 200));
    })
    .catch(function () {
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#c0392b';
      ctx.fillText('Could not load chart data.', 10, 20);
    });
}

function debounce(fn, wait) {
  var t;
  return function () {
    clearTimeout(t);
    var args = arguments;
    t = setTimeout(function () { fn.apply(null, args); }, wait);
  };
}
