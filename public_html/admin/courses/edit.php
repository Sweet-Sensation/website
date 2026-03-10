<?php
require_once __DIR__ . '/../../../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../../../private/');
$dotenv->load();

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn() || $auth->getCurrentUser()['role'] !== 'admin') {
    header('Location: ../../login.php');
    exit;
}

$conn = $db->connect();
$id = $_GET['id'] ?? null;

if (!$id) {
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$id]);
$course = $stmt->fetch();

if (!$course) {
    die("Course not found");
}

$error = '';
$success = '';

// ── Handle course_features table creation (safe to run each time) ──
$conn->exec("CREATE TABLE IF NOT EXISTS course_features (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    icon VARCHAR(60) NOT NULL DEFAULT 'check_circle',
    label VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
)");

// ── Handle POST ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── Save main course fields ──
    if (isset($_POST['save_course'])) {
        $title       = trim($_POST['title']);
        $description = trim($_POST['description']);
        $price       = floatval($_POST['price']);
        $slug        = trim($_POST['slug']);
        $thumbnail   = trim($_POST['existing_thumbnail']); // Default to existing

        // Handle thumbnail image upload
        if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../../assets/images/thumbnails/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $fileName = uniqid() . '-' . basename($_FILES['thumbnail']['name']);
            $uploadFile = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['thumbnail']['tmp_name'], $uploadFile)) {
                $thumbnail = 'https://' . $_SERVER['HTTP_HOST'] . '/assets/images/thumbnails/' . $fileName;
            } else {
                $error = "Failed to upload new thumbnail image.";
            }
        }

        if (empty($title) || empty($slug)) {
            $error = "Title and Slug are required.";
        } else {
            $stmt = $conn->prepare("SELECT id FROM courses WHERE slug = ? AND id != ?");
            $stmt->execute([$slug, $id]);
            if ($stmt->fetch()) {
                $error = "Slug already exists.";
            } else {
                $sql = "UPDATE courses SET title = ?, description = ?, price = ?, slug = ?, thumbnail = ? WHERE id = ?";
                $stmt = $conn->prepare($sql);
                if ($stmt->execute([$title, $description, $price, $slug, $thumbnail, $id])) {
                    $success = "Course updated successfully.";
                    $stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
                    $stmt->execute([$id]);
                    $course = $stmt->fetch();
                } else {
                    $error = "Failed to update course.";
                }
            }
        }
    }

    // ── Add new feature ──
    if (isset($_POST['add_feature'])) {
        $fIcon  = trim($_POST['feature_icon'] ?? 'check_circle');
        $fLabel = trim($_POST['feature_label'] ?? '');
        if ($fLabel) {
            // Get current max sort_order
            $maxStmt = $conn->prepare("SELECT COALESCE(MAX(sort_order),0)+1 FROM course_features WHERE course_id = ?");
            $maxStmt->execute([$id]);
            $nextOrder = $maxStmt->fetchColumn();
            $conn->prepare("INSERT INTO course_features (course_id, icon, label, sort_order) VALUES (?,?,?,?)")
                 ->execute([$id, $fIcon ?: 'check_circle', $fLabel, $nextOrder]);
            $success = "Feature added.";
        }
    }

    // ── Delete feature ──
    if (isset($_POST['delete_feature'])) {
        $fid = intval($_POST['feature_id']);
        $conn->prepare("DELETE FROM course_features WHERE id = ? AND course_id = ?")->execute([$fid, $id]);
        $success = "Feature removed.";
    }
}

// ── Fetch features ──
$featStmt = $conn->prepare("SELECT * FROM course_features WHERE course_id = ? ORDER BY sort_order ASC");
$featStmt->execute([$id]);
$features = $featStmt->fetchAll(PDO::FETCH_ASSOC);

// Common Material Icons for the dropdown
$iconOptions = [
    'videocam'       => '🎥 Video Lessons',
    'menu_book'      => '📖 Recipe PDF / Ebook',
    'verified'       => '✅ Certificate',
    'all_inclusive'  => '♾️ Lifetime Access',
    'download'       => '⬇️ Downloadable Resources',
    'groups'         => '👥 Community Access',
    'support_agent'  => '🎧 Live Support',
    'quiz'           => '📝 Quizzes',
    'workspace_premium' => '⭐ Premium Content',
    'phone_iphone'   => '📱 Mobile Friendly',
    'check_circle'   => '✔️ Custom Feature',
];

