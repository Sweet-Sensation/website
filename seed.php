<?php
require_once __DIR__ . '/private/vendor/autoload.php';

use App\Database;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/private/');
$dotenv->load();

$db = (new Database())->connect();

echo "Seeding Database...\n";

// 1. Create Admin User
$adminEmail = 'admin@sweetsensation.in';
$adminPass = 'admin123'; // Change this in production
$hashedPass = password_hash($adminPass, PASSWORD_BCRYPT);

$stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$adminEmail]);

if (!$stmt->fetch()) {
    $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')");
    $stmt->execute(['Admin User', $adminEmail, $hashedPass]);
    echo "Admin user created: $adminEmail / $adminPass\n";
} else {
    echo "Admin user already exists.\n";
}

// 2. Create Sample Courses (if empty)
$stmt = $db->query("SELECT COUNT(*) FROM courses");
if ($stmt->fetchColumn() == 0) {
    $courses = [
        [
            'title' => 'Ultimate Eggless Fondant Cakes',
            'slug' => 'ultimate-eggless-fondant-cakes',
            'price' => 2999.00,
            'description' => 'Master sharp edges, draping, and making figures without eggs. Our signature approach to elegant cake design.',
            'thumbnail' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuADxxYN4no9LyRhtnyYHCMT1kukXuY_D5WYHtE3OMpS2Kn9Xiw4aW8IapiuV4wE_22yU2k2KtRzgsxULwD2FHcayviFqZs4t63ERBJgl2Ovlwy4o7nKKp21Eq5pRq6qvSsKQkQk0L-1D5vMQ6R92z6JejDLXdkoB5fwZRDSXxHZJ1J0pR3js6PRmEwSrNR-YmuIHYGwdbJiOPFRThfPbpiRdi0jaJ60htBZuApEMcjHu_HizgjnLu8F4tzLcX_6xn240DcmgR4Qr8N1'
        ],
        [
            'title' => 'Whipped Cream Mastery',
            'slug' => 'whipped-cream-mastery',
            'price' => 1499.00,
            'description' => 'Learn the secrets to stable whipped cream even in hot Indian summers. From basics to advanced piping techniques.',
            'thumbnail' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuDNz-wXApO4K-pxT7HBli37-inPQjSwDQx2yhCsJRtszHsmkfyrgov9CdxPss8MVchhmfVegMyQk_ASy7P4Z5BxZkMZM0JVD12Kki8s_EMJAMQZJuB-WS5kWAVnixpv_Y97fZuPZDMkysRybO_XbRSh_L5yqrdh22EsUb0WMaE34ug9hKkkFirAIk3lvZJCg7h35ZBaalQDc7jB7DJ8C0ERjA21LddXmI8fnkbocOXEYktnsXMILh9XGk6TR1Whwp6-_RgKuN-IubdT'
        ],
        [
            'title' => 'Home Bakery Business Blueprint',
            'slug' => 'home-bakery-business-blueprint',
            'price' => 3999.00,
            'description' => 'Pricing, packaging, FSSAI registration, and social media marketing guide for the aspiring professional baker.',
            'thumbnail' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuCTy1SlPU20oXSdg3uzhY2b3MQBL1gBj1GzMLTlmakaHSgYjqAqwCHmdTxo0syxBdV7XF5Lignaa8I3JfP7cprV4AXukrQbimatka_qhiAnPb-1NwNcxFdjuG7DW8-LaNRc0-Iuti3bBgIQeI6XRh_g77Xv4XN6-R90LSiu_IHc025X_pfMMOASGZ7FfBFRToml-LU_vsiyfDy8DsytlCa2nijfoGt6O61fgQOJfSiGsO-xF8aDjDi7NX7y_otW6C5u_8TvDMq46yM6'
        ]
    ];

    $stmt = $db->prepare("INSERT INTO courses (title, slug, price, description, thumbnail) VALUES (?, ?, ?, ?, ?)");
    foreach ($courses as $course) {
        $stmt->execute([
            $course['title'],
            $course['slug'],
            $course['price'],
            $course['description'],
            $course['thumbnail']
        ]);
    }
    echo "Sample courses seeded.\n";
} else {
    echo "Courses already exist.\n";
}

echo "Seeding Complete.\n";
