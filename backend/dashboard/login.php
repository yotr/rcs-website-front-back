<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

requireGuest();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $password = (string)($_POST['password'] ?? '');

    if (!$email) {
        $errors['email'] = 'Please provide a valid email address.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (!$errors && $email !== false) {
        if (attemptLogin($email, $password)) {
            setFlash('success', 'You have signed in successfully.');
            $user = currentUser();
            // Redirect staff/teacher users to staff dashboard
            if (isset($user['is_staff']) && (bool)$user['is_staff']) {
                header('Location: /backend/dashboard/staff/index.php');
            } else {
                header('Location: /backend/dashboard/index.php');
            }
            exit;
        }

        $errors['general'] = 'The provided credentials do not match our records.';
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Sign in | RCS Admin</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
      rel="stylesheet"
      integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
      crossorigin="anonymous"
    />
    <link rel="icon" type="image/png" href="/backend/dashboard/assets/favicon.png">
    <style>
      :root {
        --primary-color: #1d3557;
        --secondary-color: #c44536;
        --accent-color: #457b9d;
        --light-color: #f8f9fa;
      }
      body {
        min-height: 100vh;
        background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 1.5rem;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      }
      .auth-card {
        max-width: 420px;
        width: 100%;
        background: #ffffff;
        border-radius: 12px;
        padding: 2.5rem;
        box-shadow: 0 8px 30px rgba(29, 53, 87, 0.1);
        transition: transform 0.3s ease, box-shadow 0.3s ease;
      }
      .auth-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 12px 40px rgba(29, 53, 87, 0.15);
      }
      .logo-container {
        text-align: center;
        margin-bottom: 1.5rem;
      }
      .logo-container img {
        max-width: 180px;
        height: auto;
        margin-bottom: 1rem;
      }
      .form-control:focus {
        border-color: var(--accent-color);
        box-shadow: 0 0 0 0.25rem rgba(69, 123, 157, 0.25);
      }
      .btn-primary {
        background-color: var(--primary-color);
        border: none;
        padding: 0.6rem 1.5rem;
        font-weight: 500;
        transition: all 0.3s ease;
      }
      .btn-primary:hover {
        background-color: #142b4a;
        transform: translateY(-1px);
      }
      .btn-primary:active {
        transform: translateY(0);
      }
      .btn-primary:disabled {
        background-color: var(--primary-color);
        opacity: 0.8;
      }
      .spinner-border {
        width: 1rem;
        height: 1rem;
        margin-right: 0.5rem;
      }
    </style>
  </head>
  <body>
    <div class="auth-card">
      <div class="logo-container">
        <img src="/backend/dashboard/assets/logo.png" alt="RCS Logo" class="img-fluid">
        <h4 class="h4 text-center mb-4" style="color: var(--primary-color);">RCS Website Admin Dashboard</h4>
      </div>
      <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div>
      <?php endif; ?>
      <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
      <?php endif; ?>
      <form method="post" novalidate>
        <div class="mb-3">
          <label for="email" class="form-label">Email address</label>
          <input
            type="email"
            class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
            id="email"
            name="email"
            value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>"
            required
          />
          <?php if (isset($errors['email'])): ?>
            <div class="invalid-feedback">
              <?= htmlspecialchars($errors['email']) ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="mb-3">
          <label for="password" class="form-label">Password</label>
          <input
            type="password"
            class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
            id="password"
            name="password"
            required
          />
          <?php if (isset($errors['password'])): ?>
            <div class="invalid-feedback">
              <?= htmlspecialchars($errors['password']) ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="d-grid mb-3">
          <button type="submit" class="btn btn-primary" id="loginButton">
            <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            <span class="button-text">Sign in</span>
          </button>
        </div>
        <div class="text-center">
          <p class="mb-0">
            Don't have an account?
            <a href="/backend/dashboard/register.php" class="text-decoration-none">Register here</a>
          </p>
        </div>
      </form>
    </div>
    <script
      src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
      integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz"
      crossorigin="anonymous"
    ></script>
    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const loginForm = document.querySelector('form');
        const loginButton = document.getElementById('loginButton');
        const spinner = loginButton.querySelector('.spinner-border');
        const buttonText = loginButton.querySelector('.button-text');
        
        if (loginForm) {
          loginForm.addEventListener('submit', function() {
            // Show loading state
            loginButton.disabled = true;
            spinner.classList.remove('d-none');
            buttonText.textContent = 'Signing in...';
          });
        }
      });
    </script>
  </body>
</html>

