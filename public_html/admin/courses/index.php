<?php
require_once __DIR__ . '/../../../private/vendor/autoload.php';

use App\Database;
use App\Auth;

// Load Env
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
$stmt = $conn->query("
    SELECT c.*, 
    (SELECT COUNT(*) FROM enrollments e WHERE e.course_id = c.id) as student_count,
    (SELECT COUNT(*) FROM lessons l WHERE l.course_id = c.id) as lesson_count
    FROM courses c 
    ORDER BY c.created_at DESC
");
$courses = $stmt->fetchAll();

$pageTitle = 'Manage Courses';
include __DIR__ . '/../includes/header.php';
?>

<?php if (isset($_GET['success']) && $_GET['success'] === 'deleted'): ?>
<div class="bg-green-100 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-2">
    <span class="material-icons-round">check_circle</span>
    Course deleted successfully.
</div>
<?php elseif (isset($_GET['error'])): ?>
<div class="bg-red-100 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-6 flex items-center gap-2">
    <span class="material-icons-round">error</span>
    <?php
        $err = $_GET['error'];
        if ($err === 'notfound') echo 'Course not found.';
        elseif ($err === 'failed') echo 'Failed to delete the course. Please try again.';
        else echo 'An error occurred.';
    ?>
</div>
<?php endif; ?>

<div class="flex justify-between items-center mb-6">
    <div>
        <h2 class="text-2xl font-bold text-bark">All Courses</h2>
        <p class="text-bark/60">Manage your course catalog</p>
    </div>
    <a href="create.php" class="bg-terracotta hover:bg-terracotta-dark text-white px-6 py-2 rounded-lg font-bold transition-colors shadow-md flex items-center gap-2">
        <span class="material-icons-round">add</span>
        Add New Course
    </a>
</div>

<div class="bg-white border border-wheat/20 rounded-xl overflow-hidden shadow-sm">
    <table class="w-full text-left border-collapse">
        <thead class="bg-wheat/10 text-bark/60 uppercase text-xs tracking-wider border-b border-wheat/10">
            <tr>
                <th class="p-4 font-bold">Course</th>
                <th class="p-4 font-bold">Price</th>
                <th class="p-4 font-bold text-center">Lessons</th>
                <th class="p-4 font-bold text-center">Students</th>
                <th class="p-4 font-bold text-center">Created</th>
                <th class="p-4 font-bold text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-wheat/10">
            <?php foreach ($courses as $c): ?>
            <tr class="hover:bg-cream/30 transition-colors group">
                <td class="p-4">
                    <div class="flex items-center gap-4">
                        <?php if($c['thumbnail']): ?>
                            <img src="<?= htmlspecialchars($c['thumbnail']) ?>" class="w-16 h-10 object-cover rounded border border-wheat/20">
                        <?php else: ?>
                            <div class="w-16 h-10 bg-wheat/20 rounded flex items-center justify-center text-bark/40">
                                <span class="material-icons-round text-sm">image</span>
                            </div>
                        <?php endif; ?>
                        <div>
                            <p class="font-bold text-bark group-hover:text-terracotta transition-colors"><?= htmlspecialchars($c['title']) ?></p>
                            <p class="text-xs text-bark/50 font-mono"><?= htmlspecialchars($c['slug']) ?></p>
                        </div>
                    </div>
                </td>
                <td class="p-4 font-bold text-bark">₹<?= number_format($c['price']) ?></td>
                <td class="p-4 text-center">
                    <span class="bg-blue-50 text-blue-700 px-2 py-1 rounded text-xs font-bold"><?= $c['lesson_count'] ?></span>
                </td>
                <td class="p-4 text-center">
                     <span class="bg-green-50 text-green-700 px-2 py-1 rounded text-xs font-bold"><?= $c['student_count'] ?></span>
                </td>
                <td class="p-4 text-center text-sm text-bark/60">
                    <?= date('M d, Y', strtotime($c['created_at'])) ?>
                </td>
                <td class="p-4 text-right">
                    <div class="flex items-center justify-end gap-2">
                        <a href="manage_lessons.php?id=<?= $c['id'] ?>" class="p-2 text-bark/60 hover:text-terracotta hover:bg-terracotta/10 rounded-full transition-colors" title="Manage Lessons">
                            <span class="material-icons-round text-lg">playlist_play</span>
                        </a>
                        <a href="edit.php?id=<?= $c['id'] ?>" class="p-2 text-bark/60 hover:text-blue-600 hover:bg-blue-50 rounded-full transition-colors" title="Edit Course">
                            <span class="material-icons-round text-lg">edit</span>
                        </a>
                        <button 
                            onclick="confirmDelete(<?= $c['id'] ?>, '<?= htmlspecialchars(addslashes($c['title']), ENT_QUOTES) ?>')"
                            class="p-2 text-bark/60 hover:text-red-600 hover:bg-red-50 rounded-full transition-colors" 
                            title="Delete Course">
                            <span class="material-icons-round text-lg">delete</span>
                        </button>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($courses)): ?>
                <tr><td colspan="6" class="p-8 text-center text-bark/50 italic">No courses found.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/50 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl p-8 max-w-md w-full mx-4 animate-fadeIn">
        <div class="flex items-center gap-4 mb-4">
            <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center flex-shrink-0">
                <span class="material-icons-round text-red-600 text-2xl">warning</span>
            </div>
            <div>
                <h3 class="text-lg font-bold text-bark">Delete Course?</h3>
                <p class="text-bark/60 text-sm">This action cannot be undone.</p>
            </div>
        </div>
        <p class="text-bark mb-6">You are about to delete: <strong id="deleteCourseName" class="text-terracotta"></strong>. All associated lessons and enrollments will also be removed.</p>
        <form method="POST" action="delete.php" id="deleteForm">
            <input type="hidden" name="id" id="deleteCourseId">
            <div class="flex gap-3 justify-end">
                <button type="button" onclick="closeDeleteModal()" class="px-6 py-2 rounded-lg border border-wheat/40 text-bark font-bold hover:bg-cream/50 transition-colors">
                    Cancel
                </button>
                <button type="submit" class="px-6 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white font-bold transition-colors flex items-center gap-2">
                    <span class="material-icons-round text-sm">delete</span>
                    Delete Course
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById('deleteCourseId').value = id;
    document.getElementById('deleteCourseName').textContent = name;
    const modal = document.getElementById('deleteModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}
function closeDeleteModal() {
    const modal = document.getElementById('deleteModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}
// Close on backdrop click
document.getElementById('deleteModal').addEventListener('click', function(e) {
    if (e.target === this) closeDeleteModal();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
