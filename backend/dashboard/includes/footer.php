      </main>
    </div>
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
      crossorigin="anonymous"
    ></script>
    <script>
      // Initialize all dropdowns
      document.addEventListener('DOMContentLoaded', function() {
        var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
        var dropdownList = dropdownElementList.map(function (dropdownToggleEl) {
          return new bootstrap.Dropdown(dropdownToggleEl);
        });

        // Animated counter for dashboard statistics
        function animateCounter(element) {
          const target = parseInt(element.getAttribute('data-count')) || 0;
          const duration = 1500; // 1.5 seconds
          const steps = 60;
          const increment = target / steps;
          let current = 0;
          const timer = setInterval(() => {
            current += increment;
            if (current >= target) {
              element.textContent = target;
              clearInterval(timer);
            } else {
              element.textContent = Math.floor(current);
            }
          }, duration / steps);
        }

        // Initialize counters when page loads
        const statNumbers = document.querySelectorAll('.stat-number[data-count]');
        statNumbers.forEach((stat, index) => {
          setTimeout(() => {
            animateCounter(stat);
          }, index * 100); // Stagger the animations
        });

        // Add intersection observer for scroll animations
        const observerOptions = {
          threshold: 0.1,
          rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
          entries.forEach(entry => {
            if (entry.isIntersecting) {
              entry.target.style.opacity = '1';
              entry.target.style.transform = 'translateY(0)';
            }
          });
        }, observerOptions);

        // Observe all dashboard cards
        document.querySelectorAll('.dashboard-card').forEach(card => {
          observer.observe(card);
        });

        // Enhanced hover effects for cards
        document.querySelectorAll('.stat-card, .quick-actions-card').forEach(card => {
          card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-8px) scale(1.02)';
          });
          
          card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0) scale(1)';
          });
        });

        // Animate table rows on load
        const tableRows = document.querySelectorAll('.data-table-card tbody tr');
        tableRows.forEach((row, index) => {
          row.style.opacity = '0';
          row.style.transform = 'translateY(10px)';
          setTimeout(() => {
            row.style.transition = 'all 0.3s ease';
            row.style.opacity = '1';
            row.style.transform = 'translateY(0)';
          }, index * 50);
        });

        // Animate form cards on load
        const formCards = document.querySelectorAll('.form-card');
        formCards.forEach((card, index) => {
          card.style.opacity = '0';
          card.style.transform = 'translateY(20px)';
          setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
          }, 100);
        });

        // Animate form inputs on focus
        document.querySelectorAll('.form-control, .form-select').forEach(input => {
          input.addEventListener('focus', function() {
            this.style.transform = 'scale(1.02)';
          });
          input.addEventListener('blur', function() {
            this.style.transform = 'scale(1)';
          });
        });

        // Custom dropdown with click functionality
        const customDropdown = document.querySelector('.custom-dropdown');
        const customDropdownToggle = document.querySelector('.custom-dropdown-toggle');
        const customDropdownMenu = document.querySelector('.custom-dropdown-menu');
        
        if (customDropdown && customDropdownToggle && customDropdownMenu) {
          let isOpen = false;

          function positionDropdown() {
            const toggleRect = customDropdownToggle.getBoundingClientRect();
            customDropdownMenu.style.top = (toggleRect.bottom + 8) + 'px';
            customDropdownMenu.style.right = (window.innerWidth - toggleRect.right) + 'px';
          }

          function openDropdown() {
            positionDropdown();
            customDropdownMenu.classList.add('show');
            customDropdownToggle.classList.add('active');
            isOpen = true;
          }

          function closeDropdown() {
            customDropdownMenu.classList.remove('show');
            customDropdownToggle.classList.remove('active');
            isOpen = false;
          }

          function toggleDropdown() {
            if (isOpen) {
              closeDropdown();
            } else {
              openDropdown();
            }
          }

          // Toggle on click
          customDropdownToggle.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            toggleDropdown();
          });

          // Close when clicking outside
          document.addEventListener('click', function(e) {
            if (isOpen && !customDropdown.contains(e.target)) {
              closeDropdown();
            }
          });

          // Close on escape key
          document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && isOpen) {
              closeDropdown();
            }
          });

          // Reposition on scroll/resize when open
          window.addEventListener('scroll', function() {
            if (isOpen) {
              positionDropdown();
            }
          });

          window.addEventListener('resize', function() {
            if (isOpen) {
              positionDropdown();
            }
          });

          // Close when clicking on menu items (optional - you can remove this if you want menu to stay open)
          customDropdownMenu.querySelectorAll('.custom-dropdown-item').forEach(item => {
            item.addEventListener('click', function() {
              // Close dropdown after a short delay to allow navigation
              setTimeout(() => {
                closeDropdown();
              }, 100);
            });
          });
        }

        // Mobile Menu Toggle
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');

        if (mobileMenuToggle && sidebar && sidebarOverlay) {
          function toggleSidebar() {
            sidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
            const icon = mobileMenuToggle.querySelector('i');
            if (icon) {
              if (sidebar.classList.contains('show')) {
                icon.className = 'bi bi-x';
              } else {
                icon.className = 'bi bi-list';
              }
            }
          }

          function closeSidebar() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            const icon = mobileMenuToggle.querySelector('i');
            if (icon) {
              icon.className = 'bi bi-list';
            }
          }

          mobileMenuToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            toggleSidebar();
          });

          sidebarOverlay.addEventListener('click', closeSidebar);

          // Close sidebar when clicking on a link (mobile only)
          if (window.innerWidth <= 768) {
            sidebar.querySelectorAll('a').forEach(link => {
              link.addEventListener('click', function() {
                setTimeout(() => {
                  closeSidebar();
                }, 100);
              });
            });
          }

          // Handle window resize
          let resizeTimer;
          window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(function() {
              if (window.innerWidth > 768) {
                closeSidebar();
              }
            }, 250);
          });
        }
      });
    </script>
  </body>
</html>

