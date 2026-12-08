
<?php

class AuthorizationAccess
{
    public function cekAksesPemilik()
    {
        return isset($_SESSION['user']) &&
            $_SESSION['user']['role'] === 'pemilik';
    }

    public function cekAksesPenyewa()
    {
        return isset($_SESSION['user']) &&
            $_SESSION['user']['role'] === 'penyewa';
    }

    public function bolehKelolaData()
    {
        return $this->cekAksesPemilik();
    }
}
