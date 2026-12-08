
<?php

class Autentikasi
{
    public function login($username, $password)
    {
        if ($username === 'pemilik' && $password === '12345') {
            $_SESSION['user'] = [
                'id' => 'ADMIN',
                'username' => 'pemilik',
                'nama' => 'Pemilik Kos',
                'role' => 'pemilik'
            ];

            return true;
        }

        foreach ($_SESSION['penyewa'] ?? [] as $p) {
            if (
                $p['username'] === $username &&
                $p['password'] === $password
            ) {
                $_SESSION['user'] = [
                    'id' => $p['id'],
                    'username' => $p['username'],
                    'nama' => $p['nama'],
                    'role' => 'penyewa'
                ];

                return true;
            }
        }

        return false;
    }

    public function cekLogin()
    {
        return isset($_SESSION['user']);
    }

    public function getUser()
    {
        return $_SESSION['user'] ?? null;
    }

    public function logout()
    {
        unset($_SESSION['user']);
    }
}
