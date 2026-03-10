<?php 
require_once __DIR__ . '/../private/vendor/autoload.php';
use App\Database;

$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/../private/');
$dotenv->load();

$db = new Database();

// Fetch Instructor Profile
$defaultPhoto = 'https://lh3.googleusercontent.com/aida-public/AB6AXuAIMCRo1LKjstPjVwISKccis4RZN1nkRFcqs-x80Nf_fj-ZH1xTxXVhXl737ViWV0b_kjIM7dg204r8wrNfpTcwKJb04Rag4fM5cKC7TitUv0wZy2ELhMayxlQLgJzHmuQA2mlQ-TvDC8_8QvPQjZ_VM9IKRn5esebmBaYWMWP4t2o728ASQZ5isvfBUwLW0yG2IS8CmXBgcpGcmK4LHlPCc-w_4lXWDKx8aMRNGqAUGfaGtpng2DQhjknBcsokxBjvQEkq--wc57lW';
try {
    $instrStmt = $db->connect()->query("SELECT * FROM instructor_profile LIMIT 1");
    $instructor = $instrStmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $instructor = null;
}
$instrName    = $instructor['name']    ?? 'Priya Sharma';
$instrTitle   = $instructor['title']   ?? 'Founder & Head Instructor';
$instrBio     = $instructor['bio']     ?? null;
$instrPhoto   = ($instructor && $instructor['photo']) ? '/' . $instructor['photo'] : $defaultPhoto;
$defaultStory = 'https://lh3.googleusercontent.com/aida-public/AB6AXuBik_GlGfNd8G_yBI9igigUV1e-yClyYSewx_M3-f3Z7m2KDwwYQikxgWepPkFeaUbq0g3kb-sXV9snREJOps1kaVIHIXCkBGeeIUv5z7J1HeyraYxjflxqrhridmhwXYczfHqdEVaMJhiZYWphyBQgOlgLWSir1J-ho_fTaOZGEx65PdRioZ1ngOTBdckfqkQOZ8B0qLUe2moOZpG9wjz0pd1-DAToTznBcSzbKqq14WOcBgA1nWlNZljlU7pxihUfJm1CVhQvIgDL';
$instrStoryImage = ($instructor && !empty($instructor['story_image'])) ? '/' . $instructor['story_image'] : $defaultStory;

$pageTitle = 'About Us | Sweet Sensation';
include 'header.php'; 
?>

<section class="min-h-[40vh] md:min-h-[50vh] bg-bark flex items-center relative overflow-hidden pt-16 md:pt-20">
    <div class="absolute inset-0 z-0 opacity-20">
        <img src="https://lh3.googleusercontent.com/aida-public/AB6AXuAgSi8H-lPzDMT5IO5W0rj2JFabJ9zlue06_x680tWsxRLtHCud6IXZjiB7FOhXAdAXQfxf8kJtIqkNpuWtxImR143rKQmkHn-eoyoKDBPuY41zsv9YY7PUO5muZ4CVPA9cf7hQuH3QYFiJgVB1yCZ1MoKYRJ9fpN5Qwh3feqg0PIVFtuEFwSWNkAJ5GeTomR0pvV8AbJGTipuvuNhDzd3Fya0ctgV-tHX6Ug9_7-Hey3NeZ3hZ33Amz6oRMeuqBUqh-sXi68ek75-_" class="w-full h-full object-cover">
    </div>
    <div class="max-w-7xl mx-auto px-6 relative z-10 w-full text-center">
        <span class="text-terracotta font-bold tracking-[0.2em] uppercase text-xs md:text-sm mb-3 md:mb-4 block">Our Story</span>
        <h1 class="text-3xl md:text-7xl font-bold text-wheat mb-4 md:mb-6">Baking Dreams into Reality</h1>
        <p class="text-lg md:text-xl text-wheat/80 font-light max-w-2xl mx-auto">From a small home kitchen to India's leading eggless baking academy.</p>
    </div>
</section>

