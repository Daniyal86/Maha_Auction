<?php
// property_pdf.php
// Generates a professional, branded MahaAuctions PDF brochure for any property.
require_once 'config/db.php';

$property_id = isset($_GET['id']) ? trim($_GET['id']) : '';
if (empty($property_id)) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT p.*, c.name as city_name,
           a.name as agent_name, a.phone as agent_phone, a.email as agent_email
    FROM properties p
    LEFT JOIN cities c ON p.city_id = c.id
    LEFT JOIN agents a ON p.agent_id = a.id
    WHERE p.id = ?
");
$stmt->execute([$property_id]);
$prop = $stmt->fetch();

if (!$prop) {
    header('Location: index.php');
    exit;
}

$scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script_dir = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
$base_url = "{$scheme}://{$host}{$script_dir}";
$property_url = "{$base_url}/property.php?id=" . urlencode($prop['id']);
$loan_url = "{$base_url}/loan_enquiry.php?location=" . urlencode($prop['address']) . "&value=" . urlencode((string)($prop['numeric_price'] ?? ''));

$loc_parts = [];
if (!empty($prop['village'])) $loc_parts[] = 'Village: ' . $prop['village'];
if (!empty($prop['taluka'])) $loc_parts[] = 'Taluka: ' . $prop['taluka'];
if (!empty($prop['district'])) $loc_parts[] = 'District: ' . $prop['district'];
if (!empty($prop['state'])) $loc_parts[] = 'State: ' . $prop['state'];
$loc_string = implode(' | ', $loc_parts);

$auto_download = isset($_GET['download']) && $_GET['download'] == '1';
$auto_share = isset($_GET['share']) ? trim($_GET['share']) : '';
$safe_filename = 'MahaAuctions-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', $prop['listing_id'] ?: $prop['id']) . '.pdf';
$wa_enquiry_text = "Hello MahaAuctions, I am interested in this property:\n{$prop['title']} (ID: {$prop['listing_id']})\nPrice: {$prop['reserve_price']}\nLocation: {$prop['address']}\nLink: {$property_url}";
$wa_enquiry_url = 'https://wa.me/919604496521?text=' . rawurlencode($wa_enquiry_text);

