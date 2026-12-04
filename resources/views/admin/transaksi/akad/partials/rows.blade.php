@forelse ($customers->values() as $customer)
    @php
        $detail = $akadDetails->get($customer->id);
        $fields = ['IPH', 'SHGB', 'SSP', 'BPHTB', 'SIKUMBANG', 'DAFTAR_SIKASEP', 'FOTO_SIKASEP', 'TRILOGI'];
        $completed = collect($fields)->filter(fn ($field) => (bool) $customer->persyaratan?->{$field})->count();
    @endphp
    <tr>
        <td class="text-center">
            <input type="hidden" name="customer[{{ $customer->id }}]" value="0">
            <input type="checkbox" class="row-check" name="customer[{{ $customer->id }}]" value="1"
                @checked($detail !== null) @disabled($detail?->status == 2)>
        </td>
        <td class="text-center">{{ $loop->iteration }}</td>
        <td>
            {{ $customer->nama_lengkap }}
            @if ($detail?->jenis_akad)
                <br><span class="badge badge-primary">{{ $detail->jenis_akad }}</span>
            @endif
        </td>
        <td><strong>{{ $customer->lokasi?->nama_kavling ?? '-' }}</strong><br>{{ $customer->kavling?->kode_kavling ?? '-' }}</td>
        <td class="text-center">
            @include('admin.transaksi.akad.partials.progress', ['percentage' => $completed / count($fields) * 100, 'label' => 'Kelengkapan berkas', 'color' => 'bg-primary'])
        </td>
        <td class="text-center">
            @include('admin.transaksi.akad.partials.progress', ['percentage' => null, 'label' => 'Progres pembangunan', 'color' => 'bg-info'])
        </td>
        <td class="text-center">
            @if ($detail?->status == 1)
                <button class="btn bg-indigo btn-sm hadir-button" type="button"
                    data-id="{{ $detail->id }}" data-url="{{ route('akad.seleksi-customer.get-hadir', $detail->id) }}">
                    <i class="fas fa-user-check mr-1"></i> Hadir
                </button>
            @elseif ($detail?->status == 2)
                <button class="btn btn-success btn-sm" type="button" disabled>
                    <i class="fas fa-check-circle mr-1"></i> Hadir
                </button>
            @endif
        </td>
    </tr>
@empty
    <tr><td colspan="7" class="text-center text-muted">Tidak ada data customer.</td></tr>
@endforelse
