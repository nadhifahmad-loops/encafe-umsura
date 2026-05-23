<!-- Modal Tutup Kasir -->
<div class="modal-overlay" id="modalTutupKasir">
    <div class="modal" style="max-width: 550px;">
        <div style="text-align:center; margin-bottom:25px;">
            <div
                style="width: 60px; height: 60px; background: #eff6ff; color: #2563eb; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 24px; margin-bottom: 15px;">
                <i class="fas fa-file-invoice"></i>
            </div>
            <h2 style="font-weight: 800; color: #1e293b; margin: 0 0 8px 0;">Rekap Kas (Tutup Kasir)</h2>
            <p style="color: #64748b; font-size: 14px; margin: 0;">Pastikan uang fisik sesuai dengan laporan sistem</p>
        </div>
        <form id="formClosing" onsubmit="submitClosing(event)">
            <!-- Info Saldo -->
            <div
                style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; background: #f8fafc; padding: 15px; border-radius: 12px;">
                <div>
                    <label
                        style="display:block; font-size:10px; font-weight:700; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px;">
                        Saldo Awal
                    </label>
                    <p style="font-weight: 700; color: #1e293b; margin: 0;">
                        Rp <?= number_format($saldo_awal, 0, ',', '.') ?>
                    </p>
                </div>
                <div>
                    <label
                        style="display:block; font-size:10px; font-weight:700; color: #94a3b8; text-transform: uppercase; margin-bottom: 4px;">
                        Total Penjualan
                    </label>
                    <p style="font-weight: 700; color: #0a6b4e; margin: 0;">
                        Rp <?= number_format($total_penjualan, 0, ',', '.') ?>
                    </p>
                </div>
            </div>

            <!-- Expected Total -->
            <div
                style="background: #eff6ff; padding: 15px; border-radius: 12px; margin-bottom: 20px; border: 2px solid #bfdbfe;">
                <label
                    style="display:block; font-size:11px; font-weight:700; color: #1e40af; text-transform: uppercase; margin-bottom: 6px;">
                    <i class="fas fa-calculator"></i> Saldo Sistem (Harusnya)
                </label>
                <p style="font-weight: 800; color: #1e40af; margin: 0; font-size: 20px;">
                    Rp <?= number_format(($saldo_awal + $total_penjualan), 0, ',', '.') ?>
                </p>
            </div>

            <!-- Input Uang Fisik -->
            <div style="margin-bottom: 20px;">
                <label style="display:block; font-size:12px; font-weight:700; color: #475569; margin-bottom: 8px;">
                    TOTAL UANG FISIK (Rp) <span style="color: #dc2626;">*</span>
                </label>
                <input type="number" id="totalUangFisik" name="total_fisik" min="0" oninput="calculateSelisih()"
                    style="width:100%; padding:15px; border:2px solid #0a6b4e; border-radius:12px; font-size:18px; font-weight:800;"
                    placeholder="Hitung uang di laci..." required>
            </div>

            <!-- Box Selisih (hidden by default) -->
            <div id="boxSelisih" style="display:none; padding: 15px; border-radius: 12px; margin-bottom: 20px;">
                <p id="textSelisih" style="font-weight: 700; margin-bottom: 10px;"></p>
                <textarea id="alasanSelisih" name="alasan_selisih" placeholder="Berikan alasan jika ada selisih..."
                    style="width:100%; padding:12px; border-radius:8px; border:2px solid rgba(0,0,0,0.1); font-size:13px; min-height: 80px; resize: vertical; display: none;"></textarea>
            </div>

            <!-- Action Buttons -->
            <div style="display:flex; gap:12px;">
                <button type="button" onclick="closeModal('modalTutupKasir')"
                    style="flex:1; padding:15px; border:none; border-radius:12px; background:#f1f5f9; color:#475569; font-weight:700; cursor:pointer; transition: 0.2s;">
                    Batal
                </button>
                <button type="submit"
                    style="flex:2; padding:15px; border:none; border-radius:12px; background:#1e293b; color:white; font-weight:700; cursor:pointer; transition: 0.2s;">
                    <i class="fas fa-lock"></i> Proses Tutup Kasir
                </button>
            </div>
        </form>
    </div>
</div>