// Original image if present, otherwise reliable fallback property image
$fallback_images = [
    'Commercial' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1200&q=80',
    'Industrial' => 'https://images.unsplash.com/photo-1581091226825-a6a2a5aee158?auto=format&fit=crop&w=1200&q=80',
    'Plot' => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1200&q=80',
    'Land' => 'https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1200&q=80',
    'Residential' => 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=1200&q=80',
];
$default_fallback = 'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=1200&q=80';
foreach ($fallback_images as $key => $url) {
    if (stripos(($prop['type'] ?? '') . ' ' . ($prop['title'] ?? ''), $key) !== false) {
        $default_fallback = $url;
        break;
    }
}
$hero_image = !empty(trim($prop['image'] ?? '')) ? trim($prop['image']) : $default_fallback;
$svg_placeholder = "data:image/svg+xml;charset=UTF-8," . rawurlencode(
    '<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="520" viewBox="0 0 1200 520">'
    . '<defs><linearGradient id="g" x1="0" y1="0" x2="1" y2="1">'
    . '<stop offset="0%" stop-color="#0f172a"/><stop offset="100%" stop-color="#065f46"/></linearGradient></defs>'
    . '<rect width="1200" height="520" fill="url(#g)"/>'
    . '<g fill="none" stroke="#34d399" stroke-opacity="0.35" stroke-width="6">'
    . '<path d="M240 420V220l140-90 140 90v200M560 420V160h180v260M780 420V260h180v160"/>'
    . '<line x1="160" y1="420" x2="1040" y2="420"/></g>'
    . '<text x="600" y="250" text-anchor="middle" fill="#ffffff" font-family="Arial,sans-serif" font-size="44" font-weight="bold">MahaAuctions Verified Asset</text>'
    . '<text x="600" y="300" text-anchor="middle" fill="#a7f3d0" font-family="Arial,sans-serif" font-size="22">' . htmlspecialchars($prop['type'] ?: 'Property') . ' &bull; ' . htmlspecialchars($prop['category'] ?: 'Auction') . '</text>'
    . '</svg>'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($prop['title']); ?> | MahaAuctions PDF Brochure</title>
  <link rel="icon" type="image/svg+xml" href="./assets/favicon.svg">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
  <style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap');
    body { font-family: 'Inter', sans-serif; background: #e2e8f0; color: #0f172a; }
    .pdf-sheet {
      width: 210mm;
      max-width: 100%;
      margin: 0 auto;
      background: #ffffff;
      box-shadow: 0 20px 50px rgba(15, 23, 42, 0.14);
      box-sizing: border-box;
    }
    .line-clamp-3 {
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    .line-clamp-2 {
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }
    @media print {
      body { background: #ffffff !important; padding: 0 !important; }
      .no-print { display: none !important; }
      .pdf-sheet { box-shadow: none !important; width: 210mm !important; margin: 0 !important; border-radius: 0 !important; }
      @page { size: A4 portrait; margin: 0mm; }
    }
  </style>
</head>
<body class="py-4 sm:py-8 px-2 sm:px-4">

  <!-- Action Toolbar (Hidden in PDF & Print) -->
  <div class="no-print max-w-[210mm] mx-auto mb-4 flex flex-wrap items-center justify-between gap-2 bg-white border border-slate-200 rounded-2xl p-3 shadow-sm">
    <a href="property.php?id=<?php echo urlencode($prop['id']); ?>" class="inline-flex items-center space-x-1.5 text-xs font-bold text-slate-600 hover:text-slate-900 px-3 py-2 rounded-xl hover:bg-slate-100 transition-colors">
      <i data-lucide="arrow-left" class="h-4 w-4"></i>
      <span>Back to Listing</span>
    </a>

    <div class="flex flex-wrap items-center gap-2">
      <button id="btn-download-pdf" onclick="downloadBrochurePDF()" class="inline-flex items-center space-x-1.5 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl text-xs font-extrabold shadow transition-colors">
        <i data-lucide="download" class="h-4 w-4"></i>
        <span>Download PDF</span>
      </button>
      <button id="btn-share-pdf-wa" onclick="sharePdfOnWhatsApp()" class="inline-flex items-center space-x-1.5 bg-[#25D366] hover:bg-[#1ebe5d] text-white px-3.5 py-2 rounded-xl text-xs font-extrabold shadow transition-colors">
        <i data-lucide="share-2" class="h-4 w-4"></i>
        <span>Send PDF on WhatsApp</span>
      </button>
      <button onclick="window.print()" class="inline-flex items-center space-x-1.5 bg-slate-900 hover:bg-slate-800 text-white px-3.5 py-2 rounded-xl text-xs font-extrabold shadow transition-colors">
        <i data-lucide="printer" class="h-4 w-4"></i>
        <span>Print</span>
      </button>
    </div>
  </div>
  <div id="pdf-share-notice" class="no-print hidden max-w-[210mm] mx-auto mb-3 bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold px-4 py-2.5 rounded-xl"></div>

  <?php if ($auto_share === 'whatsapp' || $auto_share === 'native'): ?>
  <div class="no-print max-w-[210mm] mx-auto mb-4 bg-slate-900 text-white rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-lg border border-emerald-500/40">
    <div class="text-xs space-y-0.5">
      <div class="font-black text-emerald-400 uppercase tracking-wider text-[10px]">Ready to Share Single-Page PDF</div>
      <div class="font-bold text-white">Tap the button to attach the actual <span class="text-emerald-300">.PDF file</span> (not a link).</div>
      <div class="text-[11px] text-slate-300">Mobile opens WhatsApp with the PDF attached. Desktop downloads the PDF so you can attach it in WhatsApp Web.</div>
    </div>
    <button type="button" onclick="sharePdfOnWhatsApp()" class="shrink-0 inline-flex items-center justify-center gap-2 bg-[#25D366] hover:bg-[#1ebe5d] text-white px-5 py-3 rounded-xl text-xs font-black shadow-md transition-colors">
      <i data-lucide="file-up" class="h-4 w-4"></i>
      <span>Share PDF File Now</span>
    </button>
  </div>
  <?php endif; ?>

  <!-- Branded Single-Page A4 PDF Sheet -->
  <div id="pdf-brochure-content" class="pdf-sheet rounded-none sm:rounded-2xl overflow-hidden">

    <!-- Brand Header -->
    <div class="bg-slate-900 text-white px-6 py-4 flex items-center justify-between gap-3 border-b-4 border-emerald-500">
      <div class="flex items-center space-x-2.5">
        <div class="h-9 w-9 rounded-lg bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shrink-0">
          <svg class="h-5 w-5 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1m-6 4h1m4 0h1m-5 8v-4h4v4" />
          </svg>
        </div>
        <div>
          <div class="text-xl font-black tracking-tight leading-none">Maha<span class="text-emerald-400">Auctions</span></div>
          <div class="text-[9px] font-bold uppercase tracking-widest text-slate-400 mt-0.5">Maharashtra Statutory Auction &amp; Property Portal</div>
        </div>
      </div>
      <div class="text-right shrink-0">
        <span class="inline-block bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-[9px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full">
          Official Property Brochure
        </span>
        <div class="text-[11px] font-bold text-slate-300 mt-0.5">ID: <?php echo htmlspecialchars($prop['listing_id']); ?></div>
      </div>
    </div>

    <!-- Property Hero Image (Original if available, else fallback) -->
    <div class="relative bg-slate-900 h-56 overflow-hidden">
      <img id="pdf-hero-img"
           src="<?php echo htmlspecialchars($hero_image); ?>"
           data-fallback="<?php echo htmlspecialchars($default_fallback); ?>"
           data-svg-fallback="<?php echo htmlspecialchars($svg_placeholder); ?>"
           onerror="if(!this.dataset.triedFallback){this.dataset.triedFallback='1';this.src=this.dataset.fallback;}else{this.onerror=null;this.src=this.dataset.svgFallback;}"
           crossorigin="anonymous"
           alt="<?php echo htmlspecialchars($prop['title']); ?>"
           class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/15 to-transparent"></div>
      <div class="absolute top-3 left-4 flex items-center gap-1.5">
        <span class="bg-slate-900/90 text-white text-[9px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full">
          <?php echo htmlspecialchars($prop['type']); ?>
        </span>
        <span class="bg-emerald-600 text-white text-[9px] font-black uppercase tracking-wider px-2.5 py-0.5 rounded-full">
          <?php echo htmlspecialchars($prop['category']); ?>
        </span>
      </div>
      <div class="absolute bottom-3 left-5 right-5 text-white">
        <h1 class="text-lg sm:text-xl font-black leading-tight drop-shadow line-clamp-2"><?php echo htmlspecialchars($prop['title']); ?></h1>
        <p class="text-[11px] font-semibold text-slate-200 mt-0.5 truncate">
          &#x1F4CD; <?php echo htmlspecialchars($prop['address']); ?>
        </p>
      </div>
    </div>

    <div class="px-6 py-4 space-y-3.5">

      <!-- Price & Valuation Strip -->
      <div class="grid grid-cols-3 gap-2.5">
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-3">
          <div class="text-[9px] font-extrabold uppercase tracking-wider text-emerald-700">Reserve / Listed Price</div>
          <div class="text-lg font-black text-emerald-900 mt-0.5 leading-tight"><?php echo htmlspecialchars($prop['reserve_price']); ?></div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
          <div class="text-[9px] font-extrabold uppercase tracking-wider text-slate-500">EMD Amount</div>
          <div class="text-sm font-black text-slate-900 mt-1 leading-tight"><?php echo htmlspecialchars($prop['emd'] ?: 'N/A'); ?></div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3">
          <div class="text-[9px] font-extrabold uppercase tracking-wider text-slate-500">Gov / Market Valuation</div>
          <div class="text-sm font-black text-slate-900 mt-1 leading-tight"><?php echo htmlspecialchars($prop['government_valuation'] ?: 'N/A'); ?></div>
        </div>
      </div>

      <!-- Full Location -->
      <div class="border border-slate-200 rounded-xl px-3.5 py-2.5 bg-white">
        <div class="text-[9px] font-black uppercase tracking-wider text-slate-500">Property Location</div>
        <div class="text-xs font-bold text-slate-900 mt-0.5"><?php echo htmlspecialchars($prop['address']); ?></div>
        <?php if (!empty($loc_string)): ?>
          <div class="text-[10px] font-semibold text-slate-500 mt-0.5"><?php echo htmlspecialchars($loc_string); ?></div>
        <?php endif; ?>
      </div>

      <!-- Specifications Grid -->
      <div>
        <h2 class="text-[10px] font-black uppercase tracking-wider text-slate-800 border-b border-slate-200 pb-1 mb-2">Property Specifications</h2>
        <div class="grid grid-cols-3 gap-2 text-[11px]">
          <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-100">
            <span class="block text-[8px] font-bold uppercase text-slate-400">Listing ID</span>
            <span class="font-extrabold text-slate-800"><?php echo htmlspecialchars($prop['listing_id']); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-100">
            <span class="block text-[8px] font-bold uppercase text-slate-400">Property Type</span>
            <span class="font-extrabold text-slate-800"><?php echo htmlspecialchars($prop['type']); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-100">
            <span class="block text-[8px] font-bold uppercase text-slate-400">Category</span>
            <span class="font-extrabold text-slate-800"><?php echo htmlspecialchars($prop['category']); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-100">
            <span class="block text-[8px] font-bold uppercase text-slate-400">Bank / Institution</span>
            <span class="font-extrabold text-slate-800 truncate block"><?php echo htmlspecialchars($prop['bank'] ?: 'N/A'); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-100">
            <span class="block text-[8px] font-bold uppercase text-slate-400">Possession Status</span>
            <span class="font-extrabold text-slate-800"><?php echo htmlspecialchars($prop['possession'] ?: 'N/A'); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-2.5 border border-slate-100">
            <span class="block text-[8px] font-bold uppercase text-slate-400">Auction Date</span>
            <span class="font-extrabold text-emerald-700"><?php echo !empty($prop['auction_date']) ? htmlspecialchars(date('d M Y, h:i A', strtotime($prop['auction_date']))) : 'Open / Contact Us'; ?></span>
          </div>
        </div>
      </div>

      <!-- Description -->
      <div>
        <h2 class="text-[10px] font-black uppercase tracking-wider text-slate-800 border-b border-slate-200 pb-1 mb-1.5">Asset Overview &amp; Highlights</h2>
        <p class="text-[11px] text-slate-600 leading-snug font-medium line-clamp-3">
          <?php echo htmlspecialchars($prop['details'] ?: 'Contact MahaAuctions for detailed inspection reports and statutory auction documentation.'); ?>
        </p>
      </div>

      <?php if (!empty($prop['notice_english'])): ?>
      <div class="bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5">
        <h3 class="text-[9px] font-black uppercase tracking-wider text-slate-600 mb-0.5">Statutory Notice Summary</h3>
        <p class="text-[10px] text-slate-600 leading-snug font-serif line-clamp-2">
          <?php echo htmlspecialchars(mb_strimwidth($prop['notice_english'], 0, 260, '...')); ?>
        </p>
      </div>
      <?php endif; ?>

      <!-- Company Contact Details & Direct Enquiry Link -->
      <div class="bg-slate-900 text-white rounded-xl p-4 flex items-center justify-between gap-4">
        <div class="space-y-1 text-[10px] min-w-0">
          <div class="text-[9px] font-black uppercase tracking-widest text-emerald-400">Contact MahaAuctions</div>
          <div class="text-xs font-black">MahaAuctions Advisory &amp; Statutory Desk</div>
          <div class="text-slate-300 leading-snug">Office No. 8, First Floor, Charudataa Chambers, Kanhere Wadi, Near C.B.S. Signal, Nashik, Maharashtra - 422001</div>
          <div class="flex flex-wrap gap-x-3 gap-y-0.5 pt-0.5 font-bold text-emerald-300">
            <span>Tel / WhatsApp: +91 96044 96521</span>
            <span>Email: support@mahaauctions.gov.in</span>
          </div>
          <?php if (!empty($prop['agent_name'])): ?>
          <div class="text-[10px] text-slate-300">
            Assigned Inspector: <span class="font-bold text-white"><?php echo htmlspecialchars($prop['agent_name']); ?></span>
            <?php if (!empty($prop['agent_phone'])): ?> &bull; <?php echo htmlspecialchars($prop['agent_phone']); ?><?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <div class="flex flex-col justify-center gap-1.5 items-end shrink-0">
          <a href="<?php echo htmlspecialchars($property_url); ?>" class="inline-flex items-center justify-center bg-emerald-500 text-slate-950 font-black text-[10px] px-3.5 py-2 rounded-lg whitespace-nowrap">
            Enquire / View Listing &rarr;
          </a>
          <a href="<?php echo htmlspecialchars($loan_url); ?>" class="inline-flex items-center justify-center bg-white/10 border border-white/20 text-white font-bold text-[10px] px-3.5 py-1.5 rounded-lg whitespace-nowrap">
            Apply for Loan
          </a>
          <div class="text-[8px] text-slate-400 break-all max-w-[180px] text-right">
            <?php echo htmlspecialchars($property_url); ?>
          </div>
        </div>
      </div>

      <!-- Footer Disclaimer -->
      <div class="text-[8.5px] text-slate-400 flex justify-between gap-2 border-t border-slate-100 pt-2">
        <span>Generated on <?php echo date('d M Y, h:i A'); ?> &bull; MahaAuctions &copy; 2026</span>
        <span>All auction details are subject to bank notice verification.</span>
      </div>
    </div>
  </div>

  <script>
    if (typeof lucide !== 'undefined') lucide.createIcons();

    const PDF_FILENAME = <?php echo json_encode($safe_filename); ?>;
    const WA_ENQUIRY_URL = <?php echo json_encode($wa_enquiry_url); ?>;
    const PROP_TITLE = <?php echo json_encode($prop['title']); ?>;

    // Wait for hero image to settle (or fall back cleanly) before rasterizing PDF
    function ensureImageReady() {
      const img = document.getElementById('pdf-hero-img');
      if (!img) return Promise.resolve();
      if (img.complete && img.naturalWidth > 0) return Promise.resolve();
      return new Promise((resolve) => {
        const timer = setTimeout(() => {
          if (!img.naturalWidth) {
            img.src = img.dataset.svgFallback;
          }
          resolve();
        }, 3000);
        img.addEventListener('load', () => { clearTimeout(timer); resolve(); }, { once: true });
        img.addEventListener('error', () => {
          clearTimeout(timer);
          img.src = img.dataset.svgFallback;
          setTimeout(resolve, 150);
        }, { once: true });
      });
    }

    // Build a GUARANTEED SINGLE-PAGE A4 PDF Blob using html2pdf + jsPDF fit-to-page
    async function generateSinglePagePdfBlob() {
      await ensureImageReady();
      const element = document.getElementById('pdf-brochure-content');
      const opt = {
        margin: 0,
        filename: PDF_FILENAME,
        image: { type: 'jpeg', quality: 0.95 },
        html2canvas: { scale: 2, useCORS: true, allowTaint: false, backgroundColor: '#ffffff', logging: false },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
      };

      const worker = html2pdf().set(opt).from(element);
      const canvas = await worker.toCanvas().get('canvas');
      const imgData = canvas.toDataURL('image/jpeg', 0.95);

      // Fit entire canvas onto EXACTLY 1 A4 page (210mm x 297mm) preserving aspect ratio
      const { jsPDF } = window.jspdf || { jsPDF: (await worker.toPdf().get('pdf')).constructor };
      const pdf = new jsPDF({ unit: 'mm', format: 'a4', orientation: 'portrait' });
      const pageW = pdf.internal.pageSize.getWidth();
      const pageH = pdf.internal.pageSize.getHeight();
      const pad = 6;
      const availW = pageW - pad * 2;
      const availH = pageH - pad * 2;
      const ratio = Math.min(availW / canvas.width, availH / canvas.height);
      const drawW = canvas.width * ratio;
      const drawH = canvas.height * ratio;
      const offsetX = (pageW - drawW) / 2;
      const offsetY = pad;

      pdf.addImage(imgData, 'JPEG', offsetX, offsetY, drawW, drawH, undefined, 'FAST');
      return { pdf, blob: pdf.output('blob') };
    }

    function showNotice(msg) {
      const box = document.getElementById('pdf-share-notice');
      if (!box) return;
      box.textContent = msg;
      box.classList.remove('hidden');
    }

    async function downloadBrochurePDF() {
      const btn = document.getElementById('btn-download-pdf');
      if (typeof html2pdf === 'undefined') {
        window.print();
        return;
      }
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span>Generating...</span>';
      }
      try {
        const { pdf } = await generateSinglePagePdfBlob();
        pdf.save(PDF_FILENAME);
        showNotice('Single-page PDF brochure downloaded: ' + PDF_FILENAME);
      } catch (err) {
        window.print();
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i data-lucide="download" class="h-4 w-4"></i><span>Download PDF</span>';
          if (typeof lucide !== 'undefined') lucide.createIcons();
        }
      }
    }

    // Sends actual PDF file via native Share Sheet on mobile (WhatsApp supports attached PDF),
    // and on desktop downloads the PDF + opens WhatsApp ready to attach.
    async function sharePdfOnWhatsApp() {
      const btn = document.getElementById('btn-share-pdf-wa');
      if (typeof html2pdf === 'undefined') {
        window.open(WA_ENQUIRY_URL, '_blank');
        return;
      }
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span>Preparing PDF...</span>';
      }
      try {
        const { pdf, blob } = await generateSinglePagePdfBlob();
        const file = new File([blob], PDF_FILENAME, { type: 'application/pdf' });

        if (navigator.canShare && navigator.canShare({ files: [file] })) {
          await navigator.share({
            files: [file],
            title: PROP_TITLE,
            text: PROP_TITLE + ' - Property Brochure (MahaAuctions)'
          });
          showNotice('PDF shared! Select WhatsApp to send the file directly.');
        } else {
          // Desktop fallback: download real PDF then open WhatsApp
          pdf.save(PDF_FILENAME);
          showNotice('Single-page PDF downloaded (' + PDF_FILENAME + '). Attach it directly in the WhatsApp chat that just opened.');
          window.open(WA_ENQUIRY_URL, '_blank', 'noopener');
        }
      } catch (err) {
        // User cancelled share sheet or error
        if (err && err.name !== 'AbortError') {
          window.open(WA_ENQUIRY_URL, '_blank', 'noopener');
        }
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i data-lucide="share-2" class="h-4 w-4"></i><span>Send PDF on WhatsApp</span>';
          if (typeof lucide !== 'undefined') lucide.createIcons();
        }
      }
    }

    <?php if ($auto_download): ?>
    window.addEventListener('load', () => {
      setTimeout(downloadBrochurePDF, 600);
    });
    <?php endif; ?>
  </script>
</body>
</html>

