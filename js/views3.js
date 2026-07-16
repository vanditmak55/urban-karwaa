// ===========================================================================
// Urban Karwaa — Articles views (public list + admin management)
// ===========================================================================

// Helper: read a file as base64 data URL
function _readImgBase64(file) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(reader.result);
    reader.onerror = () => reject(new Error('Failed to read file'));
    reader.readAsDataURL(file);
  });
}

// Helper: format epoch ms to readable date
function _fmtDate(ms) {
  if (!ms) return '—';
  const d = new Date(ms);
  return d.toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
}

// Helper: truncate text
function _truncate(str, len = 120) {
  if (!str) return '';
  return str.length > len ? str.slice(0, len) + '…' : str;
}

// ------------------------------------------------------------------ PUBLIC ARTICLES LIST
Views.articles = async function () {
  UI.renderNav(state.profile); UI.renderFooter(true);
  const root = UI.el(`<div class="page">
    <h1 class="page-title">Insights</h1>
    <div id="articlesList" class="articles-grid"><div class="skeleton-card"><div class="skeleton skeleton-cover"></div><div class="skeleton-body"><div class="skeleton skeleton-line w-40"></div><div class="skeleton skeleton-line title"></div><div class="skeleton skeleton-line w-80"></div></div></div><div class="skeleton-card"><div class="skeleton skeleton-cover"></div><div class="skeleton-body"><div class="skeleton skeleton-line w-40"></div><div class="skeleton skeleton-line title"></div><div class="skeleton skeleton-line w-80"></div></div></div><div class="skeleton-card"><div class="skeleton skeleton-cover"></div><div class="skeleton-body"><div class="skeleton skeleton-line w-40"></div><div class="skeleton skeleton-line title"></div><div class="skeleton skeleton-line w-80"></div></div></div></div>
  </div>`);
  UI.mount(root);

  try {
    const articles = await API.articles.all();
    const grid = root.querySelector('#articlesList');

    if (!articles.length) {
      grid.innerHTML = `<div class="empty-state">
        <div class="empty-icon">📰</div>
        <h3>No articles yet</h3>
        <p class="muted">Check back soon for updates and news.</p>
      </div>`;
      return;
    }

    grid.innerHTML = articles.map(a => `
      <div class="article-card" data-id="${E(a.id)}">
        ${a.coverImage ? `<div class="article-cover"><img src="${E(a.coverImage)}" alt="" /></div>` : `<div class="article-cover placeholder"><span>📄</span></div>`}
        <div class="article-card-body">
          <div class="article-meta">
            <span class="muted" style="font-size:11px">${_fmtDate(a.publishedAt || a.createdAt)}</span>
          </div>
          <h3 class="article-title">${E(a.title)}</h3>
          <p class="article-summary muted">${E(_truncate(a.summary))}</p>
        </div>
      </div>
    `).join('');

    // Clicking a card opens the full article
    const cards = [...grid.querySelectorAll('.article-card')];
    cards.forEach(card => {
      card.style.cursor = 'pointer';
      card.onclick = () => navigate(`/articles/view?id=${card.dataset.id}`);
    });
    // Fade cards in once they actually scroll into view (they start at
    // opacity:0 via CSS until a .in-view class is added).
    const cardsObs = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.classList.add('in-view');
          cardsObs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.2 });
    cards.forEach(card => cardsObs.observe(card));
    UI.initTilt(grid);
  } catch (e) {
    root.querySelector('#articlesList').innerHTML = `<p class="muted">Failed to load articles: ${E(e.message)}</p>`;
  }
};

