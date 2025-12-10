
// $(document).ready(function(){
//   // Array of image URLs
//   const campusImages = [
//     {url: 'img/campus/campus1.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus2.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus3.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus4.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus5.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus6.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus7.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus8.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus9.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus10.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus11.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus12.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus13.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus14.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus15.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus16.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus17.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus18.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus19.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus20.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus21.jpg', alt: 'Student Activity'},
//     {url: 'img/campus/campus22.jpg', alt: 'Student Activity'},
//   ];

//   // Generate slider items
//   const sliderContent = campusImages.map(img => 
//     `<div><img src="${img.url}" alt="${img.alt}" class="img-fluid"></div>`
//   ).join('');

//   // Initialize slider
//   $('.campus-slider').html(sliderContent).slick({
//     dots: true,
//     infinite: true,
//     speed: 500,
//     slidesToShow: 3,
//     slidesToScroll: 1,
//     autoplay: true,
//     autoplaySpeed: 3000,
//     arrows: true,
//     responsive: [
//       {
//         breakpoint: 992,
//         settings: {
//           slidesToShow: 2,
//           slidesToScroll: 1
//         }
//       },
//       {
//         breakpoint: 768,
//         settings: {
//           slidesToShow: 1,
//           slidesToScroll: 1
//         }
//       }
//     ]
//   });
// });


$(document).ready(function(){
  // Array of image URLs with placeholder
  const campusImages = [
    // First 4 images load immediately
    {url: 'img/campus/campus1.jpg', alt: 'Student Activity', priority: true},
    {url: 'img/campus/campus2.jpg', alt: 'Student Activity', priority: true},
    {url: 'img/campus/campus3.jpg', alt: 'Student Activity', priority: true},
    {url: 'img/campus/campus4.jpg', alt: 'Student Activity', priority: true},
    // Rest of the images load later
    {url: 'img/campus/campus5.jpg', alt: 'Student Activity', priority: false},
    {url: 'img/campus/campus6.jpg', alt: 'Student Activity', priority: false},
    {url: 'img/campus/campus7.jpg', alt: 'Student Activity', priority: false},
    {url: 'img/campus/campus8.jpg', alt: 'Student Activity', priority: false},
    {url: 'img/campus/campus9.jpg', alt: 'Student Activity', priority: false},
    {url: 'img/campus/campus10.jpg', alt: 'Student Activity', priority: false},
    {url: 'img/campus/campus11.jpg', alt: 'Student Activity', priority: false},
    // {url: 'img/campus/campus12.jpg', alt: 'Student Activity', priority: false},
    // {url: 'img/campus/campus13.jpg', alt: 'Student Activity', priority: false},
    {url: 'img/campus/campus14.jpg', alt: 'Student Activity', priority: false},
    {url: 'img/campus/campus15.jpg', alt: 'Student Activity', priority: false},
    {url: 'img/campus/campus16.jpg', alt: 'Student Activity', priority: false},
  //   {url: 'img/campus/campus17.jpg', alt: 'Student Activity', priority: false},
  //   {url: 'img/campus/campus18.jpg', alt: 'Student Activity', priority: false},
  //   {url: 'img/campus/campus19.jpg', alt: 'Student Activity', priority: false},
  //   {url: 'img/campus/campus20.jpg', alt: 'Student Activity', priority: false},
  //   {url: 'img/campus/campus21.jpg', alt: 'Student Activity', priority: false},
  //   {url: 'img/campus/campus22.jpg', alt: 'Student Activity', priority: false},
  ];

  // Function to create image element with lazy loading
  function createImageElement(img) {
    const imgWrapper = document.createElement('div');
    imgWrapper.className = 'slider-image-wrapper';
    imgWrapper.innerHTML = `
      <div class="aspect-ratio-box">
        <img 
          src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1 1'%3E%3C/svg%3E" 
          data-src="${img.url}" 
          alt="${img.alt}"
          loading="lazy"
          class="img-fluid lazy"
        >
        <div class="skeleton-box"></div>
      </div>
    `;
    return imgWrapper;
  }

  // Initialize slider with first 4 images
  const slider = $('.campus-slider');
  const priorityImages = campusImages.filter(img => img.priority);
  
  // Add initial images
  priorityImages.forEach(img => {
    slider.append(createImageElement(img));
  });

  // Initialize slider
  const isMobile = window.innerWidth <= 768;
  
  slider.slick({
    dots: true,
    infinite: true,
    speed: 500,
    slidesToShow: 3,
    slidesToScroll: 1,
    autoplay: true,
    autoplaySpeed: 3000,
    arrows: !isMobile, // Hide arrows on mobile
    responsive: [
      {
        breakpoint: 992,
        settings: {
          slidesToShow: 2,
          slidesToScroll: 1
        }
      },
      {
        breakpoint: 768,
        settings: {
          slidesToShow: 1,
          slidesToScroll: 1
        }
      }
    ]
  });

  // Handle window resize to update arrows visibility
  let resizeTimer;
  $(window).on('resize', function() {
    clearTimeout(resizeTimer);
    resizeTimer = setTimeout(function() {
      const isNowMobile = window.innerWidth <= 768;
      $('.slick-arrow').toggle(!isNowMobile);
    }, 250);
  });

  // Lazy load images when they come into view
  const lazyLoad = function() {
    const lazyImages = document.querySelectorAll('.lazy');
    
    const imageObserver = new IntersectionObserver((entries, observer) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          const img = entry.target;
          img.src = img.dataset.src;
          img.classList.remove('lazy');
          img.onload = () => {
            img.parentElement.classList.add('loaded');
          };
          observer.unobserve(img);
        }
      });
    });

    lazyImages.forEach(img => {
      imageObserver.observe(img);
    });
  };

  // Load remaining images after page load
  window.addEventListener('load', function() {
    // Lazy load initial images
    lazyLoad();
    
    // Load remaining images after a delay
    setTimeout(() => {
      const remainingImages = campusImages.filter(img => !img.priority);
      remainingImages.forEach(img => {
        const $slide = $('<div>').append(createImageElement(img));
        slider.slick('slickAdd', $slide);
      });
      lazyLoad(); // Lazy load the newly added images
    }, 1000);
  });
});

// Add this CSS to your stylesheet
const css = `
  .slider-image-wrapper {
    position: relative;
    padding: 0 10px;
  }
  
  .aspect-ratio-box {
    position: relative;
    padding-top: 66.66%; /* 3:2 Aspect Ratio */
    overflow: hidden;
    background: #f5f5f5;
  }
  
  .aspect-ratio-box img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: opacity 0.3s ease;
    opacity: 0;
  }
  
  .aspect-ratio-box.loaded img {
    opacity: 1;
  }
  
  .skeleton-box {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 200% 100%;
    animation: loading 1.5s infinite;
  }
  
  .aspect-ratio-box.loaded .skeleton-box {
    display: none;
  }
  
  @keyframes loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
  }
  
  /* Ensure slick slider items have proper height */
  .slick-slide > div {
    height: 100%;
  }
`;

const style = document.createElement('style');
style.type = 'text/css';
style.appendChild(document.createTextNode(css));
document.head.appendChild(style);