$pageTitle = 'Edit Course';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <h2 class="text-2xl font-bold text-bark">Edit Course: <?= htmlspecialchars($course['title']) ?></h2>
        <a href="index.php" class="text-bark/60 hover:text-bark flex items-center gap-1">
            <span class="material-icons-round">arrow_back</span> Back
        </a>
    </div>

    <?php if ($error): ?>
        <div class="bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded mb-6 flex items-center gap-2">
            <span class="material-icons-round">error</span>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="bg-green-100 border border-green-200 text-green-700 px-4 py-3 rounded mb-6 flex items-center gap-2">
            <span class="material-icons-round">check_circle</span>
            <?= $success ?>
        </div>
    <?php endif; ?>

    <!-- ── Main Course Fields ── -->
    <form method="POST" enctype="multipart/form-data" class="bg-white p-8 rounded-xl border border-wheat/20 shadow-sm space-y-6 mb-8">
        <div>
            <label class="block text-sm font-bold text-bark mb-1">Course Title</label>
            <input type="text" name="title" value="<?= htmlspecialchars($course['title']) ?>" required class="w-full border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-bold text-bark mb-1">Slug (URL)</label>
                <input type="text" name="slug" value="<?= htmlspecialchars($course['slug']) ?>" required class="w-full border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta font-mono text-sm">
            </div>
            <div>
                <label class="block text-sm font-bold text-bark mb-1">Price (₹)</label>
                <input type="number" name="price" step="0.01" value="<?= htmlspecialchars($course['price']) ?>" class="w-full border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta">
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold text-bark mb-1">Thumbnail Image</label>
            <?php if (!empty($course['thumbnail'])): ?>
                <div class="mb-3">
                    <img src="<?= htmlspecialchars($course['thumbnail']) ?>" alt="Current Thumbnail" class="h-32 rounded object-cover border border-wheat/30">
                </div>
            <?php endif; ?>
            <input type="hidden" name="existing_thumbnail" value="<?= htmlspecialchars($course['thumbnail']) ?>">
            <input type="file" name="thumbnail" accept="image/*" class="w-full border-wheat rounded-lg p-2 focus:ring-terracotta focus:border-terracotta">
            <p class="text-xs text-bark/50 mt-1">Upload a new image to replace the current thumbnail, or leave blank to keep it.</p>
        </div>

        <div>
            <label class="block text-sm font-bold text-bark mb-1">Description</label>
            <textarea name="description" rows="5" class="w-full border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta"><?= htmlspecialchars($course['description']) ?></textarea>
        </div>

        <div class="pt-4 flex justify-between items-center bg-gray-50 -mx-8 -mb-8 p-8 rounded-b-xl border-t border-wheat/10 mt-6">
            <a href="manage_lessons.php?id=<?= $course['id'] ?>" class="text-terracotta font-bold hover:underline flex items-center gap-2">
                <span class="material-icons-round">playlist_play</span>
                Manage Lessons
            </a>
            <button type="submit" name="save_course" class="bg-sage hover:bg-sage-dark text-white px-8 py-2 rounded-lg font-bold shadow-md transition-all">Save Changes</button>
        </div>
    </form>

    <!-- ── What's Included / Course Features ── -->
    <div class="bg-white p-8 rounded-xl border border-wheat/20 shadow-sm">
        <h3 class="text-xl font-bold text-bark mb-1 flex items-center gap-2">
            <span class="material-icons-round text-terracotta">checklist</span>
            What's Included (Features)
        </h3>
        <p class="text-sm text-bark/50 mb-6">These items appear in the "What's Included" section on the course page.</p>

        <!-- Existing Features -->
        <?php if (empty($features)): ?>
            <p class="text-bark/40 text-sm italic mb-6">No features added yet.</p>
        <?php else: ?>
            <div class="divide-y divide-wheat/40 mb-6 rounded-lg border border-wheat/30 overflow-hidden">
                <?php foreach ($features as $f): ?>
                    <div class="flex items-center justify-between px-5 py-3 bg-cream/40 hover:bg-cream transition-colors gap-4">
                        <div class="flex items-center gap-3">
                            <span class="material-icons-round text-terracotta text-xl"><?= htmlspecialchars($f['icon']) ?></span>
                            <span class="text-bark font-medium text-sm"><?= htmlspecialchars($f['label']) ?></span>
                        </div>
                        <form method="POST" onsubmit="return confirm('Remove this feature?')">
                            <input type="hidden" name="feature_id" value="<?= $f['id'] ?>">
                            <button type="submit" name="delete_feature"
                                    class="text-red-400 hover:text-red-600 transition-colors flex items-center gap-1 text-sm">
                                <span class="material-icons-round" style="font-size:18px;">delete</span>
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Add New Feature Form -->
        <form method="POST" class="border border-dashed border-wheat rounded-xl p-5 bg-cream/30">
            <p class="text-sm font-bold text-bark mb-3">➕ Add New Feature</p>
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="flex-shrink-0">
                    <label class="block text-xs text-bark/60 mb-1">Icon</label>
                    <select name="feature_icon" class="border-wheat rounded-lg text-sm focus:ring-terracotta focus:border-terracotta bg-white">
                        <?php foreach ($iconOptions as $val => $label): ?>
                            <option value="<?= $val ?>"><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex-1">
                    <label class="block text-xs text-bark/60 mb-1">Label</label>
                    <input type="text" name="feature_label" placeholder="e.g. 12 HD Video Lessons"
                           class="w-full border-wheat rounded-lg text-sm focus:ring-terracotta focus:border-terracotta">
                </div>
                <div class="flex items-end">
                    <button type="submit" name="add_feature"
                            class="bg-terracotta hover:bg-terracotta-dark text-white px-5 py-2 rounded-lg font-bold text-sm transition-all whitespace-nowrap">
                        Add
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
