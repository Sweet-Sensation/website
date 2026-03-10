<?php 
require_once __DIR__ . '/../private/vendor/autoload.php';
use App\Database;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

// Start session if not already (header checks it too but we need it here)
\App\Auth::initSession();

// Action Logic
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $id = isset($_GET['id']) ? intval($_GET['id']) : 0;

    if ($action == 'add' && $id > 0) {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        if (!in_array($id, $_SESSION['cart'])) {
            $_SESSION['cart'][] = $id;
        }
        // Redirect to remove query params
        header("Location: cart.php");
        exit;
    }

    if ($action == 'remove' && $id > 0) {
        if (isset($_SESSION['cart'])) {
            $key = array_search($id, $_SESSION['cart']);
            if ($key !== false) {
                unset($_SESSION['cart'][$key]);
            }
        }
        header("Location: cart.php");
        exit;
    }
}

$db = new Database();
// Fetch Cart Items
$cartItems = [];
$total = 0;
if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
    $ids = implode(',', array_map('intval', $_SESSION['cart']));
    if (!empty($ids)) {
        $stmt = $db->connect()->query("SELECT * FROM courses WHERE id IN ($ids)");
        $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

foreach ($cartItems as $item) {
    $total += $item['price'];
}

$pageTitle = 'Shopping Cart';
include 'header.php'; 
?>

<section class="py-32 bg-cream min-h-screen">
    <div class="max-w-4xl mx-auto px-6">
        <h1 class="text-4xl font-bold text-bark mb-10">Your Cart</h1>

        <?php if (count($cartItems) > 0): ?>
        <div class="grid md:grid-cols-3 gap-12">
            <div class="md:col-span-2 space-y-6">
                <?php foreach ($cartItems as $item): ?>
                <div class="bg-white p-6 border border-wheat flex gap-6 items-start relative">
                    <img src="<?= htmlspecialchars($item['thumbnail']) ?>" class="w-24 h-24 object-cover rounded-sm">
                    <div class="flex-1">
                        <h3 class="font-bold text-xl text-bark mb-1"><?= htmlspecialchars($item['title']) ?></h3>
                        <p class="text-bark/60 text-sm mb-4">Lifetime Access</p>
                        <span class="text-terracotta font-serif font-bold text-xl">₹<?= number_format($item['price'], 0) ?></span>
                    </div>
                    <a href="cart.php?action=remove&id=<?= $item['id'] ?>" class="text-bark/30 hover:text-terracotta p-2">
                        <span class="material-icons-round">delete</span>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="md:col-span-1">
                <div class="bg-white p-8 border border-wheat shadow-sm sticky top-32">
                    <h3 class="font-bold text-xl text-bark mb-6">Order Summary</h3>
                    
                    <div class="flex justify-between items-center mb-4 text-bark/70">
                        <span>Subtotal</span>
                        <span>₹<?= number_format($total, 0) ?></span>
                    </div>
                     <div class="flex justify-between items-center mb-6 text-success text-sm">
                        <span>Discount</span>
                        <span>- ₹0</span>
                    </div>
                    <div class="border-t border-dashed border-wheat my-6"></div>
                    <div class="flex justify-between items-center mb-8">
                        <span class="font-bold text-xl text-bark">Total</span>
                        <span class="font-bold text-2xl text-terracotta">₹<?= number_format($total, 0) ?></span>
                    </div>

                    <a href="checkout.php" class="block w-full bg-bark text-white text-center py-4 rounded-sm font-serif text-lg hover:bg-terracotta transition-colors">
                        Checkout
                    </a>
                    
                    <p class="text-center text-xs text-bark/40 mt-4 flex items-center justify-center gap-1">
                        <span class="material-icons-round text-sm">lock</span>
                        Secure Checkout
                    </p>
                </div>
            </div>
        </div>
        <?php else: ?>
            <div class="text-center py-20 bg-white border border-wheat border-dashed">
                <span class="material-icons-round text-8xl text-wheat mb-6">shopping_bag</span>
                <p class="text-2xl text-bark/50 font-serif italic mb-8">Your cart is empty.</p>
                <a href="courses.php" class="bg-terracotta text-white px-8 py-3 rounded-sm hover:bg-terracotta-dark transition-colors">
                    Browse Courses
                </a>
            </div>
        <?php endif; ?>

    </div>
</section>

<?php include 'footer.php'; ?>
