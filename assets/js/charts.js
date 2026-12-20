// Tiny local chart library (no internet needed). Usage: <canvas class="chart" data-type="bar|doughnut" data-labels='[..]' data-values='[..]'>
(function () {
  const COLORS = ['#1e88d6', '#2e8b57', '#e8a33d', '#c0392b', '#7a5fc4', '#29a3e8', '#5d6b7a'];
  function setup(cv) {
    const dpr = window.devicePixelRatio || 1, w = cv.clientWidth, h = cv.clientHeight;
    cv.width = w * dpr; cv.height = h * dpr;
    const c = cv.getContext('2d'); c.scale(dpr, dpr); c.clearRect(0, 0, w, h);
    c.font = '12px "Segoe UI", Arial, sans-serif'; return { c, w, h };
  }
  function empty(c, w, h) { c.fillStyle = '#5d6b7a'; c.textAlign = 'center'; c.fillText('No data yet', w / 2, h / 2); }
  function bar(cv, labels, values) {
    const { c, w, h } = setup(cv), max = Math.max(1, ...values);
    if (!values.some(v => v > 0)) return empty(c, w, h);
    const pad = { l: 30, r: 10, t: 16, b: 46 }, bw = (w - pad.l - pad.r) / values.length;
    c.strokeStyle = '#dbe2ea'; c.fillStyle = '#5d6b7a'; c.textAlign = 'right';
    for (let i = 0; i <= 4; i++) {
      const y = pad.t + (h - pad.t - pad.b) * (1 - i / 4); c.beginPath(); c.moveTo(pad.l, y); c.lineTo(w - pad.r, y); c.stroke();
      c.fillText(Math.round(max * i / 4), pad.l - 4, y + 4);
    }
    values.forEach((v, i) => {
      const bh = (h - pad.t - pad.b) * v / max, x = pad.l + i * bw + bw * 0.18, y = h - pad.b - bh;
      c.fillStyle = COLORS[i % COLORS.length]; c.fillRect(x, y, bw * 0.64, bh);
      c.fillStyle = '#1d2b3a'; c.textAlign = 'center'; c.fillText(v, x + bw * 0.32, y - 4);
      c.fillStyle = '#5d6b7a';
      const words = String(labels[i]).split(' '), line1 = words.slice(0, 2).join(' '), line2 = words.slice(2).join(' ');
      c.fillText(line1.length > 13 ? line1.slice(0, 12) + '…' : line1, x + bw * 0.32, h - pad.b + 14);
      if (line2) c.fillText(line2.length > 13 ? line2.slice(0, 12) + '…' : line2, x + bw * 0.32, h - pad.b + 28);
    });
  }
  function doughnut(cv, labels, values) {
    const { c, w, h } = setup(cv), total = values.reduce((a, b) => a + b, 0);
    if (!total) return empty(c, w, h);
    const cx = h / 2, cy = h / 2, r = h / 2 - 10; let a0 = -Math.PI / 2;
    values.forEach((v, i) => {
      const a1 = a0 + (v / total) * Math.PI * 2; c.beginPath(); c.moveTo(cx, cy); c.arc(cx, cy, r, a0, a1); c.closePath();
      c.fillStyle = COLORS[i % COLORS.length]; c.fill(); a0 = a1;
    });
    c.beginPath(); c.arc(cx, cy, r * 0.58, 0, Math.PI * 2); c.fillStyle = '#fff'; c.fill();
    c.fillStyle = '#0b2a4a'; c.textAlign = 'center'; c.font = 'bold 20px "Segoe UI", Arial'; c.fillText(total, cx, cy + 7);
    c.font = '12px "Segoe UI", Arial'; c.textAlign = 'left';
    labels.forEach((l, i) => { const y = 26 + i * 22; c.fillStyle = COLORS[i % COLORS.length]; c.fillRect(h + 6, y - 10, 12, 12); c.fillStyle = '#1d2b3a'; c.fillText(l + ' (' + values[i] + ')', h + 24, y); });
  }
  function draw() {
    document.querySelectorAll('canvas.chart').forEach(cv => {
      const l = JSON.parse(cv.dataset.labels || '[]'), v = JSON.parse(cv.dataset.values || '[]');
      (cv.dataset.type === 'doughnut' ? doughnut : bar)(cv, l, v);
    });
  }
  window.addEventListener('load', draw); window.addEventListener('resize', draw);
})();
