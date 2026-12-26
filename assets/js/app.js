// ConnectPro — Main App JS
const APP = (() => {
  let currentPage = 'feed';
  let feedOffset  = 0;
  let activeConvUserId = null;
  let selectedJobId    = null;
  let rp_timers = {};
  let searchTimer = null;
  let latestPostId  = 0;
  let feedPollTimer = null;
  let engagementPollTimer = null;
  const BASE = BASE_URL || '';

  // Track visible posts for engagement polling
  let visiblePostIds = new Set();

  // ═══════════════ UTILS ═══════════════
  function api(endpoint, opts = {}) {
    const url = `${BASE}/api/${endpoint}`;
    return fetch(url, { credentials: 'same-origin', ...opts })
      .then(r => r.ok ? r.json() : r.json().then(e => { throw new Error(e.error || 'Error'); }));
  }
  function post(endpoint, data = {}) {
    const fd = data instanceof FormData ? data : (() => {
      const f = new FormData();
      Object.entries(data).forEach(([k,v]) => f.append(k, v));
      return f;
    })();
    return api(endpoint, { method: 'POST', body: fd });
  }

  function toast(msg, duration = 2600) {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('show');
    setTimeout(() => el.classList.remove('show'), duration);
  }

  function closeDrops() {
    document.querySelectorAll('.pdrop,.ndrop').forEach(el => el.classList.remove('open'));
    document.querySelectorAll('.post-menu').forEach(el => el.classList.remove('open'));
  }
  document.addEventListener('click', e => {
    if (!e.target.closest('#tav-wrap')) document.getElementById('pdrop')?.classList.remove('open');
    if (!e.target.closest('#nb-notif')) document.getElementById('ndrop')?.classList.remove('open');
    if (!e.target.closest('.pmb') && !e.target.closest('.post-menu')) document.querySelectorAll('.post-menu').forEach(el => el.classList.remove('open'));
  });

  function avi(user, size = 42, cls = '') {
    const ini = (user.first_name?.charAt(0) || user.ini?.charAt(0) || '?').toUpperCase() +
                (user.last_name?.charAt(0) || (user.ini?.charAt(1)) || '').toUpperCase();
    const col = user.avatar_color || '#00B4A0';
    const fs = Math.round(size * 0.36);
    if (user.avatar) {
      return `<div style="width:${size}px;height:${size}px;border-radius:50%;overflow:hidden;flex-shrink:0;${cls}"><img src="${BASE}/uploads/avatars/${user.avatar}" style="width:100%;height:100%;object-fit:cover"></div>`;
    }
    return `<div style="width:${size}px;height:${size}px;border-radius:50%;background:${col};color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:${fs}px;flex-shrink:0;${cls}">${ini}</div>`;
  }

  function fmtCount(n) { n=+n; if(n>=1e6) return (n/1e6).toFixed(1)+'M'; if(n>=1e3) return (n/1e3).toFixed(1)+'K'; return String(n); }

  function setActive(page) {
    document.querySelectorAll('.nb,.lni').forEach(el => el.classList.remove('active'));
    document.getElementById('nb-' + page)?.classList.add('active');
    document.getElementById('lni-' + page)?.classList.add('active');
    document.getElementById('rsb').style.display = ['messaging','jobs'].includes(page) ? 'none' : '';
    document.getElementById('snav-mobile')?.classList.remove('open');
  }

  // ═══════════════ NAVIGATION ═══════════════
  function nav(page, extra) {
    currentPage = page;
    if (page !== 'messaging') stopMsgPoll();
    if (page === 'feed') {
      startFeedPoll();
      startEngagementPoll();
    } else {
      stopFeedPoll();
      stopEngagementPoll();
    }
    closeDrops();
    setActive(page);
    const mc = document.getElementById('mc');
    const renderers = { feed: renderFeed, profile: renderProfile, jobs: renderJobs, 'recent-jobs': renderRecentJobs, network: renderNetwork, messaging: renderMessaging, settings: renderSettings };
    (renderers[page] || (() => {}))(mc, extra);
  }

  // ═══════════════ DROPDOWNS ═══════════════
  function toggleProfile() {
    const d = document.getElementById('pdrop');
    const was = d.classList.contains('open');
    closeDrops();
    if (!was) d.classList.add('open');
  }

  function toggleNotifs() {
    const d = document.getElementById('ndrop');
    const was = d.classList.contains('open');
    closeDrops();
    if (was) return;
    d.classList.add('open');
    d.innerHTML = '<div class="nd-hd">Notifications<span onclick="APP.markNotifsRead()">Mark all read</span></div><div class="spin"></div>';
    api('messaging.php?action=notifications').then(data => {
      d.querySelector('.spin')?.remove();
      if (!data.notifications.length) { d.innerHTML += '<div style="padding:20px;text-align:center;color:var(--text3);font-size:.83rem">No notifications</div>'; return; }
      data.notifications.forEach(n => {
        const div = document.createElement('div');
        div.className = 'ni' + (n.is_read ? '' : ' unread');
        div.innerHTML = `${!n.is_read ? '<div class="ni-dot"></div>' : '<div style="width:7px;flex-shrink:0"></div>'}
          <div><div class="ni-txt">${n.message}</div><div class="ni-t">${n.time_ago}</div></div>`;
        d.appendChild(div);
      });
      document.getElementById('notif-badge').style.display = 'none';
    }).catch(() => {});
  }

  function markNotifsRead() {
    post('messaging.php', { action: 'mark_read' });
    document.getElementById('notif-badge').style.display = 'none';
    document.querySelectorAll('.ni.unread').forEach(el => { el.classList.remove('unread'); el.querySelector('.ni-dot')?.remove(); });
    toast('All notifications marked as read');
  }

  // ═══════════════ SEARCH ═══════════════
  function search(v) {
    clearTimeout(searchTimer);
    const d = document.getElementById('sdrop');
    if (!v.trim()) { d.classList.remove('open'); return; }
    searchTimer = setTimeout(() => {
      api(`users.php?action=search&q=${encodeURIComponent(v)}&type=people`).then(data => {
        if (!data.results.length) { d.classList.remove('open'); return; }
        d.innerHTML = data.results.map(u => `
          <div class="sres" onclick="APP.nav('profile',${u.id})">
            ${avi(u, 34)}
            <div><div style="font-size:.83rem;font-weight:600">${u.first_name} ${u.last_name}</div>
            <div style="font-size:.71rem;color:var(--text3)">${(u.headline||'').split('|')[0].trim()}</div></div>
          </div>`).join('');
        d.classList.add('open');
      }).catch(() => d.classList.remove('open'));
    }, 280);
  }
  document.addEventListener('click', e => { if (!e.target.closest('.srch')) document.getElementById('sdrop').classList.remove('open'); });

  // ═══════════════ FEED ═══════════════
  function renderFeed(mc) {
    feedOffset = 0;
    mc.innerHTML = `<div class="fcol" id="fcol">
      <div class="card">
        <div class="crow">
          ${avi(ME, 40)}
          <input class="cin" type="text" placeholder="What do you want to talk about?" onclick="APP.openPM()" readonly>
        </div>
        <div class="cacts">
          <div class="cact" onclick="APP.openPM()"><svg width="15" height="15" style="color:#0A66C2"><use href="#ico-photo"/></svg><span style="color:#0A66C2">Photo</span></div>
          <div class="cact" onclick="APP.openPM()"><svg width="15" height="15" style="color:#FC9400"><use href="#ico-photo"/></svg><span style="color:#FC9400">Article</span></div>
        </div>
      </div>
      <div id="posts-container"><div class="spin"></div></div>
    </div>`;
    loadFeed(false);
    loadRSB();
  }

  function loadFeed(append = false) {
    api(`posts.php?action=feed&offset=${feedOffset}`).then(data => {
      const container = document.getElementById('posts-container');
      if (!container) return;
      if (!append) { 
        container.innerHTML = '';
        visiblePostIds.clear();
      }
      else container.querySelector('.load-more')?.remove();
      
      data.posts.forEach(p => {
        container.insertAdjacentHTML('beforeend', mkPost(p));
        visiblePostIds.add(p.id);
      });
      
      if (data.has_more) {
        container.insertAdjacentHTML('beforeend', `<div class="load-more"><button onclick="APP.loadMore()">Load more posts</button></div>`);
      }
      feedOffset += data.posts.length;
      // Track newest post id for live polling
      if (!append && data.posts.length) latestPostId = data.posts[0].id;
    }).catch(() => {
      const container = document.getElementById('posts-container');
      if (container) container.innerHTML = '<div style="text-align:center;padding:30px;color:var(--text3)">Could not load posts</div>';
    });
  }

  function loadMore() { loadFeed(true); }

  function mkPost(p) {
    const isMe = p.user_id == ME.id;
    const reactions = (p.reactions || []).map(r => r.reaction).slice(0,3).join('');
    const total = fmtCount(+p.reaction_count || 0);
    const txt = p.content;
    const short = txt.length > 280 ? txt.substring(0,280) : txt;
    const trunc = txt.length > 280;
    const timeTitle = p.created_at_fmt || '';
    return `<div class="card pcard" id="p${p.id}">
      <div class="phd">
        <div style="cursor:pointer" onclick="APP.nav('profile',${p.user_id})">${avi(p, 42)}</div>
        <div class="pmeta">
          <div class="pau" onclick="APP.nav('profile',${p.user_id})">${escHtml(p.first_name)} ${escHtml(p.last_name)}</div>
          <div class="phl">${escHtml((p.headline||'').substring(0,70))}</div>
          <div class="pt" data-posted-at="${p.created_at}" title="${timeTitle}">${p.time_ago ? p.time_ago + (timeTitle ? ` <span class='pt-full'> · ${timeTitle}</span>` : '') : timeTitle}</div>
        </div>
        <div class="pmb" onclick="event.stopPropagation();togglePostMenu(${p.id})">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" opacity=".5"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
          <div class="post-menu" id="pm${p.id}">
            ${isMe
              ? `<div class="post-menu-item danger" onclick="event.stopPropagation();APP.deletePost(${p.id})">🗑️ Delete post</div>`
              : `<div class="post-menu-item" onclick="event.stopPropagation();APP.showReportModal('post',${p.id})">🚩 Report post</div>
                 <div class="post-menu-item danger" onclick="event.stopPropagation();APP.blockUser(${p.user_id},'p${p.id}')">🚫 Block ${escHtml(p.first_name)}</div>`
            }
          </div>
        </div>
      </div>
      <div class="pbody" id="pb${p.id}">
        <span id="ptxt${p.id}">${escHtml(short).replace(/\n/g,'<br>').replace(/#(\w+)/g,'<span style="color:var(--teal);cursor:pointer">#$1</span>')}</span>
        ${trunc ? `<span class="psm" id="psm${p.id}" onclick="APP.toggleTxt(${p.id})"> …see more</span>` : ''}
      </div>
      ${p.image ? `<div class="piw"><img src="${BASE}/uploads/posts/${p.image}" alt="Post image" loading="lazy"></div>` : ''}
      <div class="pst">
        <div style="display:flex;align-items:center;gap:4px">
          <span style="font-size:.92rem">${reactions}</span>
          <span id="rtot${p.id}">${total}</span>
        </div>
        <div style="cursor:pointer" onclick="APP.toggleCm(${p.id})" id="cmc${p.id}">${p.comment_count} comment${p.comment_count!=1?'s':''}</div>
      </div>
      <div class="pacts">
        <div class="pa rp-wrap ${p.my_reaction ? 'liked' : ''}" id="lb${p.id}"
             onmouseenter="APP.showRP(${p.id})" onmouseleave="APP.schedRP(${p.id})"
             onclick="APP.quickLike(${p.id})">
          <div class="rp" id="rp${p.id}" onmouseenter="APP.clearRP(${p.id})" onmouseleave="APP.hideRP(${p.id})">
            ${['👍','❤️','🎉','💡','🔥','🙌'].map(em => `<div class="rpb" onclick="APP.react(${p.id},'${em}')">${em}</div>`).join('')}
          </div>
          <svg width="15" height="15" fill="${p.my_reaction?'currentColor':'none'}" stroke="currentColor" stroke-width="2"><use href="#ico-like"/></svg>
          <span id="rlab${p.id}">${p.my_reaction || 'Like'}</span>
        </div>
        <div class="pa" onclick="APP.toggleCm(${p.id})"><svg width="15" height="15"><use href="#ico-cm"/></svg>Comment</div>
        <div class="pa repost-btn ${p.my_repost ? 'reposted' : ''}" id="repbtn${p.id}" onclick="APP.repost(${p.id})">
          <div class="repost-inner">
            <svg width="15" height="15" class="rep-ico"><use href="#ico-rep"/></svg>
            <span class="rep-label">Repost</span>
          </div>
          ${+p.repost_count > 0 ? `<span class="rep-count" id="repcnt${p.id}">${fmtCount(+p.repost_count)}</span>` : `<span class="rep-count" id="repcnt${p.id}" style="display:none">0</span>`}
          ${p.my_repost ? `<span class="rep-tick" id="reptick${p.id}" title="You reposted this">✓</span>` : `<span class="rep-tick" id="reptick${p.id}" style="display:none">✓</span>`}
        </div>
        <div class="pa" onclick="APP.sharePost(${p.id})"><svg width="15" height="15"><use href="#ico-snd"/></svg>Send</div>
      </div>
      <div class="csec" id="cm${p.id}">
        <div id="cmlist${p.id}"><div class="spin"></div></div>
        <div class="cir">
          ${avi(ME, 30)}
          <div style="flex:1;position:relative">
            <input class="cminp" type="text" id="ci${p.id}" placeholder="Add a comment…" onkeydown="if(event.key==='Enter')APP.addComment(${p.id})">
            <span onclick="APP.addComment(${p.id})" style="position:absolute;right:9px;top:50%;transform:translateY(-50%);cursor:pointer;color:var(--teal)"><svg width="14" height="14"><use href="#ico-snd"/></svg></span>
          </div>
        </div>
      </div>
    </div>`;
  }

  function togglePostMenu(id) {
    event?.stopPropagation();
    const m = document.getElementById('pm'+id);
    document.querySelectorAll('.post-menu').forEach(el => { if(el.id !== 'pm'+id) el.classList.remove('open'); });
    m?.classList.toggle('open');
  }

  // ── Offline guard — prevents any action while offline ──
  function requireOnline(fn) {
    return function(...args) {
      if (!isOnline) {
        showOfflineActionModal();
        return;
      }
      return fn.apply(this, args);
    };
  }

  function showOfflineActionModal() {
    if (document.getElementById('offline-action-modal')) return;
    const d = document.createElement('div');
    d.id = 'offline-action-modal';
    d.style.cssText = 'position:fixed;inset:0;z-index:9998;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;padding:20px';
    d.innerHTML = `<div style="background:#fff;border-radius:16px;padding:28px 26px;max-width:340px;width:100%;text-align:center;box-shadow:0 20px 50px rgba(0,0,0,.25)">
      <div style="font-size:2rem;margin-bottom:10px">📶</div>
      <h3 style="margin-bottom:8px;font-size:1.1rem">You're offline</h3>
      <p style="font-size:.85rem;color:var(--text3);margin-bottom:18px">This action requires an internet connection. Please check your connection and try again.</p>
      <button onclick="document.getElementById('offline-action-modal')?.remove()" style="padding:10px 24px;background:var(--teal);color:#fff;border:none;border-radius:8px;font-size:.9rem;font-weight:600;cursor:pointer">OK</button>
    </div>`;
    d.addEventListener('click', e => { if (e.target === d) d.remove(); });
    document.body.appendChild(d);
    setTimeout(() => d.remove(), 4000);
  }

  // ── Report Modal ──
  function showReportModal(type, id) {
    closeDrops();
    document.querySelectorAll('.post-menu').forEach(el => el.classList.remove('open'));
    const d = document.createElement('div');
    d.id = 'report-modal';
    d.style.cssText = 'position:fixed;inset:0;z-index:9998;background:rgba(0,0,0,.55);display:flex;align-items:center;justify-content:center;padding:20px';
    d.innerHTML = `<div style="background:#fff;border-radius:16px;padding:26px;max-width:400px;width:100%;box-shadow:0 20px 50px rgba(0,0,0,.25)">
      <h3 style="margin-bottom:16px;font-size:1.05rem">🚩 Report ${type}</h3>
      <div style="margin-bottom:12px">
        <label style="font-size:.82rem;font-weight:600;color:var(--text2);display:block;margin-bottom:6px">Reason</label>
        <select id="report-reason" style="width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-size:.88rem;background:var(--bg)">
          <option value="spam">Spam or misleading</option>
          <option value="harassment">Harassment or bullying</option>
          <option value="fake">Fake account or impersonation</option>
          <option value="hate_speech">Hate speech</option>
          <option value="misinformation">Misinformation</option>
          <option value="other">Other</option>
        </select>
      </div>
      <div style="margin-bottom:16px">
        <label style="font-size:.82rem;font-weight:600;color:var(--text2);display:block;margin-bottom:6px">Additional details (optional)</label>
        <textarea id="report-desc" rows="3" placeholder="Describe the issue…" style="width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-size:.85rem;resize:none;font-family:var(--fb)"></textarea>
      </div>
      <div style="display:flex;gap:8px;justify-content:flex-end">
        <button onclick="document.getElementById('report-modal')?.remove()" style="padding:9px 18px;border:1.5px solid var(--border);border-radius:8px;font-size:.85rem;cursor:pointer;background:transparent">Cancel</button>
        <button onclick="APP.submitReport('${type}',${id})" style="padding:9px 18px;background:#EF4444;color:#fff;border:none;border-radius:8px;font-size:.85rem;font-weight:600;cursor:pointer">Submit Report</button>
      </div>
    </div>`;
    d.addEventListener('click', e => { if (e.target === d) d.remove(); });
    document.body.appendChild(d);
  }

  function submitReport(type, id) {
    if (!isOnline) { showOfflineActionModal(); return; }
    const reason = document.getElementById('report-reason')?.value || 'spam';
    const desc   = document.getElementById('report-desc')?.value || '';
    document.getElementById('report-modal')?.remove();
    post('report.php', { action: 'report', target_type: type, target_id: id, reason, description: desc })
      .then(d => toast('✅ ' + d.message))
      .catch(e => toast('⚠️ ' + (e.message || 'Already reported')));
  }

  function blockUser(uid, removeCardId) {
    if (!isOnline) { showOfflineActionModal(); return; }
    if (!confirm('Block this user? You won\'t see their content and they won\'t be able to connect with you.')) return;
    post('report.php', { action: 'block', user_id: uid })
      .then(d => {
        toast('🚫 ' + d.message);
        if (removeCardId) document.getElementById(removeCardId)?.remove();
      })
      .catch(e => toast(e.message));
  }

  // ── Recent Posts Module ──
  function renderRecentPosts(container) {
    if (!container) return;
    container.innerHTML = `<div class="card">
      <div class="ch">🕐 Recent Activity <span class="cl" onclick="APP.nav('feed')">See feed</span></div>
      <div id="recent-posts-list"><div class="spin"></div></div>
    </div>`;
    api('posts.php?action=recent_posts&limit=5').then(data => {
      const el = document.getElementById('recent-posts-list');
      if (!el) return;
      if (!data.posts.length) { el.innerHTML = '<div style="padding:14px;color:var(--text3);font-size:.82rem">No recent posts yet</div>'; return; }
      el.innerHTML = data.posts.map(p => `
        <div class="rp-row" onclick="APP.nav('profile',${p.user_id})" style="margin-left:9px">
          ${avi(p, 36)}
          <div class="rp-info">
            <div class="rp-name">${escHtml(p.first_name)} ${escHtml(p.last_name)}</div>
            <div class="rp-snip">${escHtml(p.snippet)}</div>
            <div class="rp-meta">
              <span title="${p.created_at_fmt}">${p.created_at_fmt}</span>
              ${p.reaction_count > 0 ? `· <span>${p.reaction_count} reactions</span>` : ''}
              ${p.comment_count  > 0 ? `· <span>${p.comment_count} comments</span>` : ''}
            </div>
          </div>
        </div>`).join('');
    }).catch(() => {});
  }

  function deletePost(id) {
    if (!isOnline) { showOfflineActionModal(); return; }
    if (!confirm('Delete this post?')) return;
    post('posts.php', { action: 'delete', post_id: id }).then(() => {
      document.getElementById('p'+id)?.remove();
      toast('Post deleted');
    }).catch(e => toast(e.message));
  }

  function toggleTxt(id) {
    const el = document.getElementById('ptxt'+id);
    const btn = document.getElementById('psm'+id);
    const post = el.dataset.full;
    if (btn.dataset.ex === '1') {
      el.innerHTML = escHtml(el.dataset.short || '').replace(/\n/g,'<br>');
      btn.textContent = ' …see more';
      btn.dataset.ex = '';
    } else {
      if (!el.dataset.full) {
        el.dataset.short = el.textContent;
        el.dataset.full  = el.textContent;
      }
      el.innerHTML = escHtml(el.dataset.full || el.textContent).replace(/\n/g,'<br>');
      btn.textContent = ' see less';
      btn.dataset.ex = '1';
    }
  }

  function toggleCm(id) {
    const sec = document.getElementById('cm'+id);
    sec.classList.toggle('open');
    if (sec.classList.contains('open')) {
      loadComments(id);
      document.getElementById('ci'+id)?.focus();
    }
  }

  function loadComments(postId) {
    const list = document.getElementById('cmlist'+postId);
    if (!list) return;
    list.innerHTML = '<div class="spin"></div>';
    api(`posts.php?action=comments&post_id=${postId}`).then(data => {
      list.innerHTML = data.comments.map(c => mkComment(c)).join('') || '<div style="padding:8px 0;font-size:.78rem;color:var(--text3)">No comments yet. Be first!</div>';
    }).catch(() => list.innerHTML = '');
  }

  function mkComment(c) {
    return `<div class="cmt" id="c${c.id}">
      ${avi(c, 30)}
      <div class="cmb">
        <div class="cmba">${c.first_name} ${c.last_name}</div>
        <div class="cmbt">${escHtml(c.content)}</div>
        <div class="cmba2">
          <span class="cma ${c.my_like?'liked':''}" id="cl${c.id}" onclick="APP.likeComment(${c.id})">${c.my_like?'Liked':'Like'}${c.likes>0?' ('+c.likes+')':''}</span>
          <span style="font-size:.68rem;color:var(--text3)">${c.time_ago}</span>
        </div>
      </div>
    </div>`;
  }

  function addComment(postId) {
    const inp = document.getElementById('ci'+postId);
    const txt = (inp?.value || '').trim();
    if (!txt) return;
    inp.value = '';
    inp.disabled = true;
    post('posts.php', { action: 'comment', post_id: postId, content: txt })
      .then(data => {
        const list = document.getElementById('cmlist'+postId);
        if (list) {
          const fakeComment = { id: data.comment_id, first_name: ME.first_name, last_name: ME.last_name, avatar: ME.avatar, avatar_color: ME.avatar_color, content: txt, time_ago: '', likes: 0, my_like: null };
          list.insertAdjacentHTML('beforeend', mkComment(fakeComment));
        }
        const cmc = document.getElementById('cmc'+postId);
        if (cmc) {
          const cur = parseInt(cmc.textContent) || 0;
          cmc.textContent = (cur+1) + ' comment' + (cur+1!==1?'s':'');
        }
        toast('Comment posted ✓');
      })
      .catch(e => { toast(e.message); inp.value = txt; })
      .finally(() => inp.disabled = false);
  }

  function likeComment(cid) {
    post('posts.php', { action: 'like_comment', comment_id: cid }).then(data => {
      const el = document.getElementById('cl'+cid);
      if (el) { el.classList.toggle('liked', data.liked); el.textContent = data.liked ? 'Liked' : 'Like'; }
    });
  }

  // Reactions
  function showRP(id) { clearTimeout(rp_timers[id]); document.getElementById('rp'+id)?.classList.add('open'); }
  function schedRP(id) { rp_timers[id] = setTimeout(() => hideRP(id), 300); }
  function hideRP(id)  { document.getElementById('rp'+id)?.classList.remove('open'); }
  function clearRP(id) { clearTimeout(rp_timers[id]); }

  function quickLike(id) {
    hideRP(id);
    const lb = document.getElementById('lb'+id);
    const already = lb?.classList.contains('liked');
    react(id, already ? null : '👍');
  }

  function react(postId, emoji) {
    hideRP(postId);
    post('posts.php', { action: 'react', post_id: postId, reaction: emoji || '👍' })
      .then(data => {
        const lb = document.getElementById('lb'+postId);
        if (lb) {
          lb.classList.toggle('liked', data.reacted);
          lb.querySelector('svg')?.setAttribute('fill', data.reacted ? 'currentColor' : 'none');
          const rlab = document.getElementById('rlab'+postId);
          if (rlab) rlab.textContent = data.reacted ? emoji : 'Like';
        }
        const tot = document.getElementById('rtot'+postId);
        if (tot) tot.textContent = fmtCount(data.total);
      })
      .catch(e => toast(e.message));
  }

  function repost(id) {
    if (!isOnline) { showOfflineActionModal(); return; }
    const btn   = document.getElementById('repbtn' + id);
    const cnt   = document.getElementById('repcnt' + id);
    const tick  = document.getElementById('reptick' + id);
    const wasOn = btn?.classList.contains('reposted');

    // Optimistic UI update immediately
    if (btn) {
      btn.classList.toggle('reposted', !wasOn);
      // Animate the button
      btn.style.transform = 'scale(0.88)';
      setTimeout(() => btn.style.transform = '', 180);
    }
    if (tick) {
      tick.style.display = wasOn ? 'none' : 'inline';
    }
    if (cnt) {
      const cur = parseInt(cnt.dataset.val || cnt.textContent) || 0;
      const next = wasOn ? Math.max(0, cur - 1) : cur + 1;
      cnt.dataset.val = next;
      cnt.textContent = next > 0 ? fmtCount(next) : '0';
      cnt.style.display = next > 0 ? 'inline' : 'none';
      // Pop animation
      cnt.style.transform = 'scale(1.35)';
      setTimeout(() => cnt.style.transform = '', 200);
    }

    post('posts.php', { action: 'repost', post_id: id })
      .then(data => {
        // Sync with server's real count
        if (cnt) {
          cnt.dataset.val = data.count;
          cnt.textContent = data.count > 0 ? fmtCount(data.count) : '0';
          cnt.style.display = data.count > 0 ? 'inline' : 'none';
        }
        if (btn)  btn.classList.toggle('reposted', data.reposted);
        if (tick) tick.style.display = data.reposted ? 'inline' : 'none';
        toast(data.reposted ? '🔁 Reposted to your network' : 'Repost removed');
      })
      .catch(e => {
        // Rollback on error
        if (btn)  btn.classList.toggle('reposted', wasOn);
        if (tick) tick.style.display = wasOn ? 'inline' : 'none';
        toast(e.message || 'Failed to repost');
      });
  }
  function sharePost(id) {
    const url  = window.location.origin + (BASE || '') + '/app.php?post=' + id;
    const text = 'Check this out on ConnectPro!';
    // Use native share sheet on mobile / supported browsers
    if (navigator.share) {
      navigator.share({ title: 'ConnectPro', text, url })
        .catch(() => {}); // user cancelled — silently ignore
    } else {
      // Fallback: show a small share modal with options
      document.getElementById('share-modal')?.remove();
      const d = document.createElement('div');
      d.id = 'share-modal';
      d.style.cssText = 'position:fixed;inset:0;z-index:9998;background:rgba(0,0,0,.5);display:flex;align-items:flex-end;justify-content:center;padding:20px';
      d.innerHTML = `<div style="background:#fff;border-radius:16px 16px 16px 16px;padding:24px;width:100%;max-width:420px;box-shadow:0 -4px 30px rgba(0,0,0,.15)">
        <div style="font-weight:700;font-size:1rem;margin-bottom:18px;color:var(--navy)">Share post</div>
        <div style="display:flex;flex-direction:column;gap:10px">
          <a href="https://wa.me/?text=${encodeURIComponent(text+' '+url)}" target="_blank" style="display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--border);border-radius:10px;text-decoration:none;color:var(--text)">
            <span style="font-size:1.4rem">💬</span><span style="font-weight:600;font-size:.9rem">Share on WhatsApp</span>
          </a>
          <a href="https://twitter.com/intent/tweet?text=${encodeURIComponent(text)}&url=${encodeURIComponent(url)}" target="_blank" style="display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--border);border-radius:10px;text-decoration:none;color:var(--text)">
            <span style="font-size:1.4rem">🐦</span><span style="font-weight:600;font-size:.9rem">Share on Twitter / X</span>
          </a>
          <a href="mailto:?subject=${encodeURIComponent('Check this on ConnectPro')}&body=${encodeURIComponent(text+'\n'+url)}" style="display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--border);border-radius:10px;text-decoration:none;color:var(--text)">
            <span style="font-size:1.4rem">✉️</span><span style="font-weight:600;font-size:.9rem">Share via Email</span>
          </a>
          <div onclick="navigator.clipboard?.writeText('${url}').then(()=>toast('Link copied ✓'));document.getElementById('share-modal')?.remove()" style="display:flex;align-items:center;gap:12px;padding:12px;border:1px solid var(--border);border-radius:10px;cursor:pointer">
            <span style="font-size:1.4rem">🔗</span><span style="font-weight:600;font-size:.9rem">Copy link</span>
          </div>
        </div>
        <button onclick="document.getElementById('share-modal')?.remove()" style="margin-top:16px;width:100%;padding:11px;border:none;border-radius:10px;background:var(--bg);font-size:.9rem;font-weight:600;cursor:pointer;color:var(--text2)">Cancel</button>
      </div>`;
      d.addEventListener('click', e => { if (e.target === d) d.remove(); });
      document.body.appendChild(d);
    }
  }

  // ═══════════════ POST MODAL ═══════════════
  function openPM() {
    document.getElementById('pmod').classList.add('open');
    document.getElementById('pta').focus();
    document.getElementById('psub').disabled = true;
  }
  function closePM() {
    document.getElementById('pmod').classList.remove('open');
    document.getElementById('pta').value = '';
    document.getElementById('pm-img-preview').style.display = 'none';
    document.getElementById('pm-file').value = '';
    document.getElementById('psub').disabled = true;
  }
  function addEmoji() {
    const ta = document.getElementById('pta');
    const ems = ['🚀','💡','🔥','✨','👏','💪','🎉','🙏','😊','💯'];
    ta.value += ems[Math.floor(Math.random()*ems.length)];
    document.getElementById('psub').disabled = ta.value.trim().length === 0;
    ta.focus();
  }
  function previewPostImg(input) {
    const file = input.files[0];
    if (!file) return;
    const preview = document.getElementById('pm-img-preview');
    const img = document.getElementById('pm-img');
    img.src = URL.createObjectURL(file);
    preview.style.display = 'block';
  }
  function removePostImg() {
    document.getElementById('pm-img-preview').style.display = 'none';
    document.getElementById('pm-file').value = '';
    document.getElementById('pm-img').src = '';
  }
  function submitPost() {
    const content = document.getElementById('pta').value.trim();
    if (!content) return;
    const vis   = document.getElementById('post-vis').value;
    const file  = document.getElementById('pm-file').files[0];
    const fd    = new FormData();
    fd.append('action', 'create');
    fd.append('content', content);
    fd.append('visibility', vis);
    if (file) fd.append('image', file);
    const btn = document.getElementById('psub');
    btn.disabled = true; btn.textContent = 'Posting…';
    post('posts.php', fd).then(data => {
      closePM();
      const container = document.getElementById('posts-container');
      if (container) {
        container.insertAdjacentHTML('afterbegin', mkPost(data.post));
        const el = document.getElementById('p' + data.post.id);
        el?.classList.add('new');
        setTimeout(() => el?.classList.remove('new'), 2000);
      }
      // Update latestPostId so live poll doesn't re-show this post
      if (data.post && data.post.id) latestPostId = Math.max(latestPostId, data.post.id);
      toast('✅ Post shared with your network');
      btn.disabled = false; btn.textContent = 'Post';
    }).catch(e => {
      toast(e.message || 'Failed to post');
      btn.disabled = false; btn.textContent = 'Post';
    });
  }

  // ═══════════════ RIGHT SIDEBAR ═══════════════
  function loadRSB() {
    const rsb = document.getElementById('rsb');
    if (!rsb || rsb.style.display === 'none') return;
    rsb.innerHTML = `<div class="card"><div class="ch">People you may know <span class="cl" onclick="APP.nav('network')">See all</span></div><div class="cb" id="rsb-people"><div class="spin"></div></div></div>
      <div id="rsb-recent"></div>
      <div class="card"><div class="ch">Trending</div><div class="cb"><ul id="rsb-trends" style="list-style:none"></ul></div></div>`;
    api('users.php?action=suggestions&limit=4').then(data => {
      const el = document.getElementById('rsb-people');
      if (!el) return;
      el.innerHTML = data.users.slice(0,4).map(u => `
        <div class="prow">
          ${avi(u, 38)}
          <div class="pinfo">
            <div class="pname" onclick="APP.nav('profile',${u.id})">${escHtml(u.first_name)} ${escHtml(u.last_name)}</div>
            <div class="psub">${escHtml((u.headline||'').split('|')[0].trim())}${u.same_field?' <span class="field-badge">Same field</span>':''}</div>
          </div>
          <button class="bconn" id="rsb-cn-${u.id}" onclick="APP.connect(${u.id},'rsb-cn-${u.id}')">Connect</button>
        </div>`).join('');
    }).catch(() => {});
    renderRecentPosts(document.getElementById('rsb-recent'));
    const trends = ['#AIEngineering','#OpenToWork','#SeriesA','#NextJS15','#RemoteWork'];
    const counts = ['14.2K','8.9K','6.1K','5.4K','4.8K'];
    document.getElementById('rsb-trends').innerHTML = trends.map((t,i) =>
      `<li class="tri" onclick="APP.search('${t}')"><div class="tri-t">${t}</div><div class="tri-c">${counts[i]} posts</div></li>`).join('');
  }

  // ═══════════════ PROFILE ═══════════════
  function renderProfile(mc, userId) {
    const uid = userId || ME.id;
    mc.innerHTML = '<div style="padding:40px;text-align:center"><div class="spin"></div></div>';
    api(`users.php?action=profile&user_id=${uid}`).then(data => {
      const u = data.user;
      const isMe = u.is_me;
      const status = u.connection_status;
      mc.innerHTML = `<div class="ppage">
        <div class="card" style="overflow:visible">
          <div class="pbanner" style="background:linear-gradient(135deg,${u.avatar_color||'#0D1B2A'},${u.avatar_color||'#1A2E42'}88,rgba(0,180,160,.3))">
            <div class="pavw">
              <div class="prof-av" style="background:${u.avatar_color};color:#fff">
                ${u.avatar ? `<img src="${BASE}/uploads/avatars/${u.avatar}" style="width:100%;height:100%;object-fit:cover">` : (u.first_name.charAt(0)+u.last_name.charAt(0)).toUpperCase()}
              </div>
            </div>
          </div>
          <div class="pir">
            <div class="pi">
              <div class="pnm">${u.first_name} ${u.last_name}</div>
              <div class="phl2">${u.headline||''}</div>
              ${u.location ? `<div class="ploc"><svg width="12" height="12"><use href="#ico-map"/></svg>${u.location}</div>` : ''}
              <div class="pcon" onclick="APP.nav('network')">${fmtCount(u.connections_count)} connections</div>
              ${u.open_to_work ? '<div class="ow-badge">🟢 Open to work</div>' : ''}
              <div class="pacts2">
                ${isMe ? `
                  <button class="bf" onclick="APP.nav('settings')">Edit profile</button>
                  <button class="bto" onclick="APP.openPM()">Create post</button>
                ` : (() => {
                    let btns = '';
                    if (status === 'connected') {
                      btns += `<button class="bf" onclick="APP.messageUser(${u.id})">Message</button>`;
                      btns += `<button class="bo" id="conn-btn-${u.id}" onclick="APP.connect(${u.id},'conn-btn-${u.id}')">Connected ✓</button>`;
                    } else if (status === 'pending_received') {
                      btns += `<button class="bf" onclick="APP.respondConnProfile(${u.id}, true)">Accept</button>`;
                      btns += `<button class="bo" onclick="APP.respondConnProfile(${u.id}, false)">Decline</button>`;
                    } else if (status === 'pending_sent') {
                      btns += `<button class="bo" id="conn-btn-${u.id}" onclick="APP.connect(${u.id},'conn-btn-${u.id}')">Pending…</button>`;
                    } else {
                      btns += `<button class="bf" id="conn-btn-${u.id}" onclick="APP.connect(${u.id},'conn-btn-${u.id}')">+ Connect</button>`;
                    }
                    return btns;
                  })()
                }
              </div>
            </div>
            <div>
              <div style="font-size:.76rem;color:var(--text3);margin-bottom:4px">Profile strength</div>
              ${(() => {
                // Dynamic profile strength
                let score = 0, max = 100;
                if (u.avatar) score += 15;
                if (u.headline && u.headline.length > 5) score += 15;
                if (u.about && u.about.length > 20) score += 20;
                if (u.location) score += 10;
                if (u.experience && u.experience.length > 0) score += 20;
                if (u.education && u.education.length > 0) score += 10;
                if (u.skills && u.skills.length >= 3) score += 10;
                const pct = score;
                const label = pct >= 90 ? 'All-Star' : pct >= 70 ? 'Expert' : pct >= 50 ? 'Intermediate' : pct >= 30 ? 'Beginner' : 'Starter';
                const color = pct >= 70 ? 'var(--teal)' : pct >= 40 ? '#F59E0B' : '#EF4444';
                return `<div class="cbwrap" style="width:140px">
                  <div class="cbl"><span>${label}</span><span style="color:${color}">${pct}%</span></div>
                  <div class="cbtrack"><div class="cbfill" style="width:${pct}%;background:${color}"></div></div>
                </div>`;
              })()}
            </div>
          </div>
        </div>
        ${u.about ? `<div class="card"><div class="psec"><div class="sechd"><div class="sect">About</div>${isMe?`<button class="secadd" onclick="APP.nav('settings')"><svg width="13" height="13"><use href="#ico-edit"/></svg></button>`:''}</div><p style="font-size:.86rem;color:var(--text2);line-height:1.75">${escHtml(u.about)}</p></div></div>` : ''}
        ${u.experience?.length ? `<div class="card"><div class="psec"><div class="sechd"><div class="sect">Experience</div></div>${u.experience.map(e=>`<div class="ei"><div class="elogo">${e.logo_letter||'?'}</div><div><div class="etitle">${escHtml(e.title)}</div><div class="eco">${escHtml(e.company)}</div><div class="epr">${escHtml(e.period)}</div>${e.description?`<div class="edesc">${escHtml(e.description)}</div>`:''}</div></div>`).join('')}</div></div>` : ''}
        ${u.education?.length ? `<div class="card"><div class="psec"><div class="sechd"><div class="sect">Education</div></div>${u.education.map(e=>`<div class="ei"><div class="elogo" style="font-size:1.4rem">${e.emoji||'🎓'}</div><div><div class="etitle">${escHtml(e.school)}</div><div class="eco">${escHtml(e.degree)}</div><div class="epr">${escHtml(e.period)}</div></div></div>`).join('')}</div></div>` : ''}
        ${u.skills?.length ? `<div class="card"><div class="psec"><div class="sechd"><div class="sect">Skills</div></div><div class="sgrid">${u.skills.map(s=>`<div class="schip">${escHtml(s)}</div>`).join('')}</div></div></div>` : ''}
      </div>`;
    }).catch(e => { mc.innerHTML = `<div style="text-align:center;padding:40px;color:var(--text3)">${e.message}</div>`; });
  }

  // ═══════════════ SETTINGS ═══════════════
  function renderSettings(mc) {
    mc.innerHTML = `<div class="settings-page">
      <div class="card"><div class="ch">Edit Profile</div>
      <div class="cb settings-form">
        <div class="avatar-upload">
          <div class="avatar-preview" id="av-prev" style="background:${ME.avatar_color};color:#fff">
            ${ME.avatar ? `<img src="${BASE}/uploads/avatars/${ME.avatar}" style="width:100%;height:100%;object-fit:cover">` : ME.ini}
          </div>
          <div>
            <button class="bsec" onclick="document.getElementById('av-file').click()">Change photo</button>
            <input type="file" id="av-file" accept="image/*" style="display:none" onchange="APP.previewAvatar(this)">
            <div style="font-size:.73rem;color:var(--text3);margin-top:4px">JPG, PNG, GIF (max 5MB)</div>
          </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <div class="fg"><label>First Name</label><input type="text" id="s-fn" value="${escHtml(ME.first_name)}"></div>
          <div class="fg"><label>Last Name</label><input type="text" id="s-ln" value="${escHtml(ME.last_name)}"></div>
        </div>
        <div class="fg"><label>Headline</label><input type="text" id="s-hl" value="${escHtml(ME.headline)}" placeholder="Software Engineer @ Company"></div>
        <div class="fg"><label>Location</label><input type="text" id="s-loc" value="${escHtml(ME.location)}" placeholder="San Francisco, CA"></div>
        <div class="fg"><label>About</label><textarea id="s-ab" rows="4" style="width:100%;padding:9px 12px;border:1.5px solid var(--border);border-radius:8px;font-size:.9rem;resize:vertical;font-family:var(--fb)">${escHtml(ME.about)}</textarea></div>
        <div class="fg"><label>Skills (comma-separated)</label><input type="text" id="s-sk" placeholder="React, TypeScript, Node.js"></div>
        <div class="fg" style="display:flex;align-items:center;gap:10px">
          <input type="checkbox" id="s-ow" ${ME.open_to_work?'checked':''} style="width:auto;cursor:pointer">
          <label for="s-ow" style="text-transform:none;letter-spacing:0;font-size:.88rem;cursor:pointer">Open to work</label>
        </div>
        <button class="bteal" onclick="APP.saveProfile()">Save changes</button>
      </div></div>

      <div class="card"><div class="ch">Security</div><div class="cb">
        <button class="bsec" onclick="APP.logout()">Sign out of ConnectPro</button>
      </div></div>
    </div>`;
    // Load skills
    api(`users.php?action=profile&user_id=${ME.id}`).then(d => {
      const el = document.getElementById('s-sk');
      if (el && d.user.skills) el.value = d.user.skills.join(', ');
    });
  }

  function previewAvatar(input) {
    const file = input.files[0];
    if (!file) return;
    const prev = document.getElementById('av-prev');
    prev.innerHTML = `<img src="${URL.createObjectURL(file)}" style="width:100%;height:100%;object-fit:cover">`;
  }

  function saveProfile() {
    const fd = new FormData();
    fd.append('action', 'update_profile');
    fd.append('first_name', document.getElementById('s-fn').value);
    fd.append('last_name', document.getElementById('s-ln').value);
    fd.append('headline', document.getElementById('s-hl').value);
    fd.append('location', document.getElementById('s-loc').value);
    fd.append('about', document.getElementById('s-ab').value);
    fd.append('skills', document.getElementById('s-sk').value);
    fd.append('open_to_work', document.getElementById('s-ow').checked ? '1' : '0');
    const avFile = document.getElementById('av-file').files[0];
    if (avFile) fd.append('avatar', avFile);
    post('users.php', fd).then(() => {
      ME.first_name = document.getElementById('s-fn').value;
      ME.last_name  = document.getElementById('s-ln').value;
      ME.headline   = document.getElementById('s-hl').value;
      toast('✅ Profile updated! Redirecting...');
      setTimeout(() => nav('feed'), 1000);
    }).catch(e => toast(e.message));
  }

  // ═══════════════ JOBS ═══════════════
  function renderJobs(mc) {
    mc.innerHTML = `<div class="jlayout">
      <div class="jlist">
        <div class="jlhd">
          <span id="jcount">Loading…</span>
          <button class="btn-post-job" onclick="APP.openPostJobModal()">📝 Post a Job</button>
        </div>
        <div class="jfilt" id="jfilt">
          ${['All','Remote','Full-time','Senior','Saved'].map((f,i)=>`<div class="fc ${i===0?'active':''}" data-f="${f.toLowerCase().replace('-','')}" onclick="APP.filterJobs(this,'${f}')">${f}</div>`).join('')}
        </div>
        <div id="jitems"><div class="spin"></div></div>
      </div>
      <div id="jdp" class="jdet"><div class="emptychat"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" width="54" height="54"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg><h3>Select a job</h3><p>Choose a position to see details</p></div></div>
    </div>`;
    loadJobs();
  }

  function loadJobs(filter = 'all') {
    api(`messaging.php?action=jobs&filter=${filter}`).then(data => {
      document.getElementById('jcount').textContent = data.jobs.length + ' jobs for you';
      const el = document.getElementById('jitems');
      if (!data.jobs.length) { el.innerHTML = '<div class="empty-jobs">No jobs found for this filter</div>'; return; }
      el.innerHTML = data.jobs.map(j => mkJItem(j)).join('');
      if (data.jobs.length) { selectedJobId = data.jobs[0].id; document.getElementById('ji'+data.jobs[0].id)?.classList.add('active'); showJobDet(data.jobs[0]); }
    }).catch(() => { document.getElementById('jitems').innerHTML = '<div class="empty-jobs">Could not load jobs</div>'; });
  }

  function filterJobs(el, f) {
    document.querySelectorAll('.jfilt .fc').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    loadJobs(f.toLowerCase().replace('-','').replace(' ',''));
  }

  function mkJItem(j) {
    const daysAgo = +j.days_ago;
    const posted  = daysAgo === 0 ? 'Today' : daysAgo === 1 ? '1 day ago' : daysAgo + ' days ago';
    return `<div class="jitem" id="ji${j.id}" onclick="APP.selectJob(${j.id})">
      <div class="jih">
        <div class="jilo">${j.company.charAt(0)}</div>
        <div style="flex:1">
          <div class="jit">${escHtml(j.title)}</div>
          <div class="jic">${escHtml(j.company)}</div>
        </div>
        <div class="jsave ${j.is_saved?'saved':''}" id="jsv${j.id}" onclick="event.stopPropagation();APP.saveJob(${j.id})">
          <svg width="15" height="15" fill="${j.is_saved?'currentColor':'none'}" stroke="currentColor" stroke-width="2"><use href="#ico-bk"/></svg>
        </div>
      </div>
      <div class="jim"><span>${escHtml(j.location)}</span><span class="jtag">${j.job_type}</span>${daysAgo<=2?'<span class="jtag jnew">New</span>':''}<span>${posted} · ${j.applicants} applicants</span></div>
    </div>`;
  }

  function selectJob(id) {
    selectedJobId = id;
    document.querySelectorAll('.jitem').forEach(el => el.classList.remove('active'));
    document.getElementById('ji'+id)?.classList.add('active');
    api(`messaging.php?action=jobs`).then(data => {
      const job = data.jobs.find(j => j.id == id);
      if (job) showJobDet(job);
    });
  }

  function showJobDet(j) {
    const reqs = (j.requirements||'').split('\n').filter(Boolean);
    const skills = (j.skills_required||'').split(',').filter(Boolean);
    document.getElementById('jdp').innerHTML = `<div class="jdhd">
      <div class="jdl">${j.company.charAt(0)}</div>
      <div class="jdtit">${escHtml(j.title)}</div>
      <div class="jdco">${escHtml(j.company)}</div>
      <div class="jdtags">
        <div class="jdtag"><svg width="12" height="12"><use href="#ico-map"/></svg>${escHtml(j.location)}</div>
        <div class="jdtag"><svg width="12" height="12"><use href="#ico-job"/></svg>${j.job_type}</div>
        ${j.salary ? `<div class="jdtag"><svg width="12" height="12"><use href="#ico-$"/></svg>${escHtml(j.salary)}</div>` : ''}
        <div class="jdtag"><svg width="12" height="12"><use href="#ico-clk"/></svg>${j.days_ago > 0 ? j.days_ago + 'd ago' : 'Today'}</div>
      </div>
      <div class="jdacts">
        <button class="bteal" id="apply-btn-${j.id}" onclick="window.location.href='${BASE}/apply.php?job_id=${j.id}'">Easy Apply</button>
        <button class="bsec" id="save-btn-${j.id}" onclick="APP.saveJob(${j.id})">${j.is_saved?'Saved ✓':'Save'}</button>
        <button class="bsec" onclick="APP.toast('Link copied ✓')">Share</button>
      </div>
      <div class="abadge">
        <div class="abadge-t">⚡ ${Math.floor(60 + Math.random()*35)}% skill match</div>
        <div class="abadge-s">${j.applicants} applicants · Be an early applicant</div>
      </div>
    </div>
    <div class="jdbody">
      <h4>About the role</h4><p>${escHtml(j.description)}</p>
      ${reqs.length ? `<h4>Requirements</h4><ul>${reqs.map(r=>`<li>${escHtml(r)}</li>`).join('')}</ul>` : ''}
      ${skills.length ? `<h4>Skills</h4><div class="sgrid" style="margin-top:6px">${skills.map(s=>`<div class="schip">${escHtml(s.trim())}</div>`).join('')}</div>` : ''}
    </div>`;
  }

  function saveJob(id) {
    post('messaging.php', { action: 'save_job', job_id: id }).then(data => {
      const svEl = document.getElementById('jsv'+id);
      if (svEl) { svEl.classList.toggle('saved', data.saved); svEl.querySelector('svg').setAttribute('fill', data.saved ? 'currentColor' : 'none'); }
      const sBtn = document.getElementById('save-btn-'+id);
      if (sBtn) sBtn.textContent = data.saved ? 'Saved ✓' : 'Save';
      toast(data.saved ? 'Job saved ✓' : 'Job removed');
    });
  }

  function applyJob(id) {
    const btn = document.getElementById('apply-btn-'+id);
    if (btn?.disabled) return;
    post('messaging.php', { action: 'apply_job', job_id: id }).then(() => {
      if (btn) { btn.textContent = 'Applied ✓'; btn.disabled = true; btn.style.opacity = '.7'; }
      toast('Application submitted! ✓');
    }).catch(e => toast(e.message || 'Already applied'));
  }

  // ═══════════════ NETWORK ═══════════════
  let netTab = 'suggestions';
  function renderNetwork(mc) {
    mc.innerHTML = `<div class="npage">
      <div class="card" style="padding:0;overflow:hidden">
        <div class="ntabs">
          <div class="ntab ${netTab==='invites'?'active':''}" onclick="APP.switchNetTab('invites')">Invitations</div>
          <div class="ntab ${netTab==='connections'?'active':''}" onclick="APP.switchNetTab('connections')">Connections</div>
          <div class="ntab ${netTab==='suggestions'?'active':''}" onclick="APP.switchNetTab('suggestions')">Suggestions</div>
        </div>
      </div>
      <div id="net-content"></div>
    </div>`;
    loadNetTab();
  }
  function switchNetTab(t) {
    netTab = t;
    document.querySelectorAll('.ntab').forEach((el,i) => el.classList.toggle('active', ['invites','connections','suggestions'][i]===t));
    loadNetTab();
  }
  function loadNetTab() {
    const el = document.getElementById('net-content');
    if (!el) return;
    el.innerHTML = '<div class="spin"></div>';
    if (netTab === 'invites') {
      api('users.php?action=pending').then(data => {
        if (!data.users.length) {
          el.innerHTML = `<div style="text-align:center;padding:50px 20px">
            <div style="font-size:2.5rem;margin-bottom:10px">📬</div>
            <div style="font-weight:600;color:var(--navy)">No pending invitations</div>
            <div style="font-size:.82rem;color:var(--text3);margin-top:6px">When people invite you to connect, they'll appear here</div>
          </div>`;
          return;
        }
        el.innerHTML = `<div class="card" style="padding:0;overflow:hidden">
          <div style="padding:14px 18px;font-size:.82rem;color:var(--text3);border-bottom:1px solid var(--border)">${data.users.length} invitation${data.users.length!==1?'s':''}</div>
          ${data.users.map(u => `
          <div class="inv-card" id="inv${u.id}">
            <div class="inv-av" onclick="APP.nav('profile',${u.id})" style="cursor:pointer">
              ${avi(u, 56)}
            </div>
            <div class="inv-info">
              <div class="inv-name" onclick="APP.nav('profile',${u.id})">${escHtml(u.first_name)} ${escHtml(u.last_name)}</div>
              <div class="inv-hl">${escHtml((u.headline||'').split('|')[0].trim())}</div>
              ${u.mutual_connections > 0
                ? `<div class="inv-mu"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>${u.mutual_connections} mutual connection${u.mutual_connections!==1?'s':''}</div>`
                : ''}
            </div>
            <div class="inv-acts">
              <button class="inv-decline" onclick="APP.respondConn(${u.id},false)">Ignore</button>
              <button class="inv-accept" onclick="APP.respondConn(${u.id},true)">Accept</button>
            </div>
          </div>`).join('')}
        </div>`;
      });
    } else if (netTab === 'connections') {
      api('users.php?action=connections').then(data => {
        if (!data.users.length) {
          el.innerHTML = `<div style="text-align:center;padding:50px 20px">
            <div style="font-size:2.5rem;margin-bottom:10px">🤝</div>
            <div style="font-weight:600;color:var(--navy)">No connections yet</div>
            <div style="font-size:.82rem;color:var(--text3);margin-top:6px">Connect with people to grow your network</div>
          </div>`; return;
        }
        el.innerHTML = `<div class="ngrid">${data.users.map(u=>`
          <div class="nc" id="ncu${u.id}">
            ${avi(u,68,'margin:0 auto 8px')}
            <div class="ncnm" onclick="APP.nav('profile',${u.id})">${escHtml(u.first_name)} ${escHtml(u.last_name)}</div>
            <div class="ncsb">${escHtml((u.headline||'').split('|')[0].trim())}</div>
            <div class="ncbw" style="display:flex;gap:6px;justify-content:center">
              <button class="bntd" onclick="APP.messageUser(${u.id})">Message</button>
              <button class="bntd" style="border-color:#EF4444;color:#EF4444" onclick="APP.removeConn(${u.id},'ncu${u.id}')">Remove</button>
            </div>
          </div>`).join('')}</div>`;
      });
    } else {
      api('users.php?action=suggestions&limit=12').then(data => {
        if (!data.users.length) { el.innerHTML = '<div style="text-align:center;padding:40px;color:var(--text3)">No suggestions</div>'; return; }
        el.innerHTML = `<div class="ngrid">${data.users.map(u=>`
          <div class="nc" id="ncu${u.id}">${avi(u,68,'margin:0 auto 8px')}
          <div class="ncnm" onclick="APP.nav('profile',${u.id})">${u.first_name} ${u.last_name}</div>
          <div class="ncsb">${(u.headline||'').split('|')[0].trim()}</div>
          ${u.mutual_connections>0?`<div class="ncmu">${u.mutual_connections} mutual</div>`:''}
          <div class="ncbw"><button class="bnc" id="nc-btn-${u.id}" onclick="APP.connect(${u.id},'nc-btn-${u.id}')">+ Connect</button></div>
          </div>`).join('')}</div>`;
      });
    }
  }

  function respondConn(uid, accept) {
    post('users.php', { action: 'respond_connection', user_id: uid, accept: accept ? 'yes' : 'no' }).then(data => {
      document.getElementById('inv'+uid)?.remove();
      toast(data.accepted ? '✅ Connection accepted' : 'Invitation ignored');
    });
  }

  function removeConn(uid, cardId) {
    if (!confirm('Remove this connection?')) return;
    post('users.php', { action: 'connect', user_id: uid }).then(data => {
      if (data.status === 'none') {
        document.getElementById(cardId)?.remove();
        toast('Connection removed');
      }
    }).catch(e => toast(e.message));
  }

  // Accept/decline from profile page — re-renders profile so buttons update
  function respondConnProfile(uid, accept) {
    post('users.php', { action: 'respond_connection', user_id: uid, accept: accept ? 'yes' : 'no' }).then(data => {
      toast(data.accepted ? 'Connected! ✓' : 'Invitation declined');
      renderProfile(document.getElementById('mc'), uid);
    });
  }

  function connect(uid, btnId) {
    const btn = document.getElementById(btnId);
    if (btn) { btn.disabled = true; btn.style.opacity = '.6'; }
    post('users.php', { action: 'connect', user_id: uid }).then(data => {
      if (!btn) return;
      btn.disabled = false; btn.style.opacity = '';
      const labels  = { none: '+ Connect', pending_sent: 'Pending…', connected: 'Connected ✓' };
      const classes = { none: 'bnc', pending_sent: 'bntd', connected: 'bntd' };
      btn.textContent = labels[data.status] || '+ Connect';
      btn.className   = classes[data.status] || 'bnc';
      toast({ none: 'Request withdrawn', pending_sent: '✅ Connection request sent', connected: '🎉 Connected!' }[data.status] || 'Done');
    }).catch(e => {
      if (btn) { btn.disabled = false; btn.style.opacity = ''; }
      toast(e.message || 'Failed');
    });
  }

  // ═══════════════ RECENT JOBS ═══════════════
  function renderRecentJobs(mc) {
    mc.innerHTML = `<div class="recent-jobs-page">
      <div class="card" style="margin-bottom:20px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px">
          <h2 style="font-size:1.3rem;font-weight:700;color:var(--navy);margin:0">Recent Job Postings</h2>
          ${ME.user_type === 'recruiter' ? '<button class="btn-post-job" onclick="APP.openPostJobModal()">📝 Post a Job</button>' : ''}
        </div>
        <p style="color:var(--text2);font-size:.9rem;margin:0">
          ${ME.user_type === 'recruiter' ? 'Manage your job postings and find the best candidates' : 'Discover latest job opportunities from recruiters'}
        </p>
      </div>
      <div id="recent-jobs-list"><div class="spin"></div></div>
    </div>`;
    loadRecentJobs();
  }

  function loadRecentJobs() {
    api('jobs.php?action=recent_jobs&limit=20').then(data => {
      const el = document.getElementById('recent-jobs-list');
      if (!el) return;
      
      if (!data.jobs || !data.jobs.length) {
        el.innerHTML = `<div class="card" style="padding:60px 20px;text-align:center">
          <div style="font-size:3rem;margin-bottom:16px">💼</div>
          <h3 style="color:var(--navy);margin-bottom:8px">No Recent Jobs</h3>
          <p style="color:var(--text3);font-size:.9rem">
            ${ME.user_type === 'recruiter' ? 'Be the first to post a job!' : 'Check back soon for new opportunities'}
          </p>
        </div>`;
        return;
      }
      
      el.innerHTML = data.jobs.map(job => `
        <div class="card recent-job-card" style="margin-bottom:16px">
          <div style="display:flex;gap:16px">
            <div class="jilo" style="width:56px;height:56px;font-size:1.4rem;flex-shrink:0">${job.company.charAt(0)}</div>
            <div style="flex:1;min-width:0">
              <h3 style="font-size:1.1rem;font-weight:700;color:var(--navy);margin:0 0 6px 0">${escHtml(job.title)}</h3>
              <div style="color:var(--text2);font-size:.9rem;margin-bottom:8px">${escHtml(job.company)}</div>
              <div style="display:flex;flex-wrap:wrap;gap:12px;font-size:.82rem;color:var(--text3);margin-bottom:12px">
                <span>📍 ${escHtml(job.location)}</span>
                <span>💼 ${job.job_type}</span>
                ${job.salary ? `<span>💰 ${escHtml(job.salary)}</span>` : ''}
                <span>⏰ ${job.days_ago === 0 ? 'Today' : job.days_ago === 1 ? '1 day ago' : job.days_ago + ' days ago'}</span>
                <span>👥 ${job.applicants} applicant${job.applicants !== 1 ? 's' : ''}</span>
              </div>
              <div style="display:flex;gap:8px;flex-wrap:wrap">
                ${ME.user_type === 'job_seeker' 
                  ? `<button class="bteal" onclick="window.location.href='${BASE}/apply.php?job_id=${job.id}'">Apply Now</button>
                     <button class="bsec" id="save-rj-${job.id}" onclick="APP.saveJob(${job.id})">${job.is_saved ? 'Saved ✓' : 'Save'}</button>`
                  : job.poster_id === ME.id
                    ? `<button class="bntd">Your Posting</button>
                       <button class="bsec">${job.applicants} Applications</button>`
                    : `<button class="bsec" onclick="window.location.href='${BASE}/apply.php?job_id=${job.id}'">View Details</button>`
                }
              </div>
            </div>
          </div>
        </div>
      `).join('');
    }).catch(() => {
      document.getElementById('recent-jobs-list').innerHTML = '<div class="card"><p style="text-align:center;color:var(--text3)">Could not load jobs</p></div>';
    });
  }

  // ═══════════════ MESSAGING (real-time + offline) ═══════════════

  /* ── Offline / Online state ── */
  let isOnline = navigator.onLine;
  let offlineBannerShown = false;
  let msgPollTimer   = null;   // setInterval handle for real-time poll
  let lastMsgId      = 0;      // highest message id seen in active conv
  let msgQueue       = [];     // pending messages when offline
  let drainPending   = false;  // prevent concurrent drain

  function initNetworkWatcher() {
    function handleOnline() {
      isOnline = true;
      hideOfflineBanner();
      toast('🟢 Back online — syncing…');
      drainMsgQueue();
      // Resume message poll if in messaging
      if (activeConvUserId) { pollMessages(); loadConversations(); }
      // Reload feed if on feed page
      if (currentPage === 'feed') {
        setTimeout(() => { feedOffset = 0; latestPostId = 0; loadFeed(false); }, 800);
      }
      startFeedPoll();
    }
    function handleOffline() {
      isOnline = false;
      showOfflineBanner();
      stopFeedPoll();
    }
    window.addEventListener('online',  handleOnline);
    window.addEventListener('offline', handleOffline);
    // Periodic connectivity probe (catches silent failures like WiFi drop)
    setInterval(() => {
      fetch(BASE + '/api/auth.php?action=check', { credentials: 'same-origin' })
        .then(() => { if (!isOnline) { isOnline = true; handleOnline(); } })
        .catch(() => { if (isOnline) { isOnline = false; handleOffline(); } });
    }, 8000);
    if (!navigator.onLine) handleOffline();
  }

  function showOfflineBanner() {
    if (offlineBannerShown) return;
    offlineBannerShown = true;
    let b = document.getElementById('offline-banner');
    if (!b) {
      b = document.createElement('div');
      b.id = 'offline-banner';
      b.innerHTML = `<span>⚠️ You're offline. Messages will be sent when connection restores.</span>`;
      document.body.appendChild(b);
    }
    b.classList.add('show');
  }

  function hideOfflineBanner() {
    offlineBannerShown = false;
    document.getElementById('offline-banner')?.classList.remove('show');
  }

  /* ── Message queue (offline → send when back online) ── */
  function queueMsg(toUserId, text) {
    msgQueue.push({ toUserId, text, ts: Date.now() });
    saveMsgQueue();
  }

  function saveMsgQueue() {
    try { sessionStorage.setItem('cpMsgQueue', JSON.stringify(msgQueue)); } catch(e) {}
  }

  function loadMsgQueue() {
    try { msgQueue = JSON.parse(sessionStorage.getItem('cpMsgQueue') || '[]'); } catch(e) { msgQueue = []; }
  }

  async function drainMsgQueue() {
    if (drainPending || !isOnline || !msgQueue.length) return;
    drainPending = true;
    loadMsgQueue();
    while (msgQueue.length && isOnline) {
      const item = msgQueue[0];
      try {
        await post('messaging.php', { action: 'send', user_id: item.toUserId, content: item.text });
        msgQueue.shift();
        saveMsgQueue();
      } catch(e) { break; }
    }
    drainPending = false;
    if (!msgQueue.length) toast('✅ Queued messages delivered');
  }

  /* ── Render ── */
  function renderMessaging(mc, targetUserId) {
    stopMsgPoll();
    mc.innerHTML = `<div class="mlayout">
      <div class="cvl">
        <div class="cvhd">Messaging</div>
        <div class="cvsrch"><input type="text" placeholder="Search conversations…" oninput="APP.filterConvs(this.value)"></div>
        <div class="cvs" id="cvs"><div class="spin"></div></div>
      </div>
      <div class="cpanel" id="cpanel">
        <div class="emptychat">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
          <h3>Select a conversation</h3>
          <p>Choose from your existing conversations or start a new one</p>
        </div>
      </div>
    </div>`;
    loadConversations(targetUserId);
    loadMsgQueue();
    if (!isOnline) showOfflineBanner();
  }

  function loadConversations(autoOpen) {
    api('messaging.php?action=conversations').then(data => {
      const el = document.getElementById('cvs');
      if (!el) return;
      el.innerHTML = data.conversations.map(c => mkCVI(c)).join('') ||
        '<div style="padding:20px;text-align:center;color:var(--text3);font-size:.82rem">No conversations yet</div>';
      if (autoOpen) openConv(autoOpen);
      else if (data.conversations.length) openConv(data.conversations[0].id);
    });
  }

  function mkCVI(c) {
    const preview = (c.is_me ? 'You: ' : '') + (c.last_message || '').substring(0, 50);
    return `<div class="cvi ${c.unread_count>0?'unread':''}" id="cvi${c.id}" onclick="APP.openConv(${c.id})">
      <div class="cv-av-wrap">
        <div class="cv-av" style="background:${c.avatar_color};color:#fff;width:40px;height:40px;font-size:.85rem">
          ${c.avatar ? `<img src="${BASE}/uploads/avatars/${c.avatar}" style="width:100%;height:100%;object-fit:cover;border-radius:50%">` : c.ini}
        </div>
        <span class="cv-dot ${isOnline ? 'online' : ''}"></span>
      </div>
      <div style="flex:1;min-width:0">
        <div class="cvnm">${escHtml(c.first_name)} ${escHtml(c.last_name)}</div>
        <div class="cvpr">${escHtml(preview)}</div>
      </div>
      <div class="cvtm">${c.time_ago}</div>
      ${c.unread_count>0?`<div class="cvbdg">${c.unread_count}</div>`:''}
    </div>`;
  }

  function filterConvs(q) {
    document.querySelectorAll('.cvi').forEach(el => {
      el.style.display = !q || el.textContent.toLowerCase().includes(q.toLowerCase()) ? '' : 'none';
    });
  }

  function openConv(userId) {
    stopMsgPoll();
    activeConvUserId = userId;
    lastMsgId = 0;
    document.querySelectorAll('.cvi').forEach(el => el.classList.remove('active'));
    document.getElementById('cvi'+userId)?.classList.add('active');
    document.getElementById('cvi'+userId)?.classList.remove('unread');
    document.getElementById('cvi'+userId)?.querySelector('.cvbdg')?.remove();

    const panel = document.getElementById('cpanel');
    if (!panel) return;
    panel.innerHTML = '<div class="spin" style="margin-top:40px"></div>';

    api(`messaging.php?action=messages&user_id=${userId}`).then(data => {
      const other = data.other_user;
      if (!other) return;

      // Track highest msg id for polling
      if (data.messages.length) lastMsgId = Math.max(...data.messages.map(m => m.id));

      panel.innerHTML = `
        <div class="cphd">
          <div class="cv-av-wrap">
            <div class="cv-av" style="background:${other.avatar_color};color:#fff;width:40px;height:40px;font-size:.88rem">
              ${other.avatar ? `<img src="${BASE}/uploads/avatars/${other.avatar}" style="width:100%;height:100%;object-fit:cover">` : other.ini}
            </div>
            <span class="cv-dot online"></span>
          </div>
          <div>
            <div class="cphnm" onclick="APP.nav('profile',${other.id})">${escHtml(other.first_name)} ${escHtml(other.last_name)}</div>
            <div class="cphst" id="cph-status">Active now</div>
          </div>
        </div>
        <div class="cmsgs" id="cmsgs">
          ${data.messages.length ? '' : '<div class="chat-empty-msg">Say hello! 👋</div>'}
          ${data.messages.map(m => mkMsg(m, other)).join('')}
        </div>
        <!-- Typing indicator (hidden by default) -->
        <div class="typing-row" id="typing-row" style="display:none">
          ${avi(other, 24)}
          <div class="typing-bubble"><span></span><span></span><span></span></div>
        </div>
        <div class="cia">
          ${!isOnline ? '<div class="offline-msg-warn">⚠️ Offline — message will be queued</div>' : ''}
          <div class="ciar">
            <textarea class="chinp" id="chinp" placeholder="Write a message…" rows="1"
              onkeydown="if(event.key==='Enter'&&!event.shiftKey){event.preventDefault();APP.sendMsg(${other.id})}"
              oninput="this.style.height='auto';this.style.height=Math.min(this.scrollHeight,88)+'px'"></textarea>
            <button class="csnd" id="csnd-btn" onclick="APP.sendMsg(${other.id})">
              <svg width="14" height="14"><use href="#ico-snd"/></svg>
            </button>
          </div>
        </div>`;

      scrollChat();
      document.getElementById('chinp')?.focus();
      startMsgPoll(other);
    });
  }

  /* ── Real-time polling ── */
  function startMsgPoll(other) {
    stopMsgPoll();
    msgPollTimer = setInterval(() => pollMessages(other), 2000);
  }

  function stopMsgPoll() {
    if (msgPollTimer) { clearInterval(msgPollTimer); msgPollTimer = null; }
  }

  function pollMessages(other) {
    if (!activeConvUserId) return;
    if (!isOnline) return;
    api(`messaging.php?action=poll&user_id=${activeConvUserId}&since_id=${lastMsgId}`)
      .then(data => {
        if (!data.messages || !data.messages.length) return;
        const cmsgs = document.getElementById('cmsgs');
        if (!cmsgs) return;

        // Remove "say hello" placeholder if present
        cmsgs.querySelector('.chat-empty-msg')?.remove();

        // Determine other user info from existing panel
        const otherUser = other || {
          id: activeConvUserId,
          avatar: null,
          avatar_color: '#888',
          ini: '?',
          first_name: '', last_name: ''
        };

        data.messages.forEach(m => {
          // Skip if already rendered (my own messages added optimistically)
          if (m.is_me && document.querySelector(`[data-mid="${m.id}"]`)) return;
          if (m.id <= lastMsgId) return;
          lastMsgId = Math.max(lastMsgId, m.id);

          // Stamp any pending bubble with real ID
          const pending = cmsgs.querySelector('.pending-msg');
          if (pending && m.is_me) {
            pending.dataset.mid = m.id;
            pending.classList.remove('pending-msg');
            pending.querySelector('.mbt').textContent = m.time_ago;
            pending.querySelector('.msg-status')?.remove();
            return;
          }

          cmsgs.insertAdjacentHTML('beforeend', mkMsg(m, otherUser));
          // Scroll only if near bottom
          const atBottom = cmsgs.scrollHeight - cmsgs.scrollTop - cmsgs.clientHeight < 120;
          if (atBottom || m.is_me) scrollChat();
        });

        // Update conv list preview for incoming messages
        const incoming = data.messages.filter(m => !m.is_me);
        if (incoming.length) {
          const last = incoming[incoming.length - 1];
          const cvpr = document.querySelector(`#cvi${activeConvUserId} .cvpr`);
          if (cvpr) cvpr.textContent = last.content.substring(0, 50);
        }
      })
      .catch(() => {});
  }

  function fmtMsgTime(timeAgo, createdAt) {
    if (!timeAgo && !createdAt) return 'now';
    if (!timeAgo || timeAgo === '') {
      // Format from created_at if available
      if (createdAt) {
        const d = new Date(createdAt.replace(' ', 'T'));
        if (!isNaN(d)) return d.toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
      }
      return 'now';
    }
    return timeAgo;
  }

  function mkMsg(m, other) {
    const isMe = m.is_me || m.sender_id == ME.id;
    const statusIcon = isMe ? `<span class="msg-status" title="Delivered">✓✓</span>` : '';
    const timeLabel = fmtMsgTime(m.time_ago, m.created_at);
    return `<div class="mg ${isMe?'me':''}" data-mid="${m.id||''}">
      ${!isMe ? avi(other, 28) : ''}
      <div class="mbs">
        <div class="mb2">${escHtml(m.content)}</div>
        <div class="mbt">${timeLabel} ${statusIcon}</div>
      </div>
      ${isMe ? avi(ME, 28) : ''}
    </div>`;
  }

  function sendMsg(toUserId) {
    const inp = document.getElementById('chinp');
    const txt = (inp?.value || '').trim();
    if (!txt) return;

    // Clear input immediately (good UX)
    inp.value = '';
    inp.style.height = 'auto';

    if (!isOnline) {
      // Queue for later — show pending bubble
      queueMsg(toUserId, txt);
      const cmsgs = document.getElementById('cmsgs');
      cmsgs?.querySelector('.chat-empty-msg')?.remove();
      cmsgs?.insertAdjacentHTML('beforeend', `<div class="mg me pending-msg">
        <div class="mbs">
          <div class="mb2">${escHtml(txt)}</div>
          <div class="mbt"><span class="queued-badge">⏳ Queued — will send when online</span></div>
        </div>
        ${avi(ME, 28)}
      </div>`);
      scrollChat();
      toast('⏳ Offline — message queued');
      return;
    }

    // Optimistic bubble (pending state)
    const tempId = 'tmp' + Date.now();
    const cmsgs = document.getElementById('cmsgs');
    cmsgs?.querySelector('.chat-empty-msg')?.remove();
    cmsgs?.insertAdjacentHTML('beforeend', `<div class="mg me pending-msg" id="${tempId}">
      <div class="mbs">
        <div class="mb2">${escHtml(txt)}</div>
        <div class="mbt">Sending… <span class="msg-sending"></span></div>
      </div>
      ${avi(ME, 28)}
    </div>`);
    scrollChat();

    inp.disabled = true;
    post('messaging.php', { action: 'send', user_id: toUserId, content: txt })
      .then(data => {
        // Stamp the pending bubble with real id & delivered tick
        const bubble = document.getElementById(tempId);
        if (bubble) {
          bubble.dataset.mid = data.message_id;
          bubble.classList.remove('pending-msg');
          bubble.querySelector('.mbt').innerHTML = `${data.time_ago} <span class="msg-status">✓✓</span>`;
        }
        lastMsgId = Math.max(lastMsgId, data.message_id || 0);
        // Update conv list preview
        const cvpr = document.querySelector(`#cvi${toUserId} .cvpr`);
        if (cvpr) cvpr.textContent = 'You: ' + txt.substring(0, 50);
      })
      .catch(e => {
        // Mark as failed, restore text
        const bubble = document.getElementById(tempId);
        if (bubble) {
          bubble.querySelector('.mb2').style.opacity = '.5';
          bubble.querySelector('.mbt').innerHTML = `<span style="color:var(--red)">Failed — tap to retry</span>`;
          bubble.style.cursor = 'pointer';
          bubble.onclick = () => { bubble.remove(); inp.value = txt; inp.focus(); };
        }
        toast('❌ Failed to send');
      })
      .finally(() => { inp.disabled = false; inp.focus(); });
  }

  function messageUser(uid) { nav('messaging', uid); }

  function scrollChat() {
    const el = document.getElementById('cmsgs');
    if (el) setTimeout(() => { el.scrollTop = el.scrollHeight; }, 30);
  }

  // ═══════════════ AUTH ═══════════════
  function logout() {
    // Direct form POST — ensures PHP session_destroy fires before redirect
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = BASE + '/api/auth.php';
    const inp = document.createElement('input');
    inp.type = 'hidden'; inp.name = 'action'; inp.value = 'logout';
    form.appendChild(inp);
    document.body.appendChild(form);
    form.submit();
  }

  // ═══════════════ JOB POSTING ═══════════════
  function openPostJobModal() {
    // Check if user is a recruiter
    if (ME.user_type !== 'recruiter') {
      toast('❌ Only recruiters can post jobs. Update your headline to include recruiting-related keywords.');
      return;
    }
    
    const modal = document.createElement('div');
    modal.id = 'post-job-modal';
    modal.className = 'modal-overlay open';
    modal.innerHTML = `<div class="modal post-job-modal-content">
      <div class="modal-header">
        <h2>📝 Post a Job</h2>
        <button class="modal-close" onclick="document.getElementById('post-job-modal').remove()">✕</button>
      </div>
      <form id="post-job-form" onsubmit="APP.submitJobPosting(event)">
        <div class="form-row">
          <div class="fg"><label>Job Title *</label><input type="text" id="pj-title" placeholder="e.g. Senior Frontend Engineer" required></div>
        </div>
        <div class="form-row">
          <div class="fg"><label>Company *</label><input type="text" id="pj-company" placeholder="e.g. Anthropic" required></div>
        </div>
        <div class="form-row">
          <div class="fg"><label>Location</label><input type="text" id="pj-location" placeholder="e.g. San Francisco, CA (Remote)"></div>
        </div>
        <div class="form-row-2">
          <div class="fg">
            <label>Job Type</label>
            <select id="pj-type">
              <option value="Full-time">Full-time</option>
              <option value="Part-time">Part-time</option>
              <option value="Contract">Contract</option>
              <option value="Internship">Internship</option>
              <option value="Remote">Remote</option>
            </select>
          </div>
          <div class="fg">
            <label>Level</label>
            <select id="pj-level">
              <option value="Entry">Entry</option>
              <option value="Mid" selected>Mid</option>
              <option value="Senior">Senior</option>
              <option value="Staff">Staff</option>
              <option value="Manager">Manager</option>
              <option value="Director">Director</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="fg"><label>Salary Range</label><input type="text" id="pj-salary" placeholder="e.g. $120K–$180K"></div>
        </div>
        <div class="form-row">
          <div class="fg"><label>Description *</label><textarea id="pj-desc" rows="4" placeholder="Describe the role..." required></textarea></div>
        </div>
        <div class="form-row">
          <div class="fg"><label>Requirements</label><textarea id="pj-req" rows="3" placeholder="One requirement per line"></textarea></div>
        </div>
        <div class="form-row">
          <div class="fg"><label>Skills (comma-separated)</label><input type="text" id="pj-skills" placeholder="TypeScript,React,Node.js"></div>
        </div>
        <button type="submit" class="btn-prim">Post Job</button>
      </form>
    </div>`;
    document.body.appendChild(modal);
    modal.addEventListener('click', e => { if (e.target === modal) modal.remove(); });
  }

  function submitJobPosting(e) {
    e.preventDefault();
    const data = {
      action: 'create_job',
      title: document.getElementById('pj-title').value,
      company: document.getElementById('pj-company').value,
      location: document.getElementById('pj-location').value,
      job_type: document.getElementById('pj-type').value,
      level: document.getElementById('pj-level').value,
      salary: document.getElementById('pj-salary').value,
      description: document.getElementById('pj-desc').value,
      requirements: document.getElementById('pj-req').value,
      skills: document.getElementById('pj-skills').value
    };
    
    post('jobs.php', data).then(res => {
      toast('✅ Job posted successfully!');
      document.getElementById('post-job-modal').remove();
      if (currentPage === 'recent-jobs') loadRecentJobs();
      else if (currentPage === 'jobs') loadJobs();
    }).catch(e => toast(e.message || 'Failed to post job'));
  }

  // ═══════════════ ESCAPE HTML ═══════════════
  function escHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
  }

  // ═══════════════ INIT ═══════════════
  nav('feed');
  initNetworkWatcher();
  loadMsgQueue();

  // ── 1. Auto-reload feed & messages when coming back online ──
  window.addEventListener('online', () => {
    if (currentPage === 'feed') {
      setTimeout(() => {
        checkNewPosts();
      }, 1000);
    }
  });

  // ── 4 & 5. Live feed polling — check for new posts every 20s ──
  function startFeedPoll() {
    stopFeedPoll();
    feedPollTimer = setInterval(checkNewPosts, 20000);
  }

  function stopFeedPoll() {
    if (feedPollTimer) { clearInterval(feedPollTimer); feedPollTimer = null; }
  }

  function startEngagementPoll() {
    stopEngagementPoll();
    engagementPollTimer = setInterval(pollEngagement, 5000); // Every 5s
  }

  function stopEngagementPoll() {
    if (engagementPollTimer) { clearInterval(engagementPollTimer); engagementPollTimer = null; }
  }

  function pollEngagement() {
    if (!isOnline || currentPage !== 'feed' || visiblePostIds.size === 0) return;
    const ids = Array.from(visiblePostIds).join(',');
    api(`posts.php?action=engagement&post_ids=${ids}`).then(data => {
      Object.entries(data.posts || {}).forEach(([postId, eng]) => {
        updatePostEngagement(postId, eng);
      });
    }).catch(() => {});
  }

  function updatePostEngagement(postId, eng) {
    // Update reaction count
    const rtot = document.getElementById('rtot' + postId);
    if (rtot && eng.reaction_count !== undefined) {
      rtot.textContent = fmtCount(eng.reaction_count);
    }
    
    // Update comment count
    const cmc = document.getElementById('cmc' + postId);
    if (cmc && eng.comment_count !== undefined) {
      cmc.textContent = `${eng.comment_count} comment${eng.comment_count != 1 ? 's' : ''}`;
    }
    
    // Update repost count
    const repcnt = document.getElementById('repcnt' + postId);
    if (repcnt && eng.repost_count !== undefined) {
      repcnt.dataset.val = eng.repost_count;
      repcnt.textContent = eng.repost_count > 0 ? fmtCount(eng.repost_count) : '0';
      repcnt.style.display = eng.repost_count > 0 ? 'inline' : 'none';
    }

    // Update reactions emojis display
    if (eng.top_reactions && eng.top_reactions.length) {
      const reactionsSpan = document.querySelector(`#p${postId} .pst span:first-child`);
      if (reactionsSpan) {
        reactionsSpan.style.fontSize = '.92rem';
        reactionsSpan.textContent = eng.top_reactions.join('');
      }
    }
  }

  function checkNewPosts() {
    if (!isOnline || currentPage !== 'feed') return;
    api(`posts.php?action=feed&offset=0`).then(data => {
      if (!data.posts || !data.posts.length) return;
      const newestId = data.posts[0].id;
      if (latestPostId === 0) { latestPostId = newestId; return; }
      if (newestId > latestPostId) {
        // New posts exist — show a "New posts" banner
        const newCount = data.posts.filter(p => p.id > latestPostId).length;
        latestPostId = newestId;
        showNewPostsBanner(newCount, data.posts.filter(p => p.id > (latestPostId - newCount)));
      }
    }).catch(() => {});
  }

  function showNewPostsBanner(count, posts) {
    document.getElementById('new-posts-banner')?.remove();
    const banner = document.createElement('div');
    banner.id = 'new-posts-banner';
    banner.innerHTML = `<span>🔄 ${count} new post${count > 1 ? 's' : ''}</span><span style="font-size:.75rem;opacity:.8">Click to load</span>`;
    banner.style.cssText = `position:fixed;top:62px;left:50%;transform:translateX(-50%);background:var(--navy);color:#fff;
      padding:10px 22px;border-radius:24px;font-size:.85rem;font-weight:600;z-index:500;cursor:pointer;
      display:flex;flex-direction:column;align-items:center;gap:2px;box-shadow:0 4px 16px rgba(0,0,0,.25);
      animation:slideDown .3s ease`;
    banner.onclick = () => {
      banner.remove();
      feedOffset = 0;
      latestPostId = 0;
      loadFeed(false);
      window.scrollTo({ top: 0, behavior: 'smooth' });
    };
    document.body.appendChild(banner);
    // Auto-dismiss after 8s
    setTimeout(() => banner?.remove(), 8000);
  }

  // Poll for new messages every 30s (badge count)
  setInterval(() => {
    if (!isOnline) return;
    api('messaging.php?action=unread_count').then(d => {
      const badge = document.getElementById('msg-badge');
      if (badge) { badge.textContent = d.count; badge.style.display = d.count > 0 ? '' : 'none'; }
    }).catch(() => {});
  }, 30000);

  // Start feed polling when on feed page
  startFeedPoll();
  startEngagementPoll();

  // ── #5 & #13: Live timestamp updates every 60s ──
  setInterval(updateAllTimestamps, 60000);
  
  function updateAllTimestamps() {
    document.querySelectorAll('[data-posted-at]').forEach(el => {
      const timestamp = el.dataset.postedAt;
      if (!timestamp) return;
      const ago = calculateTimeAgo(timestamp);
      if (ago) el.textContent = ago;
    });
  }
  
  function calculateTimeAgo(datetime) {
    const now = Math.floor(Date.now() / 1000);
    const then = Math.floor(new Date(datetime.replace(' ', 'T')).getTime() / 1000);
    const diff = now - then;
    
    if (diff < 60) return '';
    if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    if (diff < 604800) return Math.floor(diff / 86400) + 'd ago';
    if (diff < 2592000) return Math.floor(diff / 604800) + 'w ago';
    
    const d = new Date(then * 1000);
    return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  }

  return { nav, openPM, closePM, addEmoji, previewPostImg, removePostImg, submitPost, toggleProfile, toggleNotifs, markNotifsRead, search, react, quickLike, showRP, schedRP, hideRP, clearRP, repost, sharePost, toggleTxt, toggleCm, addComment, likeComment, deletePost, saveProfile, previewAvatar, filterJobs, selectJob, saveJob, applyJob, switchNetTab, respondConn, respondConnProfile, connect, removeConn, openConv, filterConvs, sendMsg, messageUser, logout, toast, loadMore, closeDrops, showReportModal, submitReport, blockUser, openPostJobModal, submitJobPosting };
})();
