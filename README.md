# Royal Canadian School (RCS) - Website

## 🌟 Overview

A comprehensive, responsive website for Royal Canadian School, designed to provide an engaging digital experience for parents, students, and staff. Built on the Kider Preschool Website Template, the site has been customized to reflect RCS's educational excellence and values.

## 🚀 Key Features

### Core Functionality

- **Responsive Design**: Fully optimized for all devices and screen sizes
- **Dynamic Blog System**:
  - Search functionality with real-time filtering
  - Category-based filtering
  - Pagination for better navigation
  - Featured posts with image zoom capability

### User Experience

- **Interactive Elements**:
  - Image zoom with smooth animations
  - Owl Carousel for featured content
  - Smooth scrolling navigation
  - Interactive forms with validation

### Performance

- Optimized assets for fast loading
- Lazy loading for images
- Minified CSS and JavaScript
- SEO-friendly structure

## 🛠️ Technologies Used

### Frontend

- HTML5, CSS3, JavaScript (ES6+)
- Bootstrap 5.2.x
- jQuery 3.6.x
- Owl Carousel 2.3.x
- Font Awesome 6.x
- Animate.css for animations

### Development Tools

- Git for version control
- Visual Studio Code (recommended)
- Browser Developer Tools

## 📁 Project Structure

```
rcs-website/
│
├── backend/              # Backend administration system
│   ├── api/             # REST API endpoints
│   │   ├── events/      # Event API endpoints
│   │   ├── experiences/ # Experience API endpoints
│   │   ├── leadership/  # Leadership API endpoints
│   │   ├── reception/   # Reception API endpoints
│   │   ├── teachers/    # Teacher API endpoints
│   │   ├── auth.php     # Authentication helpers
│   │   ├── Database.php # Database connection
│   │   ├── EventRepository.php
│   │   ├── ExperienceRepository.php
│   │   ├── GalleryRepository.php
│   │   ├── HighlightsRepository.php
│   │   ├── LeadershipRepository.php
│   │   ├── LogRepository.php
│   │   ├── LogService.php
│   │   ├── ReceptionRepository.php
│   │   ├── TeacherRepository.php
│   │   ├── UserRepository.php
│   │   └── *.php        # API endpoint files
│   │
│   ├── dashboard/       # Admin dashboard
│   │   ├── events/      # Event management (create, edit, index)
│   │   ├── experiences/ # Experience management
│   │   ├── gallery/     # Gallery management
│   │   ├── highlights/  # Highlights management
│   │   ├── leadership/  # Leadership management
│   │   ├── logs/        # Activity logs viewer
│   │   ├── reception/   # Reception staff management
│   │   ├── teachers/    # Teacher management
│   │   ├── users/       # User management
│   │   ├── staff/       # Staff dashboard
│   │   ├── includes/    # Shared components (header, footer, auth, flash)
│   │   ├── uploads/     # Uploaded files storage
│   │   ├── assets/      # Dashboard assets (logo, favicon)
│   │   ├── index.php    # Dashboard homepage
│   │   ├── init.php     # Dashboard initialization
│   │   ├── login.php    # Login page
│   │   ├── logout.php   # Logout handler
│   │   ├── register.php # Registration page
│   │   └── profile.php  # User profile page
│   │
│   └── database/        # Database schema and migrations
│       ├── events_table.sql
│       ├── experiences_table.sql
│       ├── gallery_table.sql (via highlights_table.sql)
│       ├── highlights_table.sql
│       ├── leadership_table.sql
│       ├── logs_table.sql
│       ├── reception_table.sql
│       ├── teachers_table.sql
│       ├── users_table.sql
│       └── *_*.sql      # Migration files
│
├── blogs/               # Blog post templates and content
├── css/                 # Compiled CSS files
│   ├── bootstrap.min.css
│   └── style.css
├── data/                # Data files and configurations
│   └── home-data.js
├── files/               # Static files (PDFs, documents, audio)
├── img/                 # Image assets
│   ├── admissions/      # Admissions staff photos
│   ├── blogs/           # Blog post images
│   ├── calendar/        # Calendar related images
│   ├── disciplineBehaviour/ # Discipline process images
│   ├── header/          # Header images
│   ├── icons/           # Icon assets
│   ├── leaders/         # Leadership team photos
│   ├── staff/           # Staff photos
│   ├── students/        # Student life images
│   └── teachers/        # Teacher photos
├── js/                  # JavaScript files
│   ├── blog-data.js
│   ├── calendar-data.js
│   ├── events.js
│   ├── experiences.js
│   ├── gallery.js
│   ├── home.js
│   ├── leadership-profile.js
│   ├── main.js
│   ├── our-campus.js
│   ├── staff.js
│   ├── teacher-profile.js
│   └── translations.js
├── jsons/               # JSON data files
│   └── home.json
├── lib/                 # Third-party libraries
│   ├── animate/         # Animate.css library
│   ├── easing/          # Easing functions
│   ├── owlcarousel/     # Owl Carousel plugin
│   ├── waypoints/       # Waypoints for scroll events
│   └── wow/             # WOW.js animation library
├── scss/                # SCSS source files
│   └── bootstrap/       # Bootstrap SCSS source
├── videos/              # Video assets
│
├── *.html               # Main HTML pages
├── *.sql                # Database dump files
├── README.md            # Project documentation
└── .gitignore           # Git ignore rules
```

### Key Frontend Files:

- `index.html` - Homepage
- `elementary.html` - Elementary school section
- `middle.html` - Middle school section
- `high.html` - High school section
- `admissions.html` - Admissions information
- `blog.html` - Blog listing
- `blog-detail.html` - Individual blog post
- `contact.html` - Contact page
- `staff.html` - Staff page
- `leadership.html` - Leadership page
- `leadership-profile.html` - Leadership profile detail
- `teacher-profile.html` - Teacher profile detail
- `events.html` - Events listing
- `event-detail.html` - Event detail page
- `experiences.html` - Parent experiences/testimonials
- `gallery.html` - Gallery page
- `css/style.css` - Main stylesheet
- `js/main.js` - Main JavaScript file

### Key Backend Files:

- `backend/dashboard/index.php` - Dashboard homepage with stats and activity logs
- `backend/api/Database.php` - Database connection handler
- `backend/api/LogService.php` - Activity logging service
- `backend/dashboard/includes/header.php` - Dashboard header with navigation
- `backend/dashboard/includes/auth.php` - Authentication and authorization helpers
