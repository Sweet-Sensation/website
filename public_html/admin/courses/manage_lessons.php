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
$courseId = $_GET['id'] ?? null;

if (!$courseId) {
    header("Location: index.php");
    exit;
}

$stmt = $conn->prepare("SELECT * FROM courses WHERE id = ?");
$stmt->execute([$courseId]);
$course = $stmt->fetch();

if (!$course) {
    die("Course not found");
}

// Handle Add/Edit/Delete Lesson
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_lesson'])) {
        $title = trim($_POST['title']);
        $videoUrl = trim($_POST['video_url']);
        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $videoUrl, $match);
        $videoId = $match[1] ?? $videoUrl;
        $isPreview = isset($_POST['is_preview']) ? 1 : 0;
        $order = intval($_POST['order']);
        
        $stmt = $conn->prepare("INSERT INTO lessons (course_id, title, video_id, is_preview, order_num) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$courseId, $title, $videoId, $isPreview, $order])) {
            $success = "Lesson added successfully.";
        } else {
            $error = "Failed to add lesson.";
        }
    }

    if (isset($_POST['update_lesson'])) {
        $lessonId = $_POST['lesson_id'];
        $title = trim($_POST['title']);
        $videoUrl = trim($_POST['video_url']);
        preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?)/|.*[?&]v=)|youtu\.be/)([^"&?/\s]{11})%i', $videoUrl, $match);
        $videoId = $match[1] ?? $videoUrl;
        $isPreview = isset($_POST['is_preview']) ? 1 : 0;
        $order = intval($_POST['order']);

        $stmt = $conn->prepare("UPDATE lessons SET title = ?, video_id = ?, is_preview = ?, order_num = ? WHERE id = ? AND course_id = ?");
        if ($stmt->execute([$title, $videoId, $isPreview, $order, $lessonId, $courseId])) {
            $success = "Lesson updated successfully.";
        } else {
            $error = "Failed to update lesson.";
        }
    }
    
    if (isset($_POST['delete_lesson'])) {
        $lessonId = $_POST['lesson_id'];
        $stmt = $conn->prepare("DELETE FROM lessons WHERE id = ? AND course_id = ?");
        if ($stmt->execute([$lessonId, $courseId])) {
            $success = "Lesson deleted.";
        }
    }

    if (isset($_POST['update_order'])) {
        // Bulk update order? Or individually?
        // For simplicity, maybe separate POST
    }
}

// Fetch Lessons
$stmt = $conn->prepare("SELECT * FROM lessons WHERE course_id = ? ORDER BY order_num ASC");
$stmt->execute([$courseId]);
$lessons = $stmt->fetchAll();

