<?php

namespace Tests\Feature;

use App\Models\Kamar;
use App\Models\Kos;
use App\Models\Sewa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BlacklistKosFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pemilik;

    private User $penyewa;

    private Kos $kos;

    private Kamar $kamar;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create([
            'name' => 'Admin Utama',
            'email' => 'admin-bl@kos.com',
            'role' => 'admin',
        ]);

        $this->pemilik = User::factory()->create([
            'name' => 'Pemilik Kos',
            'email' => 'pemilik-bl@kos.com',
            'role' => 'pemilik',
        ]);

        $this->penyewa = User::factory()->create([
            'name' => 'Penyewa Kos',
            'email' => 'penyewa-bl@kos.com',
            'role' => 'penyewa',
        ]);

        $this->kos = Kos::create([
            'user_id' => $this->pemilik->id,
            'nama_kos' => "D'Kost Jum'at Melati",
            'alamat' => 'Jl. Veteran No. 12, Malang',
            'tipe_kos' => 'putri',
            'deskripsi' => 'Kos nyaman dekat kampus.',
        ]);

        $this->kamar = Kamar::create([
            'kos_id' => $this->kos->id,
            'nomor_kamar' => 'B-101',
            'harga_per_bulan' => 850000,
            'fasilitas' => 'AC, WiFi',
            'status' => 'tersedia',
        ]);
    }

    public function test_admin_must_provide_valid_reason_to_blacklist_kos(): void
    {
        $response = $this->actingAs($this->admin)
            ->from(route('admin.kos.index'))
            ->patch(route('admin.kos.blacklist', $this->kos), [
                'alasan_blacklist' => 'abc',
            ]);

        $response->assertRedirect(route('admin.kos.index'));
        $response->assertSessionHasErrors('alasan_blacklist', null, 'blacklist');
        $response->assertSessionHas('blacklist_kos_id', $this->kos->id);
        $this->assertFalse($this->kos->fresh()->is_blacklisted);
    }

    public function test_admin_can_blacklist_kos_with_metadata_and_auto_reject_pending_sewa(): void
    {
        $sewaPending = Sewa::create([
            'user_id' => $this->penyewa->id,
            'kamar_id' => $this->kamar->id,
            'kos_id' => $this->kos->id,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addMonths(3)->toDateString(),
            'status' => 'pending',
            'catatan' => 'Pengajuan awal.',
        ]);

        $kamarAktif = Kamar::create([
            'kos_id' => $this->kos->id,
            'nomor_kamar' => 'B-102',
            'harga_per_bulan' => 900000,
            'status' => 'terisi',
        ]);

        $sewaAktif = Sewa::create([
            'user_id' => $this->penyewa->id,
            'kamar_id' => $kamarAktif->id,
            'kos_id' => $this->kos->id,
            'tanggal_mulai' => now()->subMonth()->toDateString(),
            'tanggal_selesai' => now()->addMonths(5)->toDateString(),
            'status' => 'disetujui',
        ]);

        $reason = 'Foto fasilitas tidak sesuai dengan kondisi kamar sebenarnya.';

        $response = $this->actingAs($this->admin)
            ->from(route('admin.kos.index'))
            ->patch(route('admin.kos.blacklist', $this->kos), [
                'alasan_blacklist' => $reason,
                'tolak_sewa_pending' => '1',
            ]);

        $response->assertRedirect(route('admin.kos.index'));
        $response->assertSessionHas('success');

        $freshKos = $this->kos->fresh();
        $this->assertTrue($freshKos->is_blacklisted);
        $this->assertSame($reason, $freshKos->alasan_blacklist);
        $this->assertNotNull($freshKos->blacklisted_at);
        $this->assertSame($this->admin->id, $freshKos->blacklisted_by);

        // Pending sewa auto-rejected, active sewa preserved.
        $this->assertSame('ditolak', $sewaPending->fresh()->status);
        $this->assertStringContainsString('diblacklist admin', (string) $sewaPending->fresh()->catatan);
        $this->assertSame('disetujui', $sewaAktif->fresh()->status);
    }

    public function test_blacklist_and_restore_guard_duplicate_transitions(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.kos.index'))
            ->patch(route('admin.kos.pulihkan', $this->kos))
            ->assertRedirect(route('admin.kos.index'))
            ->assertSessionHas('info');

        $this->kos->update([
            'is_blacklisted' => true,
            'alasan_blacklist' => 'Alasan awal pelanggaran',
            'blacklisted_at' => now()->subDay(),
            'blacklisted_by' => $this->admin->id,
        ]);

        $originalReason = $this->kos->alasan_blacklist;

        $this->actingAs($this->admin)
            ->from(route('admin.kos.index'))
            ->patch(route('admin.kos.blacklist', $this->kos), [
                'alasan_blacklist' => 'Alasan baru yang seharusnya diabaikan',
            ])
            ->assertRedirect(route('admin.kos.index'))
            ->assertSessionHas('info');

        $this->assertSame($originalReason, $this->kos->fresh()->alasan_blacklist);
    }

    public function test_admin_can_filter_kos_by_blacklist_status_and_restore_clears_metadata(): void
    {
        $kosAktif = Kos::create([
            'user_id' => $this->pemilik->id,
            'nama_kos' => 'Kos Aktif Sentosa',
            'alamat' => 'Jl. Ijen No. 3, Malang',
            'tipe_kos' => 'putra',
        ]);

        $this->kos->update([
            'is_blacklisted' => true,
            'alasan_blacklist' => 'Pelanggaran kebersihan berat',
            'blacklisted_at' => now(),
            'blacklisted_by' => $this->admin->id,
        ]);

        $this->actingAs($this->admin)
            ->get(route('admin.kos.index', ['status' => 'blacklist']))
            ->assertOk()
            ->assertSee("D'Kost Jum'at Melati")
            ->assertSee('Pelanggaran kebersihan berat')
            ->assertDontSee('Kos Aktif Sentosa');

        $this->actingAs($this->admin)
            ->get(route('admin.kos.index', ['status' => 'aktif']))
            ->assertOk()
            ->assertSee('Kos Aktif Sentosa')
            ->assertDontSee("D'Kost Jum'at Melati");

        // Search by blacklist reason works too.
        $this->actingAs($this->admin)
            ->get(route('admin.kos.index', ['q' => 'kebersihan berat']))
            ->assertOk()
            ->assertSee("D'Kost Jum'at Melati");

        // Restore clears all blacklist metadata.
        $this->actingAs($this->admin)
            ->from(route('admin.kos.index'))
            ->patch(route('admin.kos.pulihkan', $this->kos))
            ->assertRedirect(route('admin.kos.index'))
            ->assertSessionHas('success');

        $restored = $this->kos->fresh();
        $this->assertFalse($restored->is_blacklisted);
        $this->assertNull($restored->alasan_blacklist);
        $this->assertNull($restored->blacklisted_at);
        $this->assertNull($restored->blacklisted_by);

        // Public catalog now shows restored kos again.
        $this->get('/detail-kos/'.$this->kos->id)->assertOk();
        $this->assertNotNull($kosAktif->id);
    }

    public function test_blacklisted_kos_is_hidden_from_public_and_penyewa_and_cannot_be_booked(): void
    {
        $this->kos->update([
            'is_blacklisted' => true,
            'alasan_blacklist' => 'Indikasi tarif tidak transparan',
            'blacklisted_at' => now(),
            'blacklisted_by' => $this->admin->id,
        ]);

        $this->get('/')->assertOk()->assertDontSee($this->kos->nama_kos);
        $this->get('/cari-kos')->assertOk()->assertDontSee($this->kos->nama_kos);
        $this->get('/detail-kos/'.$this->kos->id)->assertNotFound();

        $this->actingAs($this->penyewa)->get('/penyewa/dashboard')->assertOk()->assertDontSee($this->kos->nama_kos);
        $this->actingAs($this->penyewa)->get('/penyewa/cari-kos')->assertOk()->assertDontSee($this->kos->nama_kos);
        $this->actingAs($this->penyewa)->get('/penyewa/detail-kos/'.$this->kos->id)->assertNotFound();
        $this->actingAs($this->penyewa)->get('/penyewa/pengajuan-sewa/'.$this->kamar->id)->assertNotFound();

        $this->actingAs($this->penyewa)->post('/penyewa/pengajuan-sewa', [
            'kamar_id' => $this->kamar->id,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addMonths(2)->toDateString(),
        ])->assertNotFound();

        $this->assertDatabaseMissing('sewas', ['kamar_id' => $this->kamar->id]);
    }

    public function test_penyewa_riwayat_sewa_handles_blacklisted_kos_without_dead_detail_link(): void
    {
        Sewa::create([
            'user_id' => $this->penyewa->id,
            'kamar_id' => $this->kamar->id,
            'kos_id' => $this->kos->id,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addMonths(3)->toDateString(),
            'status' => 'disetujui',
        ]);

        $this->kos->update([
            'is_blacklisted' => true,
            'alasan_blacklist' => 'Laporan keamanan penghuni',
            'blacklisted_at' => now(),
            'blacklisted_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->penyewa)->get('/penyewa/riwayat-sewa');

        $response->assertOk();
        $response->assertSee('Properti Dinonaktifkan Admin');
        $response->assertDontSee('/penyewa/detail-kos/'.$this->kos->id);
    }

    public function test_pemilik_sees_blacklist_reason_cannot_approve_sewa_and_cannot_self_unblacklist(): void
    {
        $sewaPending = Sewa::create([
            'user_id' => $this->penyewa->id,
            'kamar_id' => $this->kamar->id,
            'kos_id' => $this->kos->id,
            'tanggal_mulai' => now()->toDateString(),
            'tanggal_selesai' => now()->addMonths(3)->toDateString(),
            'status' => 'pending',
        ]);

        $reason = 'Keluhan berat fasilitas air dan listrik tidak berfungsi.';

        $this->kos->update([
            'is_blacklisted' => true,
            'alasan_blacklist' => $reason,
            'blacklisted_at' => now(),
            'blacklisted_by' => $this->admin->id,
        ]);

        // Pemilik sees clear notice on dashboard & kelola-kos & edit form.
        $this->actingAs($this->pemilik)
            ->get(route('pemilik.dashboard'))
            ->assertOk()
            ->assertSee('Properti Kos Anda Sedang Diblacklist Admin');

        $this->actingAs($this->pemilik)
            ->get(route('pemilik.kelola-kos.index'))
            ->assertOk()
            ->assertSee('Properti Diblacklist Admin')
            ->assertSee($reason);

        $this->actingAs($this->pemilik)
            ->get(route('pemilik.kelola-kos.edit', $this->kos))
            ->assertOk()
            ->assertSee($reason);

        // Pemilik CANNOT approve pending sewa on blacklisted kos.
        $this->actingAs($this->pemilik)
            ->from(route('pemilik.penyewaan.index'))
            ->patch(route('pemilik.penyewaan.setujui', $sewaPending))
            ->assertRedirect(route('pemilik.penyewaan.index'))
            ->assertSessionHas('error');

        $this->assertSame('pending', $sewaPending->fresh()->status);

        // Pemilik CAN still reject pending sewa on blacklisted kos.
        $this->actingAs($this->pemilik)
            ->from(route('pemilik.penyewaan.index'))
            ->patch(route('pemilik.penyewaan.tolak', $sewaPending), [
                'alasan_penolakan' => 'Properti sedang dalam perbaikan.',
            ])
            ->assertRedirect(route('pemilik.penyewaan.index'))
            ->assertSessionHas('success');

        $this->assertSame('ditolak', $sewaPending->fresh()->status);

        // Pemilik CANNOT self-unblacklist via mass assignment in update request.
        $this->actingAs($this->pemilik)
            ->put(route('pemilik.kelola-kos.update', $this->kos), [
                'nama_kos' => "D'Kost Jum'at Melati",
                'alamat' => 'Jl. Veteran No. 12, Malang',
                'tipe_kos' => 'putri',
                'deskripsi' => 'Sudah diperbaiki.',
                'is_blacklisted' => false,
                'alasan_blacklist' => null,
            ])
            ->assertRedirect(route('pemilik.kelola-kos.index'));

        $this->assertTrue($this->kos->fresh()->is_blacklisted);
        $this->assertSame($reason, $this->kos->fresh()->alasan_blacklist);
    }

    public function test_non_admin_users_cannot_blacklist_or_restore_kos(): void
    {
        $this->patch(route('admin.kos.blacklist', $this->kos), [
            'alasan_blacklist' => 'Percobaan tanpa login',
        ])->assertRedirect('/login');

        $this->actingAs($this->pemilik)
            ->patch(route('admin.kos.blacklist', $this->kos), [
                'alasan_blacklist' => 'Percobaan dari pemilik',
            ])->assertForbidden();

        $this->actingAs($this->penyewa)
            ->patch(route('admin.kos.pulihkan', $this->kos))
            ->assertForbidden();

        $this->assertFalse($this->kos->fresh()->is_blacklisted);
    }
}
