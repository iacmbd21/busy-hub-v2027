<?php
namespace App\Core;

class Controller
{
    protected function view(string $name, array $data = []): void
    {
        echo View::render($name, $data);
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    protected function requireLogin(): array
    {
        $user = Auth::user();
        if (!$user) {
            flash('error', 'Please log in to continue.');
            $this->redirect('/login');
        }
        return $user;
    }

    protected function requireRole(array $roles): array
    {
        $user = $this->requireLogin();
        if (!in_array($user['user_type'], $roles, true)) {
            http_response_code(403);
            exit('403 — You do not have permission to access this page.');
        }
        return $user;
    }
}
