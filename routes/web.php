
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// READ, SEARCH, FILTER: Menampilkan dan mencari data mahasiswa
Route::get('/mahasiswa', function (Request $request) {

    // Mengambil kata kunci pencarian dan filter dari URL
    $kataKunci = trim((string) $request->query('q', ''));
    $programStudiId = $request->query('program_studi_id', '');

    try {
        $pdo = DB::connection()->getPdo();

        // Query utama untuk menampilkan mahasiswa dan program studi
        $sqlMahasiswa = '
            SELECT
                m.id,
                m.nim,
                m.nama,
                m.email,
                m.usia,
                m.program_studi_id,
                p.nama_prodi
            FROM mahasiswa AS m
            JOIN program_studi AS p
                ON p.id = m.program_studi_id
            WHERE 1 = 1
        ';

        $parameter = [];

        // SEARCH: Pencarian berdasarkan NIM, nama, atau email
        if ($kataKunci !== '') {

            $sqlMahasiswa .= '
                AND (
                    m.nim LIKE :kata_kunci_nim
                    OR m.nama LIKE :kata_kunci_nama
                    OR m.email LIKE :kata_kunci_email
                )
            ';

            $nilaiPencarian = '%' . $kataKunci . '%';

            $parameter['kata_kunci_nim'] = $nilaiPencarian;
            $parameter['kata_kunci_nama'] = $nilaiPencarian;
            $parameter['kata_kunci_email'] = $nilaiPencarian;
        }

        // FILTER: Berdasarkan program studi
        if ($programStudiId !== '') {

            $sqlMahasiswa .= '
                AND m.program_studi_id = :program_studi_id
            ';

            $parameter['program_studi_id'] = (int) $programStudiId;
        }

        // Mengurutkan berdasarkan NIM
        $sqlMahasiswa .= ' ORDER BY m.nim';

        // Menjalankan query menggunakan prepared statement
        $statementMahasiswa = $pdo->prepare($sqlMahasiswa);
        $statementMahasiswa->execute($parameter);

        $daftarMahasiswa = $statementMahasiswa->fetchAll(
            PDO::FETCH_ASSOC
        );

        // Mengambil daftar program studi
        $sqlProgramStudi = '
            SELECT id, nama_prodi
            FROM program_studi
            ORDER BY nama_prodi
        ';

        $statementProgramStudi = $pdo->prepare($sqlProgramStudi);
        $statementProgramStudi->execute();

        $daftarProgramStudi = $statementProgramStudi->fetchAll(
            PDO::FETCH_ASSOC
        );

        // Mengirim data ke halaman Blade
        return view('mahasiswa', compact(
            'daftarMahasiswa',
            'daftarProgramStudi',
            'kataKunci',
            'programStudiId'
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

// EDIT: Menampilkan formulir untuk mengubah data mahasiswa
Route::get('/mahasiswa/{id}/edit', function (int $id) {
    try {
        $pdo = DB::connection()->getPdo();

        // Mengambil data mahasiswa berdasarkan ID
        $sqlMahasiswa = '
            SELECT id, nim, nama, email, usia, program_studi_id
            FROM mahasiswa
            WHERE id = :id
        ';

        $statementMahasiswa = $pdo->prepare($sqlMahasiswa);
        $statementMahasiswa->execute([
            'id' => $id,
        ]);

        $mahasiswa = $statementMahasiswa->fetch(PDO::FETCH_ASSOC);

        // Jika mahasiswa tidak ditemukan
        if (!$mahasiswa) {
            return redirect()
                ->route('mahasiswa.index')
                ->with('gagal', 'Data mahasiswa tidak ditemukan.');
        }

        // Mengambil daftar program studi
        $sqlProgramStudi = '
            SELECT id, nama_prodi
            FROM program_studi
            ORDER BY nama_prodi
        ';

        $statementProgramStudi = $pdo->prepare($sqlProgramStudi);
        $statementProgramStudi->execute();

        $daftarProgramStudi = $statementProgramStudi->fetchAll(
            PDO::FETCH_ASSOC
        );

        return view('mahasiswa-edit', compact(
            'mahasiswa',
            'daftarProgramStudi'
        ));

    } catch (\Throwable $error) {
        report($error);

        return redirect()
            ->route('mahasiswa.index')
            ->with('gagal', 'Data gagal dibuka untuk diubah.');
    }
})->name('mahasiswa.edit');

// UPDATE: Menyimpan perubahan data mahasiswa
Route::put('/mahasiswa/{id}', function (Request $request, int $id) {

    // Validasi data yang dikirim dari formulir Edit
    $data = $request->validate([
        'nim' => 'required|string|max:20',
        'nama' => 'required|string|max:100',
        'email' => 'required|email|max:100',
        'usia' => 'required|integer|min:15|max:100',
        'program_studi_id' => 'required|integer|exists:program_studi,id',
    ], [
        'nim.required' => 'NIM wajib diisi.',
        'nama.required' => 'Nama wajib diisi.',
        'email.required' => 'Email wajib diisi.',
        'email.email' => 'Format email tidak valid.',
        'usia.required' => 'Usia wajib diisi.',
        'usia.integer' => 'Usia harus berupa angka.',
        'program_studi_id.required' => 'Program studi wajib dipilih.',
        'program_studi_id.exists' => 'Program studi tidak ditemukan.',
    ]);

    try {
        $pdo = DB::connection()->getPdo();

        // Memeriksa apakah NIM atau email digunakan mahasiswa lain
        $sqlCek = '
            SELECT COUNT(*)
            FROM mahasiswa
            WHERE (nim = :nim OR email = :email)
                AND id <> :id
        ';

        $statementCek = $pdo->prepare($sqlCek);

        $statementCek->execute([
            'nim' => $data['nim'],
            'email' => $data['email'],
            'id' => $id,
        ]);

        if ((int) $statementCek->fetchColumn() > 0) {
            return back()
                ->withInput()
                ->with('gagal', 'NIM atau email sudah digunakan mahasiswa lain.');
        }

        // Memperbarui data mahasiswa berdasarkan ID
        $sqlUpdate = '
            UPDATE mahasiswa
            SET
                nim = :nim,
                nama = :nama,
                email = :email,
                usia = :usia,
                program_studi_id = :program_studi_id
            WHERE id = :id
        ';

        $statementUpdate = $pdo->prepare($sqlUpdate);

        $statementUpdate->execute([
            'nim' => $data['nim'],
            'nama' => $data['nama'],
            'email' => $data['email'],
            'usia' => $data['usia'],
            'program_studi_id' => $data['program_studi_id'],
            'id' => $id,
        ]);

        return redirect()
            ->route('mahasiswa.index')
            ->with('berhasil', 'Data mahasiswa berhasil diperbarui.');

    } catch (\Throwable $error) {

        report($error);

        return back()
            ->withInput()
            ->with('gagal', 'Data gagal diperbarui. Periksa koneksi dan data.');
    }

})->name('mahasiswa.update');

// DELETE: Menghapus data mahasiswa berdasarkan ID
Route::delete('/mahasiswa/{id}', function (int $id) {

    try {
        $pdo = DB::connection()->getPdo();

        // Query untuk menghapus mahasiswa berdasarkan ID
        $sqlDelete = '
            DELETE FROM mahasiswa
            WHERE id = :id
        ';

        $statementDelete = $pdo->prepare($sqlDelete);

        $statementDelete->execute([
            'id' => $id,
        ]);

        // Memeriksa apakah ada data yang berhasil dihapus
        if ($statementDelete->rowCount() === 0) {
            return redirect()
                ->route('mahasiswa.index')
                ->with('gagal', 'Data mahasiswa tidak ditemukan.');
        }

        return redirect()
            ->route('mahasiswa.index')
            ->with('berhasil', 'Data mahasiswa berhasil dihapus.');

    } catch (\Throwable $error) {

        report($error);

        return redirect()
            ->route('mahasiswa.index')
            ->with('gagal', 'Data gagal dihapus. Periksa relasi atau koneksi.');
    }

})->name('mahasiswa.destroy');