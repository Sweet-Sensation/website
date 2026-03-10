<?php 
require_once __DIR__ . '/../private/vendor/autoload.php';
use App\Database;
use App\Auth;

// Load Env
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

// Start session
\App\Auth::initSession();

$db = new Database();
$auth = new Auth($db);

if (!$auth->isLoggedIn()) {
    header("Location: login.php?redirect=checkout.php");
    exit;
}

$user = $auth->getCurrentUser();

// Cart Items
$cartItems = [];
$total = 0;
if (isset($_SESSION['cart']) && count($_SESSION['cart']) > 0) {
    $ids = implode(',', array_map('intval', $_SESSION['cart']));
    if (!empty($ids)) {
        $stmt = $db->connect()->query("SELECT * FROM courses WHERE id IN ($ids)");
        $cartItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} else {
    header("Location: courses.php");
    exit;
}

foreach ($cartItems as $item) {
    $total += $item['price'];
}

$orderPlaced = false;
$orderPlaced = false;
if (isset($_GET['order_success']) && $_GET['order_success'] == 'true') {
    $orderPlaced = true;
    // Clear cart if not already cleared (though verify_payment should have done it)
    if (isset($_SESSION['cart'])) {
        unset($_SESSION['cart']);
    }
}

$pageTitle = 'Checkout';
include 'header.php'; 
?>

<section class="py-32 bg-cream min-h-screen">
    <div class="max-w-7xl mx-auto px-6">
        
        <?php if ($orderPlaced): ?>
            <div class="max-w-lg mx-auto text-center py-20 bg-white border border-wheat border-dashed p-10">
                <span class="material-icons-round text-8xl text-sage mb-6">check_circle</span>
                <h1 class="text-4xl font-bold text-bark mb-4">Order Placed!</h1>
                <p class="text-xl text-bark/60 mb-8">Thank you for your purchase. You can now access your courses in the dashboard.</p>
                <a href="dashboard.php" class="bg-terracotta text-white px-8 py-3 rounded-sm hover:bg-terracotta-dark transition-colors font-bold">
                    Go to Dashboard
                </a>
            </div>
        <?php else: ?>

        <h1 class="text-4xl font-bold text-bark mb-10">Checkout</h1>

        <div class="grid lg:grid-cols-3 gap-12">
            <!-- Billing Details -->
            <div class="lg:col-span-2">
                <div class="bg-white p-8 border border-wheat shadow-sm">
                    <h3 class="font-bold text-xl text-bark mb-6 flex items-center gap-2">
                        <span class="material-icons-round text-terracotta">person</span>
                        Billing Details
                    </h3>
                    <form method="POST" class="space-y-6">
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-bark/80 mb-1">Full Name</label>
                                <input type="text" name="name" value="<?= htmlspecialchars($user['name']) ?>" required class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-bark/80 mb-1">Email Address</label>
                                <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" readonly class="w-full rounded-md border-wheat bg-gray-100 cursor-not-allowed">
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-bark/80 mb-1">Phone Number</label>
                            <input type="tel" name="phone" required class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20">
                        </div>
                         <div>
                            <label class="block text-sm font-medium text-bark/80 mb-1">Billing Address</label>
                            <textarea name="address" rows="3" required class="w-full rounded-md border-wheat focus:border-terracotta focus:ring-terracotta bg-cream/20"></textarea>
                        </div>

                         <div class="pt-6 border-t border-wheat border-dashed">
                             <h3 class="font-bold text-xl text-bark mb-6 flex items-center gap-2">
                                <span class="material-icons-round text-terracotta">payment</span>
                                Payment Method
                            </h3>
                            <div class="space-y-4">
                                <label class="flex items-center gap-4 p-4 border border-terracotta bg-terracotta/5 rounded-sm cursor-pointer">
                                    <input type="radio" name="payment_method" value="razorpay" checked class="text-terracotta focus:ring-terracotta">
                                    <span class="font-bold text-bark">Razorpay / UPI / Netbanking</span>
                                    <img src="https://razorpay.com/assets/razorpay-glyph.svg" class="h-6 ml-auto opacity-70">
                                </label>
                                 <label class="flex items-center gap-4 p-4 border border-wheat rounded-sm cursor-pointer hover:border-terracotta/50 transition-colors">
                                    <input type="radio" name="payment_method" value="card" class="text-terracotta focus:ring-terracotta">
                                    <span class="font-bold text-bark">Credit / Debit Card</span>
                                    <div class="ml-auto flex gap-2 opacity-50">
                                        <span class="material-icons-round">credit_card</span>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <button type="button" id="pay-btn" class="w-full bg-bark text-white py-4 rounded-sm font-serif text-xl hover:bg-terracotta transition-colors shadow-lg mt-8">
                            Pay ₹<?= number_format($total, 0) ?>
                        </button>
                    </form>
                    <div id="error-message" class="text-red-500 mt-4 hidden"></div>
                </div>
            </div>

            <!-- Order Summary Sidebar -->
            <div class="lg:col-span-1">
                <div class="bg-white p-8 border border-wheat shadow-sm sticky top-32">
                    <h3 class="font-bold text-xl text-bark mb-6">Order Summary</h3>
                    <div class="space-y-4 mb-6">
                        <?php foreach ($cartItems as $item): ?>
                        <div class="flex items-start gap-4 text-sm">
                            <img src="<?= htmlspecialchars($item['thumbnail']) ?>" class="w-16 h-16 object-cover rounded-sm">
                            <div>
                                <p class="font-bold text-bark line-clamp-2"><?= htmlspecialchars($item['title']) ?></p>
                                <p class="text-terracotta font-serif">₹<?= number_format($item['price'], 0) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="border-t border-dashed border-wheat my-6"></div>
                    
                    <div class="flex justify-between items-center mb-2 text-bark/70">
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
                    
                    <div class="bg-sage/10 p-4 rounded-sm text-xs text-bark/70 leading-relaxed flex gap-2">
                        <span class="material-icons-round text-sage mt-0.5">verified_user</span>
                        <div>
                            <strong>100% Secure Payment.</strong> Your data is protected. Access to courses is instant after payment.
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>


<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
document.getElementById('pay-btn').addEventListener('click', async function(e) {
    e.preventDefault();
    const btn = this;
    const errorDiv = document.getElementById('error-message');
    
    // Basic validation
    const form = btn.closest('form');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    btn.disabled = true;
    btn.innerText = 'Processing...';
    errorDiv.classList.add('hidden');

    try {
        // 1. Create Order
        const response = await fetch('api/create_order.php');
        const data = await response.json();

        if (!response.ok) {
            throw new Error(data.error || 'Failed to create order');
        }

        const options = {
            "key": data.key_id,
            "amount": data.amount,
            "currency": data.currency,
            "name": "Sweet Sensation",
            "description": "Course Purchase",
            "image": "assets/images/logo.png", // Ensure this exists or use a placebo
            "order_id": data.order_id, 
            "handler": async function (response){
                // 2. Verify Payment
                try {
                    const verifyResp = await fetch('api/verify_payment.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            razorpay_payment_id: response.razorpay_payment_id,
                            razorpay_order_id: response.razorpay_order_id,
                            razorpay_signature: response.razorpay_signature
                        })
                    });
                    
                    const verifyData = await verifyResp.json();
                    
                    if (verifyResp.ok && verifyData.success) {
                        window.location.href = 'dashboard.php';
                    } else {
                        throw new Error(verifyData.error || 'Payment verification failed');
                    }
                } catch (err) {
                    alert('Payment successful but verification failed: ' + err.message);
                    btn.disabled = false;
                    btn.innerText = 'Try Again';
                }
            },
            "prefill": {
                "name": form.querySelector('input[name="name"]').value,
                "email": form.querySelector('input[name="email"]').value,
                "contact": form.querySelector('input[name="phone"]').value
            },
            "theme": {
                "color": "#f43f5e" 
            }
        };
        
        const rzp1 = new Razorpay(options);
        rzp1.on('payment.failed', function (response){
            errorDiv.innerText = response.error.description;
            errorDiv.classList.remove('hidden');
            btn.disabled = false;
            btn.innerText = 'Pay ₹<?= number_format($total, 0) ?>';
        });
        rzp1.open();

    } catch (error) {
        console.error(error);
        errorDiv.innerText = error.message;
        errorDiv.classList.remove('hidden');
        btn.disabled = false;
        btn.innerText = 'Pay ₹<?= number_format($total, 0) ?>';
    }
});
</script>

<?php include 'footer.php'; ?>
