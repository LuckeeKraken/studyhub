<div class="auth">
  <div class="auth-hero">
    <div class="auth-logo">🚀</div>
    <h1>Start studying</h1>
    <p>Create a free account to save your progress, streaks and review scores.</p>
    <p class="muted small">No email verification needed. The first account created becomes the administrator.</p>
  </div>
  <form class="card auth-card" method="post" autocomplete="on">
    <h2>Create your account</h2>
    <?php foreach ($errors as $e): ?><div class="flash flash-error"><?= h($e) ?></div><?php endforeach; ?>
    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
    <label>Username<input name="username" required value="<?= h($old['username']) ?>" autocomplete="username" pattern="[A-Za-z0-9_.\-]{3,32}"></label>
    <label>Email<input name="email" type="email" required value="<?= h($old['email']) ?>" autocomplete="email"></label>
    <label>Password <small>(8+ characters)</small><input name="password" type="password" required minlength="8" autocomplete="new-password"></label>
    <label>Confirm password<input name="password2" type="password" required minlength="8" autocomplete="new-password"></label>
    <button class="btn btn-primary btn-block" type="submit">Create account</button>
    <p class="muted center">Already registered? <a href="<?= h(url('login')) ?>">Sign in</a></p>
  </form>
</div>
