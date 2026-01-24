<?php
session_start();
require_once '../../db.php';

// 1. Authentication Check
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$success_msg = '';
$error_msg = '';

// 2. Fetch User Name (We don't need role for the label anymore, just the name)
try {
    $stmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
    $stmt->execute([$user_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) die("User not found.");
} catch (PDOException $e) {
    die("Database Error: " . $e->getMessage());
}

// 3. Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);     // Will be saved as 'role_label'
    $content = trim($_POST['content']); // Will be saved as 'story'
    $rating = (int)$_POST['rating'];    // Will be saved as 'rating'

    // Validation
    if (empty($title) || empty($content)) {
        $error_msg = "Please fill in the title and story.";
    } elseif ($rating < 1 || $rating > 5) {
        $error_msg = "Please select a valid rating (1-5 stars).";
    } else {
        try {
            // DATABASE MAPPING:
            // Input 'title'  -> DB column 'role_label'
            // Input 'rating' -> DB column 'rating'
            // Input 'content'-> DB column 'story'
            
            $insertStmt = $pdo->prepare("INSERT INTO testimonials 
                                        (user_id, name, role_label, story, rating, is_featured) 
                                        VALUES (?, ?, ?, ?, ?, 1)");
            
            $insertStmt->execute([
                $user_id,
                $user['full_name'],
                $title,    // Saving Title into role_label column
                $content,
                $rating
            ]);

            $success_msg = "Your story has been published successfully!";
        } catch (PDOException $e) {
            $error_msg = "Error publishing story: " . $e->getMessage();
        }
    }
}

// 4. Fetch All Stories
try {
    $stmt = $pdo->query("SELECT * FROM testimonials ORDER BY created_at DESC");
    $testimonials = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error fetching stories: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Share Your Journey | Orion</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest"></script>
  <style>
      /* Simple animation for stars */
      .star-btn:hover { transform: scale(1.1); }
      .star-filled { fill: #FBBF24; color: #FBBF24; } /* Yellow-400 */
      .star-empty { fill: none; color: #D1D5DB; }     /* Gray-300 */
  </style>
</head>

<body class="bg-gray-50 min-h-screen font-sans">

  <header class="bg-white shadow-md sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 flex justify-between items-center">
      <div class="flex items-center space-x-3">
          <i data-lucide="pen-tool" class="text-purple-600 w-8 h-8"></i>
          <h1 class="text-2xl font-bold text-gray-900">Share Your Journey</h1>
      </div>
      <a href="javascript:history.back()" class="flex items-center space-x-2 text-purple-600 hover:text-purple-800 font-semibold transition-colors">
        <i data-lucide="arrow-left" class="w-4 h-4"></i>
        <span>Back</span>
      </a>
    </div>
  </header>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    
    <?php if ($success_msg): ?>
    <div class="mb-6 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative flex items-center gap-2">
        <i data-lucide="check-circle" class="w-5 h-5"></i>
        <span><?php echo $success_msg; ?></span>
    </div>
    <?php endif; ?>
    <?php if ($error_msg): ?>
    <div class="mb-6 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative flex items-center gap-2">
        <i data-lucide="alert-circle" class="w-5 h-5"></i>
        <span><?php echo $error_msg; ?></span>
    </div>
    <?php endif; ?>

    <div class="max-w-3xl mx-auto mb-16">
        <div class="bg-white rounded-xl shadow-md p-8 border border-gray-100">
            <div class="flex items-start gap-4 mb-6 border-b border-gray-100 pb-6">
                <div class="bg-purple-100 p-3 rounded-full">
                    <i data-lucide="heart-handshake" class="text-purple-600 w-6 h-6"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">Write a Review</h2>
                    <p class="text-gray-700 mt-1">Share your experience with the community. Your feedback helps us grow.</p>
                </div>
            </div>

            <form method="POST" action="" class="space-y-6">
                
                <div>
                    <label class="block text-gray-900 font-medium mb-2">Rate your experience</label>
                    <div class="flex space-x-2" id="star-container">
                        <button type="button" onclick="setRating(1)" class="star-btn transition-transform focus:outline-none"><i data-lucide="star" id="star-1" class="w-8 h-8 star-empty"></i></button>
                        <button type="button" onclick="setRating(2)" class="star-btn transition-transform focus:outline-none"><i data-lucide="star" id="star-2" class="w-8 h-8 star-empty"></i></button>
                        <button type="button" onclick="setRating(3)" class="star-btn transition-transform focus:outline-none"><i data-lucide="star" id="star-3" class="w-8 h-8 star-empty"></i></button>
                        <button type="button" onclick="setRating(4)" class="star-btn transition-transform focus:outline-none"><i data-lucide="star" id="star-4" class="w-8 h-8 star-empty"></i></button>
                        <button type="button" onclick="setRating(5)" class="star-btn transition-transform focus:outline-none"><i data-lucide="star" id="star-5" class="w-8 h-8 star-empty"></i></button>
                    </div>
                    <input type="hidden" name="rating" id="rating-input" value="5" required>
                </div>

                <div>
                    <label for="post-title" class="block text-gray-900 font-medium mb-2">Title</label>
                    <input type="text" id="post-title" name="title" maxlength="50"
                        placeholder="e.g., Smooth and professional process"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent outline-none"
                        required>
                    <p class="text-xs text-gray-400 mt-1 text-right">Max 50 characters</p>
                </div>

                <div>
                    <label for="post-content" class="block text-gray-900 font-medium mb-2">Your Story</label>
                    <textarea id="post-content" name="content" rows="4"
                        placeholder="Tell us more about what happened..."
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-transparent resize-none outline-none"
                        required></textarea>
                </div>

                <div class="flex flex-col sm:flex-row gap-4 pt-2">
                    <button type="submit"
                        class="flex-1 px-6 py-3 bg-purple-600 text-white font-semibold rounded-lg hover:bg-purple-700 transition-colors shadow-md flex items-center justify-center space-x-2">
                        <i data-lucide="send" class="w-4 h-4"></i>
                        <span>Post Review</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="border-t border-gray-200 pt-10">
        <h3 class="text-2xl font-bold text-gray-900 mb-8 flex items-center gap-2">
            <i data-lucide="message-square" class="w-6 h-6 text-purple-600"></i> 
            Recent Reviews
        </h3>
        
        <?php if (empty($testimonials)): ?>
            <div class="text-center py-10 bg-white rounded-xl border border-dashed border-gray-300">
                <p class="text-gray-500">No reviews yet. Be the first to share your journey!</p>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                
                <?php foreach ($testimonials as $story): ?>
                    <div class="bg-white rounded-xl shadow-sm border border-gray-100 hover:shadow-lg transition-shadow duration-300 p-6 flex flex-col h-full">
                        
                        <div class="flex items-center justify-between mb-3">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-r from-purple-500 to-indigo-600 flex items-center justify-center text-white font-bold text-lg">
                                    <?php echo strtoupper(substr($story['name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <p class="font-bold text-gray-900 text-sm"><?php echo htmlspecialchars($story['name']); ?></p>
                                    <p class="text-xs text-gray-400"><?php echo date('M d, Y', strtotime($story['created_at'])); ?></p>
                                </div>
                            </div>
                        </div>

                        <div class="flex mb-2">
                            <?php 
                            $rating = (int)$story['rating'];
                            for($i=1; $i <= 5; $i++) {
                                $fillClass = ($i <= $rating) ? 'fill-yellow-400 text-yellow-400' : 'text-gray-300';
                                echo "<i data-lucide='star' class='w-4 h-4 $fillClass mr-1'></i>";
                            }
                            ?>
                        </div>

                        <h4 class="font-bold text-lg text-gray-800 mb-2">
                            <?php echo htmlspecialchars($story['role_label']); ?>
                        </h4>

                        <div class="text-gray-600 text-sm flex-grow leading-relaxed">
                            <?php echo nl2br(htmlspecialchars($story['story'])); ?>
                        </div>

                    </div>
                <?php endforeach; ?>

            </div>
        <?php endif; ?>
    </div>

  </main>

  <script>
    // Initialize Icons
    lucide.createIcons();

    // Star Rating Logic
    let currentRating = 5;
    
    // Initial Render
    updateStars(5);

    function setRating(rating) {
        currentRating = rating;
        document.getElementById('rating-input').value = rating;
        updateStars(rating);
    }

    function updateStars(count) {
        for (let i = 1; i <= 5; i++) {
            const star = document.getElementById('star-' + i);
            if (i <= count) {
                // Filled Star
                star.classList.remove('star-empty');
                star.classList.add('star-filled');
            } else {
                // Empty Star
                star.classList.remove('star-filled');
                star.classList.add('star-empty');
            }
        }
    }
  </script>
</body>
</html>