// ------------------------------------------------------------------ ARTICLE VIEW (single article, public)
Views.articleView = async function (id) {
  UI.renderNav(state.profile); UI.renderFooter(true);
  if (!id) { navigate('/articles'); return; }

  UI.loading();
  try {
    const a = await API.articles.get(id);
    if (!a) { UI.toast('Article not found'); navigate('/articles'); return; }

    const words = (a.body || '').trim().split(/\s+/).filter(Boolean).length;
    const readMins = Math.max(1, Math.round(words / 200));
    const hasCover = !!a.coverImage;

    const root = UI.el(`<div class="article-view">
      <div id="readProgress" class="read-progress"></div>
      <button class="av-back" onclick="navigate('/articles')" aria-label="Back to Articles">← Back to Articles</button>
      <div class="page narrow av-body-wrap">
        ${hasCover ? `<div class="av-cover"><img src="${E(a.coverImage)}" alt="" /></div>` : ''}
        <div class="article-view-meta">
          <span class="av-date">${_fmtDate(a.publishedAt || a.createdAt)}</span>
          <span class="av-dot">&middot;</span>
          <span class="av-readtime">${readMins} min read</span>
        </div>
        <h1 class="article-view-title">${E(a.title)}</h1>
        ${a.summary ? `<p class="article-view-summary">${E(a.summary)}</p>` : ''}
        <div class="article-view-body">${_renderBody(a.body)}</div>
        ${(a.tags || []).length ? `<div class="article-view-tags">${a.tags.map(t => `<span class="pill">${E(t)}</span>`).join('')}</div>` : ''}
      </div>
    </div>`);
    UI.mount(root);

    // Reading-progress bar: how far through the article the reader is.
    (() => {
      const bar = document.getElementById('readProgress');
      if (!bar) return;
      const onScroll = () => {
        if (!document.body.contains(bar)) { window.removeEventListener('scroll', onScroll); return; }
        const h = document.documentElement;
        const pct = (h.scrollTop / Math.max(1, h.scrollHeight - h.clientHeight)) * 100;
        bar.style.width = Math.min(100, Math.max(0, pct)) + '%';
      };
      window.addEventListener('scroll', onScroll, { passive: true });
      onScroll();
    })();
  } catch (e) {
    UI.mount(UI.el(`<div class="page"><p>Failed to load article.</p><button class="btn" onclick="navigate('/articles')">Back</button></div>`));
  }
};

// Simple body renderer: converts newlines to paragraphs
function _renderBody(text) {
  if (!text) return '';
  return text.split(/\n\n+/).map(p => {
    const html = E(p).replace(/\n/g, '<br/>').replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>');
    return `<p>${html}</p>`;
  }).join('');
}

// ------------------------------------------------------------------ ADMIN: ARTICLES TAB
function adminArticles(body) {
  body.innerHTML = `<button class="btn" id="addArticle">+ New Article</button><div id="articleAdminList" style="margin-top:14px"><div class="spinner"></div></div>`;
  body.querySelector('#addArticle').onclick = () => adminArticleForm(body, null);

  loadAdminArticles(body);
}

async function loadAdminArticles(body) {
  const list = body.querySelector('#articleAdminList');
  if (!list) return;
  try {
    const articles = await API.articles.all();
    if (!articles.length) {
      list.innerHTML = `<p class="muted">No articles yet. Click "+ New Article" to create one.</p>`;
      return;
    }
    list.innerHTML = '';
    articles.forEach(a => {
      const item = UI.el(`<div class="list-item">
        <div style="flex:1">
          <b>${E(a.title)}</b>
          <div class="muted">${_fmtDate(a.publishedAt || a.createdAt)}</div>
        </div>
        <button class="btn sm ghost" data-e>Edit</button>
        <button class="btn sm danger" data-d>Delete</button>
      </div>`);
      item.querySelector('[data-e]').onclick = () => adminArticleForm(body, a);
      item.querySelector('[data-d]').onclick = async () => {
        if (confirm(`Delete "${a.title}"?`)) {
          await API.articles.remove(a.id);
          loadAdminArticles(body);
        }
      };
      list.appendChild(item);
    });
  } catch (e) {
    list.innerHTML = `<p class="muted">Failed to load: ${E(e.message)}</p>`;
  }
}

