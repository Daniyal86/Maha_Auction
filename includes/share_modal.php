<!-- includes/share_modal.php -->
<div id="property-share-modal" class="fixed inset-0 z-[100] hidden items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-sm" onclick="if(event.target === this) closePropertyShareModal()">
  <div class="relative w-full max-w-md bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] overflow-y-auto">
    
    <!-- Header -->
    <div class="px-5 py-4 bg-slate-900 text-white flex items-center justify-between">
      <div class="flex items-center space-x-2.5 min-w-0">
        <div class="h-9 w-9 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
          <i data-lucide="share-2" class="h-4 w-4"></i>
        </div>
        <div class="min-w-0">
          <h3 class="text-sm font-black tracking-tight">Share Property</h3>
          <p id="share-modal-prop-title" class="text-[11px] text-slate-300 font-semibold truncate">Property Title</p>
        </div>
      </div>
      <button type="button" onclick="closePropertyShareModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-white hover:bg-white/10 transition-colors min-h-[36px] min-w-[36px] flex items-center justify-center" aria-label="Close share modal">
        <i data-lucide="x" class="h-5 w-5"></i>
      </button>
    </div>

    <div class="p-5 space-y-5">
      <!-- Primary 2 Sharing Options: PDF & Direct URL -->
      <div class="grid grid-cols-2 gap-2.5">
        <a id="share-pdf-link" href="#" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center justify-center p-3.5 rounded-2xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 transition-colors text-center group">
          <div class="h-10 w-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center mb-1.5 shadow-sm">
            <i data-lucide="file-down" class="h-5 w-5"></i>
          </div>
          <span class="text-xs font-black">Share as PDF</span>
          <span class="text-[10px] text-emerald-700 font-semibold">Branded Brochure</span>
        </a>

        <button type="button" onclick="copySharePropertyUrl()" class="flex flex-col items-center justify-center p-3.5 rounded-2xl bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-800 transition-colors text-center">
          <div class="h-10 w-10 rounded-xl bg-slate-900 text-white flex items-center justify-center mb-1.5 shadow-sm">
            <i data-lucide="link" class="h-5 w-5"></i>
          </div>
          <span id="share-copy-card-label" class="text-xs font-black">Copy Direct URL</span>
          <span class="text-[10px] text-slate-500 font-semibold">Social &amp; WhatsApp Ready</span>
        </button>
      </div>

      <!-- Direct URL Input -->
      <div class="space-y-1.5">
        <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Direct Property Link</label>
        <div class="flex items-center gap-2">
          <input type="text" id="share-direct-url" readonly class="flex-1 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-700 focus:outline-none truncate">
          <button type="button" onclick="copySharePropertyUrl()" id="share-copy-btn" class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs font-extrabold shrink-0 transition-colors">
            Copy
          </button>
        </div>
      </div>

      <!-- WhatsApp & Social Sharing -->
      <div class="space-y-2">
        <span class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Quick Share</span>
        <div class="grid grid-cols-4 gap-2">
          <a id="share-whatsapp-btn" href="#" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center justify-center py-2.5 rounded-xl bg-[#25D366]/10 hover:bg-[#25D366]/20 border border-[#25D366]/30 text-[#128C7E] text-[10px] font-extrabold transition-colors">
            <i data-lucide="message-circle" class="h-4 w-4 mb-1"></i>
            <span>WhatsApp</span>
          </a>
          <a id="share-facebook-btn" href="#" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center justify-center py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 border border-blue-200 text-blue-700 text-[10px] font-extrabold transition-colors">
            <i data-lucide="facebook" class="h-4 w-4 mb-1"></i>
            <span>Facebook</span>
          </a>
          <a id="share-linkedin-btn" href="#" target="_blank" rel="noopener noreferrer" class="flex flex-col items-center justify-center py-2.5 rounded-xl bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-700 text-[10px] font-extrabold transition-colors">
            <i data-lucide="linkedin" class="h-4 w-4 mb-1"></i>
            <span>LinkedIn</span>
          </a>
          <button type="button" onclick="nativeShareProperty()" class="flex flex-col items-center justify-center py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 border border-slate-200 text-slate-700 text-[10px] font-extrabold transition-colors">
            <i data-lucide="send" class="h-4 w-4 mb-1"></i>
            <span>More</span>
          </button>
        </div>
      </div>

      <!-- Send via Email Form -->
      <div class="border-t border-slate-100 pt-4 space-y-3">
        <div class="flex items-center space-x-1.5">
          <i data-lucide="mail" class="h-4 w-4 text-emerald-600"></i>
          <span class="text-xs font-black text-slate-800">Send Details to Client via Email</span>
        </div>

        <form id="share-email-form" onsubmit="handleShareEmailSubmit(event)" class="space-y-2.5">
          <input type="hidden" id="share-email-prop-id" value="">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
            <input type="text" id="share-sender-name" placeholder="Your Name" value="<?php echo isset($_SESSION['user']['name']) ? htmlspecialchars($_SESSION['user']['name']) : ''; ?>" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-emerald-500">
            <input type="email" id="share-recipient-email" required placeholder="Client Email *" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-emerald-500">
          </div>
          <textarea id="share-email-message" rows="2" placeholder="Optional note to client..." class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 resize-none"></textarea>
          
          <div id="share-email-status" class="hidden text-xs font-bold p-2.5 rounded-xl"></div>

          <div class="flex gap-2">
            <button type="submit" id="share-email-submit-btn" class="flex-1 bg-emerald-600 hover:bg-emerald-700 text-white py-2.5 rounded-xl text-xs font-extrabold shadow transition-colors flex items-center justify-center space-x-1.5">
              <i data-lucide="send" class="h-3.5 w-3.5"></i>
              <span>Send Email</span>
            </button>
            <a id="share-mailto-fallback" href="#" class="hidden px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold items-center justify-center shrink-0">
              Open App
            </a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
  let _activeShareProp = null;

  function openPropertyShareModal(btnOrData) {
    let data = btnOrData;
    if (btnOrData && btnOrData.dataset) {
      data = {
        id: btnOrData.dataset.id || '',
        title: btnOrData.dataset.title || 'MahaAuctions Property',
        price: btnOrData.dataset.price || '',
        address: btnOrData.dataset.address || '',
        category: btnOrData.dataset.category || ''
      };
    }
    if (!data || !data.id) return;
    _activeShareProp = data;

    const baseUrl = window.location.href.split('?')[0].replace(/\/[^\/]*$/, '');
    const propUrl = `${baseUrl}/property.php?id=${encodeURIComponent(data.id)}`;
    const pdfUrl = `${baseUrl}/property_pdf.php?id=${encodeURIComponent(data.id)}&download=1`;

    const shareText = `Check out this ${data.category || 'verified'} property on MahaAuctions:\n`
      + `*${data.title}*\n`
      + (data.price ? `Price: ${data.price}\n` : '')
      + (data.address ? `Location: ${data.address}\n` : '')
      + `View Details: ${propUrl}\n`
      + `PDF Brochure: ${pdfUrl}`;

    document.getElementById('share-modal-prop-title').textContent = data.title;
    document.getElementById('share-direct-url').value = propUrl;
    document.getElementById('share-pdf-link').href = pdfUrl;
    document.getElementById('share-email-prop-id').value = data.id;
    document.getElementById('share-whatsapp-btn').href = `https://wa.me/?text=${encodeURIComponent(shareText)}`;
    document.getElementById('share-facebook-btn').href = `https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(propUrl)}`;
    document.getElementById('share-linkedin-btn').href = `https://www.linkedin.com/sharing/share-offsite/?url=${encodeURIComponent(propUrl)}`;

    const statusBox = document.getElementById('share-email-status');
    statusBox.classList.add('hidden');
    document.getElementById('share-mailto-fallback').classList.add('hidden');
    document.getElementById('share-copy-btn').textContent = 'Copy';
    document.getElementById('share-copy-card-label').textContent = 'Copy Direct URL';

    const modal = document.getElementById('property-share-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.classList.add('modal-open');
    if (typeof lucide !== 'undefined') lucide.createIcons();
  }

  function closePropertyShareModal() {
    const modal = document.getElementById('property-share-modal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.classList.remove('modal-open');
  }

  function copySharePropertyUrl() {
    const input = document.getElementById('share-direct-url');
    const url = input.value;
    const markCopied = () => {
      document.getElementById('share-copy-btn').textContent = 'Copied!';
      document.getElementById('share-copy-card-label').textContent = 'Link Copied!';
      setTimeout(() => {
        document.getElementById('share-copy-btn').textContent = 'Copy';
        document.getElementById('share-copy-card-label').textContent = 'Copy Direct URL';
      }, 2200);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(url).then(markCopied).catch(() => {
        input.select();
        document.execCommand('copy');
        markCopied();
      });
    } else {
      input.select();
      document.execCommand('copy');
      markCopied();
    }
  }

  function nativeShareProperty() {
    const url = document.getElementById('share-direct-url').value;
    const title = _activeShareProp ? _activeShareProp.title : 'MahaAuctions Property';
    const text = _activeShareProp
      ? `${_activeShareProp.title} (${_activeShareProp.price}) - ${_activeShareProp.address}`
      : 'View this property on MahaAuctions';
    if (navigator.share) {
      navigator.share({ title, text, url }).catch(() => {});
    } else {
      copySharePropertyUrl();
    }
  }

  function handleShareEmailSubmit(e) {
    e.preventDefault();
    const btn = document.getElementById('share-email-submit-btn');
    const statusBox = document.getElementById('share-email-status');
    const mailtoLink = document.getElementById('share-mailto-fallback');

    const formData = new FormData();
    formData.append('property_id', document.getElementById('share-email-prop-id').value);
    formData.append('sender_name', document.getElementById('share-sender-name').value);
    formData.append('recipient_email', document.getElementById('share-recipient-email').value);
    formData.append('message', document.getElementById('share-email-message').value);

    btn.disabled = true;
    btn.textContent = 'Sending...';
    statusBox.classList.add('hidden');

    fetch('api/share_property_email.php', { method: 'POST', body: formData })
      .then(res => res.json())
      .then(data => {
        btn.disabled = false;
        btn.innerHTML = '<i data-lucide="send" class="h-3.5 w-3.5"></i><span>Send Email</span>';
        statusBox.classList.remove('hidden');
        if (data.success) {
          statusBox.className = 'text-xs font-bold p-2.5 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200';
          statusBox.textContent = data.message;
          if (data.mailto_url) {
            mailtoLink.href = data.mailto_url;
            mailtoLink.classList.remove('hidden');
            mailtoLink.classList.add('inline-flex');
          }
        } else {
          statusBox.className = 'text-xs font-bold p-2.5 rounded-xl bg-red-50 text-red-600 border border-red-200';
          statusBox.textContent = data.message || 'Could not send email.';
        }
        if (typeof lucide !== 'undefined') lucide.createIcons();
      })
      .catch(() => {
        btn.disabled = false;
        btn.innerHTML = '<i data-lucide="send" class="h-3.5 w-3.5"></i><span>Send Email</span>';
        statusBox.className = 'text-xs font-bold p-2.5 rounded-xl bg-red-50 text-red-600 border border-red-200';
        statusBox.textContent = 'Network error while sending email.';
        statusBox.classList.remove('hidden');
        if (typeof lucide !== 'undefined') lucide.createIcons();
      });
  }
</script>

