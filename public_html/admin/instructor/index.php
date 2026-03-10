<?php
require_once __DIR__ . '/../../../private/vendor/autoload.php';
use App\Database;
use App\Auth;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header('Location: ../../login.php');
    exit;
}

$user = $auth->getCurrentUser();
if ($user['role'] !== 'admin') {
    die("Access Denied");
}

$conn = $db->connect();

// Ensure the instructor_profile table exists and has a row
$conn->exec("CREATE TABLE IF NOT EXISTS `instructor_profile` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL DEFAULT 'Priya Sharma',
  `title` varchar(150) NOT NULL DEFAULT 'Master Baker & Founder',
  `bio` text DEFAULT NULL,
  `tagline` varchar(255) NOT NULL DEFAULT 'I can''t wait to see what you create. Happy baking!',
  `photo` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

// Add story_image column if it doesn't exist yet
try {
    $conn->exec("ALTER TABLE instructor_profile ADD COLUMN `story_image` varchar(255) DEFAULT NULL");
} catch (Exception $e) { /* Column already exists, ignore */ }

$count = $conn->query("SELECT COUNT(*) FROM instructor_profile")->fetchColumn();
if ($count == 0) {
    $conn->exec("INSERT INTO instructor_profile (name, title, bio, tagline, photo, story_image) VALUES (
        'Priya Sharma',
        'Master Baker & Founder',
        'Growing up in a vegetarian household, finding high-quality eggless cakes was always a struggle. In 2018, I decided to take matters into my own hands. Sweet Sensation was born out of a desire to share these secrets.',
        'I can\\'t wait to see what you create. Happy baking!',
        NULL, NULL
    )");
}

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['name'] ?? '');
    $title   = trim($_POST['title'] ?? '');
    $bio     = trim($_POST['bio'] ?? '');
    $tagline = trim($_POST['tagline'] ?? '');

    if (empty($name) || empty($title)) {
        $error = 'Name and Title are required.';
    } else {
        // Fetch current paths
        $current = $conn->query("SELECT photo, story_image FROM instructor_profile LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $photoPath = $current['photo'];
        $storyImagePath = $current['story_image'];
        $uploadDir = __DIR__ . '/../../assets/images/instructor/';
        if (!is_dir($uploadDir)) { mkdir($uploadDir, 0755, true); }

        // Helper to handle a file upload slot
        $handleUpload = function($fileKey, &$currentPath) use ($uploadDir, &$error) {
            if (!empty($_FILES[$fileKey]['name'])) {
                $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
                $fileType = $_FILES[$fileKey]['type'];
                if (!in_array($fileType, $allowedTypes)) {
                    $error = 'Invalid image type. Please upload JPG, PNG, or WebP.';
                } elseif ($_FILES[$fileKey]['size'] > 5 * 1024 * 1024) {
                    $error = 'Image must be under 5MB.';
                } else {
                    $ext = pathinfo($_FILES[$fileKey]['name'], PATHINFO_EXTENSION);
                    $filename = $fileKey . '_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES[$fileKey]['tmp_name'], $uploadDir . $filename)) {
                        if ($currentPath && file_exists(__DIR__ . '/../../' . $currentPath)) {
                            unlink(__DIR__ . '/../../' . $currentPath);
                        }
                        $currentPath = 'assets/images/instructor/' . $filename;
                    } else {
                        $error = 'Failed to upload image. Please try again.';
                    }
                }
            }
        };

        $handleUpload('photo', $photoPath);
        $handleUpload('story_image', $storyImagePath);

        if (!$error) {
            $stmt = $conn->prepare("UPDATE instructor_profile SET name=?, title=?, bio=?, tagline=?, photo=?, story_image=? WHERE id=(SELECT id FROM (SELECT id FROM instructor_profile LIMIT 1) t)");
            $stmt->execute([$name, $title, $bio, $tagline, $photoPath, $storyImagePath]);
            $success = 'Instructor profile saved successfully!';
        }
    }
}

// Fetch current profile
$instructor = $conn->query("SELECT * FROM instructor_profile LIMIT 1")->fetch(PDO::FETCH_ASSOC);

