<?php

namespace App\Http\Controllers\Workdoc;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Workdoc\SuratKeluar;
use App\Models\Workdoc\SuratJenis;
use App\Models\User;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;

class SuratKeluarController extends Controller
{
    public function index()
    {
        return view('workdoc.surat_keluar.index');
    }

    // AJAX: list (DataTables server-side)
    public function list(Request $request)
    {
        if ($request->ajax()) {
            $query = SuratKeluar::select([
                'id','no_surat','instansi','jenis_surat','deskripsi','status','jenis_tujuan','kepada','diajukan_for','created_by','tgl_dibuat','lampiran','tgl_diajukan','tgl_disetujui','disetujui_by','created_at'
            ]);

            return DataTables::of($query)
                ->addColumn('person_info', function($row){
                    $created = '';
                    if ($row->created_by) {
                        $u2 = User::find($row->created_by);
                        $created = $u2 ? $u2->name : $row->created_by;
                    }

                    $tujuan = strtolower(trim($row->jenis_tujuan ?? ''));

                    // determine display name for kepada
                    $kepada = null;
                    if (!empty($row->kepada)) {
                        $kepada = $row->kepada;
                    } elseif ($tujuan === 'internal' && !empty($row->diajukan_for)) {
                        $u = User::find($row->diajukan_for);
                        $kepada = $u ? $u->name : $row->diajukan_for;
                    }

                    $html = '';
                    if ($kepada) {
                        $html .= '<div><strong>Kepada:</strong> '.e($kepada).'</div>';
                    }
                    if ($created) {
                        $html .= '<div><strong>Dibuat:</strong> '.e($created).'</div>';
                    }
                    // Badge moved to No Surat column; omit here
                    return $html ?: '';
                })
                ->addColumn('action', function($row){
                    $group = '<div class="btn-group" role="group">';
                    if ($row->lampiran) {
                        $group .= '<a class="btn btn-sm btn-secondary" href="'.route('workdoc.surat-keluar.download', $row->id).'" target="_blank" rel="noopener">Lampiran</a>';
                    }
                    $status = strtolower(trim($row->status ?? ''));
                    if ($this->bolehUbah($row)) {
                        if (in_array($status, ['draft'])) {
                            $group .= '<button class="btn btn-sm btn-success btn-done" data-id="'.$row->id.'">Selesai</button>';
                        }
                        $group .= '<button class="btn btn-sm btn-info btn-edit" data-id="'.$row->id.'">Edit</button>';
                        $group .= '<button class="btn btn-sm btn-danger btn-delete" data-id="'.$row->id.'">Hapus</button>';
                    }
                    $group .= '</div>';
                    return $group;
                })
                ->rawColumns(['action','person_info'])
                ->make(true);
        }
        return abort(404);
    }

    /** The pembuat or an Admin may change, finish or delete a surat */
    private function bolehUbah(SuratKeluar $surat): bool
    {
        $user = auth()->user();

        return $user && (($surat->created_by && (int) $surat->created_by === (int) $user->id) || $user->hasRole('Admin'));
    }

