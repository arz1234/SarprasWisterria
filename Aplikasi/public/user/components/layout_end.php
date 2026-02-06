</main>

<!-- Footer -->
<footer class="bg-surface-darker border-t border-[#392828] py-8 px-4 md:px-8 lg:px-12 mt-auto">
    <div class="max-w-[1200px] mx-auto text-center">
        <div class="flex items-center justify-center gap-2 mb-4">
            <span class="material-symbols-outlined text-primary text-2xl"
                style="font-variation-settings: 'FILL' 1, 'wght' 700;">
                local_fire_department
            </span>
            <h3 class="text-lg font-bold">Sarpras Corps</h3>
        </div>
        <p class="text-gray-500 text-sm">©
            <?php echo date('Y'); ?> Sarpras Corps. All rights reserved.
        </p>
    </div>
</footer>
</div>
</div>

<script>
    // Mobile menu toggle
    document.getElementById('mobile-menu-btn')?.addEventListener('click', function () {
        const mobileMenu = document.getElementById('mobile-menu');
        mobileMenu.classList.toggle('hidden');
    });
</script>
</body>

</html>