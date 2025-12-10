<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';
require_once __DIR__ . '/../api/UserRepository.php';

requireGuest();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Name is required.';
    }

    if (!$email) {
        $errors['email'] = 'Please provide a valid email address.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }

    if ($passwordConfirm === '') {
        $errors['password_confirm'] = 'Please confirm your password.';
    } elseif ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    if (!$errors && $email !== false) {
        $db = Database::connection();
        $repository = new UserRepository($db);

        if ($repository->emailExists($email)) {
            $errors['email'] = 'This email address is already registered.';
        } else {
            try {
                $user = $repository->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'role' => 'viewer', // Default role
                    'banned' => false,
                ]);

                setFlash('success', 'Account created successfully! You can now sign in.');
                header('Location: /backend/dashboard/login.php');
                exit;
            } catch (\Exception $e) {
                $errors['general'] = 'An error occurred while creating your account. Please try again.';
            }
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Register | RCS Admin</title>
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
        max-width: 480px;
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
      .btn {
        padding: 0.6rem 1.5rem;
        font-weight: 500;
        transition: all 0.3s ease;
      }
      .btn:hover {
        transform: translateY(-1px);
      }
    </style>
  </head>
  <body>
    <div class="auth-card">
      <div class="logo-container">
        <img src="/backend/dashboard/assets/logo.png" alt="RCS Logo" class="img-fluid">
        <h4 class="h4 text-center mb-4" style="color: #1d3557;">RCS Website Admin Dashboard</h4>
      </div>
      <h1 class="h3 mb-3 text-center">Create Account</h1>
      <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>"><?= htmlspecialchars($flash['message']) ?></div>
      <?php endif; ?>
      <?php if (isset($errors['general'])): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
      <?php endif; ?>
      <form method="post" novalidate>
        <div class="mb-3">
          <label for="name" class="form-label">Full Name</label>
          <input
            type="text"
            class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
            id="name"
            name="name"
            value="<?= htmlspecialchars((string)($_POST['name'] ?? '')) ?>"
            required
            autofocus
          />
          <?php if (isset($errors['name'])): ?>
            <div class="invalid-feedback">
              <?= htmlspecialchars($errors['name']) ?>
            </div>
          <?php endif; ?>
        </div>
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
            minlength="6"
          />
          <?php if (isset($errors['password'])): ?>
            <div class="invalid-feedback">
              <?= htmlspecialchars($errors['password']) ?>
            </div>
          <?php endif; ?>
          <div class="form-text">Password must be at least 6 characters long.</div>
        </div>
        <div class="mb-3">
          <label for="password_confirm" class="form-label">Confirm Password</label>
          <input
            type="password"
            class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
            id="password_confirm"
            name="password_confirm"
            required
            minlength="6"
          />
          <?php if (isset($errors['password_confirm'])): ?>
            <div class="invalid-feedback">
              <?= htmlspecialchars($errors['password_confirm']) ?>
            </div>
          <?php endif; ?>
        </div>
        <div class="d-grid mb-3">
          <button type="submit" class="btn" id="registerButton" style="background-color: #ad1d37; color: white;">
            <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
            <span class="button-text">Create Account</span>
          </button>
        </div>
        <div class="text-center">
          <p class="mb-0">
            Already have an account?
            <a href="/backend/dashboard/login.php" class="text-decoration-none">Sign in here</a>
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
        const registerForm = document.querySelector('form');
        const registerButton = document.getElementById('registerButton');
        const spinner = registerButton?.querySelector('.spinner-border');
        const buttonText = registerButton?.querySelector('.button-text');
        
        if (registerForm && registerButton) {
          registerForm.addEventListener('submit', function() {
            // Show loading state
            registerButton.disabled = true;
            spinner.classList.remove('d-none');
            buttonText.textContent = 'Creating Account...';
          });
        }
      });
    </script>
  </body>
</html>

