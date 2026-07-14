<?php

class AuthController
{
    public function __construct(private User $userModel)
    {
    }

    public function login(array $input): array
    {
        $validation = (new Validator($input))->required('username')->required('password');
        if ($validation->fails()) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => $validation->errors()]];
        }

        $user = $this->userModel->findByUsername($input['username']);

        if (!$user || !$user['is_active'] || !password_verify($input['password'], $user['password_hash'])) {
            return ['status' => 401, 'body' => ['success' => false, 'error' => 'Invalid username or password']];
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];

        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->publicUser($user)]];
    }

    public function logout(): array
    {
        $_SESSION = [];
        session_destroy();

        return ['status' => 200, 'body' => ['success' => true, 'data' => null]];
    }

    public function me(): array
    {
        if (!isset($_SESSION['user_id'])) {
            return ['status' => 401, 'body' => ['success' => false, 'error' => 'Not authenticated']];
        }

        $user = $this->userModel->find($_SESSION['user_id']);

        if (!$user) {
            return ['status' => 401, 'body' => ['success' => false, 'error' => 'Not authenticated']];
        }

        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->publicUser($user)]];
    }

    private function publicUser(array $user): array
    {
        return [
            'id' => $user['id'],
            'username' => $user['username'],
            'full_name' => $user['full_name'],
            'role' => $user['role'],
        ];
    }
}
