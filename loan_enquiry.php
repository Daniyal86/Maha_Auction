<?php
// loan_enquiry.php
require_once 'config/db.php';

$prefill_location = isset($_GET['location']) ? trim($_GET['location']) : '';
$prefill_value = isset($_GET['value']) ? preg_replace('/[^0-9.]/', '', $_GET['value']) : '';
$prefill_loan = ($prefill_value && is_numeric($prefill_value)) ? (string)round(floatval($prefill_value) * 0.75) : '';

$prefill_name = isset($_SESSION['user']['name']) ? $_SESSION['user']['name'] : '';
$prefill_email = isset($_SESSION['user']['email']) ? $_SESSION['user']['email'] : '';
$prefill_phone = isset($_SESSION['user']['phone']) ? $_SESSION['user']['phone'] : '';

$page_title = 'Loan Enquiry & Auction Financing | MahaAuctions';
$page_description = 'Apply for fast auction property loans, home loans, commercial & industrial financing across Maharashtra with expert advisory.';

require_once 'includes/header.php';
?>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-6 sm:space-y-8">

  <!-- Page Hero Header -->
  <div class="bg-slate-900 text-white rounded-3xl p-6 sm:p-10 shadow-xl relative overflow-hidden border border-slate-800">
    <div class="absolute inset-0 bg-[linear-gradient(to_right,#1e293b_1px,transparent_1px),linear-gradient(to_bottom,#1e293b_1px,transparent_1px)] bg-[size:3rem_3rem] opacity-25"></div>
    <div class="absolute -right-20 -top-20 w-72 h-72 bg-emerald-500/15 rounded-full blur-3xl pointer-events-none"></div>
    <div class="relative max-w-3xl space-y-3">
      <span class="inline-flex items-center space-x-1.5 bg-emerald-500/15 border border-emerald-400/30 text-emerald-300 px-3 py-1 rounded-full text-[10px] sm:text-xs font-extrabold uppercase tracking-wider">
        <i data-lucide="landmark" class="h-3.5 w-3.5"></i>
        <span>Property &amp; Auction Finance Desk</span>
      </span>
      <h1 class="text-2xl sm:text-4xl font-black tracking-tight leading-tight">
        Loan Enquiry &amp; Instant Eligibility Assistance
      </h1>
      <p class="text-xs sm:text-sm text-slate-300 font-medium leading-relaxed">
        Get dedicated financing guidance for SARFAESI bank auctions, residential homes, commercial offices, and industrial properties across Maharashtra.
      </p>
      <div class="flex flex-wrap gap-3 pt-2 text-[11px] font-bold text-slate-300">
        <span class="inline-flex items-center space-x-1.5 bg-white/5 border border-white/10 px-3 py-1.5 rounded-xl">
          <i data-lucide="check-circle" class="h-3.5 w-3.5 text-emerald-400"></i>
          <span>Up to 75–85% LTV Financing</span>
        </span>
        <span class="inline-flex items-center space-x-1.5 bg-white/5 border border-white/10 px-3 py-1.5 rounded-xl">
          <i data-lucide="check-circle" class="h-3.5 w-3.5 text-emerald-400"></i>
          <span>Auction Sanction Support</span>
        </span>
        <span class="inline-flex items-center space-x-1.5 bg-white/5 border border-white/10 px-3 py-1.5 rounded-xl">
          <i data-lucide="check-circle" class="h-3.5 w-3.5 text-emerald-400"></i>
          <span>Email &amp; WhatsApp Updates</span>
        </span>
      </div>
    </div>
  </div>

  <!-- Main Grid: Enquiry Form + Live EMI Estimator -->
  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8 items-start">

    <!-- Loan Enquiry Form (2 cols on desktop) -->
    <div class="lg:col-span-2 bg-white border border-slate-200 rounded-3xl p-5 sm:p-8 shadow-sm">
      <div id="loan-form-container">
        <div class="border-b border-slate-100 pb-4 mb-6">
          <h2 class="text-lg sm:text-xl font-black text-slate-900">Submit Loan Enquiry</h2>
          <p class="text-xs text-slate-500 font-semibold mt-1">Fill in your details below. Our banking advisor will contact you via Email, Phone, and WhatsApp.</p>
        </div>

        <div id="loan-error-box" class="hidden mb-5 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-2xl text-xs font-bold"></div>

        <form id="loan-enquiry-form" onsubmit="handleLoanEnquirySubmit(event)" novalidate class="space-y-4 sm:space-y-5">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Customer Name -->
            <div>
              <label for="loan-name" class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Customer Name <span class="text-red-500">*</span></label>
              <input type="text" id="loan-name" name="customer_name" required value="<?php echo htmlspecialchars($prefill_name); ?>" placeholder="Enter your full name" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 focus:bg-white transition-colors">
            </div>

            <!-- Mobile Number -->
            <div>
              <label for="loan-mobile" class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Mobile Number <span class="text-red-500">*</span></label>
              <input type="tel" id="loan-mobile" name="mobile_number" required value="<?php echo htmlspecialchars($prefill_phone); ?>" placeholder="10-digit mobile number" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 focus:bg-white transition-colors">
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Email Address -->
            <div>
              <label for="loan-email" class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Email Address <span class="text-red-500">*</span></label>
              <input type="email" id="loan-email" name="email" required value="<?php echo htmlspecialchars($prefill_email); ?>" placeholder="you@example.com" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 focus:bg-white transition-colors">
            </div>

            <!-- Loan Type -->
            <div>
              <label for="loan-type" class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Loan Type <span class="text-red-500">*</span></label>
              <select id="loan-type" name="loan_type" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 focus:bg-white transition-colors">
                <option value="Auction Property Loan">Auction Property Loan</option>
                <option value="Home Loan">Home Loan</option>
                <option value="Commercial Property Loan">Commercial Property Loan</option>
                <option value="Loan Against Property">Loan Against Property</option>
                <option value="Industrial Asset Loan">Industrial Asset Loan</option>
                <option value="Balance Transfer / Top-Up">Balance Transfer / Top-Up</option>
              </select>
            </div>
          </div>

          <!-- Property Location -->
          <div>
            <label for="loan-location" class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Property Location <span class="text-red-500">*</span></label>
            <input type="text" id="loan-location" name="property_location" required value="<?php echo htmlspecialchars($prefill_location); ?>" placeholder="City, District, Area or Full Address" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 focus:bg-white transition-colors">
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <!-- Estimated Property Value -->
            <div>
              <label for="loan-prop-value" class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Estimated Property Value (₹) <span class="text-red-500">*</span></label>
              <input type="number" id="loan-prop-value" name="estimated_value" required min="100000" step="any" value="<?php echo htmlspecialchars($prefill_value); ?>" oninput="updateLoanEMI()" placeholder="e.g. 5000000" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 focus:bg-white transition-colors">
            </div>

            <!-- Required Loan Amount -->
            <div>
              <label for="loan-amount" class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Required Loan Amount (₹) <span class="text-red-500">*</span></label>
              <input type="number" id="loan-amount" name="required_loan_amount" required min="50000" step="any" value="<?php echo htmlspecialchars($prefill_loan); ?>" oninput="updateLoanEMI()" placeholder="e.g. 3500000" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 focus:bg-white transition-colors">
            </div>
          </div>

          <!-- Additional Information -->
          <div>
            <label for="loan-info" class="block text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-1.5">Additional Information</label>
            <textarea id="loan-info" name="additional_info" rows="3" placeholder="Share preferred bank, income type (Salaried / Business), auction deadline, or any questions..." class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-800 focus:outline-none focus:border-emerald-500 focus:bg-white transition-colors resize-y"></textarea>
          </div>

          <button type="submit" id="loan-submit-btn" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white py-3.5 rounded-2xl text-sm font-black shadow-lg shadow-emerald-600/20 transition-all flex items-center justify-center space-x-2 touch-target">
            <i data-lucide="send" class="h-4 w-4"></i>
            <span>Submit Loan Enquiry</span>
          </button>
        </form>
      </div>

      <!-- Success State (hidden initially) -->
      <div id="loan-success-container" class="hidden text-center py-8 sm:py-12 space-y-5">
        <div class="mx-auto h-16 w-16 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
          <i data-lucide="check-circle-2" class="h-9 w-9"></i>
        </div>
        <div class="space-y-1.5 max-w-md mx-auto">
          <h3 class="text-xl sm:text-2xl font-black text-slate-900">Loan Enquiry Submitted!</h3>
          <p id="loan-success-msg" class="text-xs sm:text-sm text-slate-600 font-medium">Our finance desk has received your request.</p>
          <p class="text-[11px] font-bold text-slate-400">Reference ID: <span id="loan-ref-id" class="text-slate-700">#0</span></p>
        </div>
        <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
          <a id="loan-whatsapp-notify" href="#" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto inline-flex items-center justify-center space-x-2 bg-[#25D366] hover:bg-[#1ebe5d] text-white px-5 py-3 rounded-xl text-xs font-extrabold shadow-md transition-colors">
            <i data-lucide="message-circle" class="h-4 w-4"></i>
            <span>Send WhatsApp Notification</span>
          </a>
          <button type="button" onclick="resetLoanForm()" class="w-full sm:w-auto inline-flex items-center justify-center space-x-2 bg-slate-100 hover:bg-slate-200 text-slate-800 px-5 py-3 rounded-xl text-xs font-extrabold transition-colors">
            <span>Submit Another Enquiry</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Sidebar: Quick EMI Estimator & Direct Support -->
    <div class="space-y-5">
      <div class="bg-white border border-slate-200 rounded-3xl p-5 sm:p-6 shadow-sm space-y-4">
        <div class="flex items-center space-x-2">
          <i data-lucide="calculator" class="h-5 w-5 text-emerald-600"></i>
          <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider">Quick EMI Estimator</h3>
        </div>

        <div class="space-y-3">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div>
              <label for="emi-prop-value" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Property Value (₹)</label>
              <input type="number" id="emi-prop-value" min="0" step="10000" placeholder="e.g. 5000000" oninput="syncFromEmiInputs()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-emerald-500">
            </div>
            <div>
              <label for="emi-loan-amount" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Loan Amount (₹)</label>
              <input type="number" id="emi-loan-amount" min="0" step="10000" placeholder="e.g. 4000000" oninput="syncFromEmiInputs()" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-800 focus:outline-none focus:border-emerald-500">
            </div>
          </div>
          <div>
            <div class="flex justify-between text-xs font-bold text-slate-600 mb-1">
              <span>Interest Rate</span>
              <span id="emi-rate-label" class="text-emerald-700">8.75% p.a.</span>
            </div>
            <input type="range" id="emi-rate" min="7" max="15" step="0.25" value="8.75" oninput="updateLoanEMI()" class="w-full accent-emerald-600 cursor-pointer">
          </div>
          <div>
            <div class="flex justify-between text-xs font-bold text-slate-600 mb-1">
              <span>Loan Tenure</span>
              <span id="emi-tenure-label" class="text-emerald-700">15 Years</span>
            </div>
            <input type="range" id="emi-tenure" min="1" max="30" step="1" value="15" oninput="updateLoanEMI()" class="w-full accent-emerald-600 cursor-pointer">
          </div>
        </div>

        <div class="bg-slate-900 text-white rounded-2xl p-4 space-y-2.5 text-xs">
          <div class="flex justify-between items-center border-b border-white/10 pb-2">
            <span class="text-slate-400 font-semibold">Estimated Monthly EMI</span>
            <span id="emi-monthly-val" class="text-lg font-black text-emerald-400">₹ 0</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-slate-400 font-semibold">Loan-to-Value (LTV)</span>
            <span id="emi-ltv-val" class="font-extrabold text-white">0%</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-slate-400 font-semibold">Total Interest Payable</span>
            <span id="emi-interest-val" class="font-bold text-slate-200">₹ 0</span>
          </div>
        </div>
        <p class="text-[10px] text-slate-400 font-medium">Estimates are indicative and subject to bank eligibility norms and property valuation.</p>
      </div>

      <!-- Direct Contact Card -->
      <div class="bg-emerald-50 border border-emerald-200 rounded-3xl p-5 space-y-3">
        <h3 class="text-sm font-black text-emerald-950">Need Instant Help?</h3>
        <p class="text-xs text-emerald-800 font-medium">Speak directly with our loan specialist for quick pre-approval before bidding.</p>
        <div class="space-y-2 pt-1">
          <a href="tel:+919604496521" class="w-full flex items-center justify-center space-x-2 bg-slate-900 hover:bg-slate-800 text-white py-2.5 rounded-xl text-xs font-extrabold transition-colors">
            <i data-lucide="phone" class="h-4 w-4"></i>
            <span>Call +91 96044 96521</span>
          </a>
          <a href="https://wa.me/919604496521?text=Hello%20MahaAuctions%2C%20I%20would%20like%20assistance%20with%20a%20property%20loan." target="_blank" rel="noopener noreferrer" class="w-full flex items-center justify-center space-x-2 bg-[#25D366] hover:bg-[#1ebe5d] text-white py-2.5 rounded-xl text-xs font-extrabold transition-colors">
            <i data-lucide="message-circle" class="h-4 w-4"></i>
            <span>WhatsApp Finance Desk</span>
          </a>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
  function formatINR(num) {
    if (!isFinite(num) || num <= 0) return '₹ 0';
    return '₹ ' + Math.round(num).toLocaleString('en-IN');
  }

  function syncFromEmiInputs() {
    const emiVal = document.getElementById('emi-prop-value').value;
    const emiLoan = document.getElementById('emi-loan-amount').value;
    document.getElementById('loan-prop-value').value = emiVal;
    document.getElementById('loan-amount').value = emiLoan;
    updateLoanEMI(true);
  }

  function updateLoanEMI(fromEmi) {
    const formValEl = document.getElementById('loan-prop-value');
    const formLoanEl = document.getElementById('loan-amount');
    const emiValEl = document.getElementById('emi-prop-value');
    const emiLoanEl = document.getElementById('emi-loan-amount');

    if (!fromEmi) {
      if (emiValEl && formValEl) emiValEl.value = formValEl.value;
      if (emiLoanEl && formLoanEl) emiLoanEl.value = formLoanEl.value;
    }

    const valInput = parseFloat((fromEmi ? emiValEl : formValEl).value) || 0;
    const loanInput = parseFloat((fromEmi ? emiLoanEl : formLoanEl).value) || 0;
    const rate = parseFloat(document.getElementById('emi-rate').value) || 8.75;
    const years = parseInt(document.getElementById('emi-tenure').value, 10) || 15;

    document.getElementById('emi-rate-label').textContent = rate.toFixed(2) + '% p.a.';
    document.getElementById('emi-tenure-label').textContent = years + (years === 1 ? ' Year' : ' Years');

    const ltv = (valInput > 0 && loanInput > 0) ? Math.min(200, Math.round((loanInput / valInput) * 100)) : 0;
    document.getElementById('emi-ltv-val').textContent = ltv + '%';

    if (loanInput <= 0) {
      document.getElementById('emi-monthly-val').textContent = '₹ 0';
      document.getElementById('emi-interest-val').textContent = '₹ 0';
      return;
    }

    const r = rate / 12 / 100;
    const n = years * 12;
    const emi = (loanInput * r * Math.pow(1 + r, n)) / (Math.pow(1 + r, n) - 1);
    const totalPayable = emi * n;
    const totalInterest = Math.max(0, totalPayable - loanInput);

    document.getElementById('emi-monthly-val').textContent = formatINR(emi);
    document.getElementById('emi-interest-val').textContent = formatINR(totalInterest);
  }

  function handleLoanEnquirySubmit(e) {
    e.preventDefault();
    const errorBox = document.getElementById('loan-error-box');
    const submitBtn = document.getElementById('loan-submit-btn');
    errorBox.classList.add('hidden');

    const name = document.getElementById('loan-name').value.trim();
    const mobile = document.getElementById('loan-mobile').value.trim();
    const digits = mobile.replace(/\D/g, '');
    const email = document.getElementById('loan-email').value.trim();
    const location = document.getElementById('loan-location').value.trim();
    const propValue = parseFloat(document.getElementById('loan-prop-value').value) || 0;
    const loanAmount = parseFloat(document.getElementById('loan-amount').value) || 0;

    if (name.length < 2) {
      return showLoanError('Please enter your full name.');
    }
    if (digits.length < 10 || digits.length > 13) {
      return showLoanError('Please enter a valid 10-digit mobile number.');
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      return showLoanError('Please enter a valid email address.');
    }
    if (location.length < 2) {
      return showLoanError('Please enter the property location.');
    }
    if (propValue <= 0) {
      return showLoanError('Please enter a valid estimated property value.');
    }
    if (loanAmount <= 0) {
      return showLoanError('Please enter the required loan amount.');
    }
    if (loanAmount > propValue * 1.1) {
      return showLoanError('Required loan amount cannot exceed estimated property value.');
    }

    const formData = new FormData(document.getElementById('loan-enquiry-form'));
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span>Submitting Enquiry...</span>';

    fetch('api/submit_loan_enquiry.php', { method: 'POST', body: formData })
      .then(res => res.json())
      .then(data => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i data-lucide="send" class="h-4 w-4"></i><span>Submit Loan Enquiry</span>';
        if (data.success) {
          document.getElementById('loan-form-container').classList.add('hidden');
          document.getElementById('loan-success-container').classList.remove('hidden');
          document.getElementById('loan-success-msg').textContent = data.message;
          document.getElementById('loan-ref-id').textContent = '#' + data.enquiry_id;
          document.getElementById('loan-whatsapp-notify').href = data.whatsapp_url;
        } else {
          showLoanError(data.message || 'Unable to submit enquiry. Please check your details.');
        }
        if (typeof lucide !== 'undefined') lucide.createIcons();
      })
      .catch(() => {
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i data-lucide="send" class="h-4 w-4"></i><span>Submit Loan Enquiry</span>';
        showLoanError('Server connection failed. Please try again.');
        if (typeof lucide !== 'undefined') lucide.createIcons();
      });
  }

  function showLoanError(msg) {
    const errorBox = document.getElementById('loan-error-box');
    errorBox.textContent = msg;
    errorBox.classList.remove('hidden');
    errorBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }

  function resetLoanForm() {
    document.getElementById('loan-enquiry-form').reset();
    document.getElementById('loan-success-container').classList.add('hidden');
    document.getElementById('loan-form-container').classList.remove('hidden');
    updateLoanEMI();
  }

  updateLoanEMI();
</script>

<?php
require_once 'includes/auth_modal.php';
require_once 'includes/modals.php';
require_once 'includes/footer.php';
?>