$pageTitle = 'Manage Lessons';
include __DIR__ . '/../includes/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between mb-8">
        <div>
            <h2 class="text-2xl font-bold text-bark">Manage Lessons</h2>
            <p class="text-bark/60">For course: <span class="font-bold text-terracotta"><?= htmlspecialchars($course['title']) ?></span></p>
        </div>
        <div class="flex gap-4">
             <a href="edit.php?id=<?= $courseId ?>" class="text-bark/60 hover:text-bark border border-wheat px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                <span class="material-icons-round text-sm">edit</span> Edit Course
            </a>
            <a href="index.php" class="text-bark/60 hover:text-bark border border-wheat px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
                <span class="material-icons-round text-sm">arrow_back</span> Back
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Lesson List -->
        <div class="lg:col-span-2 space-y-4">
             <?php if ($success): ?>
                <div class="bg-green-100 border border-green-200 text-green-700 px-4 py-3 rounded flex items-center gap-2">
                    <span class="material-icons-round">check_circle</span>
                    <?= $success ?>
                </div>
            <?php endif; ?>

            <div class="bg-white border border-wheat/20 rounded-xl overflow-hidden shadow-sm">
                <?php if (empty($lessons)): ?>
                    <div class="p-12 text-center text-bark/50">
                        <span class="material-icons-round text-4xl mb-2 opacity-30">playlist_add</span>
                        <p>No lessons yet. Add your first lesson.</p>
                    </div>
                <?php else: ?>
                    <ul class="divide-y divide-wheat/10">
                        <?php foreach ($lessons as $lesson): ?>
                        <li class="p-4 flex items-center gap-4 hover:bg-cream/20 group">
                            <div class="h-8 w-8 rounded-full bg-wheat/20 flex items-center justify-center font-mono text-sm text-bark/60">
                                <?= $lesson['order_num'] ?>
                            </div>
                            <div class="flex-1">
                                <p class="font-bold text-bark flex items-center gap-2">
                                    <?= htmlspecialchars($lesson['title']) ?>
                                    <?php if($lesson['is_preview']): ?>
                                        <span class="text-[10px] bg-green-100 text-green-700 px-1 py-0.5 rounded uppercase tracking-wide font-bold">Free</span>
                                    <?php endif; ?>
                                </p>
                                <p class="text-xs text-bark/40 font-mono">ID: <?= htmlspecialchars($lesson['video_id']) ?></p>
                            </div>
                            <div class="flex items-center gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                <button type="button" onclick='editLesson(<?= htmlspecialchars(json_encode($lesson), ENT_QUOTES) ?>)' class="p-2 text-bark/60 hover:text-terracotta hover:bg-terracotta/10 rounded-full transition-colors" title="Edit">
                                    <span class="material-icons-round">edit</span>
                                </button>
                                <form method="POST" onsubmit="return confirm('Delete this lesson?');">
                                    <input type="hidden" name="delete_lesson" value="1">
                                    <input type="hidden" name="lesson_id" value="<?= $lesson['id'] ?>">
                                    <button type="submit" class="p-2 text-red-400 hover:text-red-600 hover:bg-red-50 rounded-full transition-colors">
                                        <span class="material-icons-round">delete</span>
                                    </button>
                                </form>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Add Lesson Form -->
        <div>
            <div class="bg-bark text-white p-6 rounded-xl shadow-lg sticky top-24">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-serif font-bold text-xl" id="formTitle">Add New Lesson</h3>
                    <button type="button" id="cancelEdit" onclick="cancelEdit()" class="hidden text-xs text-wheat/80 hover:text-wheat uppercase tracking-wider font-bold">Cancel</button>
                </div>
                <form method="POST" class="space-y-4" id="lessonForm">
                    <input type="hidden" name="add_lesson" id="add_lesson_input" value="1">
                    <input type="hidden" name="update_lesson" id="update_lesson_input" value="1" disabled>
                    <input type="hidden" name="lesson_id" id="lesson_id_input">
                    
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-wheat/60 mb-1">Title</label>
                        <input type="text" name="title" required class="w-full bg-white/5 border border-wheat/20 rounded text-white placeholder-white/30 focus:ring-terracotta focus:border-terracotta" placeholder="Lesson Title">
                    </div>
                    
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-wheat/60 mb-1">YouTube Video URL</label>
                        <input type="url" name="video_url" required class="w-full bg-white/5 border border-wheat/20 rounded text-white placeholder-white/30 focus:ring-terracotta focus:border-terracotta font-mono" placeholder="e.g. https://www.youtube.com/watch?v=dQw4w9WgXcQ">
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-wheat/60 mb-1">Order</label>
                            <input type="number" name="order" value="<?= count($lessons) + 1 ?>" required class="w-full bg-white/5 border border-wheat/20 rounded text-white focus:ring-terracotta focus:border-terracotta">
                        </div>
                        <div class="flex items-end pb-3">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="is_preview" class="rounded border-wheat/20 bg-white/5 text-terracotta focus:ring-terracotta">
                                <span class="text-sm font-medium">Free Preview</span>
                            </label>
                        </div>
                    </div>

                    <button type="submit" id="submitBtn" class="w-full bg-terracotta hover:bg-terracotta-dark text-white py-3 rounded-lg font-bold shadow-md transition-colors flex items-center justify-center gap-2">
                        <span class="material-icons-round" id="submitIcon">add_circle</span>
                        <span id="submitText">Add Lesson</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function editLesson(lesson) {
    document.getElementById('formTitle').textContent = 'Edit Lesson';
    document.getElementById('add_lesson_input').disabled = true;
    document.getElementById('update_lesson_input').disabled = false;
    document.getElementById('lesson_id_input').value = lesson.id;
    
    document.querySelector('input[name="title"]').value = lesson.title;
    document.querySelector('input[name="video_url"]').value = lesson.video_id ? 'https://www.youtube.com/watch?v=' + lesson.video_id : '';
    document.querySelector('input[name="order"]').value = lesson.order_num;
    document.querySelector('input[name="is_preview"]').checked = lesson.is_preview == 1;
    
    document.getElementById('submitText').textContent = 'Update Lesson';
    document.getElementById('submitIcon').textContent = 'save';
    
    document.getElementById('cancelEdit').classList.remove('hidden');
    
    // Scroll to form
    document.getElementById('lessonForm').scrollIntoView({ behavior: 'smooth' });
}

function cancelEdit() {
    document.getElementById('formTitle').textContent = 'Add New Lesson';
    document.getElementById('add_lesson_input').disabled = false;
    document.getElementById('update_lesson_input').disabled = true;
    document.getElementById('lesson_id_input').value = '';
    
    document.getElementById('lessonForm').reset();
    
    // Reset order to default (count + 1) - approximate since we don't have exact count in JS easily without passing it
    // But we can just clear it or let the user type. 
    // Better: Restore the default value from PHP if possible, or just leave it blank?
    // Let's just reset the form, which clears values. 
    // We might want to set the order back to a sensible default.
    // Let's grab the default order from the page load?
    // Ideally we would store it in a data attribute or variable.
    // For now, reset is fine, user can type the order.
    
    document.getElementById('submitText').textContent = 'Add Lesson';
    document.getElementById('submitIcon').textContent = 'add_circle';
    
    document.getElementById('cancelEdit').classList.add('hidden');
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
