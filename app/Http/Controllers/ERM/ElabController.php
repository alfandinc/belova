<?php

namespace App\Http\Controllers\ERM;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ERM\Helper\PasienHelperController;
use App\Http\Controllers\ERM\Helper\KunjunganHelperController;
use App\Models\ERM\Dokter;
use App\Models\ERM\HasilLis;
use App\Models\ERM\HasilEksternal;
use App\Models\ERM\LabHasil;
use App\Models\ERM\LabKategori;
use App\Models\ERM\LabPaket;
use App\Models\ERM\LabPermintaan;
use App\Models\ERM\Pasien;
use App\Models\ERM\AsesmenPenunjang;
use Illuminate\Http\Request;
use App\Models\ERM\Visitation;
use App\Models\ERM\LabTest;
use App\Models\ERM\MetodeBayar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class ElabController extends Controller
{
    private function calculateVisitationTotalHarga($visitationId): float
    {
        $requests = LabPermintaan::with(['labTest:id,harga', 'labPaket:id,harga_paket'])
            ->where('visitation_id', $visitationId)
            ->get();

        $standaloneTotal = $requests
            ->whereNull('lab_paket_id')
            ->sum(function ($item) {
                return (float) optional($item->labTest)->harga;
            });

        $packageTotal = $requests
            ->whereNotNull('lab_paket_id')
            ->pluck('labPaket')
            ->filter()
            ->unique('id')
            ->sum(function ($paket) {
                return (float) $paket->harga_paket;
            });

        return $standaloneTotal + $packageTotal;
    }

    private function syncPackageBillingForVisitation($visitationId, $packageIds): void
    {
        $packageIds = collect($packageIds)
            ->filter()
            ->map(function ($id) {
                return (int) $id;
            })
            ->unique()
            ->values();

        DB::table('finance_billing')
            ->where('visitation_id', $visitationId)
            ->where('billable_type', LabPaket::class)
            ->when($packageIds->isNotEmpty(), function ($query) use ($packageIds) {
                $query->whereNotIn('billable_id', $packageIds->all());
            }, function ($query) {
                return $query;
            })
            ->delete();

        $pakets = LabPaket::whereIn('id', $packageIds->all())->get();
        foreach ($pakets as $paket) {
            $billing = $paket->billings()
                ->where('visitation_id', $visitationId)
                ->first();

            if ($billing) {
                $billing->update([
                    'jumlah' => $paket->harga_paket,
                    'keterangan' => 'Paket Lab: ' . $paket->nama,
                ]);
                continue;
            }

            $paket->billings()->create([
                'visitation_id' => $visitationId,
                'jumlah' => $paket->harga_paket,
                'keterangan' => 'Paket Lab: ' . $paket->nama,
            ]);
        }
    }

    public function create($visitationId)
    {
        $visitation = Visitation::findOrFail($visitationId);
        
        // Get lab categories with their tests
        $labCategories = LabKategori::with(['labTests' => function($query) {
            $query->orderBy('nama');
        }])->orderBy('nama')->get();

        $labPakets = LabPaket::with(['labTests:erm_lab_test.id,erm_lab_test.nama,erm_lab_test.harga'])
            ->orderBy('nama')
            ->get();
        $labPaketPayload = $labPakets->map(function ($paket) {
            return [
                'id' => $paket->id,
                'nama' => $paket->nama,
                'harga_paket' => $paket->harga_paket,
                'lab_tests' => $paket->labTests->map(function ($test) {
                    return [
                        'id' => $test->id,
                        'nama' => $test->nama,
                        'harga' => $test->harga,
                    ];
                })->values(),
            ];
        })->values();
        
        // Get all lab tests with their kategori for Select2 dropdown
        $labTests = LabTest::with('labKategori')->orderBy('nama')->get();
        
        // Get existing lab requests for this visitation
        $existingLabRequests = LabPermintaan::where('visitation_id', $visitationId)
                                ->get(['lab_test_id', 'lab_paket_id', 'status']);

        // Get existing standalone lab test IDs for pre-checking checkboxes
        $existingLabTestIds = $existingLabRequests->whereNull('lab_paket_id')->pluck('lab_test_id')->toArray();
        $existingLabPaketIds = $existingLabRequests->pluck('lab_paket_id')->filter()->unique()->values()->toArray();
        // Map: lab_test_id => status
        $existingLabTestStatuses = $existingLabRequests->pluck('status', 'lab_test_id')->toArray();
        // Map: lab_test_id => lab_paket_id (null = standalone), to lock what the lab already works on
        $existingLabTestPaket = $existingLabRequests->pluck('lab_paket_id', 'lab_test_id')->toArray();

        // Last earlier visit with lab requests, for "ulangi permintaan sebelumnya"
        $previousLabVisit = Visitation::where('pasien_id', $visitation->pasien_id)
            ->where('id', '!=', $visitation->id)
            ->whereHas('labPermintaan')
            ->orderByDesc('tanggal_visitation')
            ->first(['id', 'tanggal_visitation']);
        $previousLab = null;
        if ($previousLabVisit) {
            $previousRequests = LabPermintaan::where('visitation_id', $previousLabVisit->id)->get(['lab_test_id', 'lab_paket_id']);
            $previousLab = [
                'tanggal' => \Carbon\Carbon::parse($previousLabVisit->tanggal_visitation)->format('d-m-Y'),
                'test_ids' => $previousRequests->whereNull('lab_paket_id')->pluck('lab_test_id')->values(),
                'paket_ids' => $previousRequests->pluck('lab_paket_id')->filter()->unique()->values(),
            ];
        }

        // Counts on the Hasil Lab / Riwayat buttons (their tables only load when the modal opens)
        $pasienVisitIds = Visitation::select('id')->where('pasien_id', $visitation->pasien_id);
        $lisVisitCount = HasilLis::whereIn('visitation_id', $pasienVisitIds)->distinct()->count('visitation_id');
        $hasilLabCount = $lisVisitCount + HasilEksternal::whereIn('visitation_id', $pasienVisitIds)->count();
        $riwayatLabCount = LabPermintaan::whereIn('visitation_id', $pasienVisitIds)->distinct()->count('visitation_id');

        // LIS results of this visit already in (names, lower case, to mark the requested tests)
        $hasilLisNames = HasilLis::where('visitation_id', $visitation->id)->pluck('nama_test')
            ->filter()->map(fn ($n) => mb_strtolower(trim($n)))->unique()->values();

        // Get last assessment with diagnosa kerja for this patient
        $lastAsesmen = \App\Models\ERM\AsesmenPenunjang::whereHas('visitation', function($query) use ($visitation) {
                $query->where('pasien_id', $visitation->pasien_id);
            })
            ->orderBy('created_at', 'desc')
            ->first();

        $pasienData = PasienHelperController::getDataPasien($visitationId);
        $createKunjunganData = KunjunganHelperController::getCreateKunjungan($visitationId);

        return view('erm.elab.create', array_merge([
            'visitation' => $visitation,
            'labCategories' => $labCategories,
            'labPakets' => $labPakets,
            'labPaketPayload' => $labPaketPayload,
            'labTests' => $labTests,
            'existingLabTestIds' => $existingLabTestIds,
            'existingLabPaketIds' => $existingLabPaketIds,
            'existingLabTestStatuses' => $existingLabTestStatuses,
            'existingLabTestPaket' => $existingLabTestPaket,
            'previousLab' => $previousLab,
            'hasilLisNames' => $hasilLisNames,
            'hasilLabCount' => $hasilLabCount,
            'lisVisitCount' => $lisVisitCount,
            'riwayatLabCount' => $riwayatLabCount,
            'pilihHasilLab' => Visitation::tracksHasilLabDitunggu(),
            'canEditLabStatus' => Auth::user() && Auth::user()->hasAnyRole(['Lab', 'Admin']),
            'lastAsesmen' => $lastAsesmen
        ], $pasienData, $createKunjunganData));
    }

    public function getLabPermintaanData($visitationId)
    {
        $query = LabPermintaan::with(['labTest.labKategori', 'dokter'])
                    ->where('visitation_id', $visitationId)
                    ->orderBy('created_at', 'desc');
        
        return DataTables::of($query)
            ->addColumn('checkbox', function($row){
                return '<input type="checkbox" class="permintaan-checkbox" value="'.$row->id.'">';
            })
            ->addColumn('tanggal', function($row) {
                return $row->created_at->format('d-m-Y H:i');
            })
            ->addColumn('nama_pemeriksaan', function($row) {
                return $row->labTest->nama;
            })
            ->addColumn('kategori', function($row) {
                return $row->labTest->labKategori->nama;
            })
            ->addColumn('harga', function($row) {
                return 'Rp ' . number_format($row->labTest->harga, 0, ',', '.');
            })
            ->addColumn('lab_test_id', function($row) {
                return $row->lab_test_id;
            })
            ->addColumn('status_label', function($row) {
                if ($row->status == 'requested') {
                    return '<span class="badge badge-warning text-dark">Diminta</span>';
                } elseif ($row->status == 'processing') {
                    return '<span class="badge badge-info text-white">Diproses</span>';
                } else {
                    return '<span class="badge badge-success text-white">Selesai</span>';
                }
            })
            ->addColumn('action', function($row) {
                $editBtn = '<button class="btn btn-sm btn-info btn-edit-status mr-1" data-id="'.$row->id.'">
                                <i class="fas fa-edit"></i> Edit
                            </button>';
                $deleteBtn = '<button class="btn btn-sm btn-danger btn-delete-permintaan" data-id="'.$row->id.'" data-test-id="'.$row->lab_test_id.'">
                                <i class="fas fa-trash"></i> Batal
                            </button>';
                return $editBtn . $deleteBtn;
            })
            ->rawColumns(['checkbox', 'status_label', 'action'])
            ->make(true);
    }

    public function store(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'lab_test_id' => 'required|exists:erm_lab_test,id',
            'lab_paket_id' => 'nullable|exists:erm_lab_paket,id'
        ]);

        \App\Models\ERM\Visitation::pastikanTidakDibatalkan($request->visitation_id, 'permintaan lab');
        \App\Models\Finance\Invoice::assertNotLocked($request->visitation_id);

        // Check if a lab request already exists for this visitation and lab test
        $existingRequest = LabPermintaan::where('visitation_id', $request->visitation_id)
            ->where('lab_test_id', $request->lab_test_id)
            ->first();
            
        if ($existingRequest) {
            // If it exists, update its status to 'requested' (reactivate it)
            $existingRequest->status = 'requested';
            $existingRequest->lab_paket_id = $request->input('lab_paket_id');
            $existingRequest->save();
            
            // Make sure there's a billing entry
            if (!$request->filled('lab_paket_id') && !$existingRequest->billings()->exists()) {
                $labTest = LabTest::find($request->lab_test_id);
                $billing = new \App\Models\Finance\Billing([
                    'visitation_id' => $request->visitation_id,
                    'jumlah' => $labTest->harga,
                    'keterangan' => 'Lab: ' . $labTest->nama
                ]);
                
                $existingRequest->billings()->save($billing);
            }
            
            $labRequest = $existingRequest;
            $labRequest->load(['labTest.labKategori', 'dokter']);
        } else {
            // Create new lab request if it doesn't exist
            $labRequest = LabPermintaan::create([
                'visitation_id' => $request->visitation_id,
                'lab_test_id' => $request->lab_test_id,
                'lab_paket_id' => $request->input('lab_paket_id'),
                'status' => 'requested',
                'dokter_id' => Auth::id()
            ]);

            $labRequest->load(['labTest.labKategori', 'labPaket', 'dokter']);
            
            // Create billing entry
            if (!$request->filled('lab_paket_id')) {
                $labTest = LabTest::find($request->lab_test_id);
                $billing = new \App\Models\Finance\Billing([
                    'visitation_id' => $request->visitation_id,
                    'jumlah' => $labTest->harga,
                    'keterangan' => 'Lab: ' . $labTest->nama
                ]);
                
                $labRequest->billings()->save($billing);
            }
        }

        if ($request->filled('lab_paket_id')) {
            $labRequest->billings()->delete();
            $this->syncPackageBillingForVisitation($request->visitation_id, [$request->input('lab_paket_id')]);
        }

        // Get updated total price
        $totalHarga = $this->calculateVisitationTotalHarga($request->visitation_id);

        return response()->json([
            'success' => true,
            'message' => 'Permintaan lab berhasil dibuat',
            'data' => $labRequest,
            'totalHarga' => $totalHarga,
            'totalHargaFormatted' => 'Rp ' . number_format($totalHarga, 0, ',', '.')
        ]);
    }
    
    public function destroy($id)
    {
        \App\Models\Finance\Invoice::assertNotLocked(LabPermintaan::whereKey($id)->value('visitation_id'));

        try {
            $permintaan = LabPermintaan::findOrFail($id);
            $visitation_id = $permintaan->visitation_id;
            $packageId = $permintaan->lab_paket_id;

            if ($packageId) {
                $packageRequests = LabPermintaan::where('visitation_id', $visitation_id)
                    ->where('lab_paket_id', $packageId)
                    ->get();

                foreach ($packageRequests as $packageRequest) {
                    $packageRequest->billings()->delete();
                    $packageRequest->delete();
                }

                DB::table('finance_billing')
                    ->where('visitation_id', $visitation_id)
                    ->where('billable_type', LabPaket::class)
                    ->where('billable_id', $packageId)
                    ->delete();
            } else {
                // Delete related billing entries
                $permintaan->billings()->delete();
                
                // Delete the lab request
                $permintaan->delete();
            }
            
            // Get updated total price
            $totalHarga = $this->calculateVisitationTotalHarga($visitation_id);
            
            return response()->json([
                'success' => true,
                'message' => 'Permintaan lab berhasil dibatalkan',
                'totalHarga' => $totalHarga,
                'totalHargaFormatted' => 'Rp ' . number_format($totalHarga, 0, ',', '.')
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan permintaan lab: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:requested,processing,completed',
            'hasil' => 'nullable|string'
        ]);
        
        try {
            $permintaan = LabPermintaan::findOrFail($id);
            $newStatus = $request->status;
            // Apply timestamps for this status transition (explicit so it also works if model events change later)
            $this->applyStatusTimestamps($permintaan, $newStatus);
            $permintaan->status = $newStatus;
            
            if ($request->has('hasil')) {
                $permintaan->hasil = $request->hasil;
            }
            
            $permintaan->save();
            
            return response()->json([
                'success' => true,
                'message' => 'Status permintaan lab berhasil diupdate',
                'timestamps' => [
                    'requested_at' => optional($permintaan->requested_at)->toDateTimeString(),
                    'processed_at' => optional($permintaan->processed_at)->toDateTimeString(),
                    'completed_at' => optional($permintaan->completed_at)->toDateTimeString(),
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengupdate status permintaan lab: ' . $e->getMessage()
            ], 500);
        }
    }
        
    public function getHasilLisData($visitationId)
    {
        // Get patient ID from visitation
        $visitation = Visitation::findOrFail($visitationId);
        $pasienId = $visitation->pasien_id;
        
        // One row per visit of this patient that has LIS results; the test names come in the same query
        $query = Visitation::where('pasien_id', $pasienId)
                ->whereExists(function ($query) {
                    $query->select(DB::raw(1))
                          ->from('erm_hasil_lis')
                          ->whereRaw('erm_hasil_lis.visitation_id = erm_visitations.id');
                })
                ->select('erm_visitations.*')
                ->selectSub(function ($q) {
                    $q->from('erm_hasil_lis')
                      ->selectRaw("GROUP_CONCAT(nama_test ORDER BY nama_test SEPARATOR ', ')")
                      ->whereColumn('erm_hasil_lis.visitation_id', 'erm_visitations.id');
                }, 'pemeriksaan_list')
                ->with(['dokter.user'])
                ->orderBy('tanggal_visitation', 'desc');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('tanggal', function($row) {
                // Use indoDate helper for Indonesian format
                return $this->indoDate($row->tanggal_visitation);
            })
            ->addColumn('pemeriksaan', function($row) {
                return (string) $row->pemeriksaan_list;
            })
            ->addColumn('dokter', function($row) {
                return $row->dokter && $row->dokter->user 
                    ? $row->dokter->user->name 
                    : 'Tidak ada dokter';
            })
            ->addColumn('action', function($row) {
                return '<button type="button" class="btn btn-sm btn-info btn-view-hasil-lis" data-id="'.$row->id.'" title="Lihat Hasil">
                            <i class="fas fa-eye"></i> Lihat
                        </button>
                        <button type="button" class="btn btn-sm btn-primary btn-add-hasil-lis ml-1" data-id="'.$row->id.'" title="Tambah Hasil">
                            <i class="fas fa-plus"></i> Tambah
                        </button>
                        <a href="'.route('erm.elab.hasil-lis.pdf', $row->id).'" class="btn btn-sm btn-danger ml-1 btn-pdf-preview" data-title="Hasil Lab '.e($this->indoDate($row->tanggal_visitation)).'" data-visitation-id="'.e($row->id).'" title="Cetak PDF Hasil Lab" target="_blank">
                            <i class="fas fa-file-pdf"></i> PDF
                        </a>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function getHasilLisDetails($visitationId)
    {
        $hasilLis = HasilLis::where('visitation_id', $visitationId)->get();
        
        return response()->json([
            'data' => $hasilLis
        ]);
    }

    public function getPatientLabHistory($pasienId)
    {
        // First, try to find the patient
        $pasien = Pasien::find($pasienId);
        
        if (!$pasien) {
            return DataTables::of(collect([]))->make(true);
        }
        
        // Get all visitations for this patient
        $visitations = Visitation::where('pasien_id', $pasienId)
                                ->whereExists(function ($query) {
                                    $query->select(DB::raw(1))
                                          ->from('erm_lab_permintaan')
                                          ->whereColumn('erm_lab_permintaan.visitation_id', 'erm_visitations.id');
                                })
                                ->with(['dokter.user'])
                                ->orderBy('tanggal_visitation', 'desc');
        
        return DataTables::of($visitations)
            ->addIndexColumn()
            ->addColumn('tanggal', function($row) {
                return date('d-m-Y', strtotime($row->tanggal_visitation));
            })
            ->addColumn('dokter', function($row) {
                if ($row->dokter && $row->dokter->user) {
                    return $row->dokter->user->name;
                }
                return 'N/A';
            })
            ->addColumn('action', function($row) {
                return '<button type="button" class="btn btn-sm btn-info btn-view-lab-history" data-id="'.$row->id.'">Lihat</button>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function getVisitationLabDetail($visitationId)
    {
        $labPermintaan = LabPermintaan::with(['labTest.labKategori', 'labPaket:id,nama,harga_paket', 'dokter.user'])
                            ->where('visitation_id', $visitationId)
                            ->orderBy('created_at', 'desc')
                            ->get();

        // Transform the data to include formatted display
        $data = $labPermintaan->map(function($item) {
            // Format status for display
            $statusLabel = '';
            if ($item->status == 'requested') {
                $statusLabel = '<span class="badge badge-warning text-dark">Diminta</span>';
            } elseif ($item->status == 'processing') {
                $statusLabel = '<span class="badge badge-info text-white">Diproses</span>';
            } elseif ($item->status == 'completed') {
                $statusLabel = '<span class="badge badge-success text-white">Selesai</span>';
            }

            // Return formatted data
            return [
                'id' => $item->id,
                'tanggal' => $item->created_at->format('d-m-Y H:i'),
                'nama_pemeriksaan' => $item->labTest->nama,
                'paket_lab' => optional($item->labPaket)->nama,
                'kategori' => $item->labTest->labKategori->nama,
                'harga' => $item->labPaket
                    ? 'Paket: Rp ' . number_format($item->labPaket->harga_paket, 0, ',', '.')
                    : 'Rp ' . number_format($item->labTest->harga, 0, ',', '.'),
                'status_label' => $statusLabel,
                'dokter' => $item->dokter->user->name ?? 'N/A'
            ];
        });

        return response()->json([
            'data' => $data
        ]);
    }

    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            // allow requests to be nullable so client can send an empty payload to trigger deletions
            'requests' => 'nullable|array',
            'hasil_lab_ditunggu' => 'nullable|boolean',
            'hasil_lab_semula' => 'nullable|boolean', // the choice when the page was opened
        ]);
        \App\Models\ERM\Visitation::pastikanTidakDibatalkan($request->visitation_id, 'permintaan lab');
        // null = not sent / not chosen: what is saved stays
        $pilihan = $request->filled('hasil_lab_ditunggu') ? $request->boolean('hasil_lab_ditunggu') : null;
        // Not touched on this page: a page opened earlier (e.g. by the lab) must not undo a choice changed since
        if ($pilihan !== null && $request->filled('hasil_lab_semula') && $request->boolean('hasil_lab_semula') === $pilihan
            && Visitation::tracksHasilLabDitunggu() && Visitation::findOrFail($request->visitation_id)->hasil_lab_ditunggu !== null) {
            $pilihan = null;
        }

        if (\App\Models\Finance\Invoice::isLockedForVisitation($request->visitation_id)) {
            // Paid: the list of tests stays as billed, but the lab still moves the status forward
            return $this->updateStatusesOnly($request->visitation_id, $request->requests ?? [], $pilihan);
        }

        $this->pastikanHasilLabDipilih($request->visitation_id, $request->requests ?? [], $pilihan);

        try {
            $visitationId = $request->visitation_id;
            // ensure we have an array to work with even if client didn't send any requests
            $requestsData = $request->requests ?? [];
            
            // Get all lab tests that are checked (included in the request)
            $labTestIds = [];
            $selectedPackageIds = [];
            foreach ($requestsData as $key => $requestData) {
                if (isset($key) && is_numeric($key)) {
                    $labTestIds[] = (int) $key;
                    if (!empty($requestData['lab_paket_id'])) {
                        $selectedPackageIds[] = (int) $requestData['lab_paket_id'];
                    }
                }
            }
            
            // First, handle deletion of any lab tests that were unchecked
            // Get all existing lab requests for this visitation
            $existingRequests = LabPermintaan::where('visitation_id', $visitationId)->get();
            
            // Delete any existing requests that are not in the new request data
            foreach ($existingRequests as $existingRequest) {
                if (!in_array($existingRequest->lab_test_id, $labTestIds)) {
                    if ($existingRequest->lab_paket_id) {
                        $existingRequest->delete();
                    } else {
                        $existingRequest->billings()->delete();
                        $existingRequest->delete();
                    }
                }
            }

            $this->syncPackageBillingForVisitation($visitationId, $selectedPackageIds);

            // Newly added tests, for the notification to the staff
            $addedTests = [];

            // Process each lab test in the request
            foreach ($requestsData as $labTestId => $requestData) {
                if (is_numeric($labTestId)) {
                    // Check if request already exists
                    $existingRequest = LabPermintaan::where('visitation_id', $visitationId)
                                        ->where('lab_test_id', $labTestId)
                                        ->first();
                    $currentRequest = $existingRequest;
                    $labTest = LabTest::find($labTestId);
                    
                    $status = $requestData['status'] ?? 'requested';
                    $labPaketId = !empty($requestData['lab_paket_id']) ? (int) $requestData['lab_paket_id'] : null;
                    
                    if ($existingRequest) {
                        // Update existing request & apply timestamps if status changed
                        if ($existingRequest->status !== $status) {
                            $this->applyStatusTimestamps($existingRequest, $status);
                            $existingRequest->status = $status;
                        }
                        $existingRequest->lab_paket_id = $labPaketId;
                        $existingRequest->save();

                        if ($labPaketId) {
                            $existingRequest->billings()->delete();
                        }
                    } else {
                        // Create new request
                        $labRequest = new LabPermintaan([
                            'visitation_id' => $visitationId,
                            'lab_test_id' => $labTestId,
                            'lab_paket_id' => $labPaketId,
                            'status' => $status,
                            'dokter_id' => Auth::id()
                        ]);
                        // Ensure requested_at is populated explicitly (model event will also do this, but be defensive)
                        $this->applyStatusTimestamps($labRequest, $status);
                        $labRequest->save();
                        $currentRequest = $labRequest;
                        $addedTests[] = ['nama' => optional($labTest)->nama, 'lab_paket_id' => $labPaketId];
                        
                        // Create billing entry for standalone lab tests only
                        if ($labTest && !$labPaketId) {
                            $billing = new \App\Models\Finance\Billing([
                                'visitation_id' => $visitationId,
                                'jumlah' => $labTest->harga,
                                'keterangan' => 'Lab: ' . $labTest->nama
                            ]);
                            $labRequest->billings()->save($billing);
                        }
                    }

                    if (!$labPaketId) {
                        $existingStandaloneBilling = DB::table('finance_billing')
                            ->where('visitation_id', $visitationId)
                            ->where('billable_type', LabPermintaan::class)
                            ->where('billable_id', $currentRequest?->id)
                            ->exists();

                        if (!$existingStandaloneBilling && isset($labTest) && $labTest) {
                            $currentRequest->billings()->create([
                                'visitation_id' => $visitationId,
                                'jumlah' => $labTest->harga,
                                'keterangan' => 'Lab: ' . $labTest->nama,
                            ]);
                        }
                    }
                }
            }

            // Nothing requested any more: no choice left either
            $sebelum = $labTestIds
                ? $this->simpanHasilLabDitunggu($visitationId, $pilihan)
                : $this->simpanHasilLabDitunggu($visitationId, null, true);

            if ($addedTests) {
                $this->notifyLabPermintaan($visitationId, $addedTests, $sebelum);
            } elseif ($pilihan !== null && $labTestIds) {
                $this->notifyHasilLabBerubah($visitationId, $pilihan, $sebelum);
            }

            return response()->json([
                'message' => 'Permintaan lab berhasil disimpan',
                'hasil_lab_ditunggu' => $this->hasilLabDitunggu($visitationId),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Gagal menyimpan permintaan lab: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Save after the invoice is paid: only the status of the tests already requested may change.
     * Adding, removing or moving a test between paket would change the bill, so it stays blocked.
     * Hasil lab ditunggu / tidak is not on the bill, so it may still change.
     */
    private function updateStatusesOnly($visitationId, array $requestsData, ?bool $pilihan = null)
    {
        $existing = LabPermintaan::where('visitation_id', $visitationId)->get()->keyBy('lab_test_id');

        $sameTests = collect(array_keys($requestsData))->map(fn ($id) => (int) $id)->sort()->values()->all()
            === $existing->keys()->map(fn ($id) => (int) $id)->sort()->values()->all();
        $samePaket = $sameTests && $existing->every(function ($permintaan, $testId) use ($requestsData) {
            $paketId = $requestsData[$testId]['lab_paket_id'] ?? null;
            return (int) ($paketId ?: 0) === (int) ($permintaan->lab_paket_id ?: 0);
        });

        if (!$samePaket) {
            throw new \App\Exceptions\InvoiceLockedException();
        }

        if ($pilihan !== null && $existing->isNotEmpty()) {
            $this->notifyHasilLabBerubah($visitationId, $pilihan, $this->simpanHasilLabDitunggu($visitationId, $pilihan));
        }

        if (!(Auth::user() && Auth::user()->hasAnyRole(['Lab', 'Admin']))) {
            return response()->json(['message' => 'Permintaan lab berhasil disimpan', 'hasil_lab_ditunggu' => $this->hasilLabDitunggu($visitationId)]);
        }

        DB::transaction(function () use ($existing, $requestsData) {
            foreach ($existing as $testId => $permintaan) {
                $status = $requestsData[$testId]['status'] ?? $permintaan->status;
                if (!in_array($status, ['requested', 'processing', 'completed'], true) || $permintaan->status === $status) {
                    continue;
                }
                $this->applyStatusTimestamps($permintaan, $status);
                $permintaan->status = $status;
                $permintaan->save();
            }
        });

        return response()->json(['message' => 'Status permintaan lab berhasil disimpan', 'hasil_lab_ditunggu' => $this->hasilLabDitunggu($visitationId)]);
    }

    /**
     * Tell Perawat, Pendaftaran, Farmasi and Lab which lab tests the dokter added. Never fails the save.
     * Tests from a paket are listed once as "Paket <nama>". Kasir too when the hasil is ditunggu, or was until now
     * ($sebelum = the choice before this save).
     */
    private function notifyLabPermintaan($visitationId, array $addedTests, ?bool $sebelum = null, string $title = 'Permintaan Lab Baru'): void
    {
        try {
            $notif = \App\Support\ErmStaffNotifications::class;

            $paketNames = LabPaket::whereIn('id', array_filter(array_column($addedTests, 'lab_paket_id')))->pluck('nama', 'id');
            $items = [];
            foreach ($addedTests as $test) {
                $items[] = $test['lab_paket_id']
                    ? 'Paket ' . ($paketNames[$test['lab_paket_id']] ?? '-')
                    : ($test['nama'] ?: '-');
            }

            $ditunggu = $this->hasilLabDitunggu($visitationId);
            $message = $notif::permintaanMessage($visitationId, $items);
            $kirim = fn (string $baris) => new \App\Notifications\LabPermintaanNotification(
                $message . $baris, optional(Auth::user())->name, $visitationId, $title
            );

            // Kasir gets its own message; once paid there is nothing left to wait for
            $kasirIds = [];
            if (($ditunggu || ($sebelum && $ditunggu === false)) && !\App\Services\ERM\AlurPelayanan::isTransacted((string) $visitationId)) {
                $kasirIds = $notif::sendKasir($kirim($ditunggu
                    ? "\nHasil lab: DITUNGGU, pasien kembali ke dokter setelah hasil keluar. Tunggu konsultasi selesai sebelum memproses pembayaran"
                    : "\nHasil lab: TIDAK JADI DITUNGGU, pembayaran bisa diproses seperti biasa"));
            }

            $notif::send($kirim(match ($ditunggu) {
                true => "\nHasil lab: DITUNGGU, pasien kembali ke dokter setelah hasil keluar",
                false => "\nHasil lab: TIDAK DITUNGGU, konsultasi hasil lewat telemedicine",
                null => '',
            }), ['Lab'], $kasirIds);
        } catch (\Throwable $e) {
            Log::error('Lab permintaan notification failed: ' . $e->getMessage(), ['visitation_id' => $visitationId]);
        }
    }

    /** The saved choice: true = ditunggu, false = tidak ditunggu, null = not chosen. */
    private function hasilLabDitunggu($visitationId): ?bool
    {
        return Visitation::tracksHasilLabDitunggu() ? Visitation::find($visitationId)?->hasil_lab_ditunggu : null;
    }

    /** New tests need the choice "hasil lab ditunggu / tidak". Not for a Lab visit, where a konsultasi may not follow. */
    private function pastikanHasilLabDipilih($visitationId, array $requestsData, ?bool $pilihan): void
    {
        if ($pilihan !== null || !Visitation::tracksHasilLabDitunggu()) {
            return;
        }
        $visitation = Visitation::findOrFail($visitationId);
        if ($visitation->hasil_lab_ditunggu !== null || (int) $visitation->jenis_kunjungan === Visitation::TYPE_LAB) {
            return;
        }

        $sudahAda = LabPermintaan::where('visitation_id', $visitationId)->pluck('lab_test_id')->map(fn ($id) => (int) $id)->all();
        $baru = array_diff(array_map('intval', array_filter(array_keys($requestsData), 'is_numeric')), $sudahAda);
        if ($baru) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'hasil_lab_ditunggu' => 'Pilih dulu apakah hasil lab ditunggu atau tidak ditunggu. Kalau pilihannya tidak terlihat, muat ulang halaman ini.',
            ]);
        }
    }

    /**
     * Save the choice and return the one before it. null changes nothing, unless $kosongkan.
     * Plain query so updated_at is not touched.
     */
    private function simpanHasilLabDitunggu($visitationId, ?bool $pilihan, bool $kosongkan = false): ?bool
    {
        if (!Visitation::tracksHasilLabDitunggu()) {
            return null;
        }

        $sebelum = Visitation::findOrFail($visitationId)->hasil_lab_ditunggu;
        if ($sebelum !== $pilihan && ($pilihan !== null || $kosongkan)) {
            DB::table('erm_visitations')->where('id', $visitationId)->update(['hasil_lab_ditunggu' => $pilihan]);
        }

        return $sebelum;
    }

    /** The choice changed without new tests: tell everyone again, while the lab still works on something. */
    private function notifyHasilLabBerubah($visitationId, bool $pilihan, ?bool $sebelum): void
    {
        if ($pilihan === $sebelum || !Visitation::tracksHasilLabDitunggu()) {
            return;
        }

        $terbuka = LabPermintaan::with('labTest:id,nama')->where('visitation_id', $visitationId)
            ->whereNotIn('status', ['completed', 'cancelled'])->whereNull('cancelled_at')->get()
            ->map(fn ($p) => ['nama' => optional($p->labTest)->nama, 'lab_paket_id' => $p->lab_paket_id])->all();
        if ($terbuka) {
            $this->notifyLabPermintaan($visitationId, $terbuka, $sebelum, 'Perubahan Permintaan Lab');
        }
    }

    /**
     * Apply timestamp fields for a given status transition (idempotent: only sets when empty)
     */
    private function applyStatusTimestamps(LabPermintaan $permintaan, string $status): void
    {
        $now = now();
        if (in_array($status, ['requested']) && !$permintaan->requested_at) {
            $permintaan->requested_at = $now;
        }
        if (in_array($status, ['processing']) && !$permintaan->processed_at) {
            $permintaan->processed_at = $now;
        }
        if (in_array($status, ['completed']) && !$permintaan->completed_at) {
            $permintaan->completed_at = $now;
        }
        if (in_array($status, ['cancelled']) && property_exists($permintaan, 'cancelled_at') && !$permintaan->cancelled_at) {
            // In case cancelled is used later via UI
            $permintaan->cancelled_at = $now;
        }
    }
    
    public function getHasilEksternalData($visitationId)
    {
        // Get patient ID from visitation
        $visitation = Visitation::findOrFail($visitationId);
        $pasienId = $visitation->pasien_id;
        
        // All external lab results of this patient
        $query = HasilEksternal::whereIn('visitation_id', Visitation::select('id')->where('pasien_id', $pasienId))
                ->orderBy('tanggal_pemeriksaan', 'desc');
        
        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('asal_lab', function($row) {
                return $row->asal_lab;
            })
            // New column: Nama Pemeriksaan
            ->addColumn('nama_pemeriksaan', function($row) {
                return $row->nama_pemeriksaan;
            })
            ->addColumn('dokter', function($row) {
                return $row->dokter;
            })
            ->addColumn('tanggal_pemeriksaan', function($row) {
                // Use indoDate helper for Indonesian format
                return $this->indoDate($row->tanggal_pemeriksaan);
            })
            ->addColumn('action', function($row) {
                return '<button type="button" class="btn btn-sm btn-info btn-view-hasil-eksternal" data-id="'.$row->id.'">
                            <i class="fas fa-eye"></i> Lihat Hasil
                        </button>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function getHasilEksternalDetail($id)
    {
        $hasilEksternal = HasilEksternal::findOrFail($id);
        
        // Prepare file URL if exists
        $fileUrl = null;
        if ($hasilEksternal->file_path) {
            $fileUrl = asset('storage/' . $hasilEksternal->file_path);
        }
        
        return response()->json([
            'data' => $hasilEksternal,
            'fileUrl' => $fileUrl
        ]);
    }

    public function storeHasilEksternal(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            'asal_lab' => 'required|string|max:255',
            'nama_pemeriksaan' => 'required|string|max:255',
            'tanggal_pemeriksaan' => 'required|date',
            'dokter' => 'required|string|max:255',
            'catatan' => 'nullable|string',
            'file_hasil' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120', // Max 5MB
        ]);
        
        try {
            // Handle file upload
            $filePath = null;
            if ($request->hasFile('file_hasil')) {
                $file = $request->file('file_hasil');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('hasil_lab_eksternal', $fileName, 'public');
            }
            
            // Create hasil eksternal record
            $hasilEksternal = HasilEksternal::create([
                'visitation_id' => $request->visitation_id,
                'asal_lab' => $request->asal_lab,
                'nama_pemeriksaan' => $request->nama_pemeriksaan,
                'tanggal_pemeriksaan' => $request->tanggal_pemeriksaan,
                'dokter' => $request->dokter,
                'catatan' => $request->catatan,
                'file_path' => $filePath,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Hasil lab eksternal berhasil ditambahkan',
                'data' => $hasilEksternal
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan hasil lab eksternal: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function storeHasilLis(Request $request)
    {
        $request->validate([
            'visitation_id' => 'required|exists:erm_visitations,id',
            // kode_lis is now auto-generated
            'header' => 'nullable|string|max:255',
            'sub_header' => 'nullable|string|max:255',
            'nama_test' => 'required|string|max:255',
            'hasil' => 'nullable|string|max:255',
            'flag' => 'nullable|string|max:255',
            'metode' => 'nullable|string|max:255',
            'nilai_rujukan' => 'nullable|string|max:255',
            'satuan' => 'nullable|string|max:255',
        ]);
        
        try {
            // Generate a unique code for primary key
            $kode = 'LIS-' . uniqid();
            
            // Generate kode_lis if not provided
            $kodeLis = $request->kode_lis ?: 'LISNO-' . date('YmdHis');
            
            $hasilLis = HasilLis::create([
                'kode' => $kode,
                'visitation_id' => $request->visitation_id,
                'kode_lis' => $kodeLis,
                'header' => $request->header,
                'sub_header' => $request->sub_header,
                'nama_test' => $request->nama_test,
                'hasil' => $request->hasil,
                'flag' => $request->flag,
                'metode' => $request->metode,
                'nilai_rujukan' => $request->nilai_rujukan,
                'satuan' => $request->satuan,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Hasil LIS berhasil ditambahkan',
                'data' => $hasilLis
            ]);
        } catch (\Exception $e) {
            // Log the error
            \Illuminate\Support\Facades\Log::error('Error adding LIS result: ' . $e->getMessage());
            \Illuminate\Support\Facades\Log::error($e->getTraceAsString());
            
            return response()->json([
                'success' => false,
                'message' => 'Gagal menambahkan hasil LIS: ' . $e->getMessage(),
            ], 500);
        }
    }
    
    // Helper function for date formatting
    private function indoDate($date) 
    {
        if (!$date) return '-';
        
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $dt = strtotime($date);
        $tgl = date('j', $dt);
        $bln = $bulan[(int)date('n', $dt)];
        $thn = date('Y', $dt);
        return "$tgl $bln $thn";
    }

    // Helper function for age calculation
    private function umurString($tanggal_lahir) 
    {
        $birth = new \DateTime($tanggal_lahir);
        $today = new \DateTime();
        $diff = $today->diff($birth);
        $umur = $diff->y . ' th';
        if ($diff->m > 0) $umur .= ' ' . $diff->m . ' bl';
        if ($diff->d > 0) $umur .= ' ' . $diff->d . ' hr';
        return $umur;
    }
    
    public function generateHasilLisPdf($visitationId)
    {
        try {
            // Get the visitation data with eager loading to avoid N+1 queries
            $visitation = Visitation::with([
                'pasien', 
                'dokter.user', 
                'dokter.spesialisasi'
            ])->findOrFail($visitationId);

            // Get all HasilLis entries for this visitation
            $hasilLis = HasilLis::where('visitation_id', $visitationId)->get();

            // Group data by header and sub_header - This is more efficient as one pass
            $groupedData = [];
            foreach ($hasilLis as $item) {
                // Skip items with empty header
                if (!$item->header) continue;

                if (!isset($groupedData[$item->header])) {
                    $groupedData[$item->header] = [];
                }

                // Default to empty string if sub_header is null
                $subHeader = $item->sub_header ?: '';

                if (!isset($groupedData[$item->header][$subHeader])) {
                    $groupedData[$item->header][$subHeader] = [];
                }

                $groupedData[$item->header][$subHeader][] = $item;
            }

            // Get diagnosa kerja 1-5 from the latest asesmen penunjang for this patient
            $latestPenunjang = \App\Models\ERM\AsesmenPenunjang::whereHas('visitation', function($query) use ($visitation) {
                $query->where('pasien_id', $visitation->pasien_id);
            })
            ->orderBy('created_at', 'desc')
            ->first();
            $diagnosaKerja = [];
            if ($latestPenunjang) {
                for ($i = 1; $i <= 5; $i++) {
                    $val = $latestPenunjang->{'diagnosakerja_' . $i} ?? null;
                    if ($val) $diagnosaKerja[] = $val;
                }
            }
            
            // Dokter lab: prefer configured dokter (saved in erm_lab_configs),
            // otherwise fallback to first dokter with spesialisasi 'Laboratorium'
            $dokterLab = null;
            try {
                $labConfig = \App\Models\ERM\LabConfig::first();
                if ($labConfig && $labConfig->dokter_id) {
                    $dokterLab = \App\Models\ERM\Dokter::with('user','spesialisasi')->find($labConfig->dokter_id);
                    if ($dokterLab && ! $dokterLab->spesialisasi) {
                        $dokterLab = null;
                    }
                }
            } catch (\Exception $e) {
                $dokterLab = null;
            }
            if (! $dokterLab) {
                $dokterLab = \App\Models\ERM\Dokter::with('user', 'spesialisasi')
                    ->whereHas('spesialisasi', function($q){ $q->whereRaw("lower(nama) = 'laboratorium'"); })
                    ->first();
            }
                
            // Pre-process QR code image to improve performance
            $qrCodeData = null;
            if ($dokterLab && $dokterLab->ttd) {
                $qrPath = public_path('img/qr/' . $dokterLab->ttd);
                if (file_exists($qrPath)) {
                    // Convert to base64 to embed directly in the PDF
                    $qrCodeData = 'data:image/png;base64,' . base64_encode(file_get_contents($qrPath));
                }
            }

            // Format dates before passing to view
            $tanggalVisitation = $this->indoDate($visitation->tanggal_visitation);
            $tanggalLahir = $this->indoDate($visitation->pasien->tanggal_lahir);
            $umurPasien = $this->umurString($visitation->pasien->tanggal_lahir);
            $tanggalSekarang = $this->indoDate(date('Y-m-d'));
            
            // Render blade ke HTML
            $html = view('erm.elab.pdf.hasil-lis', [
                'visitation' => $visitation,
                'hasilLis' => $hasilLis,
                'groupedData' => $groupedData,
                'tanggal' => date('d-m-Y', strtotime($visitation->tanggal_visitation)),
                'diagnosaKerja' => $diagnosaKerja,
                'dokterLab' => $dokterLab ? [
                    'name' => $dokterLab->user->name ?? '-',
                    'spesialisasi' => $dokterLab->spesialisasi->nama ?? ''
                ] : null,
                'qrCodeData' => $qrCodeData,
                'tanggalVisitation' => $tanggalVisitation,
                'tanggalLahir' => $tanggalLahir,
                'umurPasien' => $umurPasien,
                'tanggalSekarang' => $tanggalSekarang
            ])->render();
            // === mPDF === (footer as tall as its artwork: the content stops above it)
            $mpdf = $this->labMpdf(null);
            $mpdf->WriteHTML($html);
            $filename = 'Hasil_Lab_' . $visitation->pasien->no_rekam_medis . '_' . date('dmY') . '.pdf';
            return response($mpdf->Output($filename, 'S'))
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="' . $filename . '"');

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating PDF: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function generateLembarMonitoringPdf($pasienId)
    {
        try {
            // Get the patient data
            $pasien = \App\Models\ERM\Pasien::findOrFail($pasienId);
            
            // Get the latest visitation for this patient
            $latestVisit = Visitation::with(['dokter.user'])
                ->where('pasien_id', $pasienId)
                ->orderBy('created_at', 'desc')
                ->first();
            
            // Find visitations that have HasilLis entries for this patient
            $visitationsWithLis = HasilLis::select('erm_hasil_lis.visitation_id')
                ->join('erm_visitations', 'erm_hasil_lis.visitation_id', '=', 'erm_visitations.id')
                ->where('erm_visitations.pasien_id', $pasienId)
                ->groupBy('erm_hasil_lis.visitation_id')
                ->orderBy('erm_visitations.tanggal_visitation', 'desc')
                ->limit(5)
                ->get()
                ->pluck('visitation_id')
                ->toArray();
            
            // Get those visitations
            $visitations = Visitation::whereIn('id', $visitationsWithLis)
                ->orderBy('tanggal_visitation', 'desc')
                ->get();
            
            // If no visitations with LIS data found, return an error
            if ($visitations->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada data laboratorium untuk pasien ini.'
                ], 404);
            }
            
            // Get all HasilLis entries for these visitations
            $visitationIds = $visitations->pluck('id')->toArray();
            $allHasilLis = HasilLis::whereIn('visitation_id', $visitationIds)
                ->orderBy('header')
                ->orderBy('sub_header')
                ->orderBy('nama_test')
                ->get();
            
            // Create an array of visitation dates in the format we want to display
            // Always ensure we have 5 columns for display
            $visitDates = [];
            foreach ($visitations as $visit) {
                $visitDates[] = $this->indoDate($visit->tanggal_visitation);
            }
            while (count($visitDates) < 5) {
                $visitDates[] = "";
            }
            // Group and organize data for the monitoring format
            $monitoringData = [];
            foreach ($allHasilLis as $item) {
                if (!$item->header || empty($item->hasil)) continue;
                if (!isset($monitoringData[$item->header])) {
                    $monitoringData[$item->header] = [];
                }
                $subHeader = $item->sub_header ?: '';
                if (!isset($monitoringData[$item->header][$subHeader])) {
                    $monitoringData[$item->header][$subHeader] = [];
                }
                $visitation = $visitations->firstWhere('id', $item->visitation_id);
                $visitationDate = $this->indoDate($visitation->tanggal_visitation);
                if (!isset($monitoringData[$item->header][$subHeader][$item->nama_test])) {
                    $monitoringData[$item->header][$subHeader][$item->nama_test] = [];
                }
                $monitoringData[$item->header][$subHeader][$item->nama_test][$visitationDate] = [
                    'hasil' => $item->hasil,
                    'flag' => $item->flag
                ];
            }
            // Diagnosa kerja dari asesmen penunjang terbaru
            $latestPenunjang = \App\Models\ERM\AsesmenPenunjang::whereHas('visitation', function($query) use ($pasienId) {
                $query->where('pasien_id', $pasienId);
            })
            ->orderBy('created_at', 'desc')
            ->first();
            $diagnosaKerja = [];
            if ($latestPenunjang) {
                for ($i = 1; $i <= 5; $i++) {
                    $val = $latestPenunjang->{'diagnosakerja_' . $i} ?? null;
                    if ($val) $diagnosaKerja[] = $val;
                }
            }
            // Dokter lab: prefer configured dokter (saved in erm_lab_configs),
            // otherwise fallback to first dokter with spesialisasi 'Laboratorium'
            $dokterLab = null;
            try {
                $labConfig = \App\Models\ERM\LabConfig::first();
                if ($labConfig && $labConfig->dokter_id) {
                    $dokterLab = \App\Models\ERM\Dokter::with('user','spesialisasi')->find($labConfig->dokter_id);
                    if ($dokterLab && ! $dokterLab->spesialisasi) {
                        // invalid config, ignore
                        $dokterLab = null;
                    }
                }
            } catch (\Exception $e) {
                $dokterLab = null;
            }
            if (! $dokterLab) {
                $dokterLab = \App\Models\ERM\Dokter::with('user', 'spesialisasi')
                    ->whereHas('spesialisasi', function($q){ $q->whereRaw("lower(nama) = 'laboratorium'"); })
                    ->first();
            }
            $qrCodeData = null;
            if ($dokterLab && $dokterLab->ttd) {
                $qrPath = public_path('img/qr/' . $dokterLab->ttd);
                if (file_exists($qrPath)) {
                    $qrCodeData = 'data:image/png;base64,' . base64_encode(file_get_contents($qrPath));
                }
            }
            $tanggalLahir = $this->indoDate($pasien->tanggal_lahir);
            $umurPasien = $this->umurString($pasien->tanggal_lahir);
            $tanggalSekarang = $this->indoDate(date('Y-m-d'));
            // Render blade ke HTML
            $html = view('erm.elab.pdf.lembar-monitoring', [
                'pasien' => $pasien,
                'latestVisit' => $latestVisit,
                'monitoringData' => $monitoringData,
                'visitDates' => $visitDates,
                'diagnosaKerja' => $diagnosaKerja,
                'dokterLab' => $dokterLab ? [
                    'name' => $dokterLab->user->name ?? '-',
                    'spesialisasi' => $dokterLab->spesialisasi->nama ?? ''
                ] : null,
                'qrCodeData' => $qrCodeData,
                'tanggalLahir' => $tanggalLahir,
                'umurPasien' => $umurPasien,
                'tanggalSekarang' => $tanggalSekarang
            ])->render();
            // === mPDF === (20mm bottom margin as before: the lower part of the footer artwork is its wave)
            $mpdf = $this->labMpdf(20);
            $mpdf->WriteHTML($html);
            $filename = 'Monitoring_Lab_' . $pasien->id . '_' . date('dmY') . '.pdf';
            return response($mpdf->Output($filename, 'S'))
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating PDF: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * mPDF for the lab PDFs with the lab letterhead (Klinik Setting > Kop Perusahaan & Lab, else the built-in
     * artwork) drawn edge to edge on every page. Images are small JPEGs (PdfLetterhead), and the header / footer
     * are as tall as their artwork (40 mm for the built-in 2000x381 banners).
     * $marginBottom: content bottom margin in mm; null = the footer height.
     */
    private function labMpdf(?float $marginBottom): \Mpdf\Mpdf
    {
        $kop = \App\Support\PdfLetterhead::lab();
        $headerH = $kop['header']['height_mm'] ?? 0;
        $footerH = $kop['footer']['height_mm'] ?? 0;

        $mpdf = new \Mpdf\Mpdf([
            'format' => 'A4',
            'margin_top' => $headerH ?: 15,
            'margin_bottom' => $marginBottom ?? ($footerH ?: 15),
            'margin_left' => 10,
            'margin_right' => 10,
        ]);
        foreach (['header' => 'top', 'footer' => 'bottom'] as $part => $edge) {
            if (empty($kop[$part])) {
                continue;
            }
            $h = $kop[$part]['height_mm'];
            $html = '<div style="position:absolute;left:0;' . $edge . ':0;width:210mm;height:' . $h . 'mm;margin:0;padding:0;">'
                . '<img src="' . $kop[$part]['path'] . '" style="width:210mm;height:' . $h . 'mm;display:block;margin:0;padding:0;"></div>';
            if ($part === 'header') {
                $mpdf->SetHTMLHeader($html, 'O', true);
                $mpdf->SetHTMLHeader($html, 'E', true);
            } else {
                $mpdf->SetHTMLFooter($html, 'O', true);
                $mpdf->SetHTMLFooter($html, 'E', true);
            }
        }

        return $mpdf;
    }
}