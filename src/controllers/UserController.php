<?php

class UserController
{
    public function __construct(private User $model)
    {
    }

    public function index(): array
    {
        return ['status' => 200, 'body' => ['success' => true, 'data' => $this->model->findAll()]];
    }

    public function show(int $id): array
    {
        $row = $this->model->find($id);

        if (!$row) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'User not found']];
        }

        unset($row['password_hash']);

        return ['status' => 200, 'body' => ['success' => true, 'data' => $row]];
    }

    public function store(array $input): array
    {
        $validation = (new Validator($input))
            ->required('username')->maxLength('username', 50)
            ->required('full_name')->maxLength('full_name', 255)
            ->maxLength('email', 255)
            ->required('role')->in('role', ['admin', 'technical_support', 'auditor', 'visitor'])
            ->required('password');

        if ($validation->fails()) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => $validation->errors()]];
        }

        if (mb_strlen((string) $input['password']) < 8) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => ['password' => ['password must be at least 8 characters']]]];
        }

        if ($this->model->usernameExists($input['username'])) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => ['username' => ['username already exists']]]];
        }

        $id = $this->model->create($input);

        $result = $this->show($id);
        $result['status'] = 201;

        return $result;
    }

    public function update(int $id, array $input): array
    {
        if (!$this->model->find($id)) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'User not found']];
        }

        $validation = (new Validator($input))
            ->required('full_name')->maxLength('full_name', 255)
            ->maxLength('email', 255)
            ->required('role')->in('role', ['admin', 'technical_support', 'auditor', 'visitor']);

        if ($validation->fails()) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => $validation->errors()]];
        }

        if (!empty($input['password']) && mb_strlen((string) $input['password']) < 8) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => ['password' => ['password must be at least 8 characters']]]];
        }

        $this->model->update($id, $input);

        $result = $this->show($id);
        $result['status'] = 200;

        return $result;
    }

    public function destroy(int $id): array
    {
        if (!$this->model->find($id)) {
            return ['status' => 404, 'body' => ['success' => false, 'error' => 'User not found']];
        }

        if ($id === ($_SESSION['user_id'] ?? null)) {
            return ['status' => 400, 'body' => ['success' => false, 'error' => 'Cannot deactivate your own account']];
        }

        $this->model->deactivate($id);

        $result = $this->show($id);
        $result['status'] = 200;

        return $result;
    }
}
