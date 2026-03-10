<?php
$pageTitle = 'Contact Us | Sweet Sensation';
include 'header.php';
?>

<section class="min-h-[30vh] md:min-h-[40vh] bg-bark flex items-center relative overflow-hidden pt-16 md:pt-20">
    <div class="max-w-7xl mx-auto px-6 relative z-10 w-full text-center">
        <h1 class="text-3xl md:text-7xl font-bold text-wheat mb-4 md:mb-6">Contact Us</h1>
        <p class="text-lg md:text-xl text-wheat/80 font-light max-w-2xl mx-auto">We'd love to hear from you. Get in touch with us for any queries.</p>
    </div>
</section>

<section class="py-12 md:py-24 bg-cream relative overflow-hidden">
    <div class="max-w-7xl mx-auto px-6">
        <div class="grid lg:grid-cols-2 gap-10 md:gap-20">
            <div>
                <h2 class="text-3xl md:text-4xl font-bold text-bark mb-6 md:mb-8">Get in Touch</h2>
                <ul class="space-y-4 md:space-y-6 text-lg text-bark/80">
                    <li class="flex items-center gap-4">
                        <i class="fa-solid fa-envelope text-terracotta text-2xl"></i>
                        <span>info@sweetsensation.in</span>
                    </li>
                    <li class="flex items-center gap-4">
                        <i class="fa-solid fa-phone text-terracotta text-2xl"></i>
                        <span>+91 93006 67005</span>
                    </li>
                    <li class="flex items-center gap-4">
                        <i class="fa-solid fa-location-dot text-terracotta text-2xl"></i>
                        <span>Raipur Chhattisgarh</span>
                    </li>
                </ul>
            </div>
            <div class="bg-white p-6 md:p-8 shadow-sm border border-wheat">
                <form action="#" method="POST" class="space-y-4 md:space-y-6">
                    <div>
                        <label class="block text-sm font-bold text-bark mb-2">Name</label>
                        <input type="text" class="w-full px-4 py-3 border border-wheat focus:border-terracotta focus:ring-0 outline-none transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-bark mb-2">Email</label>
                        <input type="email" class="w-full px-4 py-3 border border-wheat focus:border-terracotta focus:ring-0 outline-none transition-colors" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-bark mb-2">Message</label>
                        <textarea rows="4" class="w-full px-4 py-2 md:py-3 border border-wheat focus:border-terracotta focus:ring-0 outline-none transition-colors" required></textarea>
                    </div>
                    <button type="submit" class="bg-terracotta hover:bg-terracotta-dark text-white px-8 py-3 md:py-4 rounded-sm font-bold transition-colors w-full">Send Message</button>
                </form>
            </div>
        </div>
    </div>
</section>

<?php include 'footer.php'; ?>
