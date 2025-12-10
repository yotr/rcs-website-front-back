<?php

declare(strict_types=1);

$title = $pageTitle ?? 'Dashboard';
$user = currentUser();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?= htmlspecialchars($title) ?> | RCS Admin</title>
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="icon" type="image/png" href="/backend/dashboard/assets/favicon.png">
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
      crossorigin="anonymous"
    />
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
      crossorigin="anonymous"
    ></script>
    <script>
      // Show flash message if it exists
      document.addEventListener('DOMContentLoaded', function() {
        const flashContainer = document.getElementById('flash-container');
        const flashData = <?= json_encode(getFlash()) ?>;
        
        if (flashData) {
          const alertType = flashData.type === 'error' ? 'danger' : flashData.type;
          const alert = document.createElement('div');
          alert.className = `alert alert-${alertType} alert-dismissible fade show`;
          alert.role = 'alert';
          alert.innerHTML = `
            ${flashData.message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          `;
          
          flashContainer.appendChild(alert);
          flashContainer.classList.add('show');
          
          // Auto-hide after 5 seconds
          setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
            
            // Remove the alert after fade out
            alert.addEventListener('closed.bs.alert', () => {
              flashContainer.classList.remove('show');
              setTimeout(() => {
                flashContainer.removeChild(alert);
              }, 300);
            });
          }, 5000);
        }
      });
    </script>
    <style>
      :root {
        --primary-color: #ad1d37;
        --primary-dark: #8a1629;
        --secondary-color: #213467;
        --secondary-light: #2a4480;
        --accent-color: #f8f9fc;
        --text-dark: #212529;
        --text-muted: #6c757d;
        --border-color: #dee2e6;
        --shadow-sm: 0 2px 4px rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
        --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.12);
        --transition-base: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        --transition-fast: all 0.15s ease;
      }

      * {
        transition: var(--transition-fast);
      }

      body {
        background: linear-gradient(135deg, #f8f9fc 0%, #e9ecef 100%);
        min-height: 100vh;
        font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
      }
      
      /* Button Styles */
      .btn-primary {
        background: var(--primary-color);
        border: none;
        transition: var(--transition-base);
        box-shadow: var(--shadow-sm);
      }
      
      .btn-primary:hover, .btn-primary:focus, .btn-primary:active {
        background: var(--primary-dark);
        transform: translateY(-2px);
        box-shadow: var(--shadow-md);
      }
      
      .btn-outline-primary {
        color: var(--secondary-color);
        border-color: var(--secondary-color);
        transition: var(--transition-base);
      }
      
      .btn-outline-primary:hover, .btn-outline-primary:focus, .btn-outline-primary:active {
        background: linear-gradient(135deg, rgba(173, 29, 55, 0.1) 0%, rgba(33, 52, 103, 0.1) 100%);
        color: var(--secondary-color);
        border-color: var(--secondary-color);
        transform: translateY(-1px);
        box-shadow: var(--shadow-sm);
      }
      
      .btn-outline-secondary {
        color: var(--text-muted);
        border-color: var(--border-color);
        transition: var(--transition-base);
      }
      
      .btn-outline-secondary:hover, .btn-outline-secondary:focus, .btn-outline-secondary:active {
        background-color: #f8f9fa;
        color: var(--text-muted);
        border-color: var(--border-color);
        transform: translateY(-1px);
      }

      /* Sidebar Styles */
      .sidebar {
        position: fixed;
        min-width: 220px;
        max-width: 220px;
        background: linear-gradient(180deg, var(--secondary-color) 0%, var(--secondary-light) 100%);
        color: #fff;
        height: 100vh;
        box-shadow: 4px 0 12px rgba(0, 0, 0, 0.1);
        z-index: 1050;
        transition: var(--transition-base);
        overflow-y: auto;
        overflow-x: hidden;
      }

      /* Mobile Sidebar Overlay */
      .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.5);
        z-index: 1040;
        opacity: 0;
        transition: opacity 0.3s ease;
      }

      .sidebar-overlay.show {
        display: block;
        opacity: 1;
      }

      /* Mobile Menu Toggle Button */
      .mobile-menu-toggle {
        display: none;
        position: fixed;
        top: 1rem;
        left: 1rem;
        z-index: 1051;
        background: var(--primary-color);
        color: white;
        border: none;
        border-radius: 8px;
        width: 45px;
        height: 45px;
        font-size: 1.25rem;
        cursor: pointer;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
        transition: all 0.3s ease;
      }

      .mobile-menu-toggle:hover {
        background: var(--primary-dark);
        transform: scale(1.05);
      }

      .mobile-menu-toggle:active {
        transform: scale(0.95);
      }

      .sidebar a {
        color: rgba(255, 255, 255, 0.85);
        text-decoration: none;
        display: block;
        padding: 0.75rem 1.25rem;
        border-radius: 0.5rem;
        transition: var(--transition-base);
        position: relative;
        overflow: hidden;
      }

      .sidebar a::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        height: 100%;
        width: 3px;
        background: var(--primary-color);
        transform: scaleY(0);
        transition: transform 0.3s ease;
      }

      .sidebar a.active::before,
      .sidebar a:hover::before {
        transform: scaleY(1);
      }

      .sidebar a.active,
      .sidebar a:hover {
        background: rgba(255, 255, 255, 0.15);
        color: #fff;
        transform: translateX(4px);
        padding-left: 1.5rem;
      }

      .main-content {
        margin-left: 220px;
        transition: var(--transition-base);
        position: relative;
        z-index: 1;
      }

      main {
        flex: 1;
        padding: 2rem;
        animation: fadeIn 0.5s ease-in;
        position: relative;
        z-index: 1;
      }

      /* Mobile Responsive Styles */
      @media (max-width: 768px) {
        .mobile-menu-toggle {
          display: flex;
          align-items: center;
          justify-content: center;
        }

        .sidebar {
          transform: translateX(-100%);
          box-shadow: none;
        }

        .sidebar.show {
          transform: translateX(0);
          box-shadow: 4px 0 12px rgba(0, 0, 0, 0.2);
        }

        .main-content {
          margin-left: 0;
        }

        main {
          padding: 1rem;
          padding-top: 1rem;
          position: relative;
          z-index: 1;
        }

        .navbar {
          padding: 0.75rem 1rem;
          margin-bottom: 1rem;
          position: relative;
          z-index: 100;
          margin-left: 0;
          width: 100%;
          left: 0;
          right: 0;
        }

        .navbar h1 {
          font-size: 1.1rem;
        }

        /* Ensure navbar stays below sidebar when open */
        .sidebar.show {
          z-index: 1050;
        }

        .sidebar.show ~ .main-content .navbar {
          z-index: 100;
        }

        .page-header h2 {
          font-size: 1.25rem;
        }

        .d-flex.justify-content-between {
          flex-direction: column;
          gap: 1rem;
        }

        .d-flex.justify-content-between.align-items-center {
          align-items: flex-start !important;
        }

        .btn {
          width: 100%;
          margin-bottom: 0.5rem;
        }

        .btn-group {
          flex-direction: column;
          width: 100%;
        }

        .btn-group .btn {
          width: 100%;
          border-radius: 8px !important;
        }

        .data-table-card .table-responsive {
          overflow-x: auto;
          -webkit-overflow-scrolling: touch;
        }

        .data-table-card .table {
          font-size: 0.875rem;
        }

        .data-table-card .table th,
        .data-table-card .table td {
          padding: 0.5rem;
          white-space: nowrap;
        }

        .form-card .card-body {
          padding: 1.5rem;
        }

        .search-card .card-body {
          padding: 1rem;
        }

        .search-card form {
          flex-direction: column;
        }

        .search-card .btn {
          width: 100%;
        }

        .flash-message {
          top: 0.5rem;
          right: 0.5rem;
          left: 0.5rem;
          max-width: 100%;
        }

        .custom-dropdown-toggle {
          padding: 0.5rem;
        }

        .custom-dropdown-toggle .me-2 {
          display: none;
        }

        .stat-card .card-body {
          padding: 1.25rem;
        }

        .stat-number {
          font-size: 2rem;
        }

        .stat-icon {
          width: 48px;
          height: 48px;
          font-size: 1.25rem;
        }

        .row.g-4 {
          --bs-gutter-y: 1rem;
        }

        .col-md-6,
        .col-md-4,
        .col-md-8,
        .col-lg-4,
        .col-lg-8 {
          margin-bottom: 1rem;
        }

        .pagination {
          flex-wrap: wrap;
        }

        .pagination .page-link {
          padding: 0.375rem 0.5rem;
          font-size: 0.875rem;
        }

        .sidebar {
          width: 80%;
          max-width: 280px;
        }

        .sidebar .d-flex.flex-column.align-items-center {
          padding: 1rem 0;
        }

        .sidebar img {
          height: 60px !important;
        }

        .sidebar h4 {
          font-size: 1rem;
        }

        .sidebar a {
          padding: 0.625rem 1rem;
          font-size: 0.9rem;
        }
      }

      @media (max-width: 576px) {
        main {
          padding: 0.75rem;
          padding-top: 4rem;
        }

        .page-header h2 {
          font-size: 1.1rem;
        }

        .form-card .card-body {
          padding: 1rem;
        }

        .stat-number {
          font-size: 1.75rem;
        }

        .data-table-card .table {
          font-size: 0.8rem;
        }

        .data-table-card .table th,
        .data-table-card .table td {
          padding: 0.375rem;
        }

        .btn-sm {
          padding: 0.25rem 0.5rem;
          font-size: 0.75rem;
        }

        .badge {
          font-size: 0.7rem;
          padding: 0.35rem 0.5rem;
        }

        .table-responsive {
          display: block;
          width: 100%;
          overflow-x: auto;
          -webkit-overflow-scrolling: touch;
        }

        .card-footer {
          padding: 0.75rem;
        }

        .card-footer .pagination {
          justify-content: center;
        }
      }

      /* Additional Mobile Improvements */
      @media (max-width: 768px) {
        .d-flex.gap-2 {
          flex-direction: column;
          gap: 0.5rem !important;
        }

        .d-flex.gap-2 .btn {
          width: 100%;
        }

        .text-nowrap {
          white-space: normal !important;
        }

        .img-thumbnail {
          max-width: 100%;
          height: auto;
        }

        .form-actions {
          flex-direction: column;
        }

        .form-actions .btn {
          width: 100%;
        }

        .input-group {
          flex-direction: column;
        }

        .input-group .form-control,
        .input-group .btn {
          border-radius: 8px !important;
          margin-bottom: 0.5rem;
        }

        .alert {
          font-size: 0.875rem;
          padding: 0.75rem;
        }

        .card-title {
          font-size: 1.1rem;
        }

        h5 {
          font-size: 1rem;
        }
      }

      @keyframes fadeIn {
        from {
          opacity: 0;
          transform: translateY(10px);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }

      /* Flash messages */
      .flash-message {
        position: fixed;
        top: 1rem;
        right: 1rem;
        z-index: 1100;
        max-width: 400px;
        opacity: 0;
        transform: translateY(-20px) scale(0.95);
        transition: opacity 0.4s cubic-bezier(0.4, 0, 0.2, 1), 
                    transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
      }

      .flash-message.show {
        opacity: 1;
        transform: translateY(0) scale(1);
      }

      /* Dashboard Card Animations */
      .dashboard-card {
        opacity: 0;
        transform: translateY(20px);
        animation: slideUpFade 0.6s ease-out forwards;
      }

      .dashboard-card:nth-child(1) { animation-delay: 0.1s; }
      .dashboard-card:nth-child(2) { animation-delay: 0.2s; }
      .dashboard-card:nth-child(3) { animation-delay: 0.3s; }
      .dashboard-card:nth-child(4) { animation-delay: 0.4s; }
      .dashboard-card:nth-child(5) { animation-delay: 0.5s; }
      .dashboard-card:nth-child(6) { animation-delay: 0.6s; }
      .dashboard-card:nth-child(7) { animation-delay: 0.7s; }
      .dashboard-card:nth-child(8) { animation-delay: 0.8s; }

      @keyframes slideUpFade {
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }

      /* Navbar Styles */
      .navbar {
        backdrop-filter: blur(10px);
        background: rgba(255, 255, 255, 0.95) !important;
        border: 1px solid rgba(0, 0, 0, 0.05);
        transition: var(--transition-base);
        position: relative;
        z-index: 100;
      }

      .navbar:hover {
        box-shadow: var(--shadow-md);
      }

      /* Custom Dropdown Enhancements */
      .custom-dropdown-menu {
        animation: dropdownFade 0.2s ease-out;
        border: 1px solid rgba(0, 0, 0, 0.05);
      }

      @keyframes dropdownFade {
        from {
          opacity: 0;
          transform: translateY(-10px);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }

      .custom-dropdown-item {
        transition: var(--transition-fast);
      }

      .custom-dropdown-item:hover {
        background-color: #f8f9fa;
        transform: translateX(4px);
        padding-left: 1.75rem;
      }

      /* Professional Table Styles */
      .data-table-card {
        background: #fff;
        border: none;
        border-radius: 12px;
        box-shadow: var(--shadow-md);
        overflow: hidden;
        transition: var(--transition-base);
      }

      .data-table-card:hover {
        box-shadow: var(--shadow-lg);
      }

      .data-table-card .table {
        margin-bottom: 0;
      }

      .data-table-card .table thead th {
        background: linear-gradient(135deg, #f8f9fc 0%, #e9ecef 100%);
        border-bottom: 2px solid var(--border-color);
        color: var(--text-dark);
        font-weight: 600;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 1rem;
        vertical-align: middle;
      }

      .data-table-card .table tbody tr {
        transition: all 0.2s ease;
        border-bottom: 1px solid rgba(0, 0, 0, 0.05);
      }

      .data-table-card .table tbody tr:hover {
        background: linear-gradient(90deg, rgba(173, 29, 55, 0.03) 0%, rgba(33, 52, 103, 0.03) 100%);
        transform: scale(1.01);
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
      }

      .data-table-card .table tbody td {
        padding: 1rem;
        vertical-align: middle;
        color: var(--text-dark);
      }

      .data-table-card .table tbody td img {
        transition: all 0.3s ease;
        border: 2px solid rgba(0, 0, 0, 0.05);
      }

      .data-table-card .table tbody tr:hover td img {
        transform: scale(1.1);
        border-color: var(--primary-color);
        box-shadow: 0 4px 12px rgba(173, 29, 55, 0.2);
      }

      .data-table-card .table code {
        background: rgba(173, 29, 55, 0.1);
        color: var(--primary-color);
        padding: 0.25rem 0.5rem;
        border-radius: 4px;
        font-size: 0.85rem;
      }

      /* Enhanced Badges */
      .data-table-card .badge {
        padding: 0.5rem 0.75rem;
        font-weight: 500;
        font-size: 0.75rem;
        border-radius: 6px;
        transition: var(--transition-fast);
      }

      .data-table-card .table tbody tr:hover .badge {
        transform: scale(1.1);
      }

      /* Action Buttons */
      .data-table-card .btn-sm {
        padding: 0.375rem 0.75rem;
        font-size: 0.8rem;
        border-radius: 6px;
        transition: var(--transition-base);
        font-weight: 500;
      }

      .data-table-card .btn-sm:hover {
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
      }

      /* Search Card */
      .search-card {
        background: linear-gradient(135deg, #fff 0%, #f8f9fc 100%);
        border: 1px solid rgba(0, 0, 0, 0.05);
        border-radius: 12px;
        box-shadow: var(--shadow-sm);
        transition: var(--transition-base);
      }

      .search-card:hover {
        box-shadow: var(--shadow-md);
      }

      .search-card .form-control {
        border-radius: 8px;
        border: 1px solid var(--border-color);
        transition: var(--transition-fast);
      }

      .search-card .form-control:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(173, 29, 55, 0.1);
      }

      /* Pagination */
      .data-table-card .pagination {
        margin: 0;
      }

      .data-table-card .page-link {
        color: var(--secondary-color);
        border: 1px solid var(--border-color);
        padding: 0.5rem 0.75rem;
        margin: 0 0.25rem;
        border-radius: 6px;
        transition: var(--transition-base);
      }

      .data-table-card .page-link:hover {
        background: var(--primary-color);
        color: #fff;
        border-color: var(--primary-color);
        transform: translateY(-2px);
        box-shadow: var(--shadow-sm);
      }

      .data-table-card .page-item.active .page-link {
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        border-color: var(--primary-color);
        color: #fff;
        box-shadow: var(--shadow-sm);
      }

      .data-table-card .card-footer {
        background: linear-gradient(135deg, #f8f9fc 0%, #fff 100%);
        border-top: 1px solid var(--border-color);
        padding: 1.25rem;
      }

      /* Empty State */
      .data-table-card .table tbody td.text-center {
        padding: 3rem 1rem;
        color: var(--text-muted);
      }

      .data-table-card .table tbody td.text-center a {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 500;
        transition: var(--transition-fast);
      }

      .data-table-card .table tbody td.text-center a:hover {
        color: var(--primary-dark);
        text-decoration: underline;
      }

      /* Alert Styles */
      .alert {
        border-radius: 8px;
        border: none;
        box-shadow: var(--shadow-sm);
      }

      /* Page Header */
      .page-header h2 {
        color: var(--text-dark);
        font-weight: 600;
        margin-bottom: 0.25rem;
      }

      .page-header p {
        color: var(--text-muted);
        font-size: 0.9rem;
      }

      /* Professional Form Styles */
      .form-card {
        background: #fff;
        border: none;
        border-radius: 12px;
        box-shadow: var(--shadow-md);
        overflow: hidden;
        transition: var(--transition-base);
      }

      .form-card:hover {
        box-shadow: var(--shadow-lg);
      }

      .form-card .card-body {
        padding: 2rem;
      }

      .form-label {
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
      }

      .form-control,
      .form-select {
        border-radius: 8px;
        border: 1px solid var(--border-color);
        padding: 0.75rem 1rem;
        transition: var(--transition-fast);
        font-size: 0.95rem;
      }

      .form-control:focus,
      .form-select:focus {
        border-color: var(--primary-color);
        box-shadow: 0 0 0 0.2rem rgba(173, 29, 55, 0.15);
        outline: none;
      }

      .form-control.is-invalid,
      .form-select.is-invalid {
        border-color: #dc3545;
      }

      .form-control.is-invalid:focus,
      .form-select.is-invalid:focus {
        box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.15);
      }

      .invalid-feedback {
        font-size: 0.875rem;
        margin-top: 0.25rem;
        color: #dc3545;
      }

      .form-text {
        font-size: 0.85rem;
        color: var(--text-muted);
        margin-top: 0.5rem;
      }

      .form-check-input {
        cursor: pointer;
        transition: var(--transition-fast);
      }

      .form-check-input:checked {
        background-color: var(--primary-color);
        border-color: var(--primary-color);
      }

      .form-check-input:focus {
        box-shadow: 0 0 0 0.2rem rgba(173, 29, 55, 0.15);
      }

      .form-check-label {
        cursor: pointer;
        user-select: none;
      }

      /* File Input Styling */
      .form-control[type="file"] {
        padding: 0.5rem;
        cursor: pointer;
      }

      .form-control[type="file"]:hover {
        border-color: var(--primary-color);
      }

      /* Image Preview Styling */
      .img-thumbnail {
        border-radius: 8px;
        border: 2px solid var(--border-color);
        transition: var(--transition-base);
        box-shadow: var(--shadow-sm);
      }

      .img-thumbnail:hover {
        transform: scale(1.05);
        box-shadow: var(--shadow-md);
        border-color: var(--primary-color);
      }

      /* Progress Bar Styling */
      .progress {
        border-radius: 8px;
        background-color: #e9ecef;
        overflow: hidden;
      }

      .progress-bar {
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        transition: width 0.3s ease;
      }

      /* Input Group Enhancements */
      .input-group .form-control {
        border-right: none;
      }

      .input-group .btn {
        border-left: none;
        transition: var(--transition-base);
      }

      .input-group .btn:hover {
        transform: translateY(-1px);
      }

      /* Textarea Styling */
      textarea.form-control {
        resize: vertical;
        min-height: 120px;
      }

      /* Switch/Toggle Styling */
      .form-switch .form-check-input {
        width: 3rem;
        height: 1.5rem;
        cursor: pointer;
      }

      /* Badge in Forms */
      .form-card .badge {
        padding: 0.5rem 0.75rem;
        font-weight: 500;
        font-size: 0.75rem;
        border-radius: 6px;
      }

      /* Alert Enhancements */
      .form-card .alert {
        border-radius: 8px;
        border: none;
        box-shadow: var(--shadow-sm);
        animation: slideDown 0.3s ease-out;
      }

      @keyframes slideDown {
        from {
          opacity: 0;
          transform: translateY(-10px);
        }
        to {
          opacity: 1;
          transform: translateY(0);
        }
      }

      /* Form Section Headers */
      .form-section {
        border-bottom: 2px solid var(--border-color);
        padding-bottom: 1rem;
        margin-bottom: 1.5rem;
      }

      .form-section:last-child {
        border-bottom: none;
        margin-bottom: 0;
      }

      /* Preview Containers */
      .preview-container {
        background: linear-gradient(135deg, #f8f9fc 0%, #fff 100%);
        border: 1px solid var(--border-color);
        border-radius: 8px;
        padding: 1rem;
        margin-top: 1rem;
        transition: var(--transition-base);
      }

      .preview-container:hover {
        box-shadow: var(--shadow-sm);
      }

      /* Current Item Display */
      .current-item-display {
        background: linear-gradient(135deg, rgba(173, 29, 55, 0.05) 0%, rgba(33, 52, 103, 0.05) 100%);
        border: 1px solid rgba(173, 29, 55, 0.2);
        border-radius: 8px;
        padding: 1rem;
        margin-bottom: 1rem;
      }

      /* Form Actions */
      .form-actions {
        border-top: 1px solid var(--border-color);
        padding-top: 1.5rem;
        margin-top: 2rem;
      }
    </style>
  </head>
  <body>
    <!-- Flash Messages Container -->
    <div id="flash-container" class="flash-message"></div>
    
    <!-- Mobile Menu Toggle -->
    <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle menu">
      <i class="bi bi-list"></i>
    </button>

    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    
    <div class="d-flex">
      <nav class="sidebar d-flex flex-column p-4" id="sidebar">
        <div>
          <div class="d-flex flex-column align-items-center gap-3 mb-4">
            <img src="/backend/dashboard/assets/favicon.png" alt="RCS Logo" style="height: 100px; width: auto;">
            <h4 class="mb-0" style="color: #fff;">RCS Dashboard</h4>
          </div>
          <div class="nav flex-column gap-1">
            <?php if (isset($user['is_staff']) && (bool)$user['is_staff']): ?>
              <!-- Staff/Teacher Menu - Only Dashboard and Profile -->
              <a href="/backend/dashboard/staff/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/staff/index') ? 'active' : '' ?>">Dashboard</a>
              <a href="/backend/dashboard/staff/profile.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/staff/profile') ? 'active' : '' ?>">My Profile</a>
            <?php else: ?>
              <!-- Regular Admin/Editor Menu -->
            <a href="/backend/dashboard/index.php" class="<?= $_SERVER['PHP_SELF'] === '/backend/dashboard/index.php' ? 'active' : '' ?>">Dashboard</a>
            <a href="/backend/dashboard/gallery/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/gallery') ? 'active' : '' ?>">Gallery</a>
            <a href="/backend/dashboard/highlights/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/highlights') ? 'active' : '' ?>">Highlights</a>
            <a href="/backend/dashboard/events/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/events') ? 'active' : '' ?>">Events</a>
            <a href="/backend/dashboard/experiences/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/experiences') ? 'active' : '' ?>">Experiences</a>
            <a href="/backend/dashboard/teachers/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/teachers') ? 'active' : '' ?>">Teachers</a>
            <a href="/backend/dashboard/leadership/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/leadership') ? 'active' : '' ?>">Leadership</a>
            <a href="/backend/dashboard/reception/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/reception') ? 'active' : '' ?>">Reception</a>
            <?php if (canManageUsers()): ?>
            <a href="/backend/dashboard/users/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/users') ? 'active' : '' ?>">Users</a>
            <?php endif; ?>
            <?php if (isAdmin()): ?>
            <a href="/backend/dashboard/logs/index.php" class="<?= str_starts_with($_SERVER['PHP_SELF'], '/backend/dashboard/logs') ? 'active' : '' ?>">Activity Logs</a>
            <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
        <div class="mt-auto pt-3 border-top">
          <a href="/backend/dashboard/logout.php" class="d-block text-danger p-2 rounded text-center" style="background-color: rgba(255, 255, 255, 0.1);">
            Sign out
          </a>
        </div>
      </nav>
      <main class="main-content">
        <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4 rounded" style="overflow: visible !important; position: relative; z-index: 100;">
          <div class="container-fluid" style="overflow: visible !important;">
            <div class="d-flex align-items-center w-100">
              <h1 class="h4 mb-0 fw-bold" style="color: #ad1d37;"><?= htmlspecialchars($title) ?></h1>
            </div>
            <style>
              .custom-dropdown {
                position: relative;
                display: inline-block;
                z-index: 101;
              }
              .custom-dropdown-toggle {
                cursor: pointer;
                display: flex;
                align-items: center;
                text-decoration: none;
                position: relative;
                z-index: 101;
                transition: all 0.3s ease;
                padding: 0.25rem 0.5rem;
                border-radius: 12px;
              }
              .custom-dropdown-toggle:hover {
                background-color: rgba(173, 29, 55, 0.1);
                transform: scale(1.05);
              }
              .custom-dropdown-toggle.active {
                background-color: rgba(173, 29, 55, 0.15);
              }
              .custom-dropdown-menu {
                display: none;
                position: fixed;
                background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
                min-width: 280px;
                box-shadow: 0 10px 40px rgba(0, 0, 0, 0.15), 
                            0 2px 8px rgba(0, 0, 0, 0.1);
                border-radius: 12px;
                z-index: 102;
                padding: 0.75rem 0;
                margin-top: 0.5rem;
                border: 1px solid rgba(173, 29, 55, 0.1);
                opacity: 0;
                transform: translateY(-10px) scale(0.95);
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                pointer-events: none;
              }
              .custom-dropdown-menu.show {
                display: block;
                opacity: 1;
                transform: translateY(0) scale(1);
                pointer-events: all;
              }
              .custom-dropdown-menu-header {
                padding: 1rem 1.25rem;
                background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
                margin: -0.75rem 0 0.5rem 0;
                border-radius: 12px 12px 0 0;
                color: white;
              }
              .custom-dropdown-menu-header .fw-medium {
                color: white;
                font-size: 1rem;
                margin-bottom: 0.25rem;
              }
              .custom-dropdown-menu-header .small {
                color: rgba(255, 255, 255, 0.9);
                font-size: 0.85rem;
              }
              .custom-dropdown-menu-header .badge {
                background-color: rgba(255, 255, 255, 0.25);
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.3);
                font-weight: 500;
                padding: 0.35rem 0.65rem;
                border-radius: 6px;
              }
              .custom-dropdown-item {
                display: flex;
                align-items: center;
                width: 100%;
                padding: 0.75rem 1.25rem;
                clear: both;
                font-weight: 500;
                color: #495057;
                text-align: inherit;
                text-decoration: none;
                white-space: nowrap;
                background-color: transparent;
                border: 0;
                transition: all 0.2s ease;
                position: relative;
              }
              .custom-dropdown-item i {
                width: 20px;
                text-align: center;
                color: var(--primary-color);
                transition: all 0.2s ease;
              }
              .custom-dropdown-item:hover {
                background: linear-gradient(90deg, rgba(173, 29, 55, 0.1) 0%, rgba(173, 29, 55, 0.05) 100%);
                color: var(--primary-color);
                padding-left: 1.5rem;
              }
              .custom-dropdown-item:hover i {
                transform: scale(1.2);
                color: var(--primary-color);
              }
              .custom-dropdown-item:last-child {
                color: #dc3545;
              }
              .custom-dropdown-item:last-child:hover {
                background: linear-gradient(90deg, rgba(220, 53, 69, 0.1) 0%, rgba(220, 53, 69, 0.05) 100%);
                color: #dc3545;
              }
              .custom-dropdown-item:last-child i {
                color: #dc3545;
              }
              .custom-dropdown-divider {
                height: 1px;
                margin: 0.5rem 0;
                overflow: hidden;
                background: linear-gradient(90deg, transparent, rgba(173, 29, 55, 0.2), transparent);
                border: none;
              }
            </style>
            <div class="custom-dropdown">
              <div class="custom-dropdown-toggle">
                <div class="me-2 text-end d-none d-sm-block">
                  <div class="fw-medium text-dark"><?= htmlspecialchars($user['name'] ?? 'User') ?></div>
                  <div class="small text-muted"><?= htmlspecialchars($user['email'] ?? '') ?></div>
                </div>
                <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold" style="width: 40px; height: 40px; font-size: 1.1rem;background-color: #ad1d37;">
                  <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
                </div>
              </div>
              <div class="custom-dropdown-menu">
                <div class="custom-dropdown-menu-header">
                  <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-medium"><?= htmlspecialchars($user['name'] ?? 'User') ?></span>
                    <span class="badge"><?= ucfirst($user['role'] ?? 'user') ?></span>
                  </div>
                  <div class="small"><?= htmlspecialchars($user['email'] ?? '') ?></div>
                </div>
                <div class="custom-dropdown-divider"></div>
                <a class="custom-dropdown-item" href="/backend/dashboard/profile.php">
                  <i class="bi bi-person-circle me-3"></i>
                  <span>Profile</span>
                </a>
                <a class="custom-dropdown-item" href="/backend/dashboard/logout.php">
                  <i class="bi bi-box-arrow-right me-3"></i>
                  <span>Sign out</span>
                </a>
              </div>
            </div>
          </div>
        </nav>
        <?php if ($flash = getFlash()): ?>
          <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
          </div>
        <?php endif; ?>

