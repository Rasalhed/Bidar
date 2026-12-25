(() => {
  'use strict';
  const bar = document.querySelector('[data-post-reader]');
  if (!bar) return;
  const status = bar.querySelector('[role="status"]');
  const toggle = bar.querySelector('[data-post-toggle]');
  const retry = bar.querySelector('[data-post-retry]');
  const labels = bar.dataset;
  const language = document.documentElement.lang;
  const posts = new Map();
  let originals = false, sending = false;

  // Match PHP clip(), including for a repeated post shown in a shorter card.
  function clip(text, limit) {
    if (!limit) return text;
    const chars = Array.from(text);
    return chars.length > limit ? chars.slice(0, limit - 1).join('') + '…' : text;
  }

  function render() {
    let changed = false, busy = false, failed = false;
    for (const post of posts.values()) {
      if (post.state === 'failed') failed = true;
      if (['queued', 'sending', 'waiting'].includes(post.state)) busy = true;
      if (post.state !== 'ready') continue;
      for (const [el, part] of post.parts) {
        if (part.translation === part.source) continue;
        changed = true;
        if (part.original === originals) continue;
        part.original = originals;
        if (originals) el.removeAttribute('lang');
        else el.lang = language;
        if (originals && part.children) {
          el.replaceChildren(...part.children);
          el.classList.remove('post-plain');
        } else {
          el.textContent = originals ? part.source : part.translation;
          el.classList.add('post-plain');
        }
      }
    }
    if (!changed && !busy && !failed) originals = false;
    bar.hidden = !changed && !busy && !failed;
    toggle.hidden = !changed;
    retry.hidden = originals || !failed;
    toggle.textContent = originals ? labels.showTranslation : labels.showOriginal;
    const message = originals ? labels.original : failed ? labels.incomplete : busy ? labels.working : labels.ready;
    if (status.textContent !== message) status.textContent = message;
  }

  // Requests contain only page-issued references, never page HTML or form text.
  async function send(batch) {
    const body = new URLSearchParams({csrf: labels.csrf, lang: language});
    for (const post of batch) body.append('items[]', post.token);
    const control = new AbortController();
    const timer = setTimeout(() => control.abort(), 55000);
    try {
      const response = await fetch(labels.url, {
        method: 'POST', body, mode: 'same-origin', redirect: 'error',
        cache: 'no-store', signal: control.signal
      });
      return response.ok ? await response.json() : null;
    } catch {
      return null;
    } finally {
      clearTimeout(timer);
    }
  }

  function enqueue(post) {
    post.state = post.size > 5000 ? 'failed' : 'queued';
  }

  async function pump() {
    if (sending || originals) return;
    sending = true;
    while (!originals) {
      const batch = [];
      let size = 0;
      for (const post of posts.values()) {
        if (post.state !== 'queued') continue;
        if (batch.length === 8 || size + post.size > 5000) break;
        post.state = 'sending';
        batch.push(post);
        size += post.size;
      }
      render();
      if (!batch.length) break;
      const result = await send(batch);
      const wait = [];
      for (const post of batch) {
        if (posts.get(post.token) !== post) continue;
        const text = result?.translations?.[post.token];
        if (typeof text === 'string' && text.trim()) {
          post.state = 'ready';
          post.text = text;
          for (const part of post.parts.values()) part.translation = clip(text, part.limit);
        } else if (!post.retried && Array.isArray(result?.retry) && result.retry.includes(post.token)) {
          post.state = 'waiting';
          post.retried = true;
          wait.push(post);
        } else {
          post.state = 'failed';
        }
      }
      // A different reader may already be filling the cache. Poll just once.
      if (wait.length) setTimeout(() => {
        wait.forEach(enqueue);
        pump();
      }, 1800);
    }
    sending = false;
    render();
  }

  const observer = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
    for (const item of entries) {
      if (!item.isIntersecting) continue;
      observer.unobserve(item.target);
      const post = posts.get(item.target.dataset.postText);
      if (post?.state === 'idle' && post.parts.has(item.target)) enqueue(post);
    }
    pump();
  }, {rootMargin: '320px 0px'}) : null;

  function scan(root) {
    for (const el of root.querySelectorAll('[data-post-text]')) {
      const {postText: token, postOriginal, postSize, postLimit} = el.dataset;
      const limit = Number(postLimit) || 0;
      const cached = postOriginal !== undefined;
      const source = cached ? clip(postOriginal, limit) : el.textContent;
      // Cached spans may show different clipped lengths for the same post.
      const id = cached ? el : token;
      if (!posts.has(id)) posts.set(id, {
        token, parts: new Map(), state: 'idle', size: Number(postSize) || Array.from(source).length
      });
      const post = posts.get(id);
      if (post.parts.has(el)) continue;
      post.parts.set(el, {
        source, limit, original: !cached, children: cached ? null : Array.from(el.childNodes),
        translation: cached ? el.textContent : post.text ? clip(post.text, limit) : null
      });
      if (cached) post.state = 'ready';
      else if (post.state === 'idle') {
        if (observer) observer.observe(el);
        else enqueue(post);
      }
    }
    render();
    pump();
  }

  toggle.addEventListener('click', () => {
    originals = !originals;
    render();
    pump();
  });
  retry.addEventListener('click', () => {
    for (const post of posts.values()) if (post.state === 'failed') enqueue(post);
    pump();
  });
  scan(document);

  // The ask page replaces this list as the author types. Never observe the editor.
  const similar = document.getElementById('similar');
  if (similar) new MutationObserver(() => {
    for (const [id, post] of posts) {
      for (const el of post.parts.keys()) {
        if (!el.isConnected || (similar.hidden && similar.contains(el))) {
          observer?.unobserve(el);
          post.parts.delete(el);
        }
      }
      if (!post.parts.size) posts.delete(id);
    }
    if (!similar.hidden) scan(similar);
    else render();
  }).observe(similar, {childList: true, attributes: true, attributeFilter: ['hidden']});
})();
