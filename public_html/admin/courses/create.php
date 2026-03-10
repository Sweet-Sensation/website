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
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $slug = trim($_POST['slug']);
    $thumbnail = ''; // Will be set after upload logic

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
            $error = "Failed to upload thumbnail image.";
        }
    }

    if (empty($title) || empty($slug)) {
        $error = "Title and Slug are required.";
    } else {
        // Build slug if empty (though we validate it's not)
        // Check slug uniqueness
        $stmt = $conn->prepare("SELECT id FROM courses WHERE slug = ?");
        $stmt->execute([$slug]);
        if ($stmt->fetch()) {
            $error = "Slug already exists.";
        } else {
            $sql = "INSERT INTO courses (title, description, price, slug, thumbnail) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            if ($stmt->execute([$title, $description, $price, $slug, $thumbnail])) {
                $newId = $conn->lastInsertId();
                header("Location: manage_lessons.php?id=$newId"); // Redirect to adding lessons
                exit;
            } else {
                $error = "Failed to create course.";
            }
        }
    }
}

$pageTitle = 'Add New Course';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
         <h2 class="text-2xl font-bold text-bark">Create New Course</h2>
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

    <form method="POST" enctype="multipart/form-data" class="bg-white p-8 rounded-xl border border-wheat/20 shadow-sm space-y-6">
        <div>
            <label class="block text-sm font-bold text-bark mb-1">Course Title</label>
            <input type="text" name="title" required class="w-full border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta" placeholder="e.g. Masterclass in Pastry Arts">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <label class="block text-sm font-bold text-bark mb-1">Slug (URL)</label>
                <input type="text" name="slug" required class="w-full border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta font-mono text-sm" placeholder="masterclass-pastry-arts">
                <p class="text-xs text-bark/50 mt-1">Unique identifier for the URL.</p>
            </div>
            <div>
                 <label class="block text-sm font-bold text-bark mb-1">Price (₹)</label>
                 <input type="number" name="price" step="0.01" value="0.00" class="w-full border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta">
            </div>
        </div>

        <div>
            <label class="block text-sm font-bold text-bark mb-1">Thumbnail Image</label>
            <input type="file" name="thumbnail" accept="image/*" class="w-full border-wheat rounded-lg p-2 focus:ring-terracotta focus:border-terracotta">
            <p class="text-xs text-bark/50 mt-1">Upload a course thumbnail image.</p>
        </div>

        <div>
            <label class="block text-sm font-bold text-bark mb-1">Description</label>
            <textarea name="description" rows="5" class="w-full border-wheat rounded-lg focus:ring-terracotta focus:border-terracotta" placeholder="Course syllabus and details..."></textarea>
        </div>

        <div class="pt-4 flex justify-end gap-4">
            <a href="index.php" class="px-6 py-2 rounded-lg border border-wheat text-bark/60 hover:bg-wheat/10 transition-colors">Cancel</a>
            <button type="submit" class="bg-terracotta hover:bg-terracotta-dark text-white px-8 py-2 rounded-lg font-bold shadow-md transition-all">Create & Add Lessons</button>
        </div>
    </form>
</div>
<script>
    // Auto-generate slug from title
    const titleInput = document.querySelector('input[name="title"]');
    const slugInput = document.querySelector('input[name="slug"]');
    
    titleInput.addEventListener('input', (e) => {
        const val = e.target.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        slugInput.value = val;
    });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
