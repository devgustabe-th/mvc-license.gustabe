<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Login - Gustabe License Manager</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>body { background-color: #f0f2f5; height: 100vh; display: flex; align-items: center; justify-content: center; } .login-card { width: 100%; max-width: 400px; padding: 2rem; background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }</style>
</head>
<body>
<div class="login-card">
    <div class="text-center mb-4"><h3 class="fw-bold text-primary">🛡️ Gustabe License</h3></div>
    <?php if (!empty($error)): ?><div class="alert alert-danger text-center small"><?php echo $error; ?></div><?php endif; ?>
    <form method="post">
        <div class="mb-3"><label>Username</label><input type="text" name="username" class="form-control" required autofocus></div>
        <div class="mb-3"><label>Password</label><input type="password" name="password" class="form-control" required></div>
        <button type="submit" class="btn btn-primary w-100">เข้าสู่ระบบ</button>
    </form>
</div>
</body>
</html>