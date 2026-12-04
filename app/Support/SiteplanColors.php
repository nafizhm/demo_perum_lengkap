<?php

namespace App\Support;

use App\Models\KavlingPeta;
use Illuminate\Support\Facades\DB;

class SiteplanColors
{
    private array $stages = [];
    private array $sold = [];
    private $palette;
    public readonly object $settings;
    public readonly string $mode;

    public function __construct(?string $mode = null)
    {
        $this->settings = DB::table('siteplan_color_settings')->where('id', 1)->first();
        $this->mode = in_array($mode, ['rinci', 'simple'], true) ? $mode : $this->settings->mode;
        $this->palette = DB::table('progres_list_penjualan')->whereNotNull('stage_key')->orderBy('urutan')->get()->keyBy('stage_key');
        $bookings = DB::table('pengajuan_hold')->where('stt_reg', 1)->get(['id', 'id_kavling']);
        foreach ($bookings as $booking) { $this->stages[$booking->id_kavling] = 'booking'; }
        $bookingUnits = $bookings->pluck('id_kavling', 'id');
        foreach (DB::table('sppr')->whereNotNull('id_booking')->pluck('id_booking') as $id) {
            if (isset($bookingUnits[$id])) { $this->stages[$bookingUnits[$id]] = 'spr'; }
        }
        $customers = DB::table('customer')->where(fn ($query) => $query->where('stt_arsip', 0)->orWhereNull('stt_arsip'))->pluck('id_kavling', 'id');
        foreach ($customers as $unit) { $this->stages[$unit] ??= 'booking'; }
        foreach (['spr' => 'sppr', 'pemberkasan' => 'persyaratan_legal', 'bank' => 'wawancara'] as $stage => $table) {
            $query = DB::table($table);
            if ($stage === 'bank') { $query->where('status', 1); }
            foreach ($query->pluck('id_customer') as $id) {
                if (isset($customers[$id])) { $this->stages[$customers[$id]] = $stage; }
            }
        }
        $sp3k = DB::table('wawancara_sp3k')->join('wawancara', 'wawancara.id', '=', 'wawancara_sp3k.id_wawancara')
            ->where('wawancara_sp3k.status', 1)->pluck('wawancara.id_customer');
        foreach ($sp3k as $id) { if (isset($customers[$id])) { $this->stages[$customers[$id]] = 'sp3k'; } }
        foreach (DB::table('detail_akad')->where('status', 2)->pluck('id_customer') as $id) {
            if (isset($customers[$id])) {
                $this->stages[$customers[$id]] = 'akad';
                $this->sold[$customers[$id]] = true;
            }
        }
        foreach (DB::table('bast')->pluck('id_customer') as $id) {
            if (isset($customers[$id]) && isset($this->sold[$customers[$id]])) { $this->stages[$customers[$id]] = 'bast'; }
        }
    }

    public function stageFor(KavlingPeta $unit): string
    {
        return $this->stages[$unit->id] ?? 'ready';
    }

    public function colorFor(KavlingPeta $unit): string
    {
        if ($this->mode === 'simple') {
            return isset($this->sold[$unit->id]) ? $this->settings->sold_color
                : ($this->stageFor($unit) === 'ready' ? $this->settings->ready_color : $this->settings->process_color);
        }
        return $this->palette[$this->stageFor($unit)]->warna ?? '#ffffff';
    }

    public function labelFor(KavlingPeta $unit): string
    {
        return $this->palette[$this->stageFor($unit)]->status_progres ?? 'Ready';
    }

    public function legend()
    {
        return $this->mode === 'simple' ? collect([
            (object) ['status_progres' => 'Ready', 'warna' => $this->settings->ready_color],
            (object) ['status_progres' => 'Proses', 'warna' => $this->settings->process_color],
            (object) ['status_progres' => 'Sold', 'warna' => $this->settings->sold_color],
        ]) : $this->palette->values();
    }
}
