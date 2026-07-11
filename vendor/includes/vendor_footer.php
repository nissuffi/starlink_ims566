        <footer class="page-footer">
            <p>&copy; <?php echo date("Y"); ?> Starlink Food Vendor Platform. All rights reserved.</p>
        </footer>

    </main>
</div>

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
    background: #10b981; /* Emerald green color theme for vendor */
    color: #ffffff;
    border: none;
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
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
    background: #059669;
    box-shadow: 0 6px 16px rgba(5, 150, 105, 0.4);
}
</style>

<script>
  
    const menuToggle = document.getElementById("menuToggle");
    const sidebar = document.getElementById("sidebar");
    const sidebarOverlay = document.getElementById("sidebarOverlay");
    const sidebarClose = document.getElementById("sidebarClose");

function openSidebar() {
        sidebar.classList.add("show-sidebar");
        sidebarOverlay.classList.add("show-overlay");

        document.body.style.overflow = "hidden";
    }

function closeSidebar() {
        sidebar.classList.remove("show-sidebar");
        sidebarOverlay.classList.remove("show-overlay");

        document.body.style.overflow = "";
    }

if (menuToggle) {
        menuToggle.addEventListener("click", openSidebar);
    }

if (sidebarClose) {
        sidebarClose.addEventListener("click", closeSidebar);
    }

if (sidebarOverlay) {
        sidebarOverlay.addEventListener("click", closeSidebar);
    }

window.addEventListener("resize", function () {

        if (window.innerWidth > 850) {
            closeSidebar();
        }

    });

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