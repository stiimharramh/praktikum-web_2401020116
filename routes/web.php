
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// READ: Menampilkan data mahasiswa dan daftar program studi
Route::get('/mahasiswa', function () {
    try {
        $pdo = DB::connection()->getPdo();

        $sqlMahasiswa = '
            SELECT m.nim, m.nama, m.email, m.usia, p.nama_prodi
            FROM mahasiswa AS m
            JOIN program_studi AS p
                ON p.id = m.program_studi_id
            ORDER BY m.nim
        ';

        $statementMahasiswa = $pdo->prepare($sqlMahasiswa);
        $statementMahasiswa->execute();
        $daftarMahasiswa = $statementMahasiswa->fetchAll(PDO::FETCH_ASSOC);

        $sqlProgramStudi = '
            SELECT id, nama_prodi
            FROM program_studi
            ORDER BY nama_prodi
        ';

        $statementProgramStudi = $pdo->prepare($sqlProgramStudi);
        $statementProgramStudi->execute();
        $daftarProgramStudi = $statementProgramStudi->fetchAll(PDO::FETCH_ASSOC);

        return view('mahasiswa', compact(
            'daftarMahasiswa',
            'daftarProgramStudi'
        ));
    } catch (\Throwable $error) {
        report($error);

        return response(
            'Koneksi atau query basis data gagal. Periksa file .env dan layanan MySQL.',
            500
        );
    }
})->name('mahasiswa.index');

// CREATE: Menyimpan data mahasiswa baru
Route::post('/mahasiswa', function (Request $request) {
    $data = $request->validate([
        'nim' => 'required|string|max:20',
        'nama' => 'required|string|max:100',
        'email' => 'required|email|max:100',
        'usia' => 'required|integer|min:15|max:100',
        'program_studi_id' => 'required|integer',
    ], [
        'nim.required' => 'NIM wajib diisi.',
        'nama.required' => 'Nama wajib diisi.',
        'email.required' => 'Email wajib diisi.',
        'email.email' => 'Format email tidak valid.',
        'usia.required' => 'Usia wajib diisi.',
        'usia.integer' => 'Usia harus berupa angka.',
        'program_studi_id.required' => 'Program studi wajib dipilih.',
    ]);

    try {
        $pdo = DB::connection()->getPdo();

        $sqlCek = '
            SELECT COUNT(*)
            FROM mahasiswa
            WHERE nim = :nim OR email = :email
        ';

        $statementCek = $pdo->prepare($sqlCek);
        $statementCek->execute([
            'nim' => $data['nim'],
            'email' => $data['email'],
        ]);

        if ((int) $statementCek->fetchColumn() > 0) {
            return back()
                ->withInput()
                ->with('gagal', 'NIM atau email sudah digunakan.');
        }

        $sqlInsert = '
            INSERT INTO mahasiswa
                (nim, nama, email, usia, program_studi_id)
            VALUES
                (:nim, :nama, :email, :usia, :program_studi_id)
        ';

        $statementInsert = $pdo->prepare($sqlInsert);
        $statementInsert->execute([
            'nim' => $data['nim'],
            'nama' => $data['nama'],
            'email' => $data['email'],
            'usia' => $data['usia'],
            'program_studi_id' => $data['program_studi_id'],
        ]);

        return redirect()
            ->route('mahasiswa.index')
            ->with('berhasil', 'Data mahasiswa berhasil ditambahkan.');
    } catch (\Throwable $error) {
        report($error);

        return back()
            ->withInput()
            ->with('gagal', 'Data gagal disimpan. Periksa koneksi dan data.');
    }
})->name('mahasiswa.store');