// ------------------------------------------------------------------ ADMIN: ARTICLE FORM
function adminArticleForm(body, article) {
  const isEdit = !!article;

  body.innerHTML = `
    <div class="article-form">
      <div class="articles-header" style="margin-bottom:16px">
        <h3 style="margin:0">${isEdit ? 'Edit Article' : 'New Article'}</h3>
        <button class="btn ghost sm" id="backToList">← Back</button>
      </div>

      <label class="field">
        <span>Title *</span>
        <input id="aTitle" value="${E(article?.title || '')}" placeholder="Article title" />
      </label>

      <label class="field">
        <span>Slug</span>
        <input id="aSlug" value="${E(article?.slug || '')}" placeholder="auto-generated-from-title" />
      </label>

      <label class="field">
        <span>Summary</span>
        <textarea id="aSummary" rows="3" placeholder="Brief description of the article">${E(article?.summary || '')}</textarea>
      </label>

      <label class="field">
        <span>Body *</span>
        <div class="editor-toolbar">
          <button type="button" class="btn ghost sm" id="boldBtn" title="Bold (Ctrl+B)"><b>B</b></button>
        </div>
        <textarea id="aBody" rows="14" placeholder="Full article content (plain text — double newline for paragraphs, **bold** for bold text)">${E(article?.body || '')}</textarea>
      </label>

      <label class="field">
        <span>Cover Image</span>
        <div class="cover-upload" id="coverArea">
          ${article?.coverImage ? `<img id="coverPreview" src="${E(article.coverImage)}" alt="Cover" />` : `<div id="coverPreview" class="cover-placeholder"><span>📷 Click or drag to upload</span></div>`}
          <input id="aCover" type="file" accept="image/*" class="hidden" />
        </div>
      </label>

      <label class="field">
        <span>Tags (comma-separated)</span>
        <input id="aTags" value="${E((article?.tags || []).join(', '))}" placeholder="e.g. shuttle, ahmedabad, launch" />
      </label>

      <div class="form-actions">
        <button class="btn block" id="saveArticle">${isEdit ? 'Update Article' : 'Create Article'}</button>
      </div>
    </div>`;

  // Back button
  body.querySelector('#backToList').onclick = () => adminArticles(body);

  // Auto-generate slug from title
  const titleInput = body.querySelector('#aTitle');
  const slugInput = body.querySelector('#aSlug');
  titleInput.addEventListener('input', () => {
    if (!isEdit || !slugInput.value) {
      slugInput.value = titleInput.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/(^-|-$)/g, '');
    }
  });

  // Bold formatting — wraps the selection in **markers**, rendered as <strong> on the public page
  const bodyTextarea = body.querySelector('#aBody');
  const toggleBold = () => {
    const { selectionStart: start, selectionEnd: end, value: val } = bodyTextarea;
    const selected = val.slice(start, end);
    const insertText = selected ? `**${selected}**` : '****';
    bodyTextarea.value = val.slice(0, start) + insertText + val.slice(end);
    bodyTextarea.focus();
    if (selected) bodyTextarea.setSelectionRange(start, start + insertText.length);
    else bodyTextarea.setSelectionRange(start + 2, start + 2);
  };
  body.querySelector('#boldBtn').onclick = toggleBold;
  bodyTextarea.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'b') { e.preventDefault(); toggleBold(); }
  });

  // Cover image upload
  let coverBase64 = article?.coverImage || '';
  const coverArea = body.querySelector('#coverArea');
  const coverInput = body.querySelector('#aCover');

  coverArea.onclick = (e) => { if (e.target !== coverInput) coverInput.click(); };

  coverInput.onchange = async (e) => {
    const file = e.target.files[0];
    if (!file) return;
    if (!file.type.startsWith('image/')) return UI.toast('Please select an image file.');
    if (file.size > 5 * 1024 * 1024) return UI.toast('Image must be under 5MB.');
    try {
      coverBase64 = await _readImgBase64(file);
      coverArea.innerHTML = `<img id="coverPreview" src="${coverBase64}" alt="Cover" /><input id="aCover" type="file" accept="image/*" class="hidden" />`;
      body.querySelector('#aCover').onchange = coverInput.onchange;
      body.querySelector('#coverArea').onclick = coverArea.onclick;
    } catch (err) { UI.toast('Failed to read image'); }
  };

  // Drag & drop for cover
  coverArea.addEventListener('dragover', (e) => { e.preventDefault(); coverArea.classList.add('dragover'); });
  coverArea.addEventListener('dragleave', () => coverArea.classList.remove('dragover'));
  coverArea.addEventListener('drop', (e) => {
    e.preventDefault(); coverArea.classList.remove('dragover');
    const file = e.dataTransfer.files[0];
    if (file) { coverInput.files = e.dataTransfer.files; coverInput.dispatchEvent(new Event('change')); }
  });

  // Save
  body.querySelector('#saveArticle').onclick = async () => {
    const data = {
      title: body.querySelector('#aTitle').value.trim(),
      slug: body.querySelector('#aSlug').value.trim(),
      summary: body.querySelector('#aSummary').value.trim(),
      body: body.querySelector('#aBody').value.trim(),
      coverImage: coverBase64,
      tags: body.querySelector('#aTags').value.split(',').map(t => t.trim()).filter(Boolean),
    };

    if (!data.title) return UI.toast('Title is required.');
    if (!data.body) return UI.toast('Article body is required.');

    const btn = body.querySelector('#saveArticle');
    btn.disabled = true; btn.textContent = 'Saving…';

    try {
      if (isEdit) {
        await API.articles.update(article.id, data);
        UI.toast('Article updated');
      } else {
        await API.articles.create(data);
        UI.toast('Article created');
      }
      adminArticles(body);
    } catch (e) {
      btn.disabled = false; btn.textContent = isEdit ? 'Update Article' : 'Create Article';
      UI.toast(e.message || 'Save failed');
    }
  };
}

