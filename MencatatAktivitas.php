
<?php

trait MencatatAktivitas
{
    private $riwayatAktivitas = [];

    public function catatAktivitas($aktivitas)
    {
        $tanggal = date('d-m-Y H:i:s');

        $this->riwayatAktivitas[] = $tanggal . " - " . $aktivitas;
    }

    public function tampilkanRiwayatAktivitas()
    {
        return $this->riwayatAktivitas;
    }
}
