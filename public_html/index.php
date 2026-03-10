<?php include 'header.php'; ?>
    <header class="relative h-[80vh] min-h-[500px] md:h-screen md:min-h-[700px] flex items-center overflow-hidden pt-24 md:pt-20">
        <div class="absolute inset-0 z-0">
            <img alt="Baking process" class="w-full h-full object-cover"
                src="https://lh3.googleusercontent.com/aida-public/AB6AXuAgSi8H-lPzDMT5IO5W0rj2JFabJ9zlue06_x680tWsxRLtHCud6IXZjiB7FOhXAdAXQfxf8kJtIqkNpuWtxImR143rKQmkHn-eoyoKDBPuY41zsv9YY7PUO5muZ4CVPA9cf7hQuH3QYFiJgVB1yCZ1MoKYRJ9fpN5Qwh3feqg0PIVFtuEFwSWNkAJ5GeTomR0pvV8AbJGTipuvuNhDzd3Fya0ctgV-tHX6Ug9_7-Hey3NeZ3hZ33Amz6oRMeuqBUqh-sXi68ek75-_" />
            <div class="absolute inset-0 hero-overlay"></div>
        </div>
        <div class="max-w-7xl mx-auto px-6 relative z-10 w-full">
            <div class="max-w-2xl text-white">
                <div class="inline-flex items-center gap-2 md:gap-3 mb-4 md:mb-6">
                    <div class="h-[1px] w-12 bg-wheat"></div>
                    <span class="text-xs md:text-sm uppercase tracking-[0.2em] font-medium text-wheat">India's #1 Eggless Baking
                        Academy</span>
                </div>
                <h1 class="text-4xl md:text-7xl font-bold leading-[1.1] mb-4 md:mb-8">
                    Turn Your Passion for <span class="italic text-wheat">Baking</span> into a Profession.
                </h1>
                <p class="text-lg md:text-xl text-wheat/90 font-light max-w-lg mb-6 md:mb-10 leading-relaxed">
                    Master the art of eggless baking with our step-by-step online courses. Learn from industry experts
                    and start your own profitable home bakery business.
                </p>
                <div class="flex flex-wrap gap-6 items-center">
                    <a class="bg-terracotta hover:bg-terracotta-dark text-white px-8 py-4 md:px-10 md:py-5 rounded-sm font-serif text-lg md:text-xl transition-all shadow-2xl"
                        href="courses.php">
                        Explore Courses
                    </a>
                </div>

            </div>
        </div>
        <div class="absolute right-0 top-1/2 -translate-y-1/2 hidden lg:block rotate-90 origin-right pr-12">
            <span class="text-white/20 text-9xl font-serif font-black select-none pointer-events-none">EST. 2023</span>
        </div>
    </header>
    <section class="py-24 bg-wheat/30 border-y border-wheat">
        <div class="max-w-7xl mx-auto px-6">
            <div id="features-carousel" class="flex overflow-x-auto scrollbar-hide gap-0 md:divide-x md:divide-wheat/60 divide-dashed select-none snap-x snap-mandatory scroll-smooth">
                <div class="min-w-full md:min-w-[33.33%] py-10 px-6 md:px-12 first:pl-6 last:pr-6 snap-center">
                    <span class="text-terracotta font-serif italic text-2xl mb-4 block">01.</span>
                    <h3 class="text-2xl font-bold mb-4 text-bark">Learn at Your Pace</h3>
                    <p class="text-bark/70 leading-relaxed font-light">Lifetime access to HD video lessons. Watch,
                        pause, and practice whenever you want from the comfort of your kitchen.</p>
                    <div class="mt-6 flex items-center gap-2 text-sage">
                        <span class="material-symbols-outlined text-xl">schedule</span>
                        <span class="text-xs uppercase tracking-widest font-bold">Always Accessible</span>
                    </div>
                </div>
                <div class="min-w-full md:min-w-[33.33%] py-10 px-6 md:px-12 snap-center">
                    <span class="text-terracotta font-serif italic text-2xl mb-4 block">02.</span>
                    <h3 class="text-2xl font-bold mb-4 text-bark">Professional Certification</h3>
                    <p class="text-bark/70 leading-relaxed font-light">Earn a recognized certificate upon completion.
                        Perfect for building trust with your future customers.</p>
                    <div class="mt-6 flex items-center gap-2 text-sage">
                        <span class="material-symbols-outlined text-xl">workspace_premium</span>
                        <span class="text-xs uppercase tracking-widest font-bold">Certified Skill</span>
                    </div>
                </div>
                <div class="min-w-[85%] md:min-w-[33.33%] py-10 px-6 md:px-12">
                    <span class="text-terracotta font-serif italic text-2xl mb-4 block">03.</span>
                    <h3 class="text-2xl font-bold mb-4 text-bark">Indian Ingredients</h3>
                    <p class="text-bark/70 leading-relaxed font-light">Recipes tailored for the Indian climate using
                        locally available ingredients and brands.</p>
                    <div class="mt-6 flex items-center gap-2 text-sage">
                        <span class="material-symbols-outlined text-xl">local_dining</span>
                        <span class="text-xs uppercase tracking-widest font-bold">Local Sourcing</span>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="py-20 md:py-32 bg-cream" id="courses">
        <div class="max-w-7xl mx-auto px-6">
            <div
                class="flex flex-col md:flex-row justify-between items-baseline mb-10 md:mb-20 gap-6 border-b border-bark/10 pb-8">
                <div>
                    <h2 class="text-3xl md:text-5xl font-bold text-bark mb-4">Featured Courses</h2>
                    <p class="text-bark/60 text-base md:text-lg italic serif">Start your baking journey with our most popular
                        classes.</p>
                </div>
                <a class="group flex items-center gap-3 text-terracotta font-bold uppercase tracking-widest text-xs md:text-sm"
                    href="courses.php">
                    View All Courses
                    <span
                        class="material-symbols-outlined group-hover:translate-x-2 transition-transform">arrow_right_alt</span>
                </a>
            </div>
            <div id="courses-carousel" class="flex gap-6 md:gap-8 overflow-x-auto scrollbar-hide pb-8 select-none snap-x snap-mandatory scroll-smooth">
                <?php
                // Fetch courses
                $stmt = $db->connect()->query("SELECT * FROM courses ORDER BY created_at DESC LIMIT 6");
                $courses = $stmt->fetchAll(PDO::FETCH_ASSOC);

                if (count($courses) > 0):
                    foreach ($courses as $course):
                ?>
                <div class="group flex flex-col bg-white border border-wheat overflow-hidden hover:border-terracotta/30 transition-colors h-full min-w-full sm:min-w-[45%] md:min-w-[31%] snap-center">
                    <div class="relative h-48 md:h-64 overflow-hidden">
                        <a href="course.php?id=<?= $course['id'] ?>" class="block w-full h-full">
                            <img alt="<?= htmlspecialchars($course['title']) ?>"
                                class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-700"
                                src="<?= htmlspecialchars($course['thumbnail']) ?: 'https://via.placeholder.com/600x400?text=Course' ?>" />
                        </a>
                    </div>
                    <div class="p-5 md:p-8 flex flex-col flex-1">
                        <div class="flex items-center gap-2 mb-3 md:mb-4 text-sage">
                            <div class="flex">
                                <span class="material-icons-round text-[10px] md:text-sm">star</span>
                                <span class="material-icons-round text-[10px] md:text-sm">star</span>
                                <span class="material-icons-round text-[10px] md:text-sm">star</span>
                                <span class="material-icons-round text-[10px] md:text-sm">star</span>
                                <span class="material-icons-round text-[10px] md:text-sm">star</span>
                            </div>
                            <span class="text-[9px] md:text-xs font-bold uppercase tracking-wider text-bark/40">(New)</span>
                        </div>
                        <h3 class="text-lg md:text-2xl font-bold text-bark mb-2 md:mb-4 line-clamp-2">
                            <a href="course.php?id=<?= $course['id'] ?>" class="hover:text-terracotta transition-colors">
                                <?= htmlspecialchars($course['title']) ?>
                            </a>
                        </h3>
                        <p class="text-bark/60 text-sm md:text-base mb-4 md:mb-6 leading-relaxed line-clamp-2 md:line-clamp-3"><?= htmlspecialchars($course['description']) ?></p>
                        <div class="flex items-center justify-between mt-auto pt-4 md:pt-6 border-t border-wheat border-dashed">
                            <div class="flex items-baseline gap-1 md:gap-2">
                                <span class="text-xl md:text-3xl font-serif font-bold text-terracotta">₹<?= number_format($course['price'], 0) ?></span>
                            </div>
                            <a href="cart.php?action=add&id=<?= $course['id'] ?>"
                                class="bg-bark text-white px-4 py-2 md:px-6 md:py-2 hover:bg-terracotta transition-colors flex items-center gap-2 font-serif text-sm md:text-base">
                                <span class="material-symbols-outlined text-base md:text-lg">shopping_basket</span>
                                <span class="hidden xs:inline">Enroll</span>
                            </a>
                        </div>
                    </div>
                </div>
                <?php 
                    endforeach;
                else: 
                ?>
                    <div class="col-span-full text-center">
                        <p class="text-xl text-bark/50 font-serif italic">No courses available at the moment. Check back soon!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <section class="py-20 md:py-32 bg-sage/10 relative overflow-hidden" id="instructor">
        <div class="absolute top-0 left-0 w-full h-24 bg-cream"
            style="clip-path: polygon(0 0, 100% 0, 100% 100%, 0 0);"></div>
        <div class="max-w-7xl mx-auto px-6">
            <?php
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
            $instrBio     = $instructor['bio']     ?? "Growing up in a vegetarian household, finding high-quality eggless cakes was always a struggle. The options were either dry and dense or filled with artificial stabilizers.\n\nIn 2018, I decided to take matters into my own hands. I spent years researching, testing, and perfecting recipes that didn't just \"mimic\" eggs but surpassed them in texture and flavor.\n\nSweet Sensation was born out of a desire to share these secrets. Today, we are a community of over 5,000 students, proving that you don't need eggs to bake world-class desserts.";
            $instrPhoto   = ($instructor && !empty($instructor['photo'])) ? '/' . $instructor['photo'] : $defaultPhoto;
            ?>
            <div class="grid lg:grid-cols-2 gap-12 md:gap-20 items-center">
                <div class="relative">
                    <div class="aspect-[4/5] overflow-hidden rounded-sm border-8 md:border-[16px] border-white shadow-2xl">
                        <img alt="<?= htmlspecialchars($instrName) ?>" class="w-full h-full object-cover"
                            src="<?= htmlspecialchars($instrPhoto) ?>" />
                    </div>
                    <div
                        class="absolute -bottom-1 -right-1 md:-bottom-10 md:-right-10 bg-terracotta text-white px-4 py-3 md:p-10 max-w-[180px] sm:max-w-xs shadow-xl rounded-sm">
                        <div class="hidden md:block mb-4 opacity-50"><span
                                class="material-symbols-outlined text-4xl">format_quote</span></div>
                        <p class="font-serif text-sm md:text-xl italic mb-1 md:mb-4">"We believe that baking is a science, but teaching it is an art."</p>
                        <div class="h-px w-6 md:w-10 bg-white/30 mb-1 md:mb-2"></div>
                        <p class="text-[9px] md:text-xs uppercase tracking-widest font-bold">Teaching Philosophy</p>
                    </div>
                </div>
                <div class="space-y-6 md:space-y-10">
                    <div>
                        <span
                            class="text-terracotta font-bold uppercase tracking-[0.3em] text-xs mb-4 block">Meet Your Instructor</span>
                        <h2 class="text-3xl md:text-6xl font-bold text-bark leading-tight mb-4 md:mb-8"><?= htmlspecialchars($instrName) ?></h2>
                        <h3 class="text-xl md:text-2xl font-bold text-bark mb-2 md:mb-4 uppercase tracking-widest"><?= htmlspecialchars($instrTitle) ?></h3>
                        <div class="text-base md:text-lg text-bark/70 leading-relaxed font-light prose prose-lg">
                            <?= nl2br(htmlspecialchars($instrBio)) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <section class="py-20 md:py-32 bg-cream" id="testimonials">
        <div class="max-w-7xl mx-auto px-6">
            <div class="text-center mb-12 md:mb-24">
                <h2 class="text-3xl md:text-5xl font-bold text-bark">Sweet Words from Students</h2>
                <div class="w-24 h-1 bg-terracotta mx-auto mt-6"></div>
            </div>
            <div id="testimonials-carousel" class="flex gap-8 md:gap-12 overflow-x-auto scrollbar-hide pt-10 pb-8 select-none snap-x snap-mandatory scroll-smooth">
                <div class="bg-white p-8 md:p-12 shadow-sm border border-wheat relative min-w-full md:min-w-[31%] snap-center">
                    <div
                        class="absolute -top-6 left-8 md:left-12 bg-cream border border-wheat px-4 py-2 text-terracotta italic font-serif text-sm md:text-base">
                        Mumbai</div>
                    <div class="text-sage mb-4 md:mb-6">
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                    </div>
                    <p class="text-bark/80 italic font-serif text-lg md:text-xl leading-relaxed mb-6 md:mb-8">"The eggless fondant course
                        was a game changer. My clients can't believe it's eggless! The video quality is amazing."</p>
                    <div class="flex items-center gap-4">
                        <img alt="Student" class="w-12 h-12 md:w-14 md:h-14 rounded-full object-cover border-2 border-wheat"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuAIMCRo1LKjstPjVwISKccis4RZN1nkRFcqs-x80Nf_fj-ZH1xTxXVhXl737ViWV0b_kjIM7dg204r8wrNfpTcwKJb04Rag4fM5cKC7TitUv0wZy2ELhMayxlQLgJzHmuQA2mlQ-TvDC8_8QvPQjZ_VM9IKRn5esebmBaYWMWP4t2o728ASQZ5isvfBUwLW0yG2IS8CmXBgcpGcmK4LHlPCc-w_4lXWDKx8aMRNGqAUGfaGtpng2DQhjknBcsokxBjvQEkq--wc57lW" />
                        <div>
                            <h4 class="font-bold text-bark uppercase tracking-widest text-xs md:text-sm">Priya S.</h4>
                            <p class="text-[10px] md:text-xs text-bark/40 font-bold">Graduated April '23</p>
                        </div>
                    </div>
                </div>
                <div class="bg-bark text-white p-8 md:p-12 shadow-2xl relative min-w-full md:min-w-[31%] snap-center">
                    <div class="absolute -top-6 left-8 md:left-12 bg-terracotta px-4 py-2 italic font-serif text-sm md:text-base">Bangalore</div>
                    <div class="text-wheat mb-4 md:mb-6">
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                    </div>
                    <p class="text-wheat/90 italic font-serif text-lg md:text-xl leading-relaxed mb-6 md:mb-8">"I was struggling with
                        pricing my cakes. The business blueprint course helped me double my profits in just 3 months."
                    </p>
                    <div class="flex items-center gap-4">
                        <img alt="Student" class="w-12 h-12 md:w-14 md:h-14 rounded-full object-cover border-2 border-white/20"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuB3AJhnEjzgUMYXCOgL6dFlkfJVfPD66o0n1BNY_S88o2n2MBa5KVkExUPf05OGybeR00YXY8nWIK2lhc8ea9MFhS8rf_aBJOZOW8bsTL8X__pkHnWDWMCdRT8gtI2qp9iKm9owsdKXanz-i40dRSMOkH3p4cV2bqz8JXZR1FOG4pQerv8PfZ0gnUmR12MJvBcGeXUhKIVhi8oIOw-54JcXEUE9jUv2FOWByoF61qLjboQnJHR-qdhDC5kWo5AkWzrzSXoa6OursiHz" />
                        <div>
                            <h4 class="font-bold uppercase tracking-widest text-xs md:text-sm">Rahul K.</h4>
                            <p class="text-[10px] md:text-xs text-white/40 font-bold">Graduated Jan '23</p>
                        </div>
                    </div>
                </div>
                <div class="bg-white p-8 md:p-12 shadow-sm border border-wheat relative min-w-full md:min-w-[31%] snap-center">
                    <div
                        class="absolute -top-6 left-8 md:left-12 bg-cream border border-wheat px-4 py-2 text-terracotta italic font-serif text-sm md:text-base">
                        Delhi</div>
                    <div class="text-sage mb-4 md:mb-6">
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                        <span class="material-icons-round text-sm md:text-base">star</span>
                    </div>
                    <p class="text-bark/80 italic font-serif text-lg md:text-xl leading-relaxed mb-6 md:mb-8">"Best investment for my
                        hobby. The recipes are foolproof and work perfectly in my OTG. Highly recommended!"</p>
                    <div class="flex items-center gap-4">
                        <img alt="Student" class="w-12 h-12 md:w-14 md:h-14 rounded-full object-cover border-2 border-wheat"
                            src="https://lh3.googleusercontent.com/aida-public/AB6AXuBtBv_GLu8U1TuRXo_6mCKsyPi_Y7uTGhq0X7OnOUbbHzcfBjG6Lz-5f1y6cPNv7ioqvkaTnul2j3HDSsPFWJoECzEiv_i9iwnd072WfRfaGo6k0Zt4opSMX35MojqBugie6ZVjcVRduGjSNbI-WVFtkWcP62wIBoDd5Ye-3p8K_6tIen2m33lf7fsTQDD-0a7_bST6cUKO5-9wRAl8s0sGJT_3zE95kpCvgdgjQ2MqZnDRrZL6qVzhxkjvokNGjhQz2wCbWz0McihQ" />
                        <div>
                            <h4 class="font-bold text-bark uppercase tracking-widest text-xs md:text-sm">Sneha M.</h4>
                            <p class="text-[10px] md:text-xs text-bark/40 font-bold">Graduated March '23</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function initAutoCarousel(containerId, interval = 4000) {
                const container = document.getElementById(containerId);
                if (!container) return;

                let isPaused = false;
                let autoScrollTimer;

                function getNextScrollPos() {
                    const items = container.querySelectorAll(':scope > div');
                    const scrollLeft = container.scrollLeft;
                    const containerWidth = container.offsetWidth;
                    
                    let nextItem = null;
                    for (let item of items) {
                        const itemLeft = item.offsetLeft - container.offsetLeft;
                        // Find the first item that is definitely to the right of current scroll
                        if (itemLeft > scrollLeft + 10) {
                            nextItem = item;
                            break;
                        }
                    }

                    if (nextItem) {
                        return nextItem.offsetLeft - container.offsetLeft;
                    } else {
                        return 0; // Wrap to start
                    }
                }

                function step() {
                    if (!isPaused) {
                        const nextPos = getNextScrollPos();
                        container.scrollTo({
                            left: nextPos,
                            behavior: 'smooth'
                        });
                    }
                }

                function startInterval() {
                    stopInterval();
                    autoScrollTimer = setInterval(step, interval);
                }

                function stopInterval() {
                    if (autoScrollTimer) clearInterval(autoScrollTimer);
                }

                container.addEventListener('mouseenter', () => isPaused = true);
                container.addEventListener('mouseleave', () => isPaused = false);
                container.addEventListener('touchstart', () => isPaused = true, {passive: true});
                container.addEventListener('touchend', () => {
                    // Small delay to resume after touch
                    setTimeout(() => { isPaused = false; }, 2000);
                }, {passive: true});

                startInterval();
            }

            // Initialize carousels
            initAutoCarousel('features-carousel', 5000);
            initAutoCarousel('courses-carousel', 4500);
            initAutoCarousel('testimonials-carousel', 6000);
        });
    </script>
    <?php include 'footer.php'; ?>