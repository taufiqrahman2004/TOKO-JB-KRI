// Premium Image Slider dengan Dots
document.addEventListener('DOMContentLoaded', function() {
    const sliders = document.querySelectorAll('.image-slider');
    
    sliders.forEach((slider, sliderIndex) => {
        const images = slider.querySelectorAll('img');
        if(images.length > 1) {
            let current = 0;
            
            // Buat dots
            const dotsContainer = document.createElement('div');
            dotsContainer.className = 'slider-dots';
            slider.appendChild(dotsContainer);
            
            images.forEach((_, index) => {
                const dot = document.createElement('div');
                dot.className = 'slider-dot';
                dot.addEventListener('click', () => goToSlide(index));
                dotsContainer.appendChild(dot);
            });
            
            const dots = dotsContainer.querySelectorAll('.slider-dot');
            
            function goToSlide(slide) {
                images[current].style.display = 'none';
                dots[current].classList.remove('active');
                current = slide;
                images[current].style.display = 'block';
                dots[current].classList.add('active');
            }
            
            function nextSlide() {
                goToSlide((current + 1) % images.length);
            }
            
            // Auto slide setiap 4 detik
            setInterval(nextSlide, 4000);
        }
    });
    
    // Animasi scroll smooth
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });
    
    // Loading animation
    document.body.style.opacity = '0';
    setTimeout(() => {
        document.body.style.transition = 'opacity 0.5s';
        document.body.style.opacity = '1';
    }, 100);
});

// Copy WhatsApp text on hover
document.querySelectorAll('.wa-btn').forEach(btn => {
    btn.addEventListener('mouseenter', function() {
        const rect = this.getBoundingClientRect();
        // Floating tooltip effect
    });
});
