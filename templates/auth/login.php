<?php
declare(strict_types=1);

use TaskFlow\Security\Csrf;

$escape = static fn(mixed $value): string =>
    htmlspecialchars(
        (string) $value,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );

$error = $error ?? null;
$email = $email ?? '';
?>
<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1">
    <title>Conectare - TaskFlow</title>
    <link rel="stylesheet" href="/assets/css/mvc.css">
    <style>
        .auth-body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 24px;
            background:
                radial-gradient(circle at 20% 10%,
                    #312e81 0%, transparent 34%),
                #0f172a;
            font-family: 'Segoe UI', Arial, sans-serif;
            color: #f8fafc;
        }

        .auth-container {
            width: 100%;
            max-width: 430px;
        }

        .auth-logo {
            text-align: center;
            font-size: 36px;
            font-weight: 800;
            margin-bottom: 10px;
        }

        .auth-logo span {
            color: #818cf8;
        }

        .auth-subtitle {
            text-align: center;
            color: #94a3b8;
            margin-bottom: 28px;
        }

        .auth-card {
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 18px;
            padding: 30px;
            box-shadow: 0 25px 60px rgba(0,0,0,.3);
        }

        .auth-card h1 {
            font-size: 25px;
            margin: 0 0 8px;
        }

        .auth-card p {
            color: #94a3b8;
            margin-bottom: 25px;
        }

        .auth-field {
            margin-bottom: 18px;
        }

        .auth-field label {
            display: block;
            margin-bottom: 8px;
            font-size: 14px;
        }

        .auth-field input {
            display: block;
            width: 100%;
            background: #0f172a;
            border: 1px solid #475569;
            color: #fff;
            border-radius: 9px;
            padding: 14px;
            outline: none;
        }

        .auth-field input:focus {
            border-color: #818cf8;
        }

        .auth-button {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 9px;
            background: #4f46e5;
            color: #fff;
            font-weight: 700;
            cursor: pointer;
        }

        .auth-button:hover {
            background: #6366f1;
        }

        .auth-error {
            padding: 13px;
            margin-bottom: 20px;
            border: 1px solid #ef4444;
            border-radius: 9px;
            background: #450a0a;
            color: #fecaca;
            font-size: 14px;
        }

        .auth-footer {
            text-align: center;
            color: #94a3b8;
            padding: 22px 0;
            font-size: 13px;
        }
    </style>
</head>
<body class="auth-body">
    <main class="auth-container">
        <div class="auth-logo">
            Task<span>Flow</span>
        </div>

        <div class="auth-subtitle">
            Management de proiecte si pontaj
        </div>

        <section class="auth-card">
            <h1>Conectare</h1>
            <p>Introdu adresa de email si parola contului.</p>

            <?php if (is_string($error) && $error !== ''): ?>
                <div class="auth-error" role="alert">
                    <?= $escape($error) ?>
                </div>
            <?php endif; ?>

            <form method="post" action="/login">
                <?= Csrf::field() ?>

                <div class="auth-field">
                    <label for="email">Adresa de email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="<?= $escape($email) ?>"
                        autocomplete="username"
                        maxlength="254"
                        required
                    >
                </div>

                <div class="auth-field">
                    <label for="password">Parola</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        autocomplete="current-password"
                        required
                    >
                </div>

                <button class="auth-button" type="submit">
                    Conectare
                </button>
            </form>
        </section>

        <div class="auth-footer">
            TaskFlow &copy; <?= date('Y') ?>
            | Vicicu Viorel | IT2501
        </div>
    </main>
</body>
</html>
