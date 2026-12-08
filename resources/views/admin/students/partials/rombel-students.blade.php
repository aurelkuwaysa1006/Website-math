<table class="admin-table">
    <thead><tr><th>Nama</th><th>NIS</th><th>Rayon</th><th>Aksi</th></tr></thead>
    <tbody>
        @forelse ($students as $student)
            <tr>
                <td data-label="Nama"><strong>{{ $student->name }}</strong></td>
                <td data-label="NIS">{{ $student->nis }}</td>
                <td data-label="Rayon">{{ $student->rayon }}</td>
                <td data-label="Aksi"><div class="table-actions">
                    <a class="button button--small button--soft" href="{{ route('admin.siswa.edit', $student) }}">Ubah</a>
                    <form method="POST" action="{{ route('admin.siswa.destroy', $student) }}" data-confirm="Hapus data siswa {{ $student->name }} beserta riwayat rombelnya?">
                        @csrf @method('DELETE')
                        <button class="button button--small button--danger" type="submit">Hapus</button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td class="table-empty" colspan="4">Belum ada siswa di rombel ini.</td></tr>
        @endforelse
    </tbody>
</table>
