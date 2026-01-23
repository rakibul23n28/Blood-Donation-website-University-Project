<?php
session_start();
require 'db.php'; // Ensure db.php is in the same folder

// --- 1. FETCH LIVE STATS ---
try {
    // Count Active Donors
    $stmtDonors = $pdo->query("SELECT COUNT(*) FROM donors WHERE is_active = 1");
    $activeDonorsCount = $stmtDonors->fetchColumn();

    // Calculate Lives Saved (1 donation = 3 lives)
    $stmtLives = $pdo->query("SELECT SUM(total_donations) * 3 FROM donors");
    $livesSavedCount = $stmtLives->fetchColumn() ?: 0;

    // Count total blood requests/donations fulfilled
    $stmtRequests = $pdo->query("SELECT COUNT(*) FROM blood_requests WHERE status = 'completed'");
    $totalRequestsFulfilled = $stmtRequests->fetchColumn();

    // Calculate average match time (in minutes) from completed donation requests
    $stmtAvgTime = $pdo->query("
        SELECT AVG(TIMESTAMPDIFF(MINUTE, br.created_at, dr.accepted_at)) 
        FROM blood_requests br 
        JOIN donation_requests dr ON br.id = dr.blood_request_id 
        WHERE dr.status = 'accepted' AND dr.accepted_at IS NOT NULL
    ");
    $avgMatchTime = round($stmtAvgTime->fetchColumn()) ?: 15;

    // Count new donors joined this week
    $stmtNewDonors = $pdo->query("
        SELECT COUNT(*) FROM users 
        WHERE role = 'donor' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $newDonorsThisWeek = $stmtNewDonors->fetchColumn();

    // Count lives saved this week
    $stmtLivesThisWeek = $pdo->query("
        SELECT COUNT(*) FROM donation_history 
        WHERE donation_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $livesThisWeek = ($stmtLivesThisWeek->fetchColumn() ?: 0) * 3;

} catch (PDOException $e) {
    $activeDonorsCount = 0;
    $livesSavedCount = 0;
    $totalRequestsFulfilled = 0;
    $avgMatchTime = 15;
    $newDonorsThisWeek = 0;
    $livesThisWeek = 0;
}

// --- 2. FETCH DONORS ---
try {
    $stmt = $pdo->query("SELECT * FROM donors WHERE is_active = 1");
    $donors = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $donors = [];
}

// --- 3. FETCH TESTIMONIALS ---
try {
    $stmtTestimonials = $pdo->query("
        SELECT id, name, role_label, story, rating, created_at 
        FROM testimonials 
        WHERE is_featured = TRUE 
        ORDER BY created_at DESC 
        LIMIT 3
    ");
    $testimonials = $stmtTestimonials->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $testimonials = [];
}

// --- 4. DISPLAY DATA ---
?>
<!doctype html>
<html>
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Orion - Saving Lives Together</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet" />
  </head>
  <body class="bg-[#FFF5F6] font-sans antialiased">
    
    <header class="bg-[#D1001C] text-white py-2 px-6 md:px-20 flex justify-between items-center text-sm">
      <div class="flex gap-6">
        <span><i class="fas fa-phone mr-2"></i> +1 (555) 123-4567</span>
        <span><i class="fas fa-envelope mr-2"></i> help@orion.com</span>
      </div>
      <div class="flex gap-4 items-center">
        <?php if(isset($_SESSION['user_id'])): ?>
            <span>Welcome, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
            
            <?php 
                // Determine Dashboard Link based on Role
                $dashboardLink = "#";
                if($_SESSION['role'] == 'admin') $dashboardLink = "admin_dashboard.php";
                elseif($_SESSION['role'] == 'donor') $dashboardLink = "donor-dashboard.php";
                elseif($_SESSION['role'] == 'recipient') $dashboardLink = "recipient-dashboard.php";
            ?>
            
            <a href="<?php echo $dashboardLink; ?>" class="hover:underline font-bold">Dashboard</a>
            <a href="./src/logout.php" class="hover:underline opacity-80">Logout</a>
        <?php else: ?>
            <a href="./src/login.php" class="font-bold hover:underline">Login</a>
            <a href="./src/register.php" class="hover:underline">Register</a>
        <?php endif; ?>
      </div>
    </header>

    <nav class="bg-white py-4 px-6 md:px-20 flex justify-between items-center shadow-sm sticky top-0 z-40">
      <div class="flex items-center gap-2">
        <div class="bg-[#D1001C] p-2 rounded-lg">
          <i class="fas fa-tint text-white text-xl"></i>
        </div>
        <div>
          <h1 class="text-2xl font-bold text-gray-800 leading-none">Orion</h1>
          <p class="text-[10px] text-gray-500 uppercase tracking-widest">Saving Lives Together</p>
        </div>
      </div>
      <div class="hidden md:flex gap-8 text-gray-600 font-medium">
        <a href="#aboutus" class="hover:text-red-600">About Us</a>
        <a href="#how-it-works" class="hover:text-red-600">How to Donate</a>
        <a href="#who-can-donate" class="hover:text-red-600">Who Can Donate</a>
        <a href="#contact-us" class="hover:text-red-600">Contact</a>
      </div>
      <div class="flex gap-4">
        <a href="./src/register.php" class="border border-red-600 text-red-600 px-5 py-2 rounded-lg font-semibold flex items-center gap-2 hover:bg-red-50">
          <i class="far fa-heart"></i> Become a Donor
        </a>
        <button onclick="toggleSearch()" class="bg-red-600 text-white px-5 py-2 rounded-lg font-semibold flex items-center gap-2 hover:bg-red-700">
          <i class="fas fa-search"></i> Find Blood
        </button>
      </div>
    </nav>

    <main class="max-w-7xl mx-auto px-6 md:px-20 py-16 flex flex-col md:flex-row items-center gap-12">
      <div class="md:w-1/2">
        <div class="inline-flex items-center gap-2 bg-red-100 text-red-600 px-4 py-1 rounded-full text-sm font-semibold mb-6">
          <i class="fas fa-heart"></i> Be Someone's Hero Today
        </div>
        <h2 class="text-5xl font-bold text-gray-800 mb-4">A Single Drop Can</h2>
        <h2 class="text-6xl font-extrabold text-red-600 mb-6">Save a Life</h2>
        <p class="text-gray-600 text-lg mb-10 leading-relaxed max-w-lg">
          Every 2 seconds, someone needs blood. You don't have to know them to save them. Join our community of everyday heroes making extraordinary differences.
        </p>

        <div class="flex gap-4 mb-12">
          <a href="./src/register.php" class="bg-red-600 text-white px-8 py-3 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-red-200 hover:bg-red-700 transition">
            <i class="far fa-heart"></i> Become a Donor
          </a>
          <button onclick="toggleSearch()" class="border border-red-600 text-red-600 px-8 py-3 rounded-lg font-bold flex items-center gap-2 hover:bg-white transition">
            <i class="fas fa-search"></i> Find Blood Now
          </button>
        </div>

        <div class="flex gap-12">
          <div>
            <h3 class="text-3xl font-bold text-red-600"><?php echo number_format($activeDonorsCount); ?>+</h3>
            <p class="text-gray-500 text-sm">Active Donors</p>
          </div>
          <div>
            <h3 class="text-3xl font-bold text-red-600"><?php echo number_format($livesSavedCount); ?>+</h3>
            <p class="text-gray-500 text-sm">Lives Saved</p>
          </div>
          <div>
            <h3 class="text-3xl font-bold text-red-600">24/7</h3>
            <p class="text-gray-500 text-sm">Available</p>
          </div>
        </div>
      </div>

      <div class="md:w-1/2 relative">
        <div class="bg-white p-8 rounded-[2.5rem] shadow-2xl shadow-gray-200 relative z-10">
          <div class="space-y-4">
            <div class="bg-red-50 p-4 rounded-2xl flex items-center gap-4">
              <div class="bg-red-600 w-12 h-12 rounded-full flex items-center justify-center text-white">
                <i class="fas fa-heart"></i>
              </div>
              <div>
                <h4 class="font-bold text-gray-800">Recent Donation</h4>
                <p class="text-gray-500 text-xs">Someone just donated O+ blood</p>
              </div>
            </div>
            <div class="bg-blue-50 p-4 rounded-2xl flex items-center gap-4">
              <div class="bg-blue-600 w-12 h-12 rounded-full flex items-center justify-center text-white">
                <i class="fas fa-users"></i>
              </div>
              <div>
                <h4 class="font-bold text-gray-800">New Donor Joined</h4>
                <p class="text-gray-500 text-xs">Registered 5 minutes ago</p>
              </div>
            </div>
            <div class="bg-green-50 p-4 rounded-2xl flex items-center gap-4">
              <div class="bg-green-600 w-12 h-12 rounded-full flex items-center justify-center text-white">
                <i class="fas fa-check"></i>
              </div>
              <div>
                <h4 class="font-bold text-gray-800">Request Fulfilled</h4>
                <p class="text-gray-500 text-xs">Matched in under 10 minutes</p>
              </div>
            </div>
          </div>
        </div>
        <div class="absolute -inset-4 bg-red-100 blur-3xl rounded-full opacity-30 -z-0"></div>
      </div>
    </main>

    <div id="searchModal" class="fixed inset-0 bg-black/50 backdrop-blur-sm z-50 flex items-center justify-center p-4 hidden">
      <div class="bg-white w-full max-w-4xl rounded-[2.5rem] shadow-2xl overflow-hidden relative">
        <button onclick="toggleSearch()" class="absolute top-6 right-8 text-gray-400 hover:text-gray-600 text-2xl">&times;</button>

        <div class="p-10">
          <h2 class="text-3xl font-bold text-gray-800 mb-2">Find Blood Donors Instantly</h2>
          <p class="text-gray-500 mb-8">Search by blood group and location - No login required</p>

          <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
            <div>
              <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Blood Group Needed</label>
              <select id="bloodGroup" class="w-full border-2 border-gray-100 rounded-xl px-4 py-3 focus:border-red-600 outline-none transition">
                <option value="A+">A+</option>
                <option value="A-">A-</option>
                <option value="B+">B+</option>
                <option value="B-">B-</option>
                <option value="O+">O+</option>
                <option value="O-">O-</option>
                <option value="AB+">AB+</option>
                <option value="AB-">AB-</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold text-gray-400 uppercase mb-2">Your Location</label>
              <div class="relative">
                <i class="fas fa-map-marker-alt absolute left-4 top-4 text-gray-300"></i>
                <input id="locationInput" type="text" placeholder="Enter city or area (e.g. Dhaka)" class="w-full border-2 border-gray-100 rounded-xl pl-10 pr-4 py-3 focus:border-red-600 outline-none transition" />
              </div>
            </div>
            <div class="flex items-end">
              <button onclick="performSearch()" class="w-full bg-red-600 text-white h-[52px] rounded-xl font-bold flex items-center justify-center gap-2 hover:bg-red-700 transition">
                <i class="fas fa-search"></i> Search Now
              </button>
            </div>
          </div>

          <div id="searchResults" class="hidden animate-in fade-in duration-500">
            <p class="text-sm font-bold text-gray-400 mb-4 uppercase tracking-wider">
              Available Donors Near <span id="locTag" class="text-gray-800"></span>
            </p>
            <div id="donorsGrid" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8 max-h-60 overflow-y-auto">
                </div>

            <div class="bg-blue-50 border border-blue-100 p-6 rounded-3xl flex flex-col md:flex-row items-center justify-between gap-4">
              <div class="flex items-center gap-4">
                <div class="bg-blue-600 w-12 h-12 rounded-full flex items-center justify-center text-white">
                  <i class="fas fa-info-circle"></i>
                </div>
                <div>
                  <h4 class="font-bold text-gray-800">Want to Contact These Donors?</h4>
                  <p class="text-sm text-gray-500">Create a free account to send requests directly</p>
                </div>
              </div>
              <div class="flex gap-2 w-full md:w-auto">
                <a href="./src/register.php" class="flex-1 md:flex-none bg-blue-600 text-white px-6 py-3 rounded-xl font-bold hover:bg-blue-700 transition text-center">Sign Up Free</a>
                <a href="login.php" class="flex-1 md:flex-none border border-blue-200 text-blue-600 px-6 py-3 rounded-xl font-bold hover:bg-white transition text-center">Login</a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

<section
      class="max-w-7xl mx-auto px-6 md:px-20 py-20 space-y-24"
      id="aboutus"
    >
      <div class="text-center space-y-4">
        <h2 class="text-3xl font-bold text-gray-800">About Orion</h2>
        <p class="text-gray-500 max-w-2xl mx-auto">
          We're not just a platform. We're a community of everyday heroes
          connecting to save lives, one drop at a time.
        </p>

        <div class="grid md:grid-cols-3 gap-8 pt-10">
          <div
            class="bg-red-50 p-10 rounded-[2rem] flex flex-col items-center text-center space-y-4 border border-red-100/50"
          >
            <div
              class="bg-red-600 w-14 h-14 rounded-full flex items-center justify-center text-white shadow-lg shadow-red-200"
            >
              <i class="fas fa-heart text-xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800">Our Mission</h3>
            <p class="text-gray-600 text-sm leading-relaxed">
              To make blood donation simple, accessible, and rewarding. We
              bridge the gap between those who need blood and those who can
              give.
            </p>
          </div>

          <div
            class="bg-blue-50 p-10 rounded-[2rem] flex flex-col items-center text-center space-y-4 border border-blue-100/50"
          >
            <div
              class="bg-blue-600 w-14 h-14 rounded-full flex items-center justify-center text-white shadow-lg shadow-blue-200"
            >
              <i class="fas fa-users text-xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800">Our Community</h3>
            <p class="text-gray-600 text-sm leading-relaxed">
              Over 10,000 verified donors and recipients trust Orion. Together,
              we've saved more than 5,000 lives and counting.
            </p>
          </div>

          <div
            class="bg-green-50 p-10 rounded-[2rem] flex flex-col items-center text-center space-y-4 border border-green-100/50"
          >
            <div
              class="bg-green-600 w-14 h-14 rounded-full flex items-center justify-center text-white shadow-lg shadow-green-200"
            >
              <i class="fas fa-shield-alt text-xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800">Our Promise</h3>
            <p class="text-gray-600 text-sm leading-relaxed">
              Safe, verified, and trustworthy. Every donor is screened, every
              request is monitored, and your safety is our priority.
            </p>
          </div>
        </div>
      </div>

      <div
        class="bg-gradient-to-r from-[#E60026] via-[#D10056] to-[#D1008C] rounded-[2.5rem] p-12 md:p-16 text-center text-white"
      >
        <h2 class="text-3xl font-bold mb-2">Real Stories, Real Impact</h2>
        <p class="text-red-100 mb-12">Hear from the heroes in our community</p>

        <div class="grid md:grid-cols-3 gap-6">
          <?php if (!empty($testimonials)): ?>
            <?php foreach ($testimonials as $testimonial): ?>
          <div
            class="bg-white/10 backdrop-blur-sm p-8 rounded-3xl text-left border border-white/10 hover:bg-white/15 transition flex flex-col"
          >
            <!-- Star Rating -->
            <div class="flex items-center gap-2 mb-3">
              <?php for ($i = 0; $i < 5; $i++): ?>
                <i class="fas fa-star text-yellow-400" style="font-size: 0.75rem; <?php echo $i < $testimonial['rating'] ? '' : 'opacity: 0.3;'; ?>"></i>
              <?php endfor; ?>
              <span class="text-[10px] text-red-100 opacity-70">(<?php echo $testimonial['rating']; ?>/5)</span>
            </div>

            <!-- Testimonial Text -->
            <p class="text-sm italic text-red-50 leading-relaxed mb-4 flex-grow">
              "<?php echo htmlspecialchars($testimonial['story']); ?>"
            </p>

            <!-- User Info -->
            <div class="border-t border-white/10 pt-4">
              <div class="flex items-center justify-between">
                <div>
                  <h4 class="font-bold text-sm text-white"><?php echo htmlspecialchars($testimonial['name']); ?></h4>
                  <p class="text-[10px] text-red-100 opacity-80 uppercase tracking-wider">
                    <?php echo htmlspecialchars($testimonial['role_label']); ?>
                  </p>
                </div>
              </div>
              <p class="text-[9px] text-red-100 opacity-60 mt-2">
                <?php echo date('M d, Y', strtotime($testimonial['created_at'])); ?>
              </p>
            </div>
          </div>
            <?php endforeach; ?>
          <?php else: ?>
          <div class="bg-white/10 backdrop-blur-sm p-8 rounded-3xl text-left border border-white/10 hover:bg-white/15 transition col-span-3 text-center">
            <p class="text-red-50">No testimonials available yet. Be the first to share your story!</p>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </section>

        <section class="max-w-7xl mx-auto px-6 md:px-20 py-20" id="who-can-donate">
      <div class="text-center mb-12">
        <h2 class="text-3xl font-bold text-gray-800">Who Can Donate Blood?</h2>
        <p class="text-gray-500 mt-2">
          Most people can donate. Check if you're eligible to become a hero.
        </p>
      </div>

      <div class="grid md:grid-cols-2 gap-8 mb-12">
        <div
          class="bg-[#F0FDF4] border border-[#DCFCE7] p-8 md:p-10 rounded-[2rem]"
        >
          <div class="flex items-center gap-3 mb-8">
            <div
              class="w-8 h-8 rounded-full border-2 border-green-600 flex items-center justify-center text-green-600"
            >
              <i class="fas fa-check text-sm"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800">You CAN Donate If:</h3>
          </div>

          <ul class="space-y-4 text-gray-700">
            <li class="flex items-start gap-3">
              <i class="far fa-check-circle text-green-600 mt-1"></i>
              <span
                >You are between
                <strong class="text-gray-900">18-65 years old</strong></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-check-circle text-green-600 mt-1"></i>
              <span
                >You weigh at least
                <strong class="text-gray-900">50 kg (110 lbs)</strong></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-check-circle text-green-600 mt-1"></i>
              <span
                >You are in
                <strong class="text-gray-900">good general health</strong></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-check-circle text-green-600 mt-1"></i>
              <span
                >Your hemoglobin levels are
                <strong class="text-gray-900">normal</strong></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-check-circle text-green-600 mt-1"></i>
              <span
                >It's been <strong class="text-gray-900">3 months</strong> since
                your last donation</span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-check-circle text-green-600 mt-1"></i>
              <span
                >You've had adequate
                <strong class="text-gray-900">sleep and food</strong></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-check-circle text-green-600 mt-1"></i>
              <span
                >You're free from
                <strong class="text-gray-900"
                  >cold, flu, or infections</strong
                ></span
              >
            </li>
          </ul>
        </div>

        <div
          class="bg-[#FEF2F2] border border-[#FEE2E2] p-8 md:p-10 rounded-[2rem]"
        >
          <div class="flex items-center gap-3 mb-8">
            <div
              class="w-8 h-8 rounded-full border-2 border-red-600 flex items-center justify-center text-red-600"
            >
              <i class="fas fa-exclamation text-sm"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800">
              You CANNOT Donate If:
            </h3>
          </div>

          <ul class="space-y-4 text-gray-700">
            <li class="flex items-start gap-3">
              <i class="far fa-times-circle text-red-600 mt-1"></i>
              <span
                >You have
                <strong class="text-gray-900"
                  >HIV, Hepatitis B/C, or other blood diseases</strong
                ></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-times-circle text-red-600 mt-1"></i>
              <span
                >You are currently
                <strong class="text-gray-900"
                  >pregnant or breastfeeding</strong
                ></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-times-circle text-red-600 mt-1"></i>
              <span
                >You have
                <strong class="text-gray-900"
                  >uncontrolled diabetes or hypertension</strong
                ></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-times-circle text-red-600 mt-1"></i>
              <span
                >You had
                <strong class="text-gray-900"
                  >major surgery in the last 6 months</strong
                ></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-times-circle text-red-600 mt-1"></i>
              <span
                >You've consumed
                <strong class="text-gray-900"
                  >alcohol in the last 24 hours</strong
                ></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-times-circle text-red-600 mt-1"></i>
              <span
                >You have active
                <strong class="text-gray-900"
                  >tuberculosis or cancer</strong
                ></span
              >
            </li>
            <li class="flex items-start gap-3">
              <i class="far fa-times-circle text-red-600 mt-1"></i>
              <span
                >You've had a
                <strong class="text-gray-900"
                  >tattoo or piercing in the last 6 months</strong
                ></span
              >
            </li>
          </ul>
        </div>
      </div>
          <section class="max-w-7xl mx-auto px-6 md:px-20 py-20" id="how-it-works">
      <div class="text-center mb-16 space-y-2">
        <h2 class="text-3xl font-bold text-gray-800">
          How Blood Donation Works
        </h2>
        <p class="text-gray-500">
          Simple, safe, and life-saving. Here's what to expect.
        </p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-8 relative">
        <div class="relative group">
          <div
            class="absolute -top-6 left-1/2 -translate-x-1/2 w-12 h-12 bg-red-600 text-white rounded-full flex items-center justify-center font-bold text-lg z-20 shadow-lg border-4 border-white"
          >
            1
          </div>
          <div
            class="bg-white p-8 rounded-3xl shadow-xl shadow-gray-100 flex flex-col items-center text-center h-full pt-12 hover:translate-y-[-5px] transition-transform"
          >
            <i class="far fa-file-alt text-red-600 text-3xl mb-4"></i>
            <h3 class="font-bold text-gray-800 mb-3">Register & Screen</h3>
            <p class="text-gray-500 text-sm leading-relaxed">
              Sign up on Orion, fill out a simple health questionnaire, and get
              verified. Takes only 5 minutes.
            </p>
          </div>
        </div>

        <div class="relative group">
          <div
            class="absolute -top-6 left-1/2 -translate-x-1/2 w-12 h-12 bg-red-600 text-white rounded-full flex items-center justify-center font-bold text-lg z-20 shadow-lg border-4 border-white"
          >
            2
          </div>
          <div
            class="bg-white p-8 rounded-3xl shadow-xl shadow-gray-100 flex flex-col items-center text-center h-full pt-12 hover:translate-y-[-5px] transition-transform"
          >
            <i class="far fa-calendar-alt text-red-600 text-3xl mb-4"></i>
            <h3 class="font-bold text-gray-800 mb-3">Schedule or Respond</h3>
            <p class="text-gray-500 text-sm leading-relaxed">
              Choose to donate at your convenience or respond to urgent requests
              from recipients in need.
            </p>
          </div>
        </div>

        <div class="relative group">
          <div
            class="absolute -top-6 left-1/2 -translate-x-1/2 w-12 h-12 bg-red-600 text-white rounded-full flex items-center justify-center font-bold text-lg z-20 shadow-lg border-4 border-white"
          >
            3
          </div>
          <div
            class="bg-white p-8 rounded-3xl shadow-xl shadow-gray-100 flex flex-col items-center text-center h-full pt-12 hover:translate-y-[-5px] transition-transform"
          >
            <i class="fas fa-tint text-red-600 text-3xl mb-4"></i>
            <h3 class="font-bold text-gray-800 mb-3">Donate Blood</h3>
            <p class="text-gray-500 text-sm leading-relaxed">
              Visit the hospital or blood bank. The process takes 30-45 minutes.
              Completely safe and supervised.
            </p>
          </div>
        </div>

        <div class="relative group">
          <div
            class="absolute -top-6 left-1/2 -translate-x-1/2 w-12 h-12 bg-red-600 text-white rounded-full flex items-center justify-center font-bold text-lg z-20 shadow-lg border-4 border-white"
          >
            4
          </div>
          <div
            class="bg-white p-8 rounded-3xl shadow-xl shadow-gray-100 flex flex-col items-center text-center h-full pt-12 hover:translate-y-[-5px] transition-transform"
          >
            <i class="far fa-thumbs-up text-red-600 text-3xl mb-4"></i>
            <h3 class="font-bold text-gray-800 mb-3">Save Lives</h3>
            <p class="text-gray-500 text-sm leading-relaxed">
              Your donation can save up to 3 lives! Track your impact and get
              ready to donate again in 3 months.
            </p>
          </div>
        </div>
      </div>

      <div
        class="mt-16 bg-blue-50 border border-blue-100 rounded-[2.5rem] p-10 text-center relative overflow-hidden"
      >
        <div
          class="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-blue-600 w-12 h-12 rounded-full flex items-center justify-center text-white border-4 border-[#FFF5F6]"
        >
          <i class="fas fa-clock"></i>
        </div>
        <div class="space-y-4 pt-4">
          <h2 class="text-2xl font-bold text-gray-800">
            The Entire Process Takes Less Than 1 Hour
          </h2>
          <p class="text-gray-500 max-w-2xl mx-auto">
            30-45 minutes of your time can give someone a lifetime. You'll feel
            great, get free snacks, and become a hero.
          </p>
          <button
            class="bg-blue-600 text-white px-8 py-3 rounded-xl font-bold flex items-center gap-2 mx-auto hover:bg-blue-700 transition shadow-lg shadow-blue-200"
          >
            Start Your Journey <i class="fas fa-arrow-right text-sm"></i>
          </button>
        </div>
      </div>
    </section>

        <section class="max-w-7xl mx-auto px-6 md:px-20 py-20 bg-[#FFF5F6]">
      <div class="text-center mb-12">
        <h2 class="text-3xl font-bold text-[#1e293b] mb-2">
          Every Drop Tells a Story
        </h2>
        <p class="text-gray-500">
          Behind every number is a life saved, a family reunited, a future
          restored.
        </p>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-16">
        <div
          class="bg-white p-8 rounded-2xl shadow-sm border border-pink-50 text-center flex flex-col items-center justify-center"
        >
          <h3 class="text-4xl font-bold text-red-600 mb-1"><?php echo number_format($activeDonorsCount); ?></h3>
          <p class="text-gray-800 font-semibold text-sm">Everyday Heroes</p>
          <p class="text-gray-400 text-xs mb-3">
            Active donors ready to save lives
          </p>
          <p class="text-emerald-500 text-xs font-medium">
            ↑ <?php echo $newDonorsThisWeek; ?> joined this week
          </p>
        </div>

        <div
          class="bg-white p-8 rounded-2xl shadow-sm border border-pink-50 text-center flex flex-col items-center justify-center"
        >
          <h3 class="text-4xl font-bold text-red-600 mb-1"><?php echo number_format($livesSavedCount); ?></h3>
          <p class="text-gray-800 font-semibold text-sm">Lives Saved</p>
          <p class="text-gray-400 text-xs mb-3">
            Families whole, futures bright
          </p>
          <p class="text-emerald-500 text-xs font-medium">
            ↑ <?php echo $livesThisWeek; ?> lives this week
          </p>
        </div>

        <div
          class="bg-white p-8 rounded-2xl shadow-sm border border-pink-50 text-center flex flex-col items-center justify-center"
        >
          <h3 class="text-4xl font-bold text-red-600 mb-1"><?php echo $avgMatchTime; ?>min</h3>
          <p class="text-gray-800 font-semibold text-sm">Average Match Time</p>
          <p class="text-gray-400 text-xs mb-3">When every second counts</p>
          <p class="text-blue-500 text-xs font-medium">98% success rate</p>
        </div>

        <div
          class="bg-white p-8 rounded-2xl shadow-sm border border-pink-50 text-center flex flex-col items-center justify-center"
        >
          <h3 class="text-4xl font-bold text-red-600 mb-1"><?php echo number_format($totalRequestsFulfilled); ?></h3>
          <p class="text-gray-800 font-semibold text-sm">Requests Fulfilled</p>
          <p class="text-gray-400 text-xs mb-3">Emergency requests completed</p>
          <p class="text-blue-500 text-xs font-medium">365 days a year</p>
        </div>
      </div>

      <div
        class="bg-gradient-to-r from-[#e60000] via-[#d1004b] to-[#c7007e] rounded-[2.5rem] p-12 text-center text-white shadow-2xl shadow-red-200"
      >
        <div class="flex justify-center mb-6">
          <div class="bg-white/20 p-4 rounded-full backdrop-blur-sm">
            <i class="fas fa-heart text-4xl text-white"></i>
          </div>
        </div>
        <h2 class="text-3xl font-bold mb-4">You Could Be Next</h2>
        <p class="text-red-50 max-w-2xl mx-auto mb-10 leading-relaxed">
          Join thousands of people who chose to make a difference. Your first
          donation could save three lives. That's someone's parent, child, or
          friend.
        </p>
        <a
          href="./src/register.php"
          class="bg-white text-red-600 hover:bg-red-50 transition-colors px-10 py-4 rounded-xl font-bold text-lg shadow-xl inline-flex items-center gap-2 group"
        >
          Start Saving Lives Today
          <span class="group-hover:translate-x-1 transition-transform">→</span>
        </a>
      </div>
    </section>

    <section class="max-w-7xl mx-auto px-6 md:px-20 py-20" id="contact-us">
        <div class="text-center mb-12">
            <h2 class="text-4xl font-bold text-gray-900 mt-2">Get in Touch</h2>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-5 space-y-6">
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100">
                    <h4 class="font-bold text-gray-800">Emergency Line</h4>
                    <p class="text-red-600 font-medium text-sm">+1 (555) 123-4567</p>
                </div>
                <div
            class="bg-white p-6 rounded-2xl shadow-sm border border-gray-100"
          >
            <h4 class="font-bold text-gray-800 mb-4">Follow Us</h4>
            <div class="flex gap-3">
              <a
                href="#"
                class="w-10 h-10 rounded-full bg-blue-600 flex items-center justify-center text-white hover:opacity-80 transition"
                ><i class="fa-brands fa-facebook-f"></i
              ></a>
              <a
                href="#"
                class="w-10 h-10 rounded-full bg-sky-400 flex items-center justify-center text-white hover:opacity-80 transition"
                ><i class="fa-brands fa-twitter"></i
              ></a>
              <a
                href="#"
                class="w-10 h-10 rounded-full bg-gradient-to-tr from-yellow-400 via-red-500 to-purple-600 flex items-center justify-center text-white hover:opacity-80 transition"
                ><i class="fa-brands fa-instagram"></i
              ></a>
              <a
                href="#"
                class="w-10 h-10 rounded-full bg-blue-700 flex items-center justify-center text-white hover:opacity-80 transition"
                ><i class="fa-brands fa-linkedin-in"></i
              ></a>
            </div>
          </div>
            </div>
            <div class="lg:col-span-7">
                <div class="bg-white p-8 md:p-10 rounded-3xl shadow-lg border border-gray-50">
                    <h3 class="text-2xl font-bold text-gray-900 mb-2">Send Us a Message</h3>
                    <form id="contactForm" class="space-y-5">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            <input type="text" placeholder="Your Name" class="w-full px-4 py-3 rounded-xl border border-gray-200">
                            <input type="email" placeholder="Your Email" class="w-full px-4 py-3 rounded-xl border border-gray-200">
                        </div>
                        <textarea rows="4" placeholder="Your Message" class="w-full px-4 py-3 rounded-xl border border-gray-200"></textarea>
                        <button type="submit" class="w-full bg-red-600 text-white font-bold py-4 rounded-xl">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

    <footer class="bg-[#0F172A] text-gray-400 py-16 px-6 md:px-20">
      <div class="max-w-7xl mx-auto">
        <div
          class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-12 mb-16"
        >
          <div class="space-y-6">
            <div class="flex items-center gap-3">
              <div class="bg-red-600 p-2 rounded-xl">
                <i class="fas fa-tint text-white text-2xl"></i>
              </div>
              <div>
                <h2 class="text-2xl font-bold text-white leading-none">
                  Orion
                </h2>
                <p
                  class="text-[10px] uppercase tracking-widest text-gray-500 mt-1"
                >
                  Saving Lives Together
                </p>
              </div>
            </div>
            <p class="text-sm leading-relaxed max-w-xs">
              Connecting donors with recipients to save lives, one drop at a
              time. Every donation matters.
            </p>
          </div>

          <div>
            <h3 class="text-white font-bold mb-6">Quick Links</h3>
            <ul class="space-y-4 text-sm">
              <li>
                <a href="#" class="hover:text-red-500 transition-colors"
                  >About Us</a
                >
              </li>
              <li>
                <a href="#" class="hover:text-red-500 transition-colors"
                  >Find Blood</a
                >
              </li>
              <li>
                <a href="#" class="hover:text-red-500 transition-colors"
                  >How to Donate</a
                >
              </li>
              <li>
                <a href="#" class="hover:text-red-500 transition-colors"
                  >Sign Up</a
                >
              </li>
            </ul>
          </div>

          <div>
            <h3 class="text-white font-bold mb-6">For Donors</h3>
            <ul class="space-y-4 text-sm">
              <li>
                <a href="#" class="hover:text-red-500 transition-colors"
                  >Who Can Donate</a
                >
              </li>
              <li>
                <a href="#" class="hover:text-red-500 transition-colors"
                  >Donation Process</a
                >
              </li>
              <li>
                <a href="#" class="hover:text-red-500 transition-colors"
                  >Donor Login</a
                >
              </li>
              <li>
                <a href="#" class="hover:text-red-500 transition-colors">FAQ</a>
              </li>
            </ul>
          </div>

          <div>
            <h3 class="text-white font-bold mb-6">Contact Us</h3>
            <ul class="space-y-4 text-sm">
              <li class="flex items-center gap-3">
                <i class="fas fa-phone text-red-600"></i>
                <span>+1 (555) 123-4567</span>
              </li>
              <li class="flex items-center gap-3">
                <i class="fas fa-envelope text-red-600"></i>
                <a
                  href="mailto:help@orion.com"
                  class="hover:text-white transition-colors"
                  >help@orion.com</a
                >
              </li>
              <li class="flex items-center gap-3">
                <i class="fas fa-map-marker-alt text-red-600"></i>
                <span>New York, NY 10001</span>
              </li>
            </ul>
          </div>
        </div>

        <div
          class="pt-8 border-t border-gray-800 text-center text-xs tracking-wide"
        >
          <p>
            © 2025 Orion Blood Donation Network. All rights reserved.
            <span class="mx-2 text-red-600">❤</span>
            Every drop counts. Every life matters.
          </p>
        </div>
      </div>
    </footer>

    <script>
      function toggleSearch() {
        const modal = document.getElementById("searchModal");
        modal.classList.toggle("hidden");
      }

      // AJAX SEARCH FUNCTIONALITY
      function performSearch() {
        const results = document.getElementById("searchResults");
        const loc = document.getElementById("locationInput").value;
        const blood = document.getElementById("bloodGroup").value;
        const grid = document.getElementById("donorsGrid");
        const locTag = document.getElementById("locTag");

        locTag.innerText = loc ? loc : "Anywhere";
        results.classList.remove("hidden");
        grid.innerHTML = '<div class="col-span-2 text-center text-gray-500">Searching...</div>';

        // Fetch data from PHP API
        fetch(`search_api.php?blood=${encodeURIComponent(blood)}&location=${encodeURIComponent(loc)}`)
            .then(response => response.json())
            .then(data => {
                grid.innerHTML = "";
                
                if (data.length === 0) {
                    grid.innerHTML = '<div class="col-span-2 text-center text-red-500 font-bold p-4">No donors found matching criteria.</div>';
                    return;
                }

                data.forEach(d => {
                    const html = `
                        <div class="border-2 border-gray-50 rounded-2xl p-4 flex justify-between items-center hover:border-red-100 transition cursor-pointer">
                            <div class="flex items-center gap-4">
                                <div class="bg-red-600 w-10 h-10 rounded-full flex items-center justify-center text-white"><i class="fas fa-user"></i></div>
                                <div>
                                    <h4 class="font-bold text-gray-800 text-sm">${d.name}</h4>
                                    <p class="text-[10px] text-gray-400"><i class="fas fa-map-marker-alt mr-1"></i>${d.location}</p>
                                    <div class="flex items-center gap-2 mt-1">
                                        <span class="text-[9px] text-green-500 font-bold">• Active Donor</span>
                                    </div>
                                </div>
                            </div>
                            <div class="text-2xl font-black text-red-600 opacity-20">${d.blood_group}</div>
                        </div>
                    `;
                    grid.innerHTML += html;
                });
            })
            .catch(error => {
                console.error('Error:', error);
                grid.innerHTML = '<div class="col-span-2 text-center text-red-500">Error fetching data.</div>';
            });
      }

      // Contact Form (Visual only for now)
      document.getElementById("contactForm").addEventListener("submit", function (e) {
          e.preventDefault();
          alert("Thank you! Your message has been sent.");
          this.reset();
      });
    </script>
  </body>
</html>