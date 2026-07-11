    </main>
    
    <!-- Footer Section -->
    <footer class="bg-secondary-800 text-secondary-400 py-8 mt-12 border-t border-secondary-700 no-print">
        <div class="container mx-auto px-4 max-w-7xl">
            <div class="flex flex-col md:flex-row justify-between items-center space-y-4 md:space-y-0">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-lg bg-primary-500 flex items-center justify-center text-white font-bold text-lg font-outfit">S</div>
                    <span class="text-white font-semibold font-outfit text-lg">Starlink2</span>
                </div>
                <div class="text-sm text-secondary-500">
                    &copy; <?php echo date('Y'); ?> Starlink2 B2B. All rights reserved. Malaysia B2B Food Network.
                </div>
                <div class="flex space-x-6 text-sm">
                    <a href="<?php echo BASE_URL; ?>index.php" class="hover:text-white transition-colors duration-200">Home</a>
                    <a href="<?php echo BASE_URL; ?>buyer/marketplace.php" class="hover:text-white transition-colors duration-200">Marketplace</a>
                    <a href="<?php echo BASE_URL; ?>privacy.php" class="hover:text-white transition-colors">Privacy Policy</a>
                    <a href="<?php echo BASE_URL; ?>terms.php" class="hover:text-white transition-colors">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="backToTop" class="back-to-top" aria-label="Back to top">
        <i class="fa-solid fa-arrow-up"></i>
    </button>

    <style>
    .back-to-top {
        position: fixed;
        bottom: 24px;
        right: 24px;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        background: #2563eb; /* Primary blue color theme for public site */
        color: #ffffff;
        border: none;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
        z-index: 9999;
    }
    .back-to-top.show {
        opacity: 1;
        visibility: visible;
    }
    .back-to-top:hover {
        transform: translateY(-3px);
        background: #1d4ed8;
        box-shadow: 0 6px 16px rgba(29, 78, 216, 0.4);
    }
    </style>

    <!-- Core Javascript file -->
    <script src="<?php echo BASE_URL; ?>assets/js/script.js"></script>
    <script>
        // Back to Top functionality
        const backToTopBtn = document.getElementById("backToTop");
        window.addEventListener("scroll", function () {
            if (window.scrollY > 300) {
                backToTopBtn.classList.add("show");
            } else {
                backToTopBtn.classList.remove("show");
            }
        });
        backToTopBtn.addEventListener("click", function () {
            window.scrollTo({
                top: 0,
                behavior: "smooth"
            });
        });
    </script>
 </body>
 </html>
