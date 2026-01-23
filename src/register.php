<?php
require '../db.php';

$message = "";
$status_type = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $_POST['name'] ?? '';
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';
    $location = $_POST['location'] ?? '';
    $role = $_POST['role_selection'] ?? 'recipient'; // Hidden input for role

    try {
        $pdo->beginTransaction();

        // Check if email already exists
        $checkEmail = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $checkEmail->execute([$email]);
        if ($checkEmail->fetch()) {
            throw new Exception("Email already registered!");
        }

        // 1. Insert into Users Table
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare("INSERT INTO users (full_name, email, phone, password_hash, role, status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmt->execute([$name, $email, $phone, $password_hash, $role]);
        $userId = $pdo->lastInsertId();

        $uploadDir = 'uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        if ($role === 'donor') {
            // 2. Insert into Donors Table
            $bloodGroup = $_POST['bloodGroup'] ?? '';
            $lastDonation = !empty($_POST['lastDonation']) ? $_POST['lastDonation'] : null;
            
            $stmtDonor = $pdo->prepare("INSERT INTO donors (user_id, blood_group, location, last_donation_date) VALUES (?, ?, ?, ?)");
            $stmtDonor->execute([$userId, $bloodGroup, $location, $lastDonation]);
            $donorId = $pdo->lastInsertId();

            // 3. Handle Donor Documents
            $idCardName = time() . '_id_' . $_FILES['idCard']['name'];
            $medName = time() . '_med_' . $_FILES['medicalHistory']['name'];
            
            move_uploaded_file($_FILES['idCard']['tmp_name'], $uploadDir . $idCardName);
            move_uploaded_file($_FILES['medicalHistory']['tmp_name'], $uploadDir . $medName);

            $stmtVer = $pdo->prepare("INSERT INTO donor_verifications (donor_id, id_document, medical_report) VALUES (?, ?, ?)");
            $stmtVer->execute([$donorId, $idCardName, $medName]);

        } else {
            // 2. Insert into Recipients Table
            $stmtRec = $pdo->prepare("INSERT INTO recipients (user_id, location) VALUES (?, ?)");
            $stmtRec->execute([$userId, $location]);
            $recipientId = $pdo->lastInsertId();

            // 3. Handle Recipient Medical Documents
            $recMedName = time() . '_rec_med_' . $_FILES['recipientMedical']['name'];
            move_uploaded_file($_FILES['recipientMedical']['tmp_name'], $uploadDir . $recMedName);

            $stmtRecVer = $pdo->prepare("INSERT INTO recipient_medical_verifications (recipient_id, medical_document) VALUES (?, ?)");
            $stmtRecVer->execute([$recipientId, $recMedName]);
        }

        $pdo->commit();
        $message = "Registration successful! Our team will verify your documents.";
        $status_type = "success";
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = $e->getMessage();
        $status_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Orion - Signup</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-red-50 via-white to-pink-50 py-12 px-4">
    <div class="max-w-2xl mx-auto">
        <div class="bg-white rounded-2xl shadow-xl p-8">
            <div class="flex justify-center mb-8">
                <div class="flex items-center space-x-3">
                    <div class="bg-gradient-to-r from-red-500 to-pink-600 p-3 rounded-lg">
                        <i data-lucide="droplet" class="text-white w-8 h-8"></i>
                    </div>
                    <span class="text-3xl text-red-600 font-semibold">Orion</span>
                </div>
            </div>

            <h2 class="text-2xl text-center text-gray-900 mb-8 font-bold">Create Your Account</h2>

            <?php if ($message): ?>
                <div class="mb-6 p-4 rounded-lg <?php echo $status_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?> font-medium text-center">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form id="signupForm" method="POST" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="role_selection" id="role_selection" value="recipient">

                <div>
                    <label class="block text-gray-700 mb-3 font-medium">I am a:</label>
                    <div class="grid grid-cols-2 gap-4">
                        <button type="button" id="roleRecipient" class="role-btn p-4 border-2 rounded-lg transition-all border-red-500 bg-red-50">
                            <div class="text-center">
                                <div class="text-2xl mb-2">🩸</div>
                                <div class="text-gray-900 font-medium">Recipient</div>
                                <div class="text-xs text-gray-500 mt-1">Need blood</div>
                            </div>
                        </button>
                        <button type="button" id="roleDonor" class="role-btn p-4 border-2 rounded-lg transition-all border-gray-200 hover:border-gray-300">
                            <div class="text-center">
                                <div class="text-2xl mb-2">❤️</div>
                                <div class="text-gray-900 font-medium">Donor</div>
                                <div class="text-xs text-gray-500 mt-1">Donate blood</div>
                            </div>
                        </button>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-gray-700 mb-2">Full Name</label>
                        <div class="relative">
                            <i data-lucide="user" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                            <input type="text" name="name" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 outline-none" placeholder="John Doe" required />
                        </div>
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-2">Email Address</label>
                        <div class="relative">
                            <i data-lucide="mail" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                            <input type="email" name="email" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 outline-none" placeholder="you@example.com" required />
                        </div>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-gray-700 mb-2">Password</label>
                        <div class="relative">
                            <i data-lucide="lock" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                            <input type="password" name="password" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 outline-none" placeholder="••••••••" required />
                        </div>
                    </div>
                    <div>
                        <label class="block text-gray-700 mb-2">Phone Number</label>
                        <div class="relative">
                            <i data-lucide="phone" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                            <input type="tel" name="phone" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 outline-none" placeholder="01XXX-XXXXXX" required />
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-gray-700 mb-2">Location</label>
                    <div class="relative">
                        <i data-lucide="map-pin" class="absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 w-5 h-5"></i>
                        <input type="text" name="location" class="w-full pl-10 pr-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 outline-none" placeholder="Dhaka, Bangladesh" required />
                    </div>
                </div>

                <div id="recipientFields" class="space-y-4">
                    <label class="block text-gray-700 flex items-center gap-2 text-sm font-medium">
                        <i data-lucide="file-text" class="w-4 h-4"></i>
                        Medical Proof (Prescription/Report) *
                    </label>
                    <input type="file" name="recipientMedical" id="recInput" required class="w-full px-4 py-3 border border-gray-300 rounded-lg file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:bg-red-50 file:text-red-700 hover:file:bg-red-100">
                </div>

                <div id="donorFields" class="hidden space-y-6">
                    <div class="grid md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-gray-700 mb-2 font-medium">Blood Group</label>
                            <select name="bloodGroup" id="bloodSelect" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 outline-none">
                                <option value="">Select blood group</option>
                                <option>A+</option><option>A-</option><option>B+</option><option>B-</option>
                                <option>AB+</option><option>AB-</option><option>O+</option><option>O-</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-700 mb-2 font-medium">Last Donation Date</label>
                            <input type="date" name="lastDonation" class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-red-500 outline-none">
                        </div>
                    </div>

                    <div class="border-t pt-6 space-y-4">
                        <h3 class="text-gray-900 flex items-center gap-2 font-semibold"><i data-lucide="upload" class="w-5 h-5 text-red-500"></i> Verification Documents</h3>
                        <div>
                            <label class="block text-gray-700 text-sm mb-1">National ID (NID) Photo *</label>
                            <input type="file" name="idCard" id="idInput" class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                        </div>
                        <div>
                            <label class="block text-gray-700 text-sm mb-1">Medical Report *</label>
                            <input type="file" name="medicalHistory" id="medInput" class="w-full px-4 py-3 border border-gray-300 rounded-lg">
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full py-4 bg-red-600 text-white font-bold rounded-xl hover:bg-red-700 transition-all shadow-lg active:scale-95">
                    Register Account
                </button>
            </form>

            <div class="mt-6 text-center">
                <p class="text-gray-600">Already have an account? <a href="login.php" class="text-red-600 font-bold hover:underline">Sign in</a></p>
            </div>
        </div>
    </div>

    <script>
        lucide.createIcons();

        const btnRecipient = document.getElementById("roleRecipient");
        const btnDonor = document.getElementById("roleDonor");
        const recipientFields = document.getElementById("recipientFields");
        const donorFields = document.getElementById("donorFields");
        const roleSelection = document.getElementById("role_selection");

        // Inputs for validation toggling
        const recInput = document.getElementById("recInput");
        const bloodSelect = document.getElementById("bloodSelect");
        const idInput = document.getElementById("idInput");
        const medInput = document.getElementById("medInput");

        function setRole(role) {
            roleSelection.value = role;
            if (role === "recipient") {
                btnRecipient.className = "role-btn p-4 border-2 rounded-lg transition-all border-red-500 bg-red-50";
                btnDonor.className = "role-btn p-4 border-2 rounded-lg transition-all border-gray-200 hover:border-gray-300";
                recipientFields.classList.remove("hidden");
                donorFields.classList.add("hidden");
                
                // Toggle Required
                recInput.required = true;
                bloodSelect.required = false;
                idInput.required = false;
                medInput.required = false;
            } else {
                btnDonor.className = "role-btn p-4 border-2 rounded-lg transition-all border-red-500 bg-red-50";
                btnRecipient.className = "role-btn p-4 border-2 rounded-lg transition-all border-gray-200 hover:border-gray-300";
                donorFields.classList.remove("hidden");
                recipientFields.classList.add("hidden");

                // Toggle Required
                recInput.required = false;
                bloodSelect.required = true;
                idInput.required = true;
                medInput.required = true;
            }
        }

        btnRecipient.addEventListener("click", () => setRole("recipient"));
        btnDonor.addEventListener("click", () => setRole("donor"));
    </script>
</body>
</html>