<section class="py-16 md:py-32 bg-cream relative overflow-hidden">
     <div class="max-w-7xl mx-auto px-6">
        <div class="flex items-center gap-4 mb-8 md:mb-12">
            <img src="<?= htmlspecialchars($instrPhoto) ?>" class="w-12 h-12 md:w-16 md:h-16 rounded-full object-cover border-2 border-wheat">
            <div class="text-left">
                <h4 class="font-bold text-bark uppercase tracking-widest text-xs md:text-sm"><?= htmlspecialchars($instrName) ?></h4>
                <p class="text-[10px] md:text-xs text-bark/40 font-bold"><?= htmlspecialchars($instrTitle) ?></p>
            </div>
        </div>

        <div class="grid lg:grid-cols-2 gap-10 lg:gap-20 items-center">
            <div class="relative order-1">
                <div class="aspect-[4/5] overflow-hidden rounded-sm border-[8px] md:border-[16px] border-white shadow-2xl md:rotate-2">
                    <img alt="Baker Story" class="w-full h-full object-cover"
                        src="<?= htmlspecialchars($instrStoryImage) ?>" />
                </div>
                 <div class="absolute -top-10 -left-10 w-24 h-24 bg-terracotta/20 rounded-full blur-2xl"></div>
                 <div class="absolute -bottom-10 -right-10 w-32 h-32 bg-sage/20 rounded-full blur-2xl"></div>
            </div>
            <div class="space-y-6 md:space-y-8 order-2">
                <h2 class="text-3xl md:text-5xl font-bold text-bark leading-tight">It Started with a Simple <span class="italic text-terracotta">Craving</span>.</h2>
                <div class="prose prose-base md:prose-lg text-bark/70 font-light">
                    <p>
                        Growing up in a vegetarian household, finding high-quality eggless cakes was always a struggle. The options were either dry and dense or filled with artificial stabilizers.
                    </p>
                    <p>
                        In 2018, I decided to take matters into my own hands. I spent years researching, testing, and perfecting recipes that didn't just "mimic" eggs but surpassed them in texture and flavor.
                    </p>
                    <p>
                        Sweet Sensation was born out of a desire to share these secrets. Today, we are a community of over 5,000 students, proving that you don't need eggs to bake world-class desserts.
                    </p>
                </div>
                
                <div class="bg-white p-5 md:p-6 border-l-4 border-terracotta shadow-sm italic text-bark/80 font-serif text-base md:text-lg">
                    "We believe that baking is a science, but teaching it is an art."
                </div>
            </div>
        </div>
    </div>
</section>

<section class="py-16 md:py-24 bg-sage/5 border-y border-wheat/50">
    <div class="max-w-7xl mx-auto px-6 text-center">
        <h2 class="text-3xl md:text-4xl font-bold text-bark mb-10 md:mb-16">Why Choose Sweet Sensation?</h2>
        <div class="grid md:grid-cols-3 gap-6 md:gap-12">
            <div class="bg-white p-6 md:p-10 shadow-sm border border-wheat relative group hover:-translate-y-2 transition-transform duration-300">
                <div class="w-16 h-16 bg-cream rounded-full flex items-center justify-center mx-auto mb-4 md:mb-6 group-hover:bg-terracotta transition-colors">
                    <span class="material-icons-round text-3xl text-terracotta group-hover:text-white transition-colors">science</span>
                </div>
                <h3 class="font-bold text-lg md:text-xl text-bark mb-2 md:mb-4">Science-Based Learning</h3>
                <p class="text-bark/60 font-light leading-relaxed text-sm md:text-base">We don't just give you a recipe. We teach you the 'why' behind every ingredient so you can create your own.</p>
            </div>
            <div class="bg-white p-6 md:p-10 shadow-sm border border-wheat relative group hover:-translate-y-2 transition-transform duration-300">
                <div class="w-16 h-16 bg-cream rounded-full flex items-center justify-center mx-auto mb-4 md:mb-6 group-hover:bg-terracotta transition-colors">
                    <span class="material-icons-round text-3xl text-terracotta group-hover:text-white transition-colors">storefront</span>
                </div>
                <h3 class="font-bold text-lg md:text-xl text-bark mb-2 md:mb-4">Business Focused</h3>
                <p class="text-bark/60 font-light leading-relaxed text-sm md:text-base">Our curriculum is designed for home bakers who want to sell. Learn pricing, packaging, and marketing.</p>
            </div>
            <div class="bg-white p-6 md:p-10 shadow-sm border border-wheat relative group hover:-translate-y-2 transition-transform duration-300">
                <div class="w-16 h-16 bg-cream rounded-full flex items-center justify-center mx-auto mb-4 md:mb-6 group-hover:bg-terracotta transition-colors">
                    <span class="material-icons-round text-3xl text-terracotta group-hover:text-white transition-colors">groups</span>
                </div>
                <h3 class="font-bold text-lg md:text-xl text-bark mb-2 md:mb-4">Lifetime Community</h3>
                <p class="text-bark/60 font-light leading-relaxed text-sm md:text-base">Join a vibrant community of bakers. Get your doubts solved instantly and share your wins.</p>
            </div>
        </div>
    </div>
</section>

<section class="py-20 md:py-32 bg-bark text-white text-center">
    <div class="max-w-3xl mx-auto px-6">
        <h2 class="text-3xl md:text-5xl font-bold mb-6 md:mb-8 font-serif">Ready to start your journey?</h2>
        <p class="text-wheat/80 text-lg md:text-xl mb-8 md:mb-10 font-light">Join thousands of students who have turned their passion into a profession.</p>
        <div class="flex flex-col md:flex-row justify-center gap-4 md:gap-6">
            <a href="courses.php" class="bg-terracotta hover:bg-terracotta-dark text-white px-8 md:px-10 py-3 md:py-4 rounded-sm font-serif text-lg md:text-xl transition-all shadow-xl">
                Explore Courses
            </a>
            <a href="register.php" class="border border-wheat text-wheat hover:bg-wheat hover:text-bark px-8 md:px-10 py-3 md:py-4 rounded-sm font-serif text-lg md:text-xl transition-all">
                Join Free
            </a>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
