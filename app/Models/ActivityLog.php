<?php

namespace App\Models;

use App\Enums\StatusKasus;
use Illuminate\Database\Eloquent\Model;

/**
 * Catatan perubahan yang ditulis otomatis oleh trigger database `trg_laporan_status_activity`
 * setiap kali baris tb_laporan_bk diperbarui. Aplikasi hanya membacanya.
 */
/**
 * Mendefinisikan ActivityLog beserta aturan dan perilakunya.
 */
class ActivityLog extends Model
{
    protected $table = 'tb_activity_log';

    protected $guarded = ['*'];

    /** Status sebelum berubah. */
    public function oldStatus(): ?StatusKasus
    {
        return StatusKasus::tryFrom((string) $this->old_value);
    }

    /** Status sesudah berubah. */
    public function newStatus(): ?StatusKasus
    {
        return StatusKasus::tryFrom((string) $this->new_value);
    }
}
