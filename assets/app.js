(() => {
  const $ = (s, r = document) => r.querySelector(s), $$ = (s, r = document) => [...r.querySelectorAll(s)];

  // Giao diện sáng / tối
  const tb = $('#themeBtn');
  if (tb) tb.addEventListener('click', () => {
    const t = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = t; try { localStorage.setItem('socong-theme', t); } catch (e) {}
  });
  // Đóng menu người dùng khi bấm ra ngoài
  document.addEventListener('click', e => $$('details.usermenu[open]').forEach(d => { if (!d.contains(e.target)) d.open = false; }));
  // Hỏi lại trước khi gửi form nguy hiểm
  $$('form[data-confirm]').forEach(f => f.addEventListener('submit', e => { if (!confirm(f.dataset.confirm)) e.preventDefault(); }));
  $$('[data-confirm-btn]').forEach(b => b.addEventListener('click', e => { if (!confirm(b.dataset.confirmBtn)) e.preventDefault(); }));
  // Hiện số tiền lương: hỏi mật khẩu tài khoản
  const rd = $('#revealDlg');
  if (rd) {
    $$('[data-reveal]').forEach(b => b.addEventListener('click', () => { rd.showModal(); rd.querySelector('input[name=p]').focus(); }));
    $$('[data-close]', rd).forEach(b => b.addEventListener('click', () => rd.close()));
    rd.addEventListener('click', e => { if (e.target === rd) rd.close(); });
  }
  const left = $('[data-left]'); // hết thời gian xem → tải lại trang để che số tiền
  if (left) setTimeout(() => location.reload(), (+left.dataset.left + 1) * 1000);
  // Đồng hồ
  const c = $('#clock');
  if (c) { const t = () => c.textContent = new Date().toLocaleTimeString('vi-VN', { hour12: false }); t(); setInterval(t, 1000); }
  // Biểu đồ cột (chiều cao đặt bằng JS vì CSP chặn style inline)
  requestAnimationFrame(() => $$('.hbar .fill').forEach(b => b.style.height = Math.max(3, +b.dataset.h) + '%'));

  // Ô tiền: hiển thị 13.000.000
  const toNum = v => { const neg = /^\s*-/.test(v); const n = +String(v).replace(/[^\d]/g, '') || 0; return neg ? -n : n; };
  const fmt = n => (n < 0 ? '-' : '') + Math.abs(Math.round(n)).toLocaleString('vi-VN');
  $$('input[data-money]').forEach(i => i.addEventListener('input', () => {
    const neg = i.hasAttribute('data-signed') && /^\s*-/.test(i.value), digits = i.value.replace(/[^\d]/g, '');
    i.value = digits ? (neg ? '-' : '') + (+digits).toLocaleString('vi-VN') : (neg ? '-' : '');
  }));

  /* ---------- Hộp thoại ngày trên lịch ---------- */
  const dlg = $('#dayDlg');
  if (dlg) {
    const f = dlg.querySelector('form'), fixed = dlg.dataset.mode === 'fixed';
    const wd = ['', 'Thứ Hai', 'Thứ Ba', 'Thứ Tư', 'Thứ Năm', 'Thứ Sáu', 'Thứ Bảy', 'Chủ nhật'];
    const set = (k, v) => { const el = dlg.querySelector(`[data-f="${k}"]`); if (el) el.textContent = v; };
    const tag = (txt, cls) => { const s = document.createElement('span'); s.className = 'pill ' + cls; s.textContent = txt; return s; };
    const open = b => {
      const d = b.dataset, [y, m, day] = d.d.split('-'), plan = d.type === 'plan', has = d.has === '1';
      f.elements.d.value = d.d;
      ['type', 'in', 'out', 'note', 'ot', 'night'].forEach(n => { if (f.elements[n]) f.elements[n].value = d[n] || (n === 'type' ? 'work' : ''); });
      set('day', +day); set('wd', wd[d.w]); set('title', `${wd[d.w]}, ${day}/${m}/${y}`); set('lunar', '🌙 ' + d.lunar);
      const tags = dlg.querySelector('[data-f="tags"]'); tags.replaceChildren();
      if (d.off) tags.append(tag('Nghỉ lễ: ' + d.off, 'red'));
      if (d.events) d.events.split(' · ').forEach(e => tags.append(tag(e, 'violet')));
      if (d.w === '7') tags.append(tag('Chủ nhật', 'red'));
      if (has) tags.append(plan ? tag('Dự kiến đi làm', 'violet') : tag('Đã check', 'green'));
      set('rate', d.off ? 'Ngày lễ: tính làm thêm cả ngày theo tỉ lệ ngày lễ.' : d.w === '7' ? 'Chủ nhật: tính làm thêm cả ngày theo tỉ lệ Chủ nhật.' : 'Ngày thường: có làm thêm thì bấm “Thêm chi tiết” để nhập số giờ.');
      dlg.querySelector('[data-f="del"]').hidden = !has;
      dlg.querySelector('[data-f="planbtn"]').hidden = plan;
      dlg.querySelector('[data-f="unplan"]').hidden = !plan;
      if (plan && fixed && f.elements.type) f.elements.type.value = d.off ? 'holiday_work' : 'work'; // mở "Thêm chi tiết" từ ngày dự kiến = chuyển thành đi làm
      dlg.dataset.part = fixed && (!has || plan) ? 'confirm' : 'detail';
      dlg.showModal();
    };
    $$('.cal .cell:not(.blank)').forEach(b => b.addEventListener('click', () => open(b)));
    $$('[data-open-day]').forEach(b => b.addEventListener('click', () => { const c = $(`.cal .cell[data-d="${b.dataset.openDay}"]`); if (c) open(c); }));
    dlg.querySelector('[data-more]').addEventListener('click', () => { dlg.dataset.part = 'detail'; f.elements.ot && f.elements.ot.focus(); });
    $$('[data-close]', dlg).forEach(b => b.addEventListener('click', () => dlg.close()));
    dlg.addEventListener('click', e => { if (e.target === dlg) dlg.close(); });
  }

  /* ---------- Form lịch sử lương: tự tính Lương giờ, Thực nhận, Mã ---------- */
  const hf = $('#form.histform');
  if (hf) {
    const R = JSON.parse(hf.dataset.rates), std = +hf.dataset.std, E = hf.elements;
    const n = k => k === 'hourly' ? (+String(E[k].value).replace(',', '.') || 0) : (E[k].hasAttribute('data-money') ? toNum(E[k].value) : (+E[k].value || 0));
    const manual = new Set();
    const calc = () => {
      if (!manual.has('hourly') && std > 0) E.hourly.value = (Math.round(n('base') / std * 100) / 100).toString();
      const h = n('hourly');
      const ot = h * (n('ot_weekday') * R.wd + n('ot_sunday') * R.dh * R.sun + n('ot_holiday') * R.dh * R.hol + n('ot_night') * R.night);
      const net = Math.max(0, Math.floor(n('base') + n('attendance') + n('allowance') + n('bonus') + n('other') + ot - n('insurance') + 1e-6));
      if (!manual.has('net')) E.net.value = fmt(net);
      const [y, m] = (E.month.value || '----').split('-');
      $('[data-code]', hf).value = `${m}.${y}-${toNum(E.net.value)}`;
    };
    $$('[data-auto]', hf).forEach(i => i.addEventListener('input', () => { manual.add(i.dataset.auto); calc(); }));
    $$('input,select', hf).forEach(i => { if (!i.dataset.auto) i.addEventListener('input', calc); });
    $('[data-recalc]', hf).addEventListener('click', () => { manual.clear(); calc(); });
    // Khi sửa dòng cũ: giữ nguyên số đã lưu cho tới khi người dùng đổi gì đó
    if (+E.id.value) { manual.add('net'); manual.add('hourly'); }
  }

  /* ---------- Cách gửi mail: chọn là áp dụng + lưu ngay ---------- */
  const vf = $('#viaForm');
  if (vf) {
    const L = JSON.parse(vf.dataset.labels), smtpOk = vf.dataset.smtpok === '1';
    const apply = async () => {
      const via = vf.elements.mail_via.value, wp = vf.elements.web_provider.value, can = via !== 'smtp' || smtpOk;
      const all = $('#sendAll');
      if (all) { $('span', all).textContent = L.all[via]; all.disabled = !can; all.title = can ? '' : 'Cấu hình SMTP trước'; }
      $$('#slipTable button.send').forEach(b => { b.title = L.one[via]; b.disabled = !can; });
      const t = $('#slipTable'); if (t) Object.assign(t.dataset, { via, wp });
      const p = $('#sendProg'); if (p) p.hidden = true;
      document.dispatchEvent(new CustomEvent('mailvia', { detail: { via, wp } }));
      const body = new URLSearchParams({ csrf: vf.elements.csrf.value, a: 'mail_via', mail_via: via, web_provider: wp, batch: vf.elements.batch.value });
      try { await fetch('?api=1&page=slips', { method: 'POST', body, credentials: 'same-origin' }); const s = $('#viaSaved'); s.hidden = false; clearTimeout(apply.t); apply.t = setTimeout(() => s.hidden = true, 2000); } catch (e) {}
    };
    $$('input[name=mail_via], select[name=web_provider]', vf).forEach(i => i.addEventListener('change', apply));
  }

  /* ---------- Gửi phiếu lương qua email ---------- */
  const tbl = $('#slipTable');
  if (tbl) {
    const csrf = tbl.dataset.csrf, prog = $('#sendProg'); let via = tbl.dataset.via, wp = tbl.dataset.wp;
    document.addEventListener('mailvia', e => ({ via, wp } = e.detail)); // đổi cách gửi ở mục "Cách gửi mail"
    const sleep = ms => new Promise(r => setTimeout(r, ms));
    const download = url => { const a = Object.assign(document.createElement('a'), { href: url, download: '' }); document.body.append(a); a.click(); a.remove(); };
    const pill = (tr, cls, txt, title = '') => $('.st', tr).replaceChildren(Object.assign(document.createElement('span'), { className: 'pill ' + cls, textContent: txt, title }));
    const now = () => { const d = new Date(), p = n => String(n).padStart(2, '0'); return `${p(d.getDate())}/${p(d.getMonth() + 1)} ${p(d.getHours())}:${p(d.getMinutes())}`; };
    // Link soạn thư trên webmail (không đính kèm được file: PDF được tải về để kéo vào thư)
    const composeUrl = tr => {
      const { to, subj, body } = tr.dataset, e = encodeURIComponent;
      if (wp === 'office') return `https://outlook.office.com/mail/deeplink/compose?to=${e(to)}&subject=${e(subj)}&body=${e(body)}`;
      if (wp === 'outlookcom') return `https://outlook.live.com/mail/0/deeplink/compose?to=${e(to)}&subject=${e(subj)}&body=${e(body)}`;
      if (wp === 'mailto') return `mailto:${e(to)}?subject=${e(subj)}&body=${e(body)}`;
      return `https://mail.google.com/mail/?view=cm&fs=1&to=${e(to)}&su=${e(subj)}&body=${e(body)}`;
    };
    // Outlook: tải thư nháp .eml (đã có PDF đính kèm) — mở file là ra cửa sổ soạn thư của Outlook
    const openLocal = tr => { download('?dl=eml&row=' + tr.dataset.id); pill(tr, 'green', 'Đã tạo thư ' + now()); tr.dataset.sent = '1'; return true; };
    const openWeb = tr => {
      const url = composeUrl(tr);
      if (wp === 'mailto') location.href = url; else window.open(url, '_blank', 'noopener');
      setTimeout(() => download('?dl=pdf&mark=web&row=' + tr.dataset.id), 400);
      pill(tr, 'green', 'Đã mở thư ' + now()); tr.dataset.sent = '1'; return true;
    };
    const send = async tr => {
      if (via === 'outlook') return openLocal(tr);
      if (via === 'web') return openWeb(tr);
      const st = $('.st', tr); st.innerHTML = '<span class="pill blue">Đang gửi…</span>';
      const body = new URLSearchParams({ csrf, a: 'send_slip', id: tr.dataset.id });
      try {
        const r = await fetch('?api=1&page=slips', { method: 'POST', body, credentials: 'same-origin' }), j = await r.json();
        st.replaceChildren(Object.assign(document.createElement('span'), { className: 'pill ' + (j.ok ? 'green' : 'red'), textContent: j.ok ? 'Đã gửi ' + j.at : 'Lỗi gửi', title: j.error || '' }));
        if (j.ok) tr.dataset.sent = '1'; return j.ok;
      } catch (e) { st.innerHTML = '<span class="pill red">Lỗi mạng</span>'; return false; }
    };
    $$('button.send', tbl).forEach(b => b.addEventListener('click', () => send(b.closest('tr'))));
    const all = $('#sendAll');
    if (all) all.addEventListener('click', async () => {
      const list = $$('tbody tr', tbl).filter(tr => tr.dataset.email === '1' && tr.dataset.sent !== '1');
      if (!list.length) return alert('Không còn phiếu nào chưa gửi.');
      if (via === 'web') { // mỗi lần bấm mở 1 thư (trình duyệt chặn mở nhiều tab cùng lúc)
        openWeb(list[0]); list[0].scrollIntoView({ block: 'center' });
        prog.hidden = false; $('b', prog).textContent = list.length > 1 ? `Đã mở thư cho ${list[0].dataset.to}. Còn ${list.length - 1} thư: bấm lại nút để mở thư tiếp theo.` : 'Đã mở thư cuối cùng.';
        return;
      }
      const outlook = via === 'outlook';
      if (!confirm(outlook ? `Tạo ${list.length} thư nháp Outlook (mỗi thư có PDF đính kèm)? Trình duyệt có thể hỏi cho phép tải nhiều file: chọn Cho phép. Sau đó mở từng file .eml và bấm Send.` : `Gửi ${list.length} phiếu lương qua email?`)) return;
      all.disabled = true; prog.hidden = false; let ok = 0;
      for (let i = 0; i < list.length; i++) {
        $('b', prog).textContent = `${outlook ? 'Đang tạo thư' : 'Đang gửi'} ${i + 1}/${list.length}…`;
        if (await send(list[i])) ok++;
        $('span', prog).style.width = ((i + 1) / list.length * 100) + '%';
        if (outlook) await sleep(700);
      }
      $('b', prog).textContent = outlook ? `Xong: đã tải ${ok} thư nháp .eml. Mở từng file (thư mục Tải về) và bấm Send.` : `Xong: gửi thành công ${ok}/${list.length}.`; all.disabled = false;
    });
    // Tải PDF từng người (thay cho file ZIP): mỗi người 1 file PDF riêng
    const pa = $('#pdfAll');
    if (pa) pa.addEventListener('click', async () => {
      const list = $$('tbody tr', tbl);
      if (list.length > 1 && !confirm(`Tải ${list.length} file PDF? Trình duyệt có thể hỏi cho phép tải nhiều file: chọn Cho phép.`)) return;
      pa.disabled = true; prog.hidden = false;
      for (let i = 0; i < list.length; i++) {
        $('b', prog).textContent = `Đang tải PDF ${i + 1}/${list.length}…`;
        download('?dl=pdf&row=' + list[i].dataset.id);
        $('span', prog).style.width = ((i + 1) / list.length * 100) + '%';
        await sleep(700);
      }
      $('b', prog).textContent = `Xong: đã tải ${list.length} file PDF.`; pa.disabled = false;
    });
  }
})();
