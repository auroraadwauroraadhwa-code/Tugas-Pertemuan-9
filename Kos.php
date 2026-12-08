
<?php
require_once __DIR__ . '/MencatatAktivitas.php';

class Kos
{
    use \MencatatAktivitas;

    private $nama_kos;
    private $alamat;
    private $kamar = [];
    private $fasilitas = [];

    public function __construct($nama_kos, $alamat)
    {
        $this->nama_kos = $nama_kos;
        $this->alamat = $alamat;
    }

    public function tambahKamar(\Kamar $kamar)
    {
        $this->kamar[] = $kamar;
        $this->catatAktivitas("Menambahkan kamar");
    }

    public function tambahFasilitas(\Fasilitas $fasilitas)
    {
        $this->fasilitas[] = $fasilitas;
        $this->catatAktivitas("Menambahkan fasilitas");
    }

    public function getNamaKos()
    {
        return $this->nama_kos;
    }

    public function getAlamat()
    {
        return $this->alamat;
    }

    public function getKamar()
    {
        return $this->kamar;
    }

    public function getFasilitas()
    {
        return $this->fasilitas;
    }

    public function jumlahKamar()
    {
        return count($this->kamar);
    }
}
