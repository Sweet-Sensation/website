<?php 
$pageTitle = 'All Courses | Sweet Sensation';
include 'header.php'; 
?>

<section class="min-h-[30vh] md:min-h-[40vh] bg-bark flex items-center relative overflow-hidden pt-16 md:pt-20">
    <div class="absolute inset-0 z-0 opacity-20">
        <img src="https://lh3.googleusercontent.com/aida-public/AB6AXuAgSi8H-lPzDMT5IO5W0rj2JFabJ9zlue06_x680tWsxRLtHCud6IXZjiB7FOhXAdAXQfxf8kJtIqkNpuWtxImR143rKQmkHn-eoyoKDBPuY41zsv9YY7PUO5muZ4CVPA9cf7hQuH3QYFiJgVB1yCZ1MoKYRJ9fpN5Qwh3feqg0PIVFtuEFwSWNkAJ5GeTomR0pvV8AbJGTipuvuNhDzd3Fya0ctgV-tHX6Ug9_7-Hey3NeZ3hZ33Amz6oRMeuqBUqh-sXi68ek75-_" class="w-full h-full object-cover">
    </div>
    <div class="max-w-7xl mx-auto px-6 relative z-10 w-full text-center">
        <h1 class="text-3xl md:text-6xl font-bold text-wheat mb-4 md:mb-6">Explore Our Courses</h1>
        <p class="text-lg md:text-xl text-wheat/80 font-light max-w-2xl mx-auto">Master the art of eggless baking with our comprehensive online curriculum.</p>
    </div>
</section>

<section class="py-12 md:py-24 bg-cream overflow-hidden">
    <div class="max-w-7xl mx-auto px-4 md:px-6">
        <div class="flex overflow-x-auto snap-x snap-mandatory gap-4 pb-8 -mx-4 px-4 scrollbar-hide md:grid md:grid-cols-2 lg:grid-cols-3 md:gap-8 md:pb-0 md:mx-0 md:px-0">
            <?php
            // Fetch all courses
            $stmt = $db->connect()->query("SELECT * FROM courses ORDER BY created_at DESC");
            $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($courses) > 0):
                foreach ($courses as $course):
            ?>
            <div class="group flex flex-col bg-white border border-wheat overflow-hidden hover:border-terracotta/30 transition-colors h-full flex-shrink-0 w-[85%] md:w-full snap-center">
                <a href="course.php?id=<?= $course['id'] ?>" class="relative h-48 md:h-64 overflow-hidden block">
                    <img alt="<?= htmlspecialchars($course['title']) ?>"
                        class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700"
                        src="<?= htmlspecialchars($course['thumbnail']) ?: 'https://via.placeholder.com/600x400?text=Course' ?>" />
                </a>
                <div class="p-4 md:p-8 flex flex-col flex-1">
                    <div class="flex items-center gap-2 mb-2 md:mb-4 text-sage">
                        <div class="flex">
                            <span class="material-icons-round text-xs md:text-sm">star</span>
                            <span class="material-icons-round text-xs md:text-sm">star</span>
                            <span class="material-icons-round text-xs md:text-sm">star</span>
                            <span class="material-icons-round text-xs md:text-sm">star</span>
                            <span class="material-icons-round text-xs md:text-sm">star</span>
                        </div>
                    </div>
                    <h3 class="text-xl md:text-2xl font-bold text-bark mb-2 md:mb-4 line-clamp-2">
                        <a href="course.php?id=<?= $course['id'] ?>" class="hover:text-terracotta transition-colors">
                            <?= htmlspecialchars($course['title']) ?>
                        </a>
                    </h3>
                    <p class="text-bark/60 text-sm md:text-base mb-4 md:mb-6 leading-relaxed line-clamp-2 md:line-clamp-3"><?= htmlspecialchars($course['description']) ?></p>
                    <div class="flex items-center justify-between mt-auto pt-4 md:pt-6 border-t border-wheat border-dashed">
                        <div class="flex items-baseline gap-2">
                            <span class="text-2xl md:text-3xl font-serif font-bold text-terracotta">₹<?= number_format($course['price'], 0) ?></span>
                        </div>
                        <a href="cart.php?action=add&id=<?= $course['id'] ?>"
                            class="bg-bark text-white px-4 md:px-6 py-2 hover:bg-terracotta transition-colors flex items-center gap-2 font-serif text-sm md:text-base">
                            <span class="material-symbols-outlined text-lg">shopping_basket</span>
                            Enroll
                        </a>
                    </div>
                </div>
            </div>
            <?php 
                endforeach;
            else: 
            ?>
                <div class="col-span-full text-center py-20">
                    <span class="material-icons-round text-6xl text-wheat mb-4">cookie</span>
                    <p class="text-2xl text-bark/50 font-serif italic">No courses currently available.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
