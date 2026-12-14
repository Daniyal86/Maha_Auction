<?php
// includes/footer.php
?>
  <?php if (empty($hide_public_footer)): ?>
  <!-- Global Footer -->
  <footer class="bg-gradient-to-b from-slate-900 via-slate-950 to-black text-slate-400 border-t border-slate-800/80 pt-10 sm:pt-16 pb-6 sm:pb-8 relative overflow-hidden font-sans mt-auto">
    <!-- Top Decorative Line with Glow -->
    <div class="absolute top-0 left-0 right-0 h-[2px] bg-gradient-to-r from-transparent via-emerald-500/50 to-transparent"></div>
    
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
      <!-- Main Grid Layout (Explore & Portals side-by-side on mobile) -->
      <div class="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-5 gap-x-6 gap-y-8 lg:gap-12 pb-8 sm:pb-12 border-b border-slate-800/60">
        
        <!-- Brand Info Column -->
        <div class="space-y-4 col-span-2 lg:col-span-2">
          <a href="index.php" class="flex items-center space-x-2 group">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white shadow-md shadow-emerald-900/30 group-hover:scale-105 transition-transform duration-300">
              <i data-lucide="building-2" class="h-6 w-6"></i>
            </div>
            <span class="text-2xl font-black tracking-tight text-white">Maha<span class="text-emerald-500">Auctions</span></span>
          </a>
          <p class="text-sm text-slate-400 leading-relaxed max-w-sm">
            Maharashtra's premier statutory auction portal for bank-enforced assets, commercial properties, and residential lands under the SARFAESI Act.
          </p>
          
          <!-- Social Icons -->
          <div class="flex items-center space-x-3 pt-3">
            <!-- Instagram -->
            <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" 
               class="w-10 h-10 rounded-xl bg-slate-800/40 border border-slate-700/40 flex items-center justify-center text-slate-400 hover:text-white hover:border-transparent hover:bg-gradient-to-tr hover:from-amber-500 hover:via-pink-500 hover:to-purple-600 transition-all duration-300 shadow-md group/social" 
               title="Instagram">
              <svg class="w-5 h-5 stroke-current fill-none group-hover/social:scale-110 transition-transform duration-300" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
              </svg>
            </a>
            <!-- LinkedIn -->
            <a href="https://linkedin.com" target="_blank" rel="noopener noreferrer" 
               class="w-10 h-10 rounded-xl bg-slate-800/40 border border-slate-700/40 flex items-center justify-center text-slate-400 hover:text-white hover:border-transparent hover:bg-[#0a66c2] transition-all duration-300 shadow-md group/social" 
               title="LinkedIn">
              <svg class="w-5 h-5 fill-current group-hover/social:scale-110 transition-transform duration-300" viewBox="0 0 24 24">
                <path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.32 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.79M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"></path>
              </svg>
            </a>
            <!-- Facebook -->
            <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" 
               class="w-10 h-10 rounded-xl bg-slate-800/40 border border-slate-700/40 flex items-center justify-center text-slate-400 hover:text-white hover:border-transparent hover:bg-[#1877f2] transition-all duration-300 shadow-md group/social" 
               title="Facebook">
              <svg class="w-5 h-5 fill-current group-hover/social:scale-110 transition-transform duration-300" viewBox="0 0 24 24">
                <path d="M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.84 3.44 8.87 8 9.8V15H8v-3h2V9.5C10 7.57 11.57 6 13.5 6H16v3h-2c-.55 0-1 .45-1 1v2h3v3h-3v6.95c4.56-.93 8-4.96 8-9.75z"></path>
              </svg>
            </a>
            <!-- Twitter / X -->
            <a href="https://twitter.com" target="_blank" rel="noopener noreferrer" 
               class="w-10 h-10 rounded-xl bg-slate-800/40 border border-slate-700/40 flex items-center justify-center text-slate-400 hover:text-white hover:border-transparent hover:bg-black transition-all duration-300 shadow-md group/social" 
               title="Twitter / X">
              <svg class="w-4 h-4 fill-current group-hover/social:scale-110 transition-transform duration-300" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"></path>
              </svg>
            </a>
          </div>
        </div>

        <!-- Explore Columns -->
        <div>
          <h3 class="text-white font-bold text-sm tracking-wider uppercase mb-4 relative after:content-[''] after:absolute after:bottom-[-6px] after:left-0 after:w-8 after:h-[2px] after:bg-emerald-500">Explore</h3>
          <ul class="space-y-2.5 text-sm pt-2">
            <li>
              <a href="index.php" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>Home</span>
              </a>
            </li>
            <li>
              <a href="search.php" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>Data Surfing</span>
              </a>
            </li>
            <li>
              <a href="loan_enquiry.php" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>Loan Enquiry</span>
              </a>
            </li>
            <li>
              <a href="agents.php" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>Verified Agents</span>
              </a>
            </li>
            <li>
              <a href="about.php" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>About Portal</span>
              </a>
            </li>
          </ul>
        </div>

        <!-- Portals Columns -->
        <div>
          <h3 class="text-white font-bold text-sm tracking-wider uppercase mb-4 relative after:content-[''] after:absolute after:bottom-[-6px] after:left-0 after:w-8 after:h-[2px] after:bg-emerald-500">Portals</h3>
          <ul class="space-y-2.5 text-sm pt-2">
            <li>
              <a href="buyer_dashboard.php" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>Buyer Console</span>
              </a>
            </li>
            <li>
              <a href="seller_dashboard.php" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>Seller Desk</span>
              </a>
            </li>
            <li>
              <a href="lawyer_dashboard.php" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>Legal Panel</span>
              </a>
            </li>
            <li>
              <a href="admin_dashboard.php" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>Admin Dashboard</span>
              </a>
            </li>
            <li>
              <a href="#" class="text-slate-400 hover:text-emerald-400 hover:translate-x-1 inline-flex items-center transition-all duration-300 group">
                <i data-lucide="chevron-right" class="w-3.5 h-3.5 mr-1 text-slate-600 group-hover:text-emerald-400 transition-colors"></i>
                <span>SARFAESI Rules</span>
              </a>
            </li>
          </ul>
        </div>

        <!-- Contact Support Column -->
        <div class="col-span-2 md:col-span-2 lg:col-span-1">
          <h3 class="text-white font-bold text-sm tracking-wider uppercase mb-4 relative after:content-[''] after:absolute after:bottom-[-6px] after:left-0 after:w-8 after:h-[2px] after:bg-emerald-500">Contact Details</h3>
          <ul class="space-y-4 text-sm text-slate-400 pt-2">
            <li class="flex items-start space-x-3 group">
              <i data-lucide="map-pin" class="w-5 h-5 text-emerald-500 shrink-0 mt-0.5 group-hover:scale-110 transition-transform"></i>
              <span>Office No. 8, First Floor, Charudataa Chambers, Kanhere Wadi, Near C.B.S. Signal, Nashik, Maharashtra, India - 422001</span>
            </li>
            <li class="flex items-center space-x-3 group">
              <i data-lucide="phone" class="w-4.5 h-4.5 text-emerald-500 shrink-0 group-hover:scale-110 transition-transform"></i>
              <span>+91 96044 96521</span>
            </li>
            <li class="flex items-center space-x-3 group">
              <i data-lucide="mail" class="w-4.5 h-4.5 text-emerald-500 shrink-0 group-hover:scale-110 transition-transform"></i>
              <span>support@mahaauctions.gov.in</span>
            </li>
            <li class="flex items-center space-x-3 group">
              <i data-lucide="clock" class="w-4.5 h-4.5 text-emerald-500 shrink-0 group-hover:scale-110 transition-transform"></i>
              <span>24x7 We Provide Service</span>
            </li>
          </ul>
        </div>

      </div>

      <!-- Bottom Credits and Certifications -->
      <div class="pt-8 flex flex-col md:flex-row items-center justify-between gap-4 text-xs text-slate-500">
        <div class="text-center md:text-left space-y-1">
          <p class="font-medium text-slate-400">MahaAuctions © 2026 Maharashtra statutory portal. All rights reserved.</p>
          <p class="text-slate-600">SARFAESI Securities enforcement division | Registered DM certified partners</p>
        </div>
        <div class="flex items-center space-x-6">
          <a href="#" class="hover:text-emerald-500 transition-colors">Privacy Policy</a>
          <a href="#" class="hover:text-emerald-500 transition-colors">Terms of Service</a>
          <a href="#" class="hover:text-emerald-500 transition-colors">Disclaimer</a>
        </div>
      </div>

    </div>
  </footer>

  <?php require_once __DIR__ . '/share_modal.php'; ?>

  <!-- Live Visitor Activity Widget (Compact on mobile: LIVE + number; tap to expand!) -->
  <div id="live-activity-pill"
       class="fixed top-[88px] right-3 sm:right-5 z-30 max-w-[260px] sm:max-w-[300px] bg-white/95 backdrop-blur-md border border-slate-200/80 shadow-[0_8px_24px_-4px_rgba(15,23,42,0.12),0_2px_6px_-1px_rgba(15,23,42,0.06)] rounded-full p-1 sm:pl-2 sm:pr-4 sm:py-1.5 flex items-center gap-2 sm:gap-2.5 cursor-pointer sm:cursor-default transition-shadow duration-200">
    <!-- Light inner LIVE badge with blinking red dot -->
    <!-- Red LIVE badge with white blinking dot -->
