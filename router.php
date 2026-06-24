<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>FashionHub - Login</title>
    <link rel="stylesheet" href="assets/app.css" />
  </head>
  <body>
    <div id="navbar"></div>

    <div class="form-wrap">
      <div class="form-card">
        <div class="center" style="margin-bottom:2rem">
          <h1 style="margin:0">Login</h1>
          <p class="muted" style="margin:.5rem 0 0">Welcome back to FashionHub</p>
        </div>

        <form id="loginForm">
          <div style="margin-bottom:1rem">
            <input class="input" type="email" name="email" placeholder="Email" required />
          </div>
          <div style="margin-bottom:1.25rem">
            <input class="input" type="password" name="password" placeholder="Password" required />
          </div>

          <div class="center muted" style="margin-bottom:1rem; font-size:.9rem">
            <strong>Test Accounts:</strong><br />
            admin@admin.com / admin123<br />
            user@user.com / user123
          </div>

          <button class="btn" type="submit" id="btn">Login</button>
        </form>

        <div class="center muted" style="margin-top:1.5rem">
          Don't have an account?
          <a href="register.html" style="color:var(--gold1); font-weight:800; text-decoration:none">Register</a>
        </div>
      </div>
    </div>

    <script type="module">
      import { renderNavbar, setUser } from './assets/ui.js';
      import { authAPI } from './assets/api.js';

      renderNavbar('login.html');

      const form = document.getElementById('loginForm');
      const btn = document.getElementById('btn');

      form.addEventListener('submit', async (e) => {
        e.preventDefault();
        btn.disabled = true;
        btn.textContent = 'Logging in...';
        try {
          const data = Object.fromEntries(new FormData(form).entries());
          const user = await authAPI.login(data);
          setUser(user);
          alert(`Welcome ${user.role === 'admin' ? 'Admin' : 'User'} 👋`);
          window.location.href = user.role === 'admin' ? 'admin.html' : './';
        } catch (err) {
          alert('Login failed: ' + err.message);
        } finally {
          btn.disabled = false;
          btn.textContent = 'Login';
        }
      });
    </script>
  </body>
</html>