// ------------------------------------------------------------------ LOCATION-BASED AREA SUGGESTIONS
// Curated "famous areas" per city, shown as pickup/drop suggestions once we know
// (via geolocation + reverse geocoding) which city the visitor is in.
const CITY_AREAS = {
  'ahmedabad': ['Thaltej', 'Sarkhej', 'Bopal', 'Satellite', 'Vastrapur', 'SG Highway', 'Maninagar',
    'Naranpura', 'Gota', 'Chandkheda', 'CG Road', 'Navrangpura', 'Prahlad Nagar', 'Bodakdev', 'Vastral'],
  'gandhinagar': ['Sector 21', 'Sector 11', 'Infocity', 'Kudasan', 'Raysan', 'Pethapur'],
  'vadodara': ['Alkapuri', 'Sayajigunj', 'Fatehgunj', 'Manjalpur', 'Karelibaug', 'Gotri', 'Akota', 'Vasna'],
  'surat': ['Adajan', 'Vesu', 'Citylight', 'Piplod', 'Varachha', 'Katargam', 'Athwa'],
  'rajkot': ['Kalawad Road', 'University Road', 'Race Course', 'Mavdi', 'Gondal Road'],
  'delhi': ['Connaught Place', 'Dwarka', 'Rohini', 'Saket', 'Karol Bagh', 'Lajpat Nagar',
    'Vasant Kunj', 'Janakpuri', 'Rajouri Garden', 'Noida', 'Gurgaon'],
  'mumbai': ['Andheri', 'Bandra', 'Borivali', 'Powai', 'Thane', 'Dadar', 'Malad', 'Goregaon',
    'Navi Mumbai', 'Chembur'],
  'pune': ['Kothrud', 'Hinjewadi', 'Baner', 'Viman Nagar', 'Hadapsar', 'Aundh', 'Wakad', 'Kharadi'],
  'bangalore': ['Whitefield', 'Koramangala', 'Indiranagar', 'Electronic City', 'HSR Layout',
    'Marathahalli', 'Jayanagar', 'MG Road'],
  'hyderabad': ['Hitech City', 'Gachibowli', 'Banjara Hills', 'Madhapur', 'Kukatpally',
    'Secunderabad', 'Jubilee Hills'],
  'chennai': ['T Nagar', 'Adyar', 'Velachery', 'Anna Nagar', 'OMR', 'Tambaram', 'Porur'],
  'kolkata': ['Salt Lake', 'Park Street', 'Howrah', 'New Town', 'Behala', 'Rajarhat'],
};
// Common alternate names Google's geocoder may return for the same city.
const CITY_ALIASES = {
  'new delhi': 'delhi', 'ncr': 'delhi', 'gurugram': 'delhi', 'noida': 'delhi',
  'bengaluru': 'bangalore', 'greater mumbai': 'mumbai', 'pune city': 'pune',
};

