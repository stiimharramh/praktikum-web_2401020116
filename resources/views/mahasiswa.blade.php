<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mahasiswa</title>
</head>
<body>

    <h1>Data Mahasiswa</h1>

    {{-- Pesan berhasil --}}
    @if (session('berhasil'))
        <p>{{ session('berhasil') }}</p>
    @endif

    {{-- Pesan gagal --}}
    @if (session('gagal'))
        <p>{{ session('gagal') }}</p>
    @endif

    {{-- Pesan validasi --}}
    @if ($errors->any())
        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    {{-- FORM TAMBAH MAHASISWA --}}
    <h2>Tambah Mahasiswa</h2>

    <form action="{{ route('mahasiswa.store') }}" method="POST">
        @csrf

        <p>
            <label for="nim">NIM:</label><br>
            <input
                type="text"
                id="nim"
                name="nim"
                maxlength="20"
                value="{{ old('nim') }}"
                required
            >
        </p>

        <p>
            <label for="nama">Nama:</label><br>
            <input
                type="text"
                id="nama"
                name="nama"
                maxlength="100"
                value="{{ old('nama') }}"
                required
            >
        </p>

        <p>
            <label for="email">Email:</label><br>
            <input
                type="email"
                id="email"
                name="email"
                maxlength="100"
                value="{{ old('email') }}"
                required
            >
        </p>

        <p>
            <label for="usia">Usia:</label><br>
            <input
                type="number"
                id="usia"
                name="usia"
                min="15"
                max="100"
                value="{{ old('usia') }}"
                required
            >
        </p>

        <p>
            <label for="program_studi_id">Program Studi:</label><br>

            <select
                id="program_studi_id"
                name="program_studi_id"
                required
            >
                <option value="">-- Pilih Program Studi --</option>

                @foreach ($daftarProgramStudi as $programStudi)
                    <option
                        value="{{ $programStudi['id'] }}"
                        @selected(old('program_studi_id') == $programStudi['id'])
                    >
                        {{ $programStudi['nama_prodi'] }}
                    </option>
                @endforeach

            </select>
        </p>

        <button type="submit">Tambah Data</button>
    </form>

    <hr>

    {{-- DAFTAR MAHASISWA --}}
    <h2>Daftar Mahasiswa</h2>

    {{-- FORM PENCARIAN DAN FILTER --}}
    <h3>Pencarian dan Filter Mahasiswa</h3>

    <form method="GET" action="{{ route('mahasiswa.index') }}">

        <p>
            <label for="q">Cari NIM, Nama, atau Email:</label><br>

            <input
                type="text"
                id="q"
                name="q"
                value="{{ $kataKunci ?? '' }}"
                placeholder="Masukkan kata kunci"
            >
        </p>

        <p>
            <label for="filter_prodi">Filter Program Studi:</label><br>

            <select
                id="filter_prodi"
                name="program_studi_id"
            >
                <option value="">-- Semua Program Studi --</option>

                @foreach ($daftarProgramStudi as $prodi)
                    <option
                        value="{{ $prodi['id'] }}"
                        @selected(($programStudiId ?? '') == $prodi['id'])
                    >
                        {{ $prodi['nama_prodi'] }}
                    </option>
                @endforeach

            </select>
        </p>

        <button type="submit">Cari</button>

        <a href="{{ route('mahasiswa.index') }}">
            Reset
        </a>

    </form>

    <br>

    {{-- TABEL MAHASISWA --}}
    <table border="1" cellpadding="8" cellspacing="0">

        <thead>
            <tr>
                <th>NIM</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Usia</th>
                <th>Program Studi</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            @forelse ($daftarMahasiswa as $mahasiswa)

                <tr>
                    <td>{{ $mahasiswa['nim'] }}</td>
                    <td>{{ $mahasiswa['nama'] }}</td>
                    <td>{{ $mahasiswa['email'] }}</td>
                    <td>{{ $mahasiswa['usia'] }}</td>
                    <td>{{ $mahasiswa['nama_prodi'] }}</td>

                    {{-- TOMBOL UBAH DAN HAPUS --}}
                    <td>

                        {{-- UBAH --}}
                        <a href="{{ route('mahasiswa.edit', $mahasiswa['id']) }}">
                            Ubah
                        </a>

                        {{-- HAPUS --}}
                        <form
                            action="{{ route('mahasiswa.destroy', $mahasiswa['id']) }}"
                            method="POST"
                            style="display: inline;"
                            onsubmit="return confirm('Yakin ingin menghapus data mahasiswa ini?');"
                        >
                            @csrf
                            @method('DELETE')

                            <button type="submit">
                                Hapus
                            </button>
                        </form>

                    </td>
                </tr>

            @empty

                <tr>
                    <td colspan="6" align="center">
                        Data belum tersedia.
                    </td>
                </tr>

            @endforelse

        </tbody>
    </table>

</body>
</html>