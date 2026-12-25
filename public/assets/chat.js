(() => {
  'use strict';
  let cleanup = () => {};
  window.addEventListener('pagehide', () => cleanup());
  function mount(root) {
    if (!root) return;
    const say = (ar, en) => document.documentElement.lang === 'ar' ? ar : (window.bidarText?.(en) ?? en);
    const form = root.querySelector('#chat-compose');
    const status = (box, message, error = false) => {
      const area = box.querySelector('.chat-status');
      area.textContent = message;
      area.hidden = !message;
      area.classList.toggle('bad', error);
      if (error) area.scrollIntoView({ block: 'nearest' });
    };
    const historyBox = root.querySelector('.chat-history');
    if (historyBox) {
      historyBox.open = matchMedia('(min-width:1040px)').matches;
      const search = historyBox.querySelector('input[type=search]');
      const items = [...historyBox.querySelectorAll('nav a')];
      search.parentElement.hidden = false;
      const normal = s => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f\u064b-\u065f\u0670ـ]/g, '').trim();
      search.oninput = () => {
        const q = normal(search.value);
        for (const item of items) item.hidden = !normal(item.textContent).includes(q);
        historyBox.querySelector('[data-empty-history]').hidden = items.some(item => !item.hidden);
      };
    }
    if (navigator.clipboard?.writeText) {
      for (const btn of root.querySelectorAll('[data-copy]')) {
        btn.hidden = false;
        const label = btn.textContent;
        btn.onclick = async () => {
          try {
            await navigator.clipboard.writeText(btn.closest('article').querySelector('[data-answer]').textContent);
            btn.textContent = say('نُسخ الرد','Copied');
          } catch {
            btn.textContent = say('حدّد النص لنسخه','Select text to copy');
          }
          setTimeout(() => { btn.textContent = label; }, 1800);
        };
      }
    }
    let busy = false;
    const enable = (active) => {
      busy = !active;
      for (const b of root.querySelectorAll('button[type=submit]')) b.disabled = busy;
    };
    const request = async (target, body, voice = false) => {
      const response = await fetch(target.action, {
        method: 'POST', body, headers: { 'X-Bidar': voice ? 'voice' : 'form' }, redirect: 'error'
      });
      if (!(response.headers.get('Content-Type') || '').includes('application/json')) throw new Error();
      return response.json();
    };
    const retry = say('تعذّر إكمال الطلب. تحقّق من الاتصال وتسجيل الدخول وحجم الملف.', 'Could not complete the request. Check your connection, sign-in and file size.');
    for (const box of root.querySelectorAll('[data-chat-post]')) {
      box.addEventListener('submit', async event => {
        if (!window.fetch) return;
        event.preventDefault();
        if (busy) return;
        if (box === form && root.querySelector('[data-unsaved]') &&
          !confirm(say('ستُفقد التعديلات غير المحفوظة على الخريطة. هل تريد المتابعة؟', 'Sending will discard unsaved map edits. Continue?'))) return;
        const body = new FormData(box);
        if (box === form) {
          const file = form.elements.plan.files[0];
          if (!file && !form.elements.message.value.trim()) {
            status(form,say('اكتب سؤالك أو أرفق مخططاً.','Type a question or attach a plan.'),true);
            form.elements.message.focus();
            return;
          }
          const mapOnly = !!file || form.elements.revise?.checked;
          const block = mapOnly ? form.dataset.mapBlock
            : (form.elements.fresh?.checked || form.elements.context.checked ? form.dataset.textBlock : '');
          if (block && !(file && /\.pdf$/i.test(file.name))) return status(form,block,true);
          body.set('inline','1');
          form.setAttribute('aria-busy','true');
          for (const control of form.querySelectorAll('textarea,input:not([type=hidden]),button:not([type=submit])')) {
            if (!control.disabled) { control.disabled = true; control.dataset.waiting = ''; }
          }
        }
        enable(false);
        status(box, box === form ? say('يفكّر بيدار…', 'Bidar is working on your reply…') : say('جارٍ الحفظ…', 'Saving positions…'));
        try {
          const result = await request(box, body);
          if (result.error) return status(box, result.error, true);
          const url = new URL(result.location, location.href);
          if (url.origin !== location.origin) throw new Error();
          if (box === form && result.chat) {
            // The authenticated endpoint renders the same escaped conversation
            // as a regular page request. Never render model text as HTML.
            const fresh = new DOMParser().parseFromString(result.chat,'text/html').querySelector('[data-chat]');
            if (!fresh || !fresh.querySelector('#reply')) throw new Error();
            const next = fresh.querySelector('#chat-compose');
            if (next && !next.dataset.textBlock) {
              next.elements.context.checked = body.get('context') === '1';
            }
            cleanup();
            cleanup = () => {};
            root.replaceWith(fresh);
            history.replaceState(null, '', url);
            mount(fresh);
            const reply = fresh.querySelector('#reply');
            reply.focus({preventScroll:true});
            reply.scrollIntoView({block:'start'});
            return;
          }
          if (url.pathname + url.search === location.pathname + location.search) {
            history.replaceState(null, '', url);
            location.reload();
          } else location.assign(url);
        } catch { status(box, retry, true); }
        finally {
          if (box === form) {
            form.removeAttribute('aria-busy');
            for (const control of form.querySelectorAll('[data-waiting]')) {
              control.disabled = false;
              delete control.dataset.waiting;
            }
          }
          enable(true);
        }
      });
    }

    const review = root.querySelector('#map-review');
    if (review) {
      const redraw = () => {
        const cells = new Map();
        for (const el of review.querySelectorAll('[data-cell]')) {
          el.classList.remove('marker', 'conflict', 'feature', 'unselected');
          el.textContent = el.dataset.taken === '1' ? '×' : '';
          cells.set(el.dataset.cell, el);
        }
        for (const row of review.querySelectorAll('[data-marker]')) {
          const plant = row.querySelector('[data-kind]').value === 'plant';
          const link = row.querySelector('[data-existing]');
          if (link) link.hidden = !plant;
          const existing = plant && link && row.querySelector('[data-plant]').value !== '0';
          for (const field of row.querySelectorAll('[data-crop]')) field.hidden = !plant || existing;
          row.querySelector('[data-new]').hidden = !!existing;
          const include = row.querySelector('[data-use]').checked;
          row.classList.toggle('skipped', !include);
          row.classList.remove('conflict');
          const cell = cells.get(row.querySelector('[data-position]').value);
          if (!include) {
            if (!cell.textContent) {
              cell.classList.add('unselected');
              cell.textContent = row.dataset.marker;
            }
            continue;
          }
          if (cell.classList.contains('unselected')) {
            cell.classList.remove('unselected');
            cell.textContent = '';
          }
          if (cell.textContent) {
            cell.classList.add('conflict');
            row.classList.add('conflict');
          }
          cell.classList.add('marker');
          cell.classList.toggle('feature', !plant);
          cell.textContent = row.dataset.marker;
        }
      };
      review.addEventListener('input', () => { review.dataset.unsaved = '1'; });
      review.addEventListener('change', redraw);
      redraw();
    }

    if (!form) return;
    const input = form.elements.message;
    const plan = form.elements.plan;
    const picker = form.querySelector('.chat-attach');
    const preview = form.querySelector('.plan-input img');
    const clear = form.querySelector('[data-clear-file]');
    const resize = () => {
      input.style.height = 'auto';
      input.style.height = Math.min(input.scrollHeight + 4, 230) + 'px';
    };
    input.addEventListener('input',resize);
    input.addEventListener('keydown',event=>{
      if (event.isComposing || event.key !== 'Enter' || event.shiftKey || event.altKey) return;
      if (!event.ctrlKey && !event.metaKey && !matchMedia('(pointer:fine)').matches) return;
      event.preventDefault();
      if (!busy) form.requestSubmit();
    });
    resize();
    const retryQuick = root.querySelector('[data-use-ai]');
    if (retryQuick && form.elements.fresh) {
      const original = retryQuick.closest('.chat-pair').querySelector('.chat-question').textContent;
      const toggle = () => { retryQuick.hidden = !!input.value.trim() && input.value !== original; };
      toggle();
      input.addEventListener('input',toggle);
      retryQuick.onclick = () => {
        if (busy || (input.value.trim() && input.value !== original)) return;
        input.value = original;
        form.elements.fresh.checked = true;
        resize();
        input.focus();
      };
    }
    const prompts = root.querySelector('.chat-prompts');
    if (prompts) {
      prompts.hidden = false;
      for (const btn of prompts.querySelectorAll('[data-prompt]')) {
        btn.onclick = () => {
          if (busy) return;
          const current = input.value.trim();
          if (!current || input.dataset.prompt === current) {
            input.value = btn.dataset.prompt;
            input.dataset.prompt = input.value;
            resize();
          }
          input.focus();
        };
      }
    }
    let objectURL;
    cleanup = () => { if (objectURL) URL.revokeObjectURL(objectURL); };
    const previewPlan = () => {
      if (objectURL) URL.revokeObjectURL(objectURL);
      preview.hidden = true;
      clear.hidden = !plan.files.length;
      const file = plan.files[0];
      if (!file) return;
      if (file.size > 5000000) {
        plan.value = '';
        clear.hidden = true;
        return status(form, say('الحد الأقصى 5 ميغابايت.', 'The file limit is 5 MB.'), true);
      }
      if (['image/jpeg','image/png','image/webp'].includes(file.type)) {
        objectURL = URL.createObjectURL(file);
        preview.src = objectURL;
        preview.hidden = false;
      }
      picker.open = true;
      if (form.elements.revise) form.elements.revise.checked = false;
    };
    plan.onchange = previewPlan;
    clear.onclick = () => { plan.value = ''; previewPlan(); };
    picker.ontoggle = () => {
      form.querySelector('.plan-input').hidden = !picker.open && !plan.files.length;
    };
    picker.ontoggle();

    if (!window.fetch || form.dataset.textBlock) return;
    const mic = form.querySelector('.chat-mic');
    const cancel = form.querySelector('[data-cancel]');
    const audio = form.querySelector('#voice-file');
    const consent = form.elements.chat_terms;
    const share = () => {
      if (form.dataset.sharing === '1' || consent?.checked) return true;
      (consent || form.querySelector('a[href*="#ai-chat"]'))?.focus();
      status(form, say('فعّل مشاركة بيانات المحادثة الذكية قبل إرسال التسجيل.', 'Enable AI chat sharing before sending a recording.'), true);
      return false;
    };
    const transcribe = async blob => {
      if (!blob.size || blob.size > 4000000 || !share()) {
        enable(true);
        if (!blob.size || blob.size > 4000000) status(form, say('جرّب تسجيلاً قصيراً حتى 4 ميغابايت.', 'Try a short recording up to 4 MB.'), true);
        return;
      }
      enable(false);
      mic.disabled = audio.disabled = true;
      status(form, say('جارٍ تحويل الصوت إلى نص…', 'Transcribing…'));
      try {
        const data = new FormData();
        data.set('csrf', form.elements.csrf.value);
        data.set('act', 'voice');
        if (consent?.checked) data.set('chat_terms', '1');
        data.set('voice', blob, 'recording');
        const result = await request(form, data, true);
        if (result.error) return status(form, result.error, true);
        if (!result.text) throw new Error();
        form.dataset.sharing = '1';
        consent?.closest('[data-chat-permission]')?.remove();
        const message = [input.value.trim(), result.text].filter(Boolean).join(' ');
        if (message.length > input.maxLength) {
          status(form, say('النص أطول من الحد. انسخ الجزء المطلوب من التسجيل.', 'Message too long. Copy the part you need from this transcript.'), true);
          const extra = document.createElement('textarea');
          extra.readOnly = true;
          extra.value = result.text;
          form.querySelector('.chat-status').after(extra);
          return;
        }
        input.value = message;
        resize();
        input.focus();
        status(form, say('راجع النص قبل الإرسال.', 'Review your words before sending.'));
      } catch { status(form, retry, true); }
      finally { mic.disabled = audio.disabled = false; enable(true); }
    };
    form.querySelector('.voice-actions').hidden = false;
    audio.onchange = () => {
      const file = audio.files[0];
      audio.value = '';
      if (file && !busy) transcribe(file);
    };
    if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) return;
    mic.hidden = false;
    let recording = null;
    const stop = discard => {
      if (!recording) return;
      recording.discard = discard;
      if (recording.recorder.state !== 'inactive') recording.recorder.stop();
      recording.stream.getTracks().forEach(t => t.stop());
      clearInterval(recording.timer);
    };
    cancel.onclick = () => stop(true);
    cleanup = () => {
      if (objectURL) URL.revokeObjectURL(objectURL);
      stop(true);
    };
    mic.onclick = async () => {
      if (recording) return stop(false);
      if (busy || !share()) return;
      enable(false);
      let stream;
      try {
        stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        if (!share()) { stream.getTracks().forEach(t => t.stop()); enable(true); return; }
        const type = ['audio/webm;codecs=opus','audio/mp4','audio/ogg;codecs=opus'].find(t => MediaRecorder.isTypeSupported(t));
        const recorder = new MediaRecorder(stream, type ? {mimeType: type} : {});
        const chunks = [];
        const state = { recorder, stream, discard: false };
        recorder.ondataavailable = event => { if (event.data.size) chunks.push(event.data); };
        recorder.onstop = () => {
          clearInterval(state.timer);
          stream.getTracks().forEach(t => t.stop());
          recording = null;
          cancel.hidden = true;
          audio.disabled = false;
          mic.classList.remove('recording');
          mic.querySelector('span').textContent = say('تحدّث','Speak');
          if (state.discard) { status(form, ''); enable(true); }
          else transcribe(new Blob(chunks, { type: recorder.mimeType }));
        };
        recorder.onerror = () => stop(true);
        recorder.start();
        recording = state;
        cancel.hidden = false;
        audio.disabled = true;
        mic.classList.add('recording');
        mic.querySelector('span').textContent = say('أوقف وحوّل لنص', 'Stop & transcribe');
        let left = 60;
        const tick = () => {
          status(form, say('جارٍ التسجيل. التحويل التلقائي بعد ', 'Recording. Auto-transcribe in ') + left + say(' ثانية', 's'));
          if (left-- <= 0) stop(false);
        };
        tick();
        state.timer = setInterval(tick, 1000);
      } catch {
        stream?.getTracks().forEach(t => t.stop());
        enable(true);
        status(form, say('تعذّر تشغيل الميكروفون. تحقق من الإذن أو أرفق ملفاً صوتياً.', 'Microphone unavailable. Check permission or choose an audio file.'), true);
      }
    };
  }
  mount(document.querySelector('[data-chat]'));
})();