// Reverse-geocodes the visitor's browser location to a city, then hands the
// matching area list to `cb`. No-ops silently if geolocation/Maps aren't
// available or permission is denied — suggestions are a nice-to-have, not a
// requirement for filling in the form by hand.
function detectNearbyAreas(cb) {
  if (!navigator.geolocation || !window.onMapsReady) return;
  navigator.geolocation.getCurrentPosition((pos) => {
    window.onMapsReady(() => {
      const geocoder = new google.maps.Geocoder();
      const latlng = { lat: pos.coords.latitude, lng: pos.coords.longitude };
      geocoder.geocode({ location: latlng }, (results, status) => {
        if (status !== 'OK' || !results || !results.length) return;
        const comp = results.find(r => r.address_components.some(c => c.types.includes('locality')));
        if (!comp) return;
        const localityPart = comp.address_components.find(c => c.types.includes('locality'));
        const rawCity = (localityPart?.long_name || '').trim();
        const key = CITY_ALIASES[rawCity.toLowerCase()] || rawCity.toLowerCase();
        if (CITY_AREAS[key]) cb(rawCity, CITY_AREAS[key]);
      });
    });
  }, () => {}, { timeout: 6000, maximumAge: 10 * 60 * 1000 });
}

// ------------------------------------------------------------------ PUBLIC SURVEY FORM
Views.survey = function () {
  UI.renderNav(state.profile); UI.renderFooter(true);
  const root = UI.el(`<div class="page narrow">
    <h1 class="page-title">Inquire with us</h1>
    <p class="muted" style="margin:-12px 0 20px">Tell us a bit about yourself and we'll get in touch to help plan your commute.</p>
    <div class="form-card">
      <label class="field"><span>Full Name *</span><input id="sName" placeholder="Your full name" /></label>
      <label class="field"><span>Email *</span><input id="sEmail" type="email" placeholder="you@example.com" /></label>
      <label class="field"><span>Mobile Number *</span><input id="sPhone" placeholder="10-digit number" /></label>
      <div class="form-row">
        <label class="field half"><span>Pickup Location *</span>
          <input id="sPickup" list="areaSuggestions" placeholder="e.g. Satellite, Ahmedabad" /></label>
        <label class="field half"><span>Drop Location *</span>
          <input id="sDrop" list="areaSuggestions" placeholder="e.g. Gandhinagar Infocity" /></label>
      </div>
      <div class="muted" id="areaHint" style="font-size:12px;margin:-6px 0 14px"></div>
      <datalist id="areaSuggestions"></datalist>
      <label class="field"><span>Describe your needs</span><textarea id="sNotes" rows="3" placeholder="Anything specific we should know about your commute?"></textarea></label>
      <button class="btn block" id="surveySubmit">Submit</button>
    </div>
  </div>`);
  UI.mount(root);

  UI.bindPhone(root.querySelector('#sPhone'));

  // Suggest famous local areas — triggered the first time the user focuses
  // either location field (avoids an immediate permission prompt on page load).
  let _areasLoaded = false;
  const loadAreas = () => {
    if (_areasLoaded) return;
    _areasLoaded = true;
    detectNearbyAreas((city, areas) => {
      const list = root.querySelector('#areaSuggestions');
      const hint = root.querySelector('#areaHint');
      if (!list) return;
      list.innerHTML = areas.map(a => `<option value="${E(a)}"></option>`).join('');
      if (hint) hint.textContent = `Popular areas near ${city}: ${areas.slice(0, 5).join(', ')}…`;
    });
  };
  root.querySelector('#sPickup').addEventListener('focus', loadAreas);
  root.querySelector('#sDrop').addEventListener('focus', loadAreas);

  root.querySelector('#surveySubmit').onclick = async () => {
    const name = root.querySelector('#sName').value.trim();
    const email = root.querySelector('#sEmail').value.trim();
    const phone = root.querySelector('#sPhone').value.trim();
    const pickupLocation = root.querySelector('#sPickup').value.trim();
    const dropLocation = root.querySelector('#sDrop').value.trim();
    const notes = root.querySelector('#sNotes').value.trim();

    if (!name || name.length < 2) return UI.toast('Please enter your name.');
    if (!/^[^@\s]+@[^@\s]+\.[^@\s]+$/.test(email)) return UI.toast('Please enter a valid email.');
    if (!UI.isPhone(phone)) { root.querySelector('#sPhone')._validatePhone(); return UI.toast('Please enter 10 digits.'); }
    if (!pickupLocation) return UI.toast('Please enter your pickup location.');
    if (!dropLocation) return UI.toast('Please enter your drop location.');

    const btn = root.querySelector('#surveySubmit');
    btn.disabled = true; btn.textContent = 'Submitting…';

    try {
      await API.surveys.submit({ name, email, phone, pickupLocation, dropLocation, notes });
      root.querySelector('.form-card').innerHTML = `
        <div class="center" style="padding:32px 0">
          <div style="font-size:48px;margin-bottom:12px">✅</div>
          <h2 style="margin:0 0 8px">Thank you!</h2>
          <p class="muted">Your response has been recorded. We appreciate your time.</p>
          <button class="btn" onclick="navigate('/')" style="margin-top:16px">Back to Home</button>
        </div>`;
    } catch (e) {
      btn.disabled = false; btn.textContent = 'Submit';
      UI.toast(e.message || 'Submission failed. Please try again.');
    }
  };
};

