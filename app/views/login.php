<div class="auth">
  <div class="auth-hero">
    <div class="auth-logo">🎓</div>
    <h1><?= h(APP_NAME) ?></h1>
    <p>Bite-size chapters, quick checks and a readiness meter that tells you when you're really exam-ready.</p>
    <ul class="auth-points">
      <li>📖 15–30 minute chapters</li>
      <li>✅ End-of-chapter review questions</li>
      <li>🎯 A readiness tracker with an 85% target</li>
    </ul>
  </div>
  <form class="card auth-card" method="post" autocomplete="on">
    <h2>Welcome back</h2>
    <?php if ($error): ?><div class="flash flash-error"><?= h($error) ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label>Username<input name="username" required autofocus autocomplete="username"></label>
    <label>Password<input name="password" type="password" required autocomplete="current-password"></label>
    <button class="btn btn-primary btn-block" type="submit">Sign in</button>
    <p class="muted center">New here? <a href="<?= h(url('register')) ?>">Create an account</a></p>
  </form>
</div>
