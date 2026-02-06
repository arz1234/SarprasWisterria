/**
 * Navigation Animations
 * SarprasONE - Smooth transitions for navbar
 */

// Add CSS for navigation animations
const navStyles = document.createElement('style');
navStyles.textContent = `
    /* Navigation link animations */
    .nav-link {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .nav-link::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 0;
        height: 2px;
        background: #ff7300;
        transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .nav-link.active::after {
        width: 100%;
    }
    
    .nav-link:hover {
        color: #ff7300;
        transform: translateY(-2px);
    }
    
    .nav-link:hover::after {
        width: 100%;
    }
    
    /* Mobile menu slide animation */
    #mobile-menu {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    #mobile-menu.show {
        max-height: 500px;
    }
    
    /* Fade in animation for page load */
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    main {
        animation: fadeInUp 0.5s ease-out;
    }
    
    /* Card hover animations */
    .hover-lift {
        transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1), box-shadow 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .hover-lift:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
    }
`;
document.head.appendChild(navStyles);

// Mobile menu toggle with smooth animation
function toggleMobileMenu() {
    const mobileMenu = document.getElementById('mobile-menu');
    if (mobileMenu) {
        mobileMenu.classList.toggle('hidden');
        mobileMenu.classList.toggle('show');
    }
}

// Initialize mobile menu button
document.addEventListener('DOMContentLoaded', function () {
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    if (mobileMenuBtn) {
        mobileMenuBtn.addEventListener('click', toggleMobileMenu);
    }
});
