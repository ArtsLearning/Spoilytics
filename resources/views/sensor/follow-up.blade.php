<dialog id="sensor-follow-up" class="profile-popup follow-up-dialog" aria-labelledby="follow-up-title"
    data-url="{{ route('sensor.follow-up.show', ['sensorId' => 0], false) }}">
    <header class="popup-head">
        <div class="popup-head-info">
            <h2 id="follow-up-title" class="popup-head-name">Hasil Deteksi</h2>
            <p class="popup-head-role" data-reading-date></p>
        </div>
        <button type="button" class="popup-close" aria-label="Tutup hasil deteksi" data-dismiss autofocus>×</button>
    </header>

    <div class="popup-body follow-up-body">
        <div data-recommendation hidden>
            <span class="badge" data-reading-status></span>
            <h3 data-headline></h3>
            <dl class="follow-up-metrics">
                <div><dt>Amonia (NH₃)</dt><dd><span data-reading-nh3></span> <small>ppm</small></dd></div>
                <div><dt>Suhu sensor (bukan otomatis suhu inti)</dt><dd><span data-reading-temp></span> <small>°C</small></dd></div>
                <div><dt>Kelembapan</dt><dd><span data-reading-hum></span> <small>%</small></dd></div>
            </dl>
            <ol class="follow-up-steps" data-steps></ol>
            <details>
                <summary>Dasar aturan dan panduan penyimpanan</summary>
                <p data-rule></p>
                <p data-rationale></p>
                <ul class="follow-up-steps" data-guidance></ul>
                <h4>Rujukan panduan (bukan validasi ambang sensor)</h4>
                <ul data-references></ul>
            </details>
            <p class="follow-up-limit" data-completion-notice></p>
        </div>

        <section class="follow-up-history" data-history-section hidden aria-labelledby="follow-up-history-title">
            <h3 id="follow-up-history-title">Riwayat tindak lanjut</h3>
            <ol data-history></ol>
        </section>

        <button type="button" class="follow-up-link" data-start-record hidden>Catat tindakan</button>

        <form id="sensor-follow-up-form" data-record-form hidden>
            <fieldset data-action-fields>
                <legend>Langkah tindak lanjut</legend>
                <p class="follow-up-action-intro">Lakukan setiap langkah wajib, lalu konfirmasi pelaksanaannya. Simpan progres jika masih ada langkah yang belum selesai.</p>
                <p class="follow-up-action-progress" data-action-progress role="status" aria-live="polite"></p>
                <div class="follow-up-tasks" data-actions></div>
                <label class="pop-label" for="follow-up-note">Catatan (opsional)</label>
                <textarea class="pop-input follow-up-note" name="catatan" id="follow-up-note" rows="3"
                    maxlength="1000" placeholder="Tuliskan hasil pemeriksaan atau tindakan berikutnya"></textarea>
            </fieldset>
        </form>
        <p class="follow-up-message" role="status" aria-live="polite" data-message></p>
    </div>

    <footer class="follow-up-footer">
        <button type="button" class="follow-up-secondary" data-dismiss>Tutup</button>
        <button type="button" class="follow-up-primary" data-rescan hidden>Deteksi ulang</button>
        <button type="submit" class="follow-up-secondary" form="sensor-follow-up-form" name="status_penanganan"
            value="dalam_penanganan" data-save hidden>Simpan progres</button>
        <button type="submit" class="follow-up-primary" form="sensor-follow-up-form" name="status_penanganan"
            value="selesai" data-save hidden>Simpan dan tutup tindak lanjut</button>
    </footer>
</dialog>