<span class="inline-flex items-center gap-1.5 bg-red-600 border border-red-600 text-white text-[9.5px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full shrink-0 shadow-sm">
  <span class="relative flex h-2 w-2 shrink-0" aria-hidden="true">
    <span class="animate-ping motion-reduce:animate-none absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
    <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
  </span>
  <span>LIVE</span>
</span>
    <span class="text-xs sm:text-[13px] font-black text-slate-900 tabular-nums pr-2 sm:pr-0" id="live-activity-count">--</span>
    <!-- Expanded details: always shown on desktop, toggled on tap on mobile -->
    <div id="live-activity-details" class="hidden sm:block min-w-0 flex-1 leading-tight">
      <div class="text-[11px] font-bold text-slate-900 truncate">buyers online</div>
      <p id="live-activity-feed-text" class="text-[9.5px] font-medium text-emerald-700 truncate">Checking properties right now</p>
    </div>
  </div>
  <?php endif; ?>

  <!-- Leaflet Map Library Javascript dependency -->
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
  
  <script>
    // Initialize Lucide Icons on load
    if (typeof lucide !== 'undefined') {
      lucide.createIcons();
    }

    // Live Visitor Pill: mobile expand toggle & scroll-synced top offset (compositor-only translate3d)
    (function initLivePillBehavior() {
      const pill = document.getElementById('live-activity-pill');
      if (!pill) return;

      const countEl = document.getElementById('live-activity-count');
      const pillDetails = document.getElementById('live-activity-details');

      if (pillDetails) {
        pill.addEventListener('click', () => {
          if (window.innerWidth >= 640) return;
          const expanded = pill.classList.toggle('is-expanded');
          pillDetails.classList.toggle('hidden', !expanded);
          pill.classList.toggle('pr-3', expanded);
          if (countEl) {
            countEl.classList.toggle('pr-2', !expanded);
          }
        });
      }

      const nav = document.querySelector('body > nav');
      const baseTop = 88;   // Matches top-[88px] (80px navbar + 8px gap)
      const topMargin = 12; // Flush top margin (top-3) once navbar scrolls out of view
      const navGap = 8;

      let rafId = null;
      function syncPillOffset() {
        rafId = null;
        let targetTop = topMargin;
        if (nav) {
          const navBottom = nav.getBoundingClientRect().bottom;
          targetTop = Math.max(topMargin, Math.round(navBottom + navGap));
        }
        const offsetY = Math.min(0, targetTop - baseTop);
        pill.style.transform = `translate3d(0, ${offsetY}px, 0)`;
      }

      function scheduleSync() {
        if (rafId === null) {
          rafId = window.requestAnimationFrame(syncPillOffset);
        }
      }

      syncPillOffset();
      window.addEventListener('scroll', scheduleSync, { passive: true });
      window.addEventListener('resize', scheduleSync, { passive: true });
      window.addEventListener('pageshow', syncPillOffset);
    })();

    // Dynamic Live Visitor Activity Polling
    (function initLiveActivity() {
      const countEl = document.getElementById('live-activity-count');
      const feedEl = document.getElementById('live-activity-feed-text');
      const homeCountEl = document.getElementById('home-live-count');
      const homeFeedContainer = document.getElementById('home-live-feed');
      if (!countEl && !homeCountEl) return;

      let state = { min: 20, max: 150, count: 0, feed: [], feedIdx: 0 };

      function applyCount(val) {
        if (countEl) countEl.textContent = val;
        if (homeCountEl) homeCountEl.textContent = val;
      }

      function rotateFeed() {
        if (!state.feed.length) return;
        const item = state.feed[state.feedIdx % state.feed.length];
        if (feedEl && item) {
          feedEl.textContent = `${item.text} • ${item.time}`;
        }
        state.feedIdx++;
      }

      function renderHomeFeed() {
        if (!homeFeedContainer || !state.feed.length) return;
        homeFeedContainer.innerHTML = state.feed.slice(0, 4).map(item => `
          <div class="flex items-center justify-between gap-2 py-2 px-3 rounded-xl bg-slate-50 border border-slate-100 text-[11px] sm:text-xs">
            <div class="flex items-center gap-2 min-w-0">
              <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 shrink-0"></span>
              <span class="font-semibold text-slate-700 truncate">${item.text}</span>
            </div>
            <span class="text-[10px] font-bold text-slate-400 shrink-0">${item.time}</span>
          </div>
        `).join('');
      }

      function fetchLiveActivity() {
        fetch('api/live_activity.php', { cache: 'no-store' })
          .then(r => r.json())
          .then(data => {
            if (!data || !data.success) return;
            state.min = Number(data.min_users) || 20;
            state.max = Math.max(state.min, Number(data.max_users) || 150);
            state.count = Number(data.count) || state.min;
            state.feed = Array.isArray(data.feed) ? data.feed : [];
            applyCount(state.count);
            rotateFeed();
            renderHomeFeed();
          })
          .catch(() => {});
      }

      // Initial fetch
      fetchLiveActivity();
      // Smooth realistic tick every 7 seconds within [min, max]
      setInterval(() => {
        if (!state.count) return;
        const maxStep = Math.max(1, Math.round((state.max - state.min) * 0.05));
        const delta = Math.floor(Math.random() * (maxStep * 2 + 1)) - maxStep;
        state.count = Math.max(state.min, Math.min(state.max, state.count + delta));
        applyCount(state.count);
        rotateFeed();
      }, 7000);
      // Sync settings & fresh feed every 45 seconds
      setInterval(fetchLiveActivity, 45000);
    })();
  </script>
</body>
</html>
