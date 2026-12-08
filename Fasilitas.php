
<?php

class Fasilitas
{
    private $nama_fasilitas;
    private $jenis;
    private $keterangan;

    public function __construct($nama, $jenis, $keterangan)
    {
        $this->nama_fasilitas = $nama;
        $this->jenis = $jenis;
        $this->keterangan = $keterangan;
    }

    public function getNamaFasilitas()
    {
        return $this->nama_fasilitas;
    }

    public function getJenis()
    {
        return $this->jenis;
    }

    public function getKeterangan()
    {
        return $this->keterangan;
    }
}
