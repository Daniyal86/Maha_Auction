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
$safe_filename = 'MahaAuctions-' . preg_replace('/[^A-Za-z0-9\-_]/', '-', $prop['listing_id'] ?: $prop['id']) . '.pdf';
$wa_enquiry_text = "Hello MahaAuctions, I am interested in this property:\n{$prop['title']} (ID: {$prop['listing_id']})\nPrice: {$prop['reserve_price']}\nLocation: {$prop['address']}\nLink: {$property_url}";
$wa_enquiry_url = 'https://wa.me/919604496521?text=' . rawurlencode($wa_enquiry_text);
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
    }
    @media print {
      body { background: #ffffff !important; padding: 0 !important; }
      .no-print { display: none !important; }
      .pdf-sheet { box-shadow: none !important; width: 100% !important; margin: 0 !important; }
      @page { size: A4; margin: 8mm; }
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
      <button onclick="window.print()" class="inline-flex items-center space-x-1.5 bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 rounded-xl text-xs font-extrabold shadow transition-colors">
        <i data-lucide="printer" class="h-4 w-4"></i>
        <span>Print / Save</span>
      </button>
      <a href="<?php echo htmlspecialchars($wa_enquiry_url); ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center space-x-1.5 bg-[#25D366] hover:bg-[#1ebe5d] text-white px-3.5 py-2 rounded-xl text-xs font-extrabold shadow transition-colors">
        <i data-lucide="message-circle" class="h-4 w-4"></i>
        <span>WhatsApp</span>
      </a>
    </div>
  </div>

  <!-- Branded PDF Sheet -->
  <div id="pdf-brochure-content" class="pdf-sheet rounded-none sm:rounded-2xl overflow-hidden">

    <!-- Brand Header -->
    <div class="bg-slate-900 text-white px-6 sm:px-8 py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b-4 border-emerald-500">
      <div class="flex items-center space-x-3">
        <div class="h-11 w-11 rounded-xl bg-gradient-to-br from-emerald-500 to-teal-600 flex items-center justify-center shrink-0">
          <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m4 0h1m-6 4h1m4 0h1m-5 8v-4h4v4" />
          </svg>
        </div>
        <div>
          <div class="text-2xl font-black tracking-tight leading-none">Maha<span class="text-emerald-400">Auctions</span></div>
          <div class="text-[10px] font-bold uppercase tracking-widest text-slate-400 mt-1">Maharashtra Statutory Auction &amp; Property Portal</div>
        </div>
      </div>
      <div class="sm:text-right">
        <span class="inline-block bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-[10px] font-black uppercase tracking-wider px-2.5 py-1 rounded-full">
          Official Property Brochure
        </span>
        <div class="text-xs font-bold text-slate-300 mt-1">Listing ID: <?php echo htmlspecialchars($prop['listing_id']); ?></div>
      </div>
    </div>

    <!-- Property Hero Image -->
    <div class="relative bg-slate-100 h-60 sm:h-72 overflow-hidden">
      <img src="<?php echo htmlspecialchars($prop['image']); ?>" crossorigin="anonymous" alt="<?php echo htmlspecialchars($prop['title']); ?>" class="w-full h-full object-cover">
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-transparent"></div>
      <div class="absolute top-4 left-4 flex items-center gap-2">
        <span class="bg-slate-900/90 text-white text-[10px] font-black uppercase tracking-wider px-3 py-1 rounded-full">
          <?php echo htmlspecialchars($prop['type']); ?>
        </span>
        <span class="bg-emerald-600 text-white text-[10px] font-black uppercase tracking-wider px-3 py-1 rounded-full">
          <?php echo htmlspecialchars($prop['category']); ?>
        </span>
      </div>
      <div class="absolute bottom-4 left-6 right-6 text-white">
        <h1 class="text-xl sm:text-2xl font-black leading-tight drop-shadow"><?php echo htmlspecialchars($prop['title']); ?></h1>
        <p class="text-xs sm:text-sm font-semibold text-slate-200 mt-1 flex items-center gap-1">
          <span>&#x1F4CD;</span>
          <span><?php echo htmlspecialchars($prop['address']); ?></span>
        </p>
      </div>
    </div>

    <div class="p-6 sm:p-8 space-y-6">

      <!-- Price & Location Highlight Strip -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        <div class="bg-emerald-50 border border-emerald-200 rounded-xl p-4">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700">Reserve / Listed Price</div>
          <div class="text-xl font-black text-emerald-900 mt-0.5"><?php echo htmlspecialchars($prop['reserve_price']); ?></div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">EMD Amount</div>
          <div class="text-base font-black text-slate-900 mt-1"><?php echo htmlspecialchars($prop['emd'] ?: 'N/A'); ?></div>
        </div>
        <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Gov / Market Valuation</div>
          <div class="text-base font-black text-slate-900 mt-1"><?php echo htmlspecialchars($prop['government_valuation'] ?: 'N/A'); ?></div>
        </div>
      </div>

      <!-- Full Location -->
      <div class="border border-slate-200 rounded-xl p-4 bg-white">
        <div class="text-[10px] font-black uppercase tracking-wider text-slate-500 mb-1">Property Location</div>
        <div class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($prop['address']); ?></div>
        <?php if (!empty($loc_string)): ?>
          <div class="text-xs font-semibold text-slate-500 mt-1"><?php echo htmlspecialchars($loc_string); ?></div>
        <?php endif; ?>
      </div>

      <!-- Specifications Grid -->
      <div>
        <h2 class="text-xs font-black uppercase tracking-wider text-slate-800 border-b border-slate-200 pb-2 mb-3">Property Specifications</h2>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
          <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
            <span class="block text-[9px] font-bold uppercase text-slate-400">Listing ID</span>
            <span class="font-extrabold text-slate-800"><?php echo htmlspecialchars($prop['listing_id']); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
            <span class="block text-[9px] font-bold uppercase text-slate-400">Property Type</span>
            <span class="font-extrabold text-slate-800"><?php echo htmlspecialchars($prop['type']); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
            <span class="block text-[9px] font-bold uppercase text-slate-400">Category</span>
            <span class="font-extrabold text-slate-800"><?php echo htmlspecialchars($prop['category']); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
            <span class="block text-[9px] font-bold uppercase text-slate-400">Bank / Institution</span>
            <span class="font-extrabold text-slate-800"><?php echo htmlspecialchars($prop['bank'] ?: 'N/A'); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
            <span class="block text-[9px] font-bold uppercase text-slate-400">Possession Status</span>
            <span class="font-extrabold text-slate-800"><?php echo htmlspecialchars($prop['possession'] ?: 'N/A'); ?></span>
          </div>
          <div class="bg-slate-50 rounded-lg p-3 border border-slate-100">
            <span class="block text-[9px] font-bold uppercase text-slate-400">Auction Date</span>
            <span class="font-extrabold text-emerald-700"><?php echo !empty($prop['auction_date']) ? htmlspecialchars(date('d M Y, h:i A', strtotime($prop['auction_date']))) : 'Open / Contact Us'; ?></span>
          </div>
        </div>
      </div>

      <!-- Description -->
      <div>
        <h2 class="text-xs font-black uppercase tracking-wider text-slate-800 border-b border-slate-200 pb-2 mb-2">Asset Overview &amp; Highlights</h2>
        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed font-medium">
          <?php echo nl2br(htmlspecialchars($prop['details'] ?: 'Contact MahaAuctions for detailed inspection reports and statutory auction documentation.')); ?>
        </p>
      </div>

      <?php if (!empty($prop['notice_english'])): ?>
      <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
        <h3 class="text-[10px] font-black uppercase tracking-wider text-slate-600 mb-1.5">Statutory Notice Summary</h3>
        <p class="text-[11px] text-slate-600 leading-relaxed font-serif">
          <?php echo htmlspecialchars(mb_strimwidth($prop['notice_english'], 0, 500, '...')); ?>
        </p>
      </div>
      <?php endif; ?>

      <!-- Company Contact Details & Direct Enquiry Link -->
      <div class="bg-slate-900 text-white rounded-2xl p-5 sm:p-6 flex flex-col sm:flex-row justify-between gap-4">
        <div class="space-y-1.5 text-xs">
          <div class="text-[10px] font-black uppercase tracking-widest text-emerald-400">Contact MahaAuctions</div>
          <div class="text-sm font-black">MahaAuctions Advisory &amp; Statutory Desk</div>
          <div class="text-slate-300">Office No. 8, First Floor, Charudataa Chambers, Kanhere Wadi, Near C.B.S. Signal, Nashik, Maharashtra - 422001</div>
          <div class="flex flex-wrap gap-x-4 gap-y-1 pt-1 font-bold text-emerald-300">
            <span>Tel / WhatsApp: +91 96044 96521</span>
            <span>Email: support@mahaauctions.gov.in</span>
          </div>
          <?php if (!empty($prop['agent_name'])): ?>
          <div class="text-[11px] text-slate-300 pt-1">
            Assigned Inspector: <span class="font-bold text-white"><?php echo htmlspecialchars($prop['agent_name']); ?></span>
            <?php if (!empty($prop['agent_phone'])): ?> &bull; <?php echo htmlspecialchars($prop['agent_phone']); ?><?php endif; ?>
          </div>
          <?php endif; ?>
        </div>

        <div class="flex flex-col justify-center gap-2 sm:items-end shrink-0">
          <a href="<?php echo htmlspecialchars($property_url); ?>" class="inline-flex items-center justify-center bg-emerald-500 text-slate-950 font-black text-xs px-4 py-2.5 rounded-xl">
            Enquire / View Live Listing &rarr;
          </a>
          <a href="<?php echo htmlspecialchars($loan_url); ?>" class="inline-flex items-center justify-center bg-white/10 border border-white/20 text-white font-bold text-[11px] px-4 py-2 rounded-xl">
            Apply for Auction Loan
          </a>
          <div class="text-[9px] text-slate-400 break-all max-w-[210px] sm:text-right">
            <?php echo htmlspecialchars($property_url); ?>
          </div>
        </div>
      </div>

      <!-- Footer Disclaimer -->
      <div class="text-[9px] text-slate-400 flex flex-col sm:flex-row justify-between gap-1 border-t border-slate-100 pt-3">
        <span>Generated on <?php echo date('d M Y, h:i A'); ?> &bull; MahaAuctions &copy; 2026</span>
        <span>All auction details are subject to bank notice verification.</span>
      </div>
    </div>
  </div>

  <script>
    if (typeof lucide !== 'undefined') lucide.createIcons();

    function downloadBrochurePDF() {
      const btn = document.getElementById('btn-download-pdf');
      const element = document.getElementById('pdf-brochure-content');
      if (typeof html2pdf === 'undefined') {
        window.print();
        return;
      }
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span>Generating PDF...</span>';
      }
      const opt = {
        margin: [6, 6, 6, 6],
        filename: <?php echo json_encode($safe_filename); ?>,
        image: { type: 'jpeg', quality: 0.95 },
        html2canvas: { scale: 2, useCORS: true, logging: false },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
      };
      html2pdf().set(opt).from(element).save().then(() => {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i data-lucide="download" class="h-4 w-4"></i><span>Download PDF</span>';
          if (typeof lucide !== 'undefined') lucide.createIcons();
        }
      }).catch(() => {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i data-lucide="download" class="h-4 w-4"></i><span>Download PDF</span>';
          if (typeof lucide !== 'undefined') lucide.createIcons();
        }
        window.print();
      });
    }

    <?php if ($auto_download): ?>
    window.addEventListener('load', () => {
      setTimeout(downloadBrochurePDF, 600);
    });
    <?php endif; ?>
  </script>
</body>
</html>