    /** Form fields of store and update; no_surat is not one of them, the server gives it */
    private function validated(Request $request): array
    {
        return $request->validate([
            'instansi' => 'required|string|max:255',
            'jenis_surat' => 'required|string|max:255',
            'deskripsi' => 'required|string',
            'status' => 'nullable|in:draft,done',
            'jenis_tujuan' => 'nullable|in:internal,external',
            'kepada' => 'nullable|string|max:255',
            'tgl_dibuat' => 'required|date',
            'lampiran' => 'nullable|file|mimes:pdf|max:5120',
        ], [
            'instansi.required' => 'Pilih instansi.',
            'jenis_surat.required' => 'Pilih jenis surat.',
            'deskripsi.required' => 'Perihal harus diisi.',
            'tgl_dibuat.required' => 'Tanggal dibuat harus diisi.',
            'lampiran.mimes' => 'Lampiran harus file PDF.',
            'lampiran.max' => 'Lampiran maksimal 5 MB.',
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        if ($request->hasFile('lampiran')) {
            $path = $request->file('lampiran')->store('workdoc/surat_keluar', 'public');
            $data['lampiran'] = $path;
        }

        // default status to 'draft' when creating
        if (empty($data['status'])) {
            $data['status'] = 'draft';
        }

        // set created_by to currently authenticated user
        if ($request->user()) {
            $data['created_by'] = $request->user()->id;
        }

        // Number and insert together, so two people saving at once never get the same number
        $model = DB::transaction(function () use ($data) {
            $data['no_surat'] = $this->nomorBerikutnya($data['instansi'], $data['jenis_surat'], $data['tgl_dibuat'], true);

            return SuratKeluar::create($data);
        }, 3);

        return response()->json(['success' => true, 'data' => $model]);
    }

    public function show($id)
    {
        $model = SuratKeluar::findOrFail($id);
        return response()->json(['data' => $model]);
    }

    public function update(Request $request, $id)
    {
        $model = SuratKeluar::findOrFail($id);
        abort_unless($this->bolehUbah($model), 403, 'Hanya pembuat surat atau Admin yang dapat mengubahnya.');

        $data = $this->validated($request);

        if ($request->hasFile('lampiran')) {
            // delete old
            if ($model->lampiran) {
                Storage::disk('public')->delete($model->lampiran);
            }
            $path = $request->file('lampiran')->store('workdoc/surat_keluar', 'public');
            $data['lampiran'] = $path;
        }

        // The number stays; only a surat without one gets it now
        DB::transaction(function () use ($model, $data) {
            if (!$model->no_surat) {
                $data['no_surat'] = $this->nomorBerikutnya($data['instansi'], $data['jenis_surat'], $data['tgl_dibuat'], true);
            }
            $model->update($data);
        }, 3);

        return response()->json(['success' => true, 'data' => $model]);
    }

    public function destroy($id)
    {
        $model = SuratKeluar::findOrFail($id);
        abort_unless($this->bolehUbah($model), 403, 'Hanya pembuat surat atau Admin yang dapat menghapusnya.');
        if ($model->lampiran) {
            Storage::disk('public')->delete($model->lampiran);
        }
        $model->delete();
        return response()->json(['success' => true]);
    }

    public function download($id)
    {
        $model = SuratKeluar::findOrFail($id);
        if (!$model->lampiran || !Storage::disk('public')->exists($model->lampiran)) {
            abort(404);
        }
        // Serve PDFs inline so browsers open them in a new tab instead of forcing download
        try {
            $path = Storage::disk('public')->path($model->lampiran);
            $mime = Storage::disk('public')->mimeType($model->lampiran);
        } catch (\Exception $e) {
            return Storage::disk('public')->download($model->lampiran);
        }

        if ($mime === 'application/pdf' && file_exists($path)) {
            return response()->file($path);
        }

        return Storage::disk('public')->download($model->lampiran);
    }

    // Preview of the next no_surat for the form; the real one is given when the surat is saved
    public function generateNumber(Request $request)
    {
        $data = $request->validate([
            'instansi' => 'required|string',
            'jenis_surat' => 'required|string',
            'tgl_dibuat' => 'required|date',
        ]);

        return response()->json(['data' => ['no_surat' => $this->nomorBerikutnya($data['instansi'], $data['jenis_surat'], $data['tgl_dibuat'])]]);
    }

    /**
     * Next no_surat based on singkatan, last number, instansi code, month (Roman) and year.
     * $kunci locks the rows read until the surrounding transaction ends (saving).
     */
    private function nomorBerikutnya(string $instansi, string $jenisNama, string $tgl, bool $kunci = false): string
    {
        $jenis = SuratJenis::where('nama', $jenisNama)->first();
        $singkatan = $jenis && $jenis->singkatan ? strtoupper($jenis->singkatan) : strtoupper(substr($jenisNama, 0, 3));
        // ensure first 3 chars
        $singkatan = substr($singkatan, 0, 3);

        // instansi code mapping
        $instMap = [
            'Belova Skincare' => 'BL-KP',
            'Premiere Belova' => 'BL-UP',
            'BCL' => 'BC-L',
        ];
        $instCode = $instMap[$instansi] ?? strtoupper(str_replace(' ', '-', $instansi));

        $dt = Carbon::parse($tgl);
        $month = (int)$dt->format('m');
        $year = $dt->format('Y');
        $roman = [1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII'][$month];

        // Find max existing sequence for same year + same instansi (numbering grouped by instansi)
        $rows = SuratKeluar::whereYear('tgl_dibuat', $year)
            ->where('instansi', $instansi)
            ->when($kunci, fn ($q) => $q->lockForUpdate())
            ->get(['no_surat']);

        $max = 0;
        foreach ($rows as $r) {
            if (!$r->no_surat) continue;
            $parts = explode('.', $r->no_surat);
            if (count($parts) < 2) continue;
            $afterDot = $parts[1];
            $numStr = explode('/', $afterDot)[0];
            $num = intval($numStr);
            if ($num > $max) $max = $num;
        }

        $next = $max + 1;
        $numFormatted = sprintf('%04d', $next);

        return sprintf('%s.%s/%s/%s/%s', $singkatan, $numFormatted, $instCode, $roman, $year);
    }

    // AJAX: list jenis surat for select options
    public function jenisList()
    {
        $list = SuratJenis::orderBy('nama')->get(['id','nama','singkatan','kode']);
        return response()->json(['data' => $list]);
    }

    // AJAX: list users who have role Ceo
    public function diajukanForList()
    {
        // Updated: return all users for internal tujuan selection
        $users = User::orderBy('name')->get(['id','name']);
        return response()->json(['data' => $users]);
    }

    // Mark surat as 'done' — only the creator or an Admin
    public function done(Request $request, $id)
    {
        $model = SuratKeluar::findOrFail($id);
        if (!$this->bolehUbah($model)) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }
        $status = strtolower(trim($model->status ?? ''));
        if ($status !== 'draft') {
            return response()->json(['success' => false, 'message' => 'Invalid status'], 400);
        }
        $model->status = 'done';
        $model->save();
        return response()->json(['success' => true, 'data' => $model]);
    }
}
