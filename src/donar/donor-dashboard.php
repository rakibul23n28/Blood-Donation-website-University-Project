<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <title>Donor Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <!-- Tailwind -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
  </head>

  <body class="bg-gray-50 min-h-screen">
    <!-- ================= NAVBAR ================= -->
    <nav class="bg-white shadow sticky top-0 z-50">
      <div
        class="max-w-7xl mx-auto px-4 h-16 flex justify-between items-center"
      >
        <a href="../../index.html" class="flex items-center gap-3">
          <div class="bg-gradient-to-r from-red-500 to-pink-600 p-2 rounded-xl">
            <i data-lucide="droplet" class="text-white w-6 h-6"></i>
          </div>
          <span class="text-2xl font-semibold text-red-600">Orion</span>
        </a>

        <div class="hidden md:flex items-center gap-4">
          <span class="text-gray-700 font-medium">John Donor</span>

          <span
            class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm"
          >
            Donor
          </span>

          <span
            class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm flex items-center gap-1"
          >
            <i data-lucide="check-circle" class="w-4 h-4"></i>
            Verified
          </span>

          <a
            href="emergency-details.html"
            class="relative p-2 rounded-lg hover:bg-gray-100"
          >
            <i data-lucide="bell" class="w-6 h-6"></i>
            <span
              class="absolute -top-1 -right-1 bg-red-500 text-white text-xs w-5 h-5 flex items-center justify-center rounded-full"
              >3</span
            >
          </a>

          <a
            href="../logout.php"
            class="flex items-center gap-2 px-4 py-2 hover:bg-gray-100 rounded-lg"
          >
            <i data-lucide="log-out" class="w-4 h-4"></i>
            Logout
          </a>
        </div>
      </div>
    </nav>

    <!-- ================= MAIN ================= -->
    <div class="max-w-7xl mx-auto px-4 py-8">
      <!-- Welcome -->
      <div class="mb-8">
        <h1 class="text-3xl font-semibold text-gray-900 mb-1">
          Welcome back, John 👋
        </h1>
        <p class="text-gray-600">Thank you for being a life-saver</p>
      </div>

      <!-- Verified Alert -->
      <div class="bg-green-50 border border-green-300 rounded-2xl p-6 mb-10">
        <div class="flex gap-4">
          <div class="bg-green-100 p-3 rounded-full">
            <i data-lucide="check-circle" class="w-8 h-8 text-green-600"></i>
          </div>
          <div>
            <h3 class="text-xl font-semibold text-green-700">Verified Donor</h3>
            <p class="text-gray-700">You can now accept donation requests.</p>
            <p class="text-sm text-green-700 mt-1">Verified on 12 Jan 2026</p>
          </div>
        </div>
      </div>

      <!-- ================= STATUS CARDS ================= -->
      <div class="grid md:grid-cols-2 gap-6 mb-12">
        <div
          class="bg-white border rounded-2xl p-6 flex justify-between items-center hover:shadow transition"
        >
          <div>
            <h3 class="text-xl font-semibold mb-1">Ready to Donate</h3>
            <p class="text-gray-600">You are eligible to donate blood</p>
          </div>
          <div class="bg-green-100 p-4 rounded-full">
            <i data-lucide="heart" class="w-8 h-8 text-green-600"></i>
          </div>
        </div>

        <div
          class="bg-white border rounded-2xl p-6 flex justify-between items-center hover:shadow transition"
        >
          <div>
            <h3 class="text-xl font-semibold mb-1">You Are Active</h3>
            <p class="text-gray-600 mb-3">Recipients can see you</p>
            <a
              href="donar-setings.html"
              class="inline-flex items-center gap-2 px-4 py-2 bg-blue-600 text-white rounded-lg"
            >
              <i data-lucide="settings" class="w-4 h-4"></i>
              Manage Settings
            </a>
          </div>
          <div class="bg-blue-100 p-4 rounded-full">
            <i data-lucide="activity" class="w-8 h-8 text-blue-600"></i>
          </div>
        </div>
      </div>

      <!-- ================= ALERT SECTIONS ================= -->
      <div class="grid gap-6 mb-12">
        <section
          class="bg-white border border-red-200 rounded-2xl p-6 hover:shadow-xl transition"
        >
          <div class="flex justify-between items-start gap-4">
            <div>
              <h2
                class="text-xl font-semibold text-red-600 flex items-center gap-2 mb-1"
              >
                <i data-lucide="alert-circle"></i>
                Urgent Blood Need in your area
              </h2>
              <p class="text-gray-700 mb-3">
                3 recipients near Manhattan need your blood type urgently
              </p>
              <div class="flex gap-4 text-sm text-gray-500">
                <span class="flex items-center gap-1"
                  ><i data-lucide="clock" class="w-4 h-4"></i>5 mins ago</span
                >
                <span class="flex items-center gap-1"
                  ><i data-lucide="map-pin" class="w-4 h-4"></i>New York</span
                >
              </div>
            </div>
            <a
              href="recipients-details.html"
              class="bg-red-600 text-white px-5 py-2 rounded-full text-sm"
            >
              View (3)
            </a>
          </div>
        </section>

        <section
          class="bg-white border border-blue-200 rounded-2xl p-6 hover:shadow-xl transition"
        >
          <div class="flex justify-between items-start gap-4">
            <div>
              <h2
                class="text-xl font-semibold text-blue-600 flex items-center gap-2 mb-1"
              >
                <i data-lucide="users"></i>
                New Recipients in Your Area
              </h2>
              <p class="text-gray-700 mb-3">
                2 new recipients looking for donors in Brooklyn
              </p>
              <div class="flex gap-4 text-sm text-gray-500">
                <span class="flex items-center gap-1"
                  ><i data-lucide="clock" class="w-4 h-4"></i>1 hour ago</span
                >
                <span class="flex items-center gap-1"
                  ><i data-lucide="map-pin" class="w-4 h-4"></i>Brooklyn</span
                >
              </div>
            </div>
            <a
              href="new-recipients-details.html"
              class="bg-blue-600 text-white px-5 py-2 rounded-full text-sm"
            >
              View (2)
            </a>
          </div>
        </section>

        <section
          class="bg-gradient-to-br from-yellow-50 to-red-50 border border-yellow-300 rounded-2xl p-6 hover:shadow-2xl transition"
        >
          <div class="flex justify-between items-start gap-4">
            <div>
              <h2
                class="text-xl font-semibold text-red-700 flex items-center gap-2 mb-1"
              >
                <i data-lucide="siren"></i>
                Emergency Blood Request
              </h2>
              <p class="text-gray-700 mb-3">
                Critical need at <strong>City Hospital</strong> — 1.2 km away
              </p>
            </div>
            <a
              href="emergency-details.html"
              class="bg-red-600 text-white px-5 py-2 rounded-full text-sm animate-pulse"
            >
              Act Now
            </a>
          </div>
        </section>
      </div>

      <!-- ================= STATS ================= -->
      <div class="bg-gray-50 rounded-2xl border shadow-sm p-6 mb-10">
        <div
          class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 text-center"
        >
          <!-- Blood Group -->
          <a
            href="blood-group.html"
            class="rounded-xl p-5 bg-gradient-to-br from-blue-400 to-blue-600 text-white flex flex-col items-center justify-center gap-2 hover:shadow-xl hover:scale-105 transition transform"
          >
            <i data-lucide="droplet" class="w-6 h-6"></i>
            <p class="text-xs uppercase tracking-wide">Blood Group</p>
            <p class="text-2xl font-extrabold">O+</p>
          </a>

          <!-- Total Donations -->
          <a
            href="total-donations.html"
            class="rounded-xl p-5 bg-gradient-to-br from-green-400 to-green-600 text-white flex flex-col items-center justify-center gap-2 hover:shadow-xl hover:scale-105 transition transform"
          >
            <i data-lucide="gift" class="w-6 h-6"></i>
            <p class="text-xs uppercase tracking-wide">Total Donations</p>
            <p class="text-2xl font-extrabold">8</p>
          </a>

          <!-- Lives Saved -->
          <a
            href="lives-saved.html"
            class="rounded-xl p-5 bg-gradient-to-br from-purple-400 to-purple-600 text-white flex flex-col items-center justify-center gap-2 hover:shadow-xl hover:scale-105 transition transform"
          >
            <i data-lucide="heart" class="w-6 h-6"></i>
            <p class="text-xs uppercase tracking-wide">Lives Saved</p>
            <p class="text-2xl font-extrabold">24</p>
          </a>

          <!-- Accepted -->
          <a
            href="request.html"
            class="rounded-xl p-5 bg-gradient-to-br from-orange-400 to-orange-600 text-white flex flex-col items-center justify-center gap-2 hover:shadow-xl hover:scale-105 transition transform"
          >
            <i data-lucide="check-circle" class="w-6 h-6"></i>
            <p class="text-xs uppercase tracking-wide">Accepted</p>
            <p class="text-2xl font-extrabold">3</p>
          </a>

          <!-- History -->
          <a
            href="donor-history.html"
            class="rounded-xl p-5 bg-gradient-to-br from-indigo-400 to-indigo-600 text-white flex flex-col items-center justify-center gap-2 hover:shadow-xl hover:scale-105 transition transform"
          >
            <i data-lucide="clock" class="w-6 h-6"></i>
            <p class="text-sm font-semibold">View History →</p>
          </a>
        </div>
      </div>

      <!-- ================= PATIENT CARD ================= -->
      <div
        class="bg-white rounded-2xl shadow-lg p-6 border hover:shadow-xl transition"
      >
        <h2 class="text-xl font-bold mb-1">Patient: Emily Johnson</h2>
        <p class="text-gray-600 mb-4">
          Blood Group:
          <span class="font-semibold text-blue-600">AB+</span>
        </p>

        <div class="space-y-3 text-sm text-gray-600">
          <div class="flex items-center gap-2">
            <i data-lucide="hospital"></i> Brooklyn General Hospital
          </div>
          <div class="flex items-center gap-2">
            <i data-lucide="map-pin"></i> Brooklyn, New York
          </div>
          <div class="flex items-center gap-2">
            <i data-lucide="phone"></i> +1 555 234 1111
          </div>
        </div>

        <div class="mt-6 flex gap-4">
          <button
            class="flex-1 bg-green-500 text-white py-2 rounded-lg hover:bg-green-600"
          >
            Accept
          </button>
          <button
            class="flex-1 bg-red-500 text-white py-2 rounded-lg hover:bg-red-600"
          >
            Reject
          </button>
        </div>
      </div>
    </div>

    <script>
      lucide.createIcons();
    </script>
  </body>
</html>
