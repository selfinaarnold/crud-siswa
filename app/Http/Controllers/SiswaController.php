<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Exports\SiswaExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SiswaController extends Controller
{
    public function exportExcel()
{
    return Excel::download(new SiswaExport, 'data_siswa.xlsx');
}

// Export Data ke PDF
public function exportPdf()
{
    $siswas = Siswa::all();
    $pdf = Pdf::loadView('siswa.pdf', compact('siswas'));
    return $pdf->download('data_siswa.pdf');
}

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $dataSiswa = Siswa::latest()->paginate(10);
        return view('siswa.index', compact('dataSiswa'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('siswa.create');
    }

    /**
     * Store a newly created resource in storage (Menyimpan Data & Foto Baru).
     */
    public function store(Request $request)
    {
        $request->validate([
            'nisn'          => 'required|unique:siswas,nisn',
            'nama'          => 'required',
            'jenis_kelamin' => 'required',
            'kelas'         => 'required',
            'alamat'        => 'required',
            'foto'          => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $data = $request->all();

        // Cek apakah ada file foto yang di-upload
        if ($request->hasFile('foto')) {
            $image = $request->file('foto');
            $image->storeAs('foto_siswa', $image->hashName(), 'public');
            $data['foto'] = $image->hashName();
        }

        Siswa::create($data);

        return redirect()->route('siswa.index')->with('success', 'Data siswa dan foto berhasil ditambahkan!');
    }

    /**
     * Display the specified resource.
     */
    public function show(Siswa $siswa)
    {
        return view('siswa.show', compact('siswa'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Siswa $siswa)
    {
        return view('siswa.edit', compact('siswa'));
    }

    /**
     * Update the specified resource in storage (Memperbarui Data & Foto Lama).
     */
    public function update(Request $request, Siswa $siswa)
    {
        $request->validate([
            'nisn'          => 'required|unique:siswas,nisn,' . $siswa->id,
            'nama'          => 'required',
            'jenis_kelamin' => 'required',
            'kelas'         => 'required',
            'alamat'        => 'required',
            'foto'          => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        $data = $request->all();

        // Cek jika ada foto baru yang di-upload
        if ($request->hasFile('foto')) {
            $image = $request->file('foto');
            $image->storeAs('foto_siswa', $image->hashName(), 'public');

            // Hapus foto lama di storage jika ada
            if ($siswa->foto) {
                Storage::disk('public')->delete('foto_siswa/' . $siswa->foto);
            }

            $data['foto'] = $image->hashName();
        }

        $siswa->update($data);

        return redirect()->route('siswa.index')->with('success', 'Data siswa berhasil diperbarui!');
    }

    /**
     * Remove the specified resource from storage (Menghapus Data & Foto Terkait).
     */
    public function destroy(Siswa $siswa)
    {
        // Hapus file foto dari storage jika ada
        if ($siswa->foto) {
            Storage::disk('public')->delete('foto_siswa/' . $siswa->foto);
        }

        $siswa->delete();

        return redirect()->route('siswa.index')->with('success', 'Data siswa beserta fotonya berhasil dihapus!');
    }
}