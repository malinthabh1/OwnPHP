/* PHP Training — single-page app. No dependencies. */
(() => {
  'use strict';

  const MODULES = window.CURRICULUM || [];
  const SEEDS = new Set(window.SEEDS || []);
  const LEVELS = ['Beginner', 'Intermediate', 'Advanced', 'Project'];
  const $ = (sel, root = document) => root.querySelector(sel);
  const el = (tag, attrs = {}, html) => {
    const n = document.createElement(tag);
    for (const [k, v] of Object.entries(attrs)) {
      if (k === 'class') n.className = v;
      else if (k.startsWith('on')) n.addEventListener(k.slice(2), v);
      else if (v !== false && v != null) n.setAttribute(k, v === true ? '' : v);
    }
    if (html != null) n.innerHTML = html;
    return n;
  };
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  // ------------------------------------------------------------------
  // Flat lesson index
  // ------------------------------------------------------------------
  const LESSONS = [];
  MODULES.forEach((m, mi) => m.lessons.forEach((l, li) => {
    LESSONS.push({ key: `${m.id}/${l.id}`, module: m, lesson: l, mi, li });
  }));
  const byKey = Object.fromEntries(LESSONS.map((x) => [x.key, x]));

  // ------------------------------------------------------------------
  // Progress (localStorage)
  // ------------------------------------------------------------------
  const store = {
    get(k, d) { try { const v = localStorage.getItem('phptrain.' + k); return v == null ? d : JSON.parse(v); } catch { return d; } },
    set(k, v) { try { localStorage.setItem('phptrain.' + k, JSON.stringify(v)); } catch { /* full or blocked */ } },
  };
  let done = new Set(store.get('done', []));
  const markDone = (key, on = true) => {
    on ? done.add(key) : done.delete(key);
    store.set('done', [...done]);
    renderProgress();
    renderSidebar();
  };
  function renderProgress() {
    const pct = LESSONS.length ? Math.round((done.size / LESSONS.length) * 100) : 0;
    $('#progressBar').style.width = pct + '%';
    $('#progressText').textContent = `${pct}%  (${done.size}/${LESSONS.length})`;
  }

  // ------------------------------------------------------------------
  // PHP syntax highlighter
  // ------------------------------------------------------------------
  const KW = new Set(('abstract and array as break callable case catch class clone const continue declare default do echo else elseif empty enddeclare endfor endforeach endif endswitch endwhile enum extends final finally fn for foreach function global goto if implements include include_once instanceof insteadof interface isset list match namespace new or print private protected public readonly require require_once return static switch throw trait try unset use var while xor yield from exit die true false null self parent never mixed void').split(' '));
  const TYPES = new Set('int float string bool array object iterable callable mixed void never null true false self static parent'.split(' '));

  function hlPhpSegment(src) {
    const re = /(\/\*[\s\S]*?(?:\*\/|$)|\/\/[^\n]*?(?=\?>|\n|$)|#(?!\[)[^\n]*?(?=\?>|\n|$))|(<<<\s*'?([A-Za-z_]\w*)'?\n[\s\S]*?\n[ \t]*\3\b)|("(?:\\[\s\S]|[^"\\])*"?|'(?:\\[\s\S]|[^'\\])*'?)|(\$\$?[A-Za-z_]\w*)|(#\[)|(\b0x[0-9a-fA-F_]+\b|\b\d[\d_]*(?:\.\d+)?(?:[eE][+-]?\d+)?\b)|([A-Za-z_\\][\w\\]*)(\s*\()?/g;
    let out = '', last = 0, m;
    while ((m = re.exec(src))) {
      out += esc(src.slice(last, m.index));
      last = re.lastIndex;
      const [all, com, here, , str, vr, attr, num, word, paren] = m;
      if (com) out += `<span class="tok-com">${esc(com)}</span>`;
      else if (here) out += `<span class="tok-str">${esc(here)}</span>`;
      else if (str) {
        const inner = esc(str);
        out += str[0] === '"'
          ? `<span class="tok-str">${inner.replace(/(\{?\$[A-Za-z_]\w*(?:-&gt;\w+|\[[^\]]*\])?\}?)/g, '<span class="tok-var">$1</span>')}</span>`
          : `<span class="tok-str">${inner}</span>`;
      } else if (vr) out += `<span class="tok-var">${esc(vr)}</span>`;
      else if (attr) out += `<span class="tok-attr">#[</span>`;
      else if (num) out += `<span class="tok-num">${esc(num)}</span>`;
      else if (word) {
        const lw = word.toLowerCase();
        const cls = KW.has(lw) && !(paren && !['array', 'list', 'isset', 'empty', 'match', 'fn', 'function', 'exit', 'die', 'unset', 'include', 'require'].includes(lw) && !['if', 'elseif', 'while', 'for', 'foreach', 'switch', 'catch', 'declare', 'echo', 'print', 'return', 'and', 'or', 'new', 'use'].includes(lw))
          ? (TYPES.has(lw) && !['true', 'false', 'null'].includes(lw) ? 'tok-type' : 'tok-kw')
          : paren ? 'tok-fn' : /^[A-Z\\]/.test(word) ? 'tok-type' : '';
        out += cls ? `<span class="${cls}">${esc(word)}</span>` : esc(word);
        if (paren) out += esc(paren);
      } else out += esc(all);
    }
    return out + esc(src.slice(last));
  }
  function hlHtml(src) {
    return esc(src).replace(/(&lt;\/?)([\w-]+)/g, '$1<span class="tok-tag">$2</span>').replace(/(\s)([\w-]+)(=)(&quot;[^&]*?&quot;)/g, '$1<span class="tok-attr">$2</span>$3<span class="tok-str">$4</span>');
  }
  function highlightPhp(code) {
    // Split into HTML and PHP regions so templates highlight both.
    let out = '', i = 0;
    const open = /<\?(php\b|=)?/g;
    while (i < code.length) {
      open.lastIndex = i;
      const m = open.exec(code);
      if (!m) { out += hlHtml(code.slice(i)); break; }
      out += hlHtml(code.slice(i, m.index));
      const startBody = m.index + m[0].length;
      const close = findClose(code, startBody);
      out += `<span class="tok-tag">${esc(m[0])}</span>`;
      out += hlPhpSegment(code.slice(startBody, close === -1 ? code.length : close));
      if (close === -1) break;
      out += `<span class="tok-tag">?&gt;</span>`;
      i = close + 2;
    }
    return out;
  }
  function findClose(code, from) {
    // Find "?>" not inside a string or comment.
    let q = null;
    for (let i = from; i < code.length - 1; i++) {
      const c = code[i];
      if (q) {
        if (c === '\\') { i++; continue; }
        if (c === q) q = null;
        continue;
      }
      if (c === '"' || c === "'") q = c;
      else if (c === '/' && code[i + 1] === '*') { const e = code.indexOf('*/', i + 2); if (e === -1) return -1; i = e + 1; }
      else if ((c === '/' && code[i + 1] === '/') || (c === '#' && code[i + 1] !== '[')) {
        while (i < code.length - 1 && code[i + 1] !== '\n' && !(code[i + 1] === '?' && code[i + 2] === '>')) i++;
      } else if (c === '?' && code[i + 1] === '>') return i;
    }
    return -1;
  }
  const SQL_KW = /\b(SELECT|FROM|WHERE|INSERT|INTO|VALUES|UPDATE|SET|DELETE|CREATE|TABLE|PRIMARY|KEY|NOT|NULL|AND|OR|ORDER|BY|GROUP|JOIN|LEFT|INNER|ON|AS|LIMIT|INTEGER|TEXT|REAL|UNIQUE|DEFAULT|REFERENCES|FOREIGN|ALTER|ADD|INDEX|BEGIN|COMMIT|ROLLBACK|IDENTITY|NVARCHAR|DECIMAL|CHECK|CONSTRAINT|IN|IS|COUNT|SUM|AVG|HAVING|DISTINCT|BIT|INT|BIGINT|DATE)\b/g;
  function highlight(code, lang) {
    if (lang === 'php') return highlightPhp(code);
    if (lang === 'html') return hlHtml(code);
    if (lang === 'sql') return esc(code).replace(/(--[^\n]*)/g, '<span class="tok-com">$1</span>').replace(SQL_KW, '<span class="tok-kw">$1</span>');
    if (lang === 'bash' || lang === 'shell' || lang === 'powershell') return esc(code).replace(/^(#[^\n]*)/gm, '<span class="tok-com">$1</span>');
    return esc(code);
  }

  // ------------------------------------------------------------------
  // Markdown (the subset the lessons use)
  // ------------------------------------------------------------------
  function inline(s) {
    return s.split(/(`[^`]+`)/).map((part) => {
      if (part.startsWith('`') && part.endsWith('`') && part.length > 1) return `<code>${esc(part.slice(1, -1))}</code>`;
      return esc(part)
        .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
        .replace(/(^|[^\w*])\*([^*\s][^*]*?)\*(?!\w)/g, '$1<em>$2</em>')
        .replace(/\[([^\]]+)\]\(([^)\s]+)\)/g, (m, t, u) => {
          const safe = /^(https?:|#)/.test(u) ? u : '#';
          const ext = safe.startsWith('http') ? ' target="_blank" rel="noopener"' : '';
          return `<a href="${safe}"${ext}>${t}</a>`;
        });
    }).join('');
  }
  function parseOpts(info) {
    const opts = {};
    const re = /(\w+)(?:=(?:"([^"]*)"|(\S+)))?/g;
    let m;
    while ((m = re.exec(info))) opts[m[1]] = m[2] ?? m[3] ?? true;
    return opts;
  }

  /** Returns a DocumentFragment; try-it editors are mounted live. */
  function renderMarkdown(src) {
    const frag = document.createDocumentFragment();
    const lines = src.replace(/\r\n/g, '\n').split('\n');
    let i = 0, para = [];
    const flush = () => {
      if (para.length) { frag.appendChild(el('p', {}, inline(para.join(' ')))); para = []; }
    };
    while (i < lines.length) {
      const line = lines[i];
      const fence = line.match(/^```(\w*)\s*(.*)$/);
      if (fence) {
        flush();
        const lang = fence[1] || 'text';
        const opts = parseOpts(fence[2] || '');
        const body = [];
        i++;
        while (i < lines.length && !/^```\s*$/.test(lines[i])) body.push(lines[i++]);
        i++;
        const code = body.join('\n');
        if (opts.run) frag.appendChild(makeTryIt(code, opts));
        else {
          if (opts.title) frag.appendChild(el('div', { class: 'code-cap' }, esc(opts.title)));
          const pre = el('pre', { class: 'static' });
          pre.innerHTML = `<code>${highlight(code, lang)}</code>`;
          frag.appendChild(pre);
        }
        continue;
      }
      const callout = line.match(/^:::(\w+)\s*(.*)$/);
      if (callout) {
        flush();
        const body = [];
        let depth = 1;
        i++;
        while (i < lines.length) {
          if (/^:::\w/.test(lines[i])) depth++;
          else if (/^:::\s*$/.test(lines[i]) && --depth === 0) break;
          body.push(lines[i++]);
        }
        i++;
        const kind = callout[1];
        const titles = { tip: 'Tip', warn: 'Watch out', danger: 'Security', kpi: 'In the KPI360 project', new: 'Modern PHP', note: 'Note' };
        const box = el('div', { class: `callout ${kind === 'note' ? 'tip' : kind}` });
        box.appendChild(el('div', { class: 'callout-title' }, esc(callout[2] || titles[kind] || kind)));
        box.appendChild(renderMarkdown(body.join('\n')));
        frag.appendChild(box);
        continue;
      }
      const h = line.match(/^(#{2,4})\s+(.*)$/);
      if (h) { flush(); frag.appendChild(el('h' + h[1].length, {}, inline(h[2]))); i++; continue; }
      if (/^---+\s*$/.test(line)) { flush(); frag.appendChild(el('hr')); i++; continue; }
      if (/^\|.*\|\s*$/.test(line)) {
        flush();
        const rows = [];
        while (i < lines.length && /^\|.*\|\s*$/.test(lines[i])) rows.push(lines[i++]);
        const cells = (r) => r.trim().slice(1, -1).split(/(?<!\\)\|/).map((c) => c.trim().replace(/\\\|/g, '|'));
        const head = cells(rows[0]);
        const bodyRows = rows.slice(/^\|[\s:|-]+\|$/.test(rows[1] || '') ? 2 : 1);
        let html = '<thead><tr>' + head.map((c) => `<th>${inline(c)}</th>`).join('') + '</tr></thead><tbody>';
        html += bodyRows.map((r) => '<tr>' + cells(r).map((c) => `<td>${inline(c)}</td>`).join('') + '</tr>').join('');
        frag.appendChild(el('table', {}, html + '</tbody>'));
        continue;
      }
      const li = line.match(/^(\s*)([-*]|\d+\.)\s+(.*)$/);
      if (li) {
        flush();
        const ordered = /\d/.test(li[2]);
        const list = el(ordered ? 'ol' : 'ul');
        while (i < lines.length) {
          const m = lines[i].match(/^(\s*)([-*]|\d+\.)\s+(.*)$/);
          if (m) { list.appendChild(el('li', {}, inline(m[3]))); i++; }
          else if (/^\s{2,}\S/.test(lines[i]) && list.lastChild) { list.lastChild.innerHTML += ' ' + inline(lines[i].trim()); i++; }
          else break;
        }
        frag.appendChild(list);
        continue;
      }
      if (/^>\s?/.test(line)) {
        flush();
        const body = [];
        while (i < lines.length && /^>\s?/.test(lines[i])) body.push(lines[i++].replace(/^>\s?/, ''));
        const bq = el('blockquote');
        bq.appendChild(renderMarkdown(body.join('\n')));
        frag.appendChild(bq);
        continue;
      }
      if (!line.trim()) { flush(); i++; continue; }
      para.push(line.trim());
      i++;
    }
    flush();
    return frag;
  }

  // ------------------------------------------------------------------
  // Code editor (textarea over a highlighted <pre>)
  // ------------------------------------------------------------------
  class Editor {
    constructor(code, { onRun, lang = 'php', minLines = 3 } = {}) {
      this.lang = lang;
      this.onRun = onRun;
      this.root = el('div', { class: 'editor' });
      this.gutter = el('div', { class: 'gutter', 'aria-hidden': 'true' });
      const stack = el('div', { class: 'stack' });
      this.pre = el('pre', { class: 'hl', 'aria-hidden': 'true' });
      this.ta = el('textarea', { class: 'code-input', spellcheck: 'false', autocapitalize: 'off', autocomplete: 'off', 'aria-label': 'PHP code editor' });
      this.minLines = minLines;
      stack.append(this.pre, this.ta);
      this.root.append(this.gutter, stack);
      this.value = code;
      this.ta.addEventListener('input', () => this.sync());
      this.ta.addEventListener('keydown', (e) => this.keys(e));
    }
    get value() { return this.ta.value; }
    set value(v) { this.ta.value = v; this.sync(); }
    sync() {
      const v = this.ta.value;
      this.pre.innerHTML = highlight(v, this.lang) + '\n';
      const n = Math.max(v.split('\n').length, this.minLines);
      if (this.gutter.childElementCount !== n || this.gutter.textContent.split('\n').length !== n) {
        this.gutter.textContent = Array.from({ length: n }, (_, k) => k + 1).join('\n');
      }
    }
    insert(text) {
      this.ta.focus();
      if (!document.execCommand('insertText', false, text)) {
        this.ta.setRangeText(text, this.ta.selectionStart, this.ta.selectionEnd, 'end');
      }
      this.sync();
    }
    keys(e) {
      const ta = this.ta;
      const { selectionStart: s, selectionEnd: en, value: v } = ta;
      if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') { e.preventDefault(); this.onRun && this.onRun(); return; }
      if ((e.ctrlKey || e.metaKey) && e.key === '/') {
        e.preventDefault();
        const a = v.lastIndexOf('\n', s - 1) + 1;
        const b = v.indexOf('\n', en - (en > s && v[en - 1] === '\n' ? 1 : 0));
        const end = b === -1 ? v.length : b;
        const block = v.slice(a, end).split('\n');
        const allC = block.every((l) => /^\s*\/\//.test(l) || !l.trim());
        const next = block.map((l) => (allC ? l.replace(/^(\s*)\/\/ ?/, '$1') : l.trim() ? l.replace(/^(\s*)/, '$1// ') : l)).join('\n');
        ta.setSelectionRange(a, end);
        this.insert(next);
        ta.setSelectionRange(a, a + next.length);
        return;
      }
      if (e.key === 'Tab') {
        e.preventDefault();
        if (s === en && !e.shiftKey) { this.insert('    '); return; }
        const a = v.lastIndexOf('\n', s - 1) + 1;
        const block = v.slice(a, en).split('\n');
        const next = block.map((l) => (e.shiftKey ? l.replace(/^ {1,4}/, '') : '    ' + l)).join('\n');
        ta.setSelectionRange(a, en);
        this.insert(next);
        ta.setSelectionRange(a, a + next.length);
        return;
      }
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        const lineStart = v.lastIndexOf('\n', s - 1) + 1;
        const line = v.slice(lineStart, s);
        let indent = line.match(/^\s*/)[0];
        const before = line.trimEnd().slice(-1);
        const after = v[en];
        if ('{[('.includes(before) || before === ':' ) {
          const extra = indent + '    ';
          if (before !== ':' && after && '}])'.includes(after)) { this.insert('\n' + extra + '\n' + indent); ta.setSelectionRange(s + 1 + extra.length, s + 1 + extra.length); return; }
          indent = extra;
        }
        this.insert('\n' + indent);
        return;
      }
      if (e.key === '}' || e.key === ']' || e.key === ')') {
        const lineStart = v.lastIndexOf('\n', s - 1) + 1;
        const line = v.slice(lineStart, s);
        if (s === en && /^\s{4,}$/.test(line)) {
          e.preventDefault();
          ta.setSelectionRange(s - 4, s);
          this.insert(e.key);
        }
      }
    }
  }

  // ------------------------------------------------------------------
  // Running code
  // ------------------------------------------------------------------
  async function runCode(code, req = {}) {
    try {
      const res = await fetch('run.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ code, ...req }),
      });
      const data = await res.json();
      if (data.error) return { stdout: '', stderr: data.error, exit: 1, ms: 0, files: [] };
      return data;
    } catch (err) {
      return {
        stdout: '', exit: 1, ms: 0, files: [],
        stderr: 'Could not reach the PHP runner. Start the training with:\n  php -S localhost:8080\nfrom the php-training folder, then open http://localhost:8080',
      };
    }
  }
  const norm = (s) => String(s ?? '').replace(/\r\n/g, '\n').split('\n').map((l) => l.replace(/\s+$/, '')).join('\n').trim();

  function renderOutput(box, r, preferHtml) {
    box.innerHTML = '';
    box.hidden = false;
    const looksHtml = /<\/?(html|body|div|p|h\d|ul|ol|li|table|tr|td|form|input|a|b|strong|em|span|br|select|button|label|section|article|style|img|small|pre|code)\b/i.test(r.stdout);
    const head = el('div', { class: 'output-head' });
    const status = r.timedOut ? 'stopped: time limit' : r.exit === 0 ? 'output' : `output · exit ${r.exit}`;
    head.appendChild(el('span', {}, esc(status)));
    head.appendChild(el('span', { class: 'spacer' }));
    head.appendChild(el('span', {}, `${r.ms} ms`));
    const body = el('div');
    let mode = preferHtml && looksHtml ? 'html' : 'text';
    const draw = () => {
      body.innerHTML = '';
      if (mode === 'html') {
        // allow-same-origin only lets us measure the height; without allow-scripts nothing in it can run.
        const f = el('iframe', { sandbox: 'allow-same-origin', title: 'HTML preview' });
        f.srcdoc = `<!DOCTYPE html><meta charset="utf-8"><style>body{font:15px/1.5 system-ui,sans-serif;margin:14px;color:#1b1e2b}table{border-collapse:collapse}td,th{border:1px solid #ccd;padding:4px 8px}</style>${r.stdout}`;
        body.appendChild(f);
        f.addEventListener('load', () => { try { f.style.height = Math.min(720, f.contentDocument.documentElement.scrollHeight + 4) + 'px'; } catch { /* sandboxed */ } });
      } else {
        body.appendChild(el('pre', { class: r.stdout ? '' : 'empty' }, r.stdout ? esc(r.stdout) : '(no output)'));
      }
      if (r.stderr) body.appendChild(el('pre', { class: 'err' }, esc(r.stderr)));
      const created = (r.files || []).filter((f) => !SEEDS.has(f));
      if (created.length) body.appendChild(el('div', { class: 'files' }, 'Files created in the sandbox: ' + created.map(esc).join(', ')));
    };
    if (looksHtml) {
      const tText = el('button', { type: 'button' }, 'Text');
      const tHtml = el('button', { type: 'button' }, 'HTML preview');
      const set = (m) => { mode = m; tText.classList.toggle('on', m === 'text'); tHtml.classList.toggle('on', m === 'html'); draw(); };
      tText.onclick = () => set('text');
      tHtml.onclick = () => set('html');
      head.append(tText, tHtml);
      set(mode);
    } else draw();
    box.prepend(head);
    box.appendChild(body);
  }

  /** A try-it block: editor + optional request panel + output. */
  function makeTryIt(code, opts = {}, extra = {}) {
    const wrap = el('div', { class: 'tryit' });
    const bar = el('div', { class: 'tryit-bar' });
    bar.appendChild(el('span', { class: 'label' }, esc(opts.title || extra.label || 'Try it')));
    bar.appendChild(el('span', { class: 'spacer' }));
    bar.appendChild(el('span', { class: 'hint-keys' }, 'Ctrl+Enter to run'));
    const original = code;
    const runBtn = el('button', { class: 'btn btn-sm', type: 'button' }, '▶ Run');
    const resetBtn = el('button', { class: 'btn btn-sm btn-ghost', type: 'button', title: 'Restore the original code' }, 'Reset');
    const copyBtn = el('button', { class: 'btn btn-sm btn-ghost', type: 'button' }, 'Copy');
    bar.append(...(extra.buttons || []), resetBtn, copyBtn, runBtn);
    wrap.appendChild(bar);

    let req = null;
    if (opts.get !== undefined || opts.post !== undefined || opts.method || opts.request || opts.cookie !== undefined) {
      req = {
        method: el('select', {}, '<option>GET</option><option>POST</option>'),
        path: el('input', { value: opts.path || '/', 'aria-label': 'Path', style: 'width:110px' }),
        get: el('input', { value: opts.get === true ? '' : opts.get || '', placeholder: 'a=1&b=2', 'aria-label': 'Query string' }),
        post: el('input', { value: opts.post === true ? '' : opts.post || '', placeholder: 'name=Ann', 'aria-label': 'POST body' }),
        cookie: el('input', { value: opts.cookie === true ? '' : opts.cookie || '', placeholder: 'theme=dark', 'aria-label': 'Cookies', style: 'width:130px' }),
      };
      req.method.value = (opts.method || (opts.post !== undefined ? 'POST' : 'GET')).toUpperCase();
      const panel = el('div', { class: 'req' });
      const lab = (t, n) => { const l = el('label', {}, esc(t)); l.appendChild(n); return l; };
      panel.append(el('strong', {}, 'Simulated request'), lab('', req.method), lab('path', req.path), lab('?', req.get), lab('POST', req.post), lab('Cookie', req.cookie));
      wrap.appendChild(panel);
    }

    const out = el('div', { class: 'output', hidden: true });
    const run = async () => {
      runBtn.disabled = true;
      runBtn.textContent = 'Running…';
      const r = await runCode(ed.value, req ? {
        method: req.method.value, path: req.path.value, get: req.get.value, post: req.post.value, cookie: req.cookie.value,
      } : {});
      runBtn.disabled = false;
      runBtn.textContent = '▶ Run';
      renderOutput(out, r, opts.html !== undefined ? true : true);
      extra.onResult && extra.onResult(r, ed.value);
    };
    const ed = new Editor(code, { onRun: run });
    runBtn.onclick = run;
    resetBtn.onclick = () => { ed.value = extra.resetTo ? extra.resetTo() : original; extra.onChange && extra.onChange(ed.value); };
    copyBtn.onclick = async () => { try { await navigator.clipboard.writeText(ed.value); copyBtn.textContent = 'Copied'; setTimeout(() => (copyBtn.textContent = 'Copy'), 1200); } catch { /* ignore */ } };
    if (extra.onChange) ed.ta.addEventListener('input', () => extra.onChange(ed.value));
    wrap.appendChild(ed.root);
    wrap.appendChild(out);
    wrap.editor = ed;
    wrap.run = run;
    if (opts.autorun) setTimeout(run, 50);
    return wrap;
  }

  // ------------------------------------------------------------------
  // Exercise + quiz
  // ------------------------------------------------------------------
  function checkExercise(ex, r, code) {
    const outN = norm(r.stdout);
    const problems = [];
    for (const word of ex.mustUse || []) if (!code.includes(word)) problems.push(`Your code should use \`${word}\`.`);
    for (const word of ex.mustNotUse || []) if (code.includes(word)) problems.push(`Try it without \`${word}\`.`);
    if (r.stderr && /Fatal error|Parse error|Uncaught/.test(r.stderr) && !ex.allowErrors) problems.push('The code stopped with an error — see the red text in the output.');
    const c = ex.check || {};
    if (c.type === 'regex') {
      if (!new RegExp(c.value, c.flags || 'm').test(outN)) problems.push('The output does not match what was asked.');
    } else if (c.type === 'contains') {
      for (const v of [].concat(c.value)) if (!outN.includes(norm(v))) problems.push(`Output should contain:\n${v}`);
    } else if (c.value !== undefined) {
      if (outN !== norm(c.value)) problems.push(`Expected output:\n${norm(c.value)}\n\nYour output:\n${outN || '(nothing)'}`);
    }
    return problems;
  }

  function makeExercise(ex, key, idx) {
    const card = el('section', { class: 'card' });
    card.appendChild(el('div', { class: 'card-head' }, `<span class="badge">Exercise ${idx + 1}</span> ${inline(ex.title || 'Your turn')}`));
    const body = el('div', { class: 'card-body' });
    body.appendChild(renderMarkdown(ex.task));
    const storeKey = `code.${key}.${idx}`;
    const verdict = el('div', { class: 'verdict' });
    const hint = el('div', { class: 'hint' });
    if (ex.hint) hint.appendChild(renderMarkdown('**Hint:** ' + ex.hint));
    const hintBtn = el('button', { class: 'btn btn-sm btn-ghost', type: 'button' }, 'Hint');
    const solBtn = el('button', { class: 'btn btn-sm btn-ghost', type: 'button' }, 'Solution');
    hintBtn.onclick = () => hint.classList.toggle('show');
    const passedKey = `ex.${key}.${idx}`;
    const tryit = makeTryIt(store.get(storeKey, ex.starter), { title: 'Exercise editor', ...(ex.request || {}) }, {
      buttons: [ex.hint ? hintBtn : null, ex.solution ? solBtn : null].filter(Boolean),
      resetTo: () => ex.starter,
      onChange: (v) => store.set(storeKey, v),
      onResult: (r, code) => {
        const problems = checkExercise(ex, r, code);
        if (!problems.length) {
          verdict.className = 'verdict ok';
          verdict.innerHTML = '✔ Correct — well done!';
          store.set(passedKey, true);
          maybeAutoComplete(key);
        } else {
          verdict.className = 'verdict bad';
          verdict.innerHTML = '✘ Not quite yet.' + `<span class="detail">${esc(problems.join('\n\n'))}</span>`;
        }
      },
    });
    tryit.querySelector('.btn:not(.btn-ghost)').textContent = '▶ Run & check';
    solBtn.onclick = () => {
      if (confirm('Replace your code with the solution?')) { tryit.editor.value = ex.solution; store.set(storeKey, ex.solution); }
    };
    body.appendChild(tryit);
    body.appendChild(hint);
    body.appendChild(verdict);
    if (store.get(passedKey, false)) { verdict.className = 'verdict ok'; verdict.textContent = '✔ You solved this one before.'; }
    card.appendChild(body);
    return card;
  }

  function maybeAutoComplete(key) {
    const { lesson } = byKey[key];
    const allEx = (lesson.exercises || []).every((_, i) => store.get(`ex.${key}.${i}`, false));
    if (allEx && !done.has(key)) { markDone(key); updateCompleteRow(key); }
  }

  function makeQuiz(questions, key) {
    const card = el('section', { class: 'card' });
    card.appendChild(el('div', { class: 'card-head' }, '<span class="badge quiz">Quiz</span> Check your understanding'));
    const body = el('div', { class: 'card-body' });
    questions.forEach((q, qi) => {
      body.appendChild(el('div', { class: 'quiz-q' }, `${qi + 1}. ${inline(q.q)}`));
      const opts = el('div', { class: 'quiz-opts' });
      const why = el('p', { class: 'quiz-why' }, inline(q.why || ''));
      q.options.forEach((o, oi) => {
        const b = el('button', { class: 'quiz-opt', type: 'button' }, inline(o));
        b.onclick = () => {
          [...opts.children].forEach((c) => c.classList.remove('right', 'wrong'));
          b.classList.add(oi === q.answer ? 'right' : 'wrong');
          if (oi !== q.answer) opts.children[q.answer].classList.add('right');
          why.classList.add('show');
        };
        opts.appendChild(b);
      });
      body.append(opts, why);
    });
    card.appendChild(body);
    return card;
  }

  // ------------------------------------------------------------------
  // Pages
  // ------------------------------------------------------------------
  const main = $('#main');

  function renderSidebar() {
    const nav = $('#sidebar');
    const current = location.hash.slice(2);
    const openState = store.get('open', {});
    nav.innerHTML = '';
    let lastLevel = '';
    MODULES.forEach((m, mi) => {
      if (m.level !== lastLevel) { nav.appendChild(el('div', { class: 'level-label' }, esc(m.level === 'Project' ? 'Capstone project' : m.level))); lastLevel = m.level; }
      const isCurrent = current.startsWith(m.id + '/');
      const box = el('div', { class: 'mod' + (openState[m.id] ?? isCurrent ? ' open' : '') });
      const doneCount = m.lessons.filter((l) => done.has(`${m.id}/${l.id}`)).length;
      const head = el('button', { class: 'mod-head', type: 'button' },
        `<span class="chev">▶</span><span class="num">${String(mi + 1).padStart(2, '0')}</span><span>${esc(m.title)}</span><span class="count">${doneCount}/${m.lessons.length}</span>`);
      head.onclick = () => { box.classList.toggle('open'); openState[m.id] = box.classList.contains('open'); store.set('open', openState); };
      const ul = el('ul', { class: 'mod-lessons' });
      m.lessons.forEach((l) => {
        const key = `${m.id}/${l.id}`;
        const li = el('li', { class: done.has(key) ? 'done' : '' });
        li.appendChild(el('a', { href: `#/${key}`, class: key === current ? 'current' : '' }, `<span class="tick">${done.has(key) ? '✔' : '○'}</span><span>${esc(l.title)}</span>`));
        ul.appendChild(li);
      });
      box.append(head, ul);
      nav.appendChild(box);
    });
    const cur = nav.querySelector('a.current');
    if (cur && !nav.dataset.scrolled) { cur.scrollIntoView({ block: 'center' }); nav.dataset.scrolled = '1'; }
  }

  function renderHome() {
    const c = el('div', { class: 'content' });
    const next = LESSONS.find((x) => !done.has(x.key)) || LESSONS[0];
    const exCount = LESSONS.reduce((n, x) => n + (x.lesson.exercises || []).length, 0);
    const quizCount = LESSONS.reduce((n, x) => n + (x.lesson.quiz || []).length, 0);
    const tryCount = LESSONS.reduce((n, x) => n + ((x.lesson.body || '').match(/^```php[^\n]*\brun\b/gm) || []).length, 0);
    c.innerHTML = `
      <section class="hero">
        <h1>Learn PHP — from your first <code style="background:rgba(255,255,255,.18);border:0;color:#fff">echo</code> to production architecture</h1>
        <p>Every lesson has live editors that run real PHP ${esc(window.PHP_VERSION || '8.4')} on your computer. Change the code, press <b>Ctrl+Enter</b>, and see the result. The advanced modules use the KPI360 (kpiv2) project as a real-world reference.</p>
        <a class="btn" href="#/${next.key}">${done.size ? 'Continue' : 'Start'}: ${esc(next.lesson.title)} →</a>
        <a class="btn btn-ghost" href="#/playground">Open the playground</a>
        <div class="hero-stats">
          <div><b>${MODULES.length}</b><span>modules</span></div>
          <div><b>${LESSONS.length}</b><span>lessons</span></div>
          <div><b>${tryCount}</b><span>try-it editors</span></div>
          <div><b>${exCount}</b><span>auto-checked exercises</span></div>
          <div><b>${quizCount}</b><span>quiz questions</span></div>
        </div>
      </section>`;
    LEVELS.forEach((lv) => {
      const mods = MODULES.filter((m) => m.level === lv);
      if (!mods.length) return;
      c.appendChild(el('div', { class: 'section-title' }, esc(lv === 'Project' ? 'Capstone project' : lv)));
      const grid = el('div', { class: 'grid' });
      mods.forEach((m) => {
        const mi = MODULES.indexOf(m);
        const d = m.lessons.filter((l) => done.has(`${m.id}/${l.id}`)).length;
        const pct = Math.round((d / m.lessons.length) * 100);
        grid.appendChild(el('a', { class: 'mod-card', href: `#/${m.id}/${m.lessons[0].id}` },
          `<h3>${String(mi + 1).padStart(2, '0')} · ${esc(m.title)}</h3><p>${esc(m.summary || '')}</p>
           <div class="bar"><div style="width:${pct}%"></div></div>
           <div class="foot"><span>${m.lessons.length} lessons</span><span>${pct}% done</span></div>`));
      });
      c.appendChild(grid);
    });
    const how = el('div', { class: 'md' });
    how.appendChild(renderMarkdown(`
## How this training works

- **Read, then run.** Every green "Try it" box is a real editor. Edit anything and press **Run** or **Ctrl+Enter**.
- **Exercises check themselves.** Your output is compared with what was asked; passing every exercise in a lesson marks it complete.
- **Your progress and exercise code are saved** in this browser (localStorage).
- **Web lessons simulate requests.** Editors with a "Simulated request" bar let you set the method, query string, POST body and cookies.
- **The sandbox** gives each run its own folder with sample files (\`notes.txt\`, \`kpi.csv\`, \`users.json\`, \`config.php\`, \`helpers.php\`, \`greet.php\`), a 5 second limit and no access to the rest of your disk.

:::kpi About the reference project
KPI360 (kpiv2) is a plain PHP 8.4 application — no framework — with a front controller, a small router, repositories over SQL Server, CSRF protection, strict input validation, enums and unit tests. Look for the green **In the KPI360 project** boxes: they show how each topic is used in real, production code.
:::`));
    c.appendChild(how);
    return c;
  }

  let completeRowRef = null;
  function updateCompleteRow(key) {
    if (!completeRowRef) return;
    const { btn, status } = completeRowRef;
    const isDone = done.has(key);
    btn.textContent = isDone ? '✔ Completed' : 'Mark lesson as complete';
    btn.className = 'btn ' + (isDone ? 'btn-ok' : '');
    status.textContent = isDone ? 'Nice work. Click again to unmark.' : (byKey[key].lesson.exercises || []).length ? 'Or pass every exercise to complete it automatically.' : '';
  }

  function renderLesson(key) {
    const item = byKey[key];
    if (!item) return renderNotFound();
    const { module: m, lesson: l, mi } = item;
    const c = el('article', { class: 'content' });
    c.appendChild(el('div', { class: 'crumbs' }, `<a href="#/">Home</a> › Module ${mi + 1}: ${esc(m.title)}`));
    c.appendChild(el('h1', { class: 'lesson-title' }, inline(l.title)));
    const meta = el('div', { class: 'meta' });
    meta.appendChild(el('span', { class: `pill lv-${m.level}` }, esc(m.level)));
    if (l.minutes) meta.appendChild(el('span', { class: 'pill' }, `≈ ${l.minutes} min`));
    if ((l.exercises || []).length) meta.appendChild(el('span', { class: 'pill' }, `${l.exercises.length} exercise${l.exercises.length > 1 ? 's' : ''}`));
    if (l.since) meta.appendChild(el('span', { class: 'pill' }, `PHP ${esc(l.since)}+`));
    c.appendChild(meta);
    const md = el('div', { class: 'md' });
    md.appendChild(renderMarkdown(l.body || ''));
    c.appendChild(md);
    (l.exercises || []).forEach((ex, i) => c.appendChild(makeExercise(ex, key, i)));
    if ((l.quiz || []).length) c.appendChild(makeQuiz(l.quiz, key));

    const row = el('div', { class: 'complete-row' });
    const btn = el('button', { type: 'button', class: 'btn' });
    const status = el('span', { class: 'status' });
    btn.onclick = () => { markDone(key, !done.has(key)); updateCompleteRow(key); };
    row.append(btn, status);
    c.appendChild(row);
    completeRowRef = { btn, status };

    const idx = LESSONS.indexOf(item);
    const nav = el('nav', { class: 'lesson-nav' });
    const prev = LESSONS[idx - 1], next = LESSONS[idx + 1];
    if (prev) nav.appendChild(el('a', { href: `#/${prev.key}` }, `<small>← Previous</small>${esc(prev.lesson.title)}`));
    if (next) nav.appendChild(el('a', { href: `#/${next.key}`, class: 'next' }, `<small>Next →</small>${esc(next.lesson.title)}`));
    c.appendChild(nav);
    document.title = `${l.title} — PHP Training`;
    setTimeout(() => updateCompleteRow(key));
    return c;
  }

  function renderPlayground() {
    const c = el('div', { class: 'content' });
    c.appendChild(el('h1', { class: 'lesson-title' }, 'Playground'));
    const md = el('div', { class: 'md' });
    md.appendChild(renderMarkdown('A free editor for your own experiments. Your code is saved in this browser. The sample files `notes.txt`, `kpi.csv`, `users.json`, `config.php`, `helpers.php` and `greet.php` are in the working folder of every run.'));
    c.appendChild(md);
    const start = `<?php
declare(strict_types=1);

$name = $_GET['name'] ?? 'world';
echo "Hello, {$name}!\\n";

$kpis = array_map('str_getcsv', file('kpi.csv', FILE_IGNORE_NEW_LINES));
print_r(array_column(array_slice($kpis, 1), 1, 0));
`;
    const t = makeTryIt(store.get('playground', start), { title: 'Playground', request: true, get: 'name=PHP' }, {
      onChange: (v) => store.set('playground', v),
      resetTo: () => start,
    });
    t.editor.minLines = 22;
    t.editor.sync();
    c.appendChild(t);
    document.title = 'Playground — PHP Training';
    return c;
  }

  function renderCheatsheet() {
    const c = el('div', { class: 'content' });
    c.appendChild(el('h1', { class: 'lesson-title' }, 'PHP cheat sheet'));
    const grid = el('div', { class: 'cheat' });
    (window.CHEATSHEET || []).forEach((s) => {
      const card = el('section', { class: 'card' });
      card.appendChild(el('div', { class: 'card-head' }, esc(s.title)));
      const pre = el('pre', { class: 'static' });
      pre.innerHTML = `<code>${highlight(s.code, 'php')}</code>`;
      card.appendChild(pre);
      grid.appendChild(card);
    });
    c.appendChild(grid);
    document.title = 'Cheat sheet — PHP Training';
    return c;
  }

  function renderNotFound() {
    return el('div', { class: 'content' }, '<h1 class="lesson-title">Not found</h1><p><a href="#/">Back to the start</a></p>');
  }

  function route() {
    const h = location.hash.replace(/^#\/?/, '');
    completeRowRef = null;
    let page;
    if (!h) { page = renderHome(); document.title = 'PHP from Zero to Advanced — Interactive Training'; }
    else if (h === 'playground') page = renderPlayground();
    else if (h === 'cheatsheet') page = renderCheatsheet();
    else page = renderLesson(h);
    main.innerHTML = '';
    main.appendChild(page);
    window.scrollTo(0, 0);
    document.body.classList.remove('menu-open');
    delete $('#sidebar').dataset.scrolled;
    renderSidebar();
    if (h && byKey[h]) store.set('last', h);
  }

  // ------------------------------------------------------------------
  // Search
  // ------------------------------------------------------------------
  const search = $('#search');
  const results = $('#searchResults');
  const plain = (s) => (s || '').replace(/```[\s\S]*?```/g, ' ').replace(/[#*`|:>\[\]()]/g, ' ').toLowerCase();
  const INDEX = LESSONS.map((x) => ({ ...x, title: x.lesson.title.toLowerCase(), text: plain(x.lesson.body) + ' ' + (x.lesson.body || '').toLowerCase() }));
  search.addEventListener('input', () => {
    const q = search.value.trim().toLowerCase();
    if (q.length < 2) { results.hidden = true; return; }
    const terms = q.split(/\s+/);
    const hits = INDEX.map((x) => {
      let score = 0;
      for (const t of terms) {
        if (x.title.includes(t)) score += 10;
        const n = x.text.split(t).length - 1;
        if (!n) return null;
        score += Math.min(n, 8);
      }
      return { x, score };
    }).filter(Boolean).sort((a, b) => b.score - a.score).slice(0, 12);
    results.innerHTML = hits.length
      ? hits.map(({ x }) => `<a href="#/${x.key}">${esc(x.lesson.title)}<small>${esc(x.module.title)}</small></a>`).join('')
      : '<a>No lessons match.</a>';
    results.hidden = false;
  });
  search.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') { const a = results.querySelector('a[href]'); if (a) { location.hash = a.getAttribute('href'); results.hidden = true; search.blur(); } }
    if (e.key === 'Escape') { results.hidden = true; search.blur(); }
  });
  results.addEventListener('click', () => { results.hidden = true; search.value = ''; });
  document.addEventListener('click', (e) => { if (!e.target.closest('.search')) results.hidden = true; });
  document.addEventListener('keydown', (e) => {
    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(document.activeElement.tagName)) { e.preventDefault(); search.focus(); }
  });

  // ------------------------------------------------------------------
  // Export / import / reset progress
  // ------------------------------------------------------------------
  const PREFIX = 'phptrain.';
  const toast = (msg, bad = false) => {
    const t = el('div', { class: 'toast' + (bad ? ' bad' : ''), role: 'status' }, esc(msg));
    document.body.appendChild(t);
    setTimeout(() => t.remove(), 4000);
  };
  const ownKeys = () => Object.keys(localStorage).filter((k) => k.startsWith(PREFIX));
  const menu = $('#progressMenu');
  const progressBtn = $('#progressBtn');
  const closeMenu = () => { menu.hidden = true; progressBtn.setAttribute('aria-expanded', 'false'); };
  progressBtn.onclick = (e) => {
    e.stopPropagation();
    menu.hidden = !menu.hidden;
    progressBtn.setAttribute('aria-expanded', String(!menu.hidden));
  };
  document.addEventListener('click', (e) => { if (!e.target.closest('.menu-wrap')) closeMenu(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeMenu(); });

  $('#exportBtn').onclick = () => {
    closeMenu();
    const data = {};
    for (const k of ownKeys()) data[k.slice(PREFIX.length)] = localStorage.getItem(k);
    const completed = (() => { try { return JSON.parse(data.done || '[]').filter((key) => byKey[key]).length; } catch { return 0; } })();
    const file = {
      app: 'php-training',
      version: 1,
      exportedAt: new Date().toISOString(),
      summary: { lessonsCompleted: completed, lessonsTotal: LESSONS.length },
      data,
    };
    const blob = new Blob([JSON.stringify(file, null, 2)], { type: 'application/json' });
    const a = el('a', { href: URL.createObjectURL(blob), download: `php-training-progress-${new Date().toISOString().slice(0, 10)}.json` });
    document.body.appendChild(a);
    a.click();
    setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
    toast(`Exported ${completed} completed lesson(s) and your saved code.`);
  };

  $('#importBtn').onclick = () => { closeMenu(); $('#importFile').value = ''; $('#importFile').click(); };
  $('#importFile').onchange = async (e) => {
    const f = e.target.files[0];
    if (!f) return;
    let file;
    try {
      if (f.size > 5 * 1024 * 1024) throw new Error('File is larger than 5 MB.');
      file = JSON.parse(await f.text());
      if (file?.app !== 'php-training' || typeof file.data !== 'object' || file.data === null || Array.isArray(file.data)) {
        throw new Error('This is not a PHP Training progress file.');
      }
    } catch (err) {
      toast('Import failed: ' + err.message, true);
      return;
    }
    // Only plain string values with simple key names are accepted.
    const entries = Object.entries(file.data).filter(([k, v]) => typeof v === 'string' && /^[\w.\/-]{1,200}$/.test(k));
    const incomingDone = (() => { try { return JSON.parse(file.data.done || '[]'); } catch { return []; } })();
    const valid = incomingDone.filter((key) => byKey[key]);
    const replace = confirm(
      `Import progress exported ${file.exportedAt ? new Date(file.exportedAt).toLocaleString() : ''}?\n\n` +
      `It has ${valid.length} completed lesson(s).\n\n` +
      `OK = REPLACE the progress in this browser\nCancel = choose merge instead`
    );
    if (!replace && !confirm('Merge it with the progress in this browser? (completed lessons are combined; your current code is kept where both have some)')) {
      return;
    }
    if (replace) ownKeys().filter((k) => k !== PREFIX + 'theme').forEach((k) => localStorage.removeItem(k));
    for (const [k, v] of entries) {
      if (k === 'done') continue;
      if (!replace && localStorage.getItem(PREFIX + k) !== null) continue;
      try { localStorage.setItem(PREFIX + k, v); } catch { /* storage full */ }
    }
    done = new Set(replace ? valid : [...done, ...valid]);
    store.set('done', [...done]);
    if (file.data.theme) document.documentElement.dataset.theme = localStorage.getItem(PREFIX + 'theme') || document.documentElement.dataset.theme;
    renderProgress();
    route();
    toast(`Imported: ${done.size} of ${LESSONS.length} lessons now completed.`);
  };

  $('#resetBtn').onclick = () => {
    closeMenu();
    if (!confirm('Reset ALL progress in this browser?\n\nCompleted lessons, solved exercises and your saved code will be deleted. Export first if you may want them back.')) return;
    ownKeys().filter((k) => k !== PREFIX + 'theme').forEach((k) => localStorage.removeItem(k));
    done = new Set();
    renderProgress();
    route();
    toast('Progress reset.');
  };

  $('#themeBtn').onclick = () => {
    const t = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';
    document.documentElement.dataset.theme = t;
    localStorage.setItem('phptrain.theme', t);
  };
  $('#menuBtn').onclick = () => document.body.classList.toggle('menu-open');

  window.addEventListener('hashchange', route);
  renderProgress();
  route();
})();