$pageTitle = 'Instructor Profile';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
    <!-- Page Intro -->
    <div class="mb-8">
        <p class="text-bark/60 mt-1">Manage the instructor profile shown on the course and about pages.</p>
    </div>

    <?php if ($success): ?>
    <div class="mb-6 p-4 bg-green-50 border border-green-200 rounded-lg flex items-center gap-3 text-green-700">
        <span class="material-icons-round">check_circle</span>
        <span><?= htmlspecialchars($success) ?></span>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-lg flex items-center gap-3 text-red-700">
        <span class="material-icons-round">error</span>
        <span><?= htmlspecialchars($error) ?></span>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="bg-white rounded-xl border border-wheat/20 shadow-sm overflow-hidden">
        
        <!-- Photo Section -->
        <div class="p-8 border-b border-wheat/10">
            <h3 class="font-bold text-bark mb-6 flex items-center gap-2">
                <span class="material-icons-round text-terracotta">photo_camera</span>
                Profile Photo
            </h3>
            <div class="flex items-center gap-8">
                <!-- Current Photo Preview -->
                <div class="flex-shrink-0">
                    <?php
                    $defaultPhoto = 'https://lh3.googleusercontent.com/aida-public/AB6AXuAIMCRo1LKjstPjVwISKccis4RZN1nkRFcqs-x80Nf_fj-ZH1xTxXVhXl737ViWV0b_kjIM7dg204r8wrNfpTcwKJb04Rag4fM5cKC7TitUv0wZy2ELhMayxlQLgJzHmuQA2mlQ-TvDC8_8QvPQjZ_VM9IKRn5esebmBaYWMWP4t2o728ASQZ5isvfBUwLW0yG2IS8CmXBgcpGcmK4LHlPCc-w_4lXWDKx8aMRNGqAUGfaGtpng2DQhjknBcsokxBjvQEkq--wc57lW';
                    $currentPhoto = $instructor['photo'] ? '/' . $instructor['photo'] : $defaultPhoto;
                    ?>
                    <img id="photo-preview" src="<?= htmlspecialchars($currentPhoto) ?>" 
                         class="w-28 h-28 rounded-full object-cover border-4 border-wheat shadow-md">
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-bold text-bark mb-2">Upload New Photo</label>
                    <input type="file" name="photo" id="photo-input" accept="image/*"
                           class="block w-full text-sm text-bark/70 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-terracotta/10 file:text-terracotta hover:file:bg-terracotta/20 cursor-pointer">
                    <p class="text-xs text-bark/40 mt-2">JPG, PNG or WebP. Max size 2MB. Leave blank to keep current photo.</p>
                </div>
            </div>
        </div>

        <!-- Story Image Section -->
        <div class="p-8 border-b border-wheat/10">
            <h3 class="font-bold text-bark mb-2 flex items-center gap-2">
                <span class="material-icons-round text-terracotta">image</span>
                About Page — Story Image
            </h3>
            <p class="text-xs text-bark/40 mb-6">The large photo shown on the left side of the About page story section.</p>
            <div class="flex items-start gap-8">
                <!-- Current Story Image Preview -->
                <div class="flex-shrink-0">
                    <?php
                    $defaultStory = 'https://lh3.googleusercontent.com/aida-public/AB6AXuBik_GlGfNd8G_yBI9igigUV1e-yClyYSewx_M3-f3Z7m2KDwwYQikxgWepPkFeaUbq0g3kb-sXV9snREJOps1kaVIHIXCkBGeeIUv5z7J1HeyraYxjflxqrhridmhwXYczfHqdEVaMJhiZYWphyBQgOlgLWSir1J-ho_fTaOZGEx65PdRioZ1ngOTBdckfqkQOZ8B0qLUe2moOZpG9wjz0pd1-DAToTznBcSzbKqq14WOcBgA1nWlNZljlU7pxihUfJm1CVhQvIgDL';
                    $currentStory = isset($instructor['story_image']) && $instructor['story_image'] ? '/' . $instructor['story_image'] : $defaultStory;
                    ?>
                    <img id="story-preview" src="<?= htmlspecialchars($currentStory) ?>"
                         class="w-32 h-40 object-cover rounded-sm border-4 border-white shadow-md" style="object-position:top">
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-bold text-bark mb-2">Upload New Story Image</label>
                    <input type="file" name="story_image" id="story-input" accept="image/*"
                           class="block w-full text-sm text-bark/70 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-bold file:bg-terracotta/10 file:text-terracotta hover:file:bg-terracotta/20 cursor-pointer">
                    <p class="text-xs text-bark/40 mt-2">JPG, PNG or WebP. Max size 5MB. Recommended: portrait orientation (4:5 ratio). Leave blank to keep current image.</p>
                </div>
            </div>
        </div>

        <!-- Details Section -->
        <div class="p-8 border-b border-wheat/10">
            <h3 class="font-bold text-bark mb-6 flex items-center gap-2">
                <span class="material-icons-round text-terracotta">person</span>
                Instructor Details
            </h3>
            <div class="space-y-6">
                <div class="grid md:grid-cols-2 gap-6">
                    <div>
                        <label for="name" class="block text-sm font-bold text-bark mb-2">Full Name <span class="text-terracotta">*</span></label>
                        <input type="text" name="name" id="name" required
                               value="<?= htmlspecialchars($instructor['name']) ?>"
                               placeholder="e.g. Priya Sharma"
                               class="w-full px-4 py-3 border border-wheat rounded-lg text-bark focus:outline-none focus:ring-2 focus:ring-terracotta/30 focus:border-terracotta transition-colors">
                    </div>
                    <div>
                        <label for="title" class="block text-sm font-bold text-bark mb-2">Title / Role <span class="text-terracotta">*</span></label>
                        <input type="text" name="title" id="title" required
                               value="<?= htmlspecialchars($instructor['title']) ?>"
                               placeholder="e.g. Master Baker & Founder"
                               class="w-full px-4 py-3 border border-wheat rounded-lg text-bark focus:outline-none focus:ring-2 focus:ring-terracotta/30 focus:border-terracotta transition-colors">
                    </div>
                </div>

                <div>
                    <label for="tagline" class="block text-sm font-bold text-bark mb-2">Short Tagline</label>
                    <input type="text" name="tagline" id="tagline"
                           value="<?= htmlspecialchars($instructor['tagline']) ?>"
                           placeholder="e.g. I can't wait to see what you create!"
                           class="w-full px-4 py-3 border border-wheat rounded-lg text-bark focus:outline-none focus:ring-2 focus:ring-terracotta/30 focus:border-terracotta transition-colors">
                    <p class="text-xs text-bark/40 mt-1">Displayed on the course page sidebar card.</p>
                </div>

                <div>
                    <label for="bio" class="block text-sm font-bold text-bark mb-2">Full Bio</label>
                    <textarea name="bio" id="bio" rows="6"
                              placeholder="Write a full biography. This appears on the About page."
                              class="w-full px-4 py-3 border border-wheat rounded-lg text-bark focus:outline-none focus:ring-2 focus:ring-terracotta/30 focus:border-terracotta transition-colors resize-y"><?= htmlspecialchars($instructor['bio'] ?? '') ?></textarea>
                    <p class="text-xs text-bark/40 mt-1">Displayed on the About Us page.</p>
                </div>
            </div>
        </div>

        <!-- Live Preview -->
        <div class="p-8 border-b border-wheat/10 bg-cream/40">
            <h3 class="font-bold text-bark mb-6 flex items-center gap-2">
                <span class="material-icons-round text-terracotta">visibility</span>
                Live Preview — Course Sidebar Card
            </h3>
            <div class="bg-sage/10 p-6 border border-sage/20 text-center max-w-xs mx-auto rounded-sm">
                <img id="preview-photo" src="<?= htmlspecialchars($currentPhoto) ?>" 
                     class="w-20 h-20 rounded-full object-cover mx-auto mb-3 border-4 border-white shadow">
                <h4 id="preview-name" class="font-bold text-lg text-bark"><?= htmlspecialchars($instructor['name']) ?></h4>
                <p id="preview-title" class="text-sm text-bark/60 mb-3"><?= htmlspecialchars($instructor['title']) ?></p>
                <p id="preview-tagline" class="text-bark/80 italic text-sm">"<?= htmlspecialchars($instructor['tagline']) ?>"</p>
            </div>
        </div>

        <!-- Submit -->
        <div class="p-8 flex items-center justify-between">
            <p class="text-xs text-bark/40">
                Last updated: <?= $instructor['updated_at'] ? date('M d, Y \a\t h:i A', strtotime($instructor['updated_at'])) : 'Never' ?>
            </p>
            <button type="submit"
                    class="bg-terracotta hover:bg-terracotta-dark text-white px-8 py-3 rounded-lg font-bold transition-all flex items-center gap-2 shadow-sm">
                <span class="material-icons-round text-[20px]">save</span>
                Save Profile
            </button>
        </div>

    </form>
</div>

<script>
// Generic image preview helper
function bindImgPreview(inputId, previewIds) {
    const input = document.getElementById(inputId);
    if (!input) return;
    input.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(ev) {
            previewIds.forEach(function(id) {
                const el = document.getElementById(id);
                if (el) el.src = ev.target.result;
            });
        };
        reader.readAsDataURL(file);
    });
}

bindImgPreview('photo-input', ['photo-preview', 'preview-photo']);
bindImgPreview('story-input', ['story-preview']);

// Live text preview
function liveUpdate(inputId, previewId, prefix, suffix) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    if (!input || !preview) return;
    input.addEventListener('input', function() {
        preview.textContent = (prefix || '') + this.value + (suffix || '');
    });
}

liveUpdate('name', 'preview-name');
liveUpdate('title', 'preview-title');
liveUpdate('tagline', 'preview-tagline', '"', '"');
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