// ------------------------------------------------------------------ ADMIN: SURVEYS TAB
function adminSurveys(body) {
  body.innerHTML = `<div id="surveyAdminList"><div class="spinner"></div></div>`;
  loadAdminSurveys(body);
}

async function loadAdminSurveys(body) {
  const list = body.querySelector('#surveyAdminList');
  if (!list) return;
  try {
    const responses = await API.surveys.all();
    if (!responses.length) {
      list.innerHTML = `<p class="muted">No survey responses yet.</p>`;
      return;
    }
    list.innerHTML = `<div class="survey-count" style="margin-bottom:14px;font-weight:700">${responses.length} response${responses.length > 1 ? 's' : ''}</div>`;
    responses.forEach(r => {
      const item = UI.el(`<div class="list-item">
        <div style="flex:1">
          <b>${E(r.name)}</b>
          <div class="muted">${E(r.email)} · ${E(r.phone)} · ${E(r.pickupLocation)} → ${E(r.dropLocation)}</div>
          ${r.notes ? `<div class="muted" style="font-size:12.5px;margin-top:2px">"${E(r.notes)}"</div>` : ''}
          <div class="muted" style="font-size:11px">${_fmtDate(r.createdAt)}</div>
        </div>
        <button class="btn sm danger" data-d="${E(r.id)}">Delete</button>
      </div>`);
      item.querySelector('[data-d]').onclick = async () => {
        if (confirm('Delete this response?')) {
          await API.surveys.remove(r.id);
          loadAdminSurveys(body);
        }
      };
      list.appendChild(item);
    });
  } catch (e) {
    list.innerHTML = `<p class="muted">Failed to load: ${E(e.message)}</p>`;
  }
}
