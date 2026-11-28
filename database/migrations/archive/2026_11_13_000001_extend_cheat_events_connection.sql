-- Tahan koneksi putus: catat peristiwa koneksi di kronologi integritas ujian.
-- Kedua event ini TIDAK dihitung sebagai peringatan (bukan indikasi kecurangan).
ALTER TABLE cheat_events
    MODIFY event_type ENUM(
        'visibility_hidden','fullscreen_exit','window_blur',
        'copy_attempt','paste_attempt','context_menu',
        'connection_lost','connection_restored'
    ) NOT NULL;
