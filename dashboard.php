<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/auth.php';
$user = require_login();
$role = $user['role'];
$sections = [
    'mahasiswa' => [
        'home' => 'Beranda',
        'catalog' => 'Jelajahi alat & ruangan',
        'schedule' => 'Jadwal laboratorium',
        'bookings' => 'Pengajuan saya',
        'new_booking' => 'Ajukan booking',
        'contact' => 'Hubungi Aslab',
        'guide' => 'Panduan peminjaman',
    ],
    'aslab' => [
        'requests' => 'Pengajuan & peminjaman',
        'loans' => 'Pemeriksaan pengembalian',
        'schedule' => 'Jadwal laboratorium',
        'incidents' => 'Kondisi & tindak lanjut',
        'contact' => 'Hubungi Aslab',
        'guide' => 'Panduan peminjaman',
    ],
    'se' => [
        'approvals' => 'Persetujuan booking',
        'inventory' => 'Inventori & kondisi',
        'schedule' => 'Jadwal laboratorium',
        'incidents' => 'Kondisi & tindak lanjut',
        'staff' => 'Akun Aslab',
        'guide' => 'Panduan peminjaman',
    ],
];
$section = (string) ($_GET['section'] ?? array_key_first($sections[$role]));
if (!isset($sections[$role][$section])) {
    $section = (string) array_key_first($sections[$role]);
}

function action_error(string $message, string $section): never
{
    set_flash('error', $message);
    redirect_dashboard($section);
}

function post_int(string $key): int
{
    $value = filter_var($_POST[$key] ?? null, FILTER_VALIDATE_INT);
    return $value === false ? 0 : (int) $value;
}

function lab_code(string $name): string
{
    $codes = [
        'Laboratorium Ergonomi dan Desain Sistem Kerja' => 'EDSK',
        'Laboratorium Sistem Industri Terintegrasi' => 'SIT',
        'Laboratorium Simulation Decision Support System' => 'SDSS',
        'Laboratorium Supply Chain Management and Logistic' => 'SCL',
        'Laboratorium Inovasi Industri Kreatif dan Kewirausahaan' => 'IIKK',
        'Laboratorium Sistem Informasi dan Enterprise Resource Planning' => 'SI-ERP',
    ];
    foreach ($codes as $labName => $code) {
        if (str_contains($name, $labName)) {
            return $code;
        }
    }

    return 'LAB';
}

function booking_query(string $role, int $userId): array
{
    global $pdo;
    $sql = "SELECT b.*, pemohon.nama AS pemohon_nama, aslab.nama AS aslab_nama,
                   loan.status_peminjaman, loan.id_peminjaman,
                   (SELECT decision.alasan_penolakan
                    FROM persetujuan decision
                    WHERE decision.id_booking = b.id_booking
                      AND decision.alasan_penolakan IS NOT NULL
                    ORDER BY decision.tanggal_keputusan DESC
                    LIMIT 1) AS alasan_penolakan,
                   (SELECT GROUP_CONCAT(CONCAT(a.nama_alat, ' × ', pa.jumlah) SEPARATOR ', ')
                    FROM pemesanan_alat pa JOIN alat a ON a.id_alat = pa.id_alat
                    WHERE pa.id_booking = b.id_booking) AS daftar_alat,
                   (SELECT GROUP_CONCAT(r.nama_ruangan SEPARATOR ', ')
                    FROM pemesanan_ruangan pr JOIN ruangan r ON r.id_ruangan = pr.id_ruangan
                    WHERE pr.id_booking = b.id_booking) AS daftar_ruangan,
                   (SELECT GROUP_CONCAT(
                        CONCAT(DATE_FORMAT(slot.tanggal_mulai, '%d %b %Y %H:%i'), '–', DATE_FORMAT(slot.tanggal_selesai, '%H:%i'))
                        ORDER BY slot.tanggal_mulai SEPARATOR ' · '
                    )
                    FROM booking_jadwal slot
                    WHERE slot.id_booking = b.id_booking) AS jadwal_slots
            FROM booking b
            JOIN pengguna pemohon ON pemohon.id_pengguna = b.id_pengguna_pemohon
            JOIN pengguna aslab ON aslab.id_pengguna = b.id_pengguna_penanggung_jawab
            LEFT JOIN peminjaman loan ON loan.id_booking = b.id_booking";
    if ($role === 'mahasiswa') {
        $sql .= ' WHERE b.id_pengguna_pemohon = :user_id';
    } elseif ($role === 'aslab') {
        $sql .= ' WHERE b.id_pengguna_penanggung_jawab = :user_id';
    }
    $sql .= ' ORDER BY b.tanggal_pengajuan DESC, b.id_booking DESC';
    $statement = $pdo->prepare($sql);
    $statement->execute(in_array($role, ['mahasiswa', 'aslab'], true) ? ['user_id' => $userId] : []);
    return $statement->fetchAll();
}

function booking_tool_list(int $bookingId): array
{
    global $pdo;
    $statement = $pdo->prepare(
        'SELECT a.id_alat, a.nama_alat, pa.jumlah
         FROM pemesanan_alat pa JOIN alat a ON a.id_alat = pa.id_alat
         WHERE pa.id_booking = :booking_id'
    );
    $statement->execute(['booking_id' => $bookingId]);
    return $statement->fetchAll();
}

function render_booking_card(array $booking, string $role): void
{
    $status = (string) $booking['status_booking'];
    ?>
    <article class="booking-card">
        <div class="booking-heading">
            <div>
                <span class="booking-id">Booking #<?= e($booking['id_booking']) ?></span>
                <h3><?= e($booking['keperluan']) ?></h3>
            </div>
            <span class="status-pill"><?= e($status) ?></span>
        </div>
        <div class="booking-details">
            <span><b>Pemohon</b><?= e($booking['pemohon_nama']) ?></span>
            <span><b>Aslab</b><?= e($booking['aslab_nama']) ?></span>
            <span><b>Jadwal</b><?= e($booking['jadwal_slots'] ?: date('d M Y, H:i', strtotime($booking['tanggal_mulai'])) . '–' . date('H:i', strtotime($booking['tanggal_selesai']))) ?></span>
            <span><b>Ruangan</b><?= e($booking['daftar_ruangan'] ?: 'Tidak memesan ruangan') ?></span>
            <span><b>Alat</b><?= e($booking['daftar_alat'] ?: 'Tidak memesan alat') ?></span>
            <?php if (!empty($booking['kontak_whatsapp'])): ?><span><b>WhatsApp pemohon</b><?= e($booking['kontak_whatsapp']) ?></span><?php endif; ?>
        </div>
        <?php if (!empty($booking['alasan_penolakan'])): ?>
            <p class="followup-note"><b>Alasan penolakan:</b> <?= e($booking['alasan_penolakan']) ?></p>
        <?php endif; ?>
        <?php if (!empty($booking['catatan_aslab'])): ?>
            <p class="followup-note"><b>Catatan koordinasi Aslab:</b> <?= e($booking['catatan_aslab']) ?></p>
        <?php endif; ?>
        <?php if ($role === 'aslab' && $status === 'Menunggu konfirmasi Aslab'): ?>
            <div class="inline-actions">
                <form method="post">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="review_aslab">
                    <input type="hidden" name="id_booking" value="<?= e($booking['id_booking']) ?>">
                    <input type="hidden" name="decision" value="forward">
                    <label class="inline-reason">Catatan untuk mahasiswa dan SE<textarea name="catatan_aslab" rows="2" maxlength="5000" placeholder="Konfirmasi kebutuhan dan jadwal"></textarea></label>
                    <button class="button button-primary" type="submit">Teruskan ke SE</button>
                </form>
                <form method="post">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="review_aslab">
                    <input type="hidden" name="id_booking" value="<?= e($booking['id_booking']) ?>">
                    <input type="hidden" name="decision" value="reject">
                    <label class="inline-reason">Alasan penolakan<textarea name="alasan" rows="2" maxlength="1000" required></textarea></label>
                    <button class="button button-quiet" type="submit">Tolak</button>
                </form>
            </div>
        <?php endif; ?>
        <?php if ($role === 'se' && $status === 'Menunggu persetujuan SE'): ?>
            <div class="inline-actions">
                <form method="post">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="review_se">
                    <input type="hidden" name="id_booking" value="<?= e($booking['id_booking']) ?>">
                    <input type="hidden" name="decision" value="approve">
                    <button class="button button-primary" type="submit">Setujui booking</button>
                </form>
                <form method="post">
                    <?= csrf_input() ?>
                    <input type="hidden" name="action" value="review_se">
                    <input type="hidden" name="id_booking" value="<?= e($booking['id_booking']) ?>">
                    <input type="hidden" name="decision" value="reject">
                    <label class="inline-reason">Alasan penolakan<textarea name="alasan" rows="2" maxlength="1000" required></textarea></label>
                    <button class="button button-quiet" type="submit">Tolak</button>
                </form>
            </div>
        <?php endif; ?>
    </article>
    <?php
}

function render_booking_queue_item(array $booking, string $section, bool $selected): void
{
    ?>
    <a class="queue-item <?= $selected ? 'selected' : '' ?>" href="dashboard.php?section=<?= e($section) ?>&amp;booking_id=<?= e($booking['id_booking']) ?>">
        <span class="booking-id">BK-<?= e($booking['id_booking']) ?></span>
        <span class="status-pill"><?= e($booking['status_booking']) ?></span>
        <strong><?= e($booking['pemohon_nama']) ?></strong>
        <small><?= e($booking['keperluan']) ?></small>
        <small><?= e(date('d M Y · H:i', strtotime($booking['tanggal_mulai']))) ?></small>
    </a>
    <?php
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $transactionStarted = false;

    try {
        if ($action === 'create_booking') {
            require_role($user, ['mahasiswa']);
            $purpose = trim((string) ($_POST['keperluan'] ?? ''));
            $aslabId = post_int('id_aslab');
            $contact = preg_replace('/[\s()-]/', '', trim((string) ($_POST['kontak_whatsapp'] ?? '')));
            $confirmedContact = (string) ($_POST['konfirmasi_kontak'] ?? '') === '1';
            $postedSlots = $_POST['jadwal'] ?? [];
            if (!is_array($postedSlots) || count($postedSlots) > 10) {
                action_error('Data jadwal tidak valid. Maksimal 10 slot per pengajuan.', 'new_booking');
            }
            $slots = [];
            foreach ($postedSlots as $slot) {
                if (!is_array($slot)) {
                    action_error('Format slot jadwal tidak valid.', 'new_booking');
                }
                $startRaw = trim((string) ($slot['tanggal_mulai'] ?? ''));
                $endRaw = trim((string) ($slot['tanggal_selesai'] ?? ''));
                if ($startRaw === '' && $endRaw === '') {
                    continue;
                }
                $slotStart = DateTime::createFromFormat('Y-m-d\TH:i', $startRaw);
                $slotEnd = DateTime::createFromFormat('Y-m-d\TH:i', $endRaw);
                $weekday = $slotStart ? (int) $slotStart->format('N') : 0;
                if (!$slotStart || !$slotEnd ||
                    $slotStart->format('Y-m-d\TH:i') !== $startRaw || $slotEnd->format('Y-m-d\TH:i') !== $endRaw ||
                    $slotStart <= new DateTime() || $slotEnd <= $slotStart ||
                    $weekday < 1 || $weekday > 5 || $slotEnd->format('Y-m-d') !== $slotStart->format('Y-m-d') ||
                    $slotStart->format('H:i') < '08:00' || $slotEnd->format('H:i') > '16:00') {
                    action_error('Isi jadwal pada hari kerja yang sama, pukul 08.00–16.00 WIB, dengan waktu selesai setelah mulai.', 'new_booking');
                }
                $slots[] = ['start' => $slotStart, 'end' => $slotEnd];
            }
            if ($purpose === '' || mb_strlen($purpose) > 5000 || !$slots ||
                !preg_match('/^\+?[0-9]{8,15}$/', (string) $contact) || !$confirmedContact) {
                action_error('Isi keperluan, jadwal, nomor WhatsApp yang valid, dan konfirmasi koordinasi dengan Aslab.', 'new_booking');
            }
            usort($slots, static fn (array $left, array $right): int => $left['start'] <=> $right['start']);
            foreach ($slots as $index => $slot) {
                if ($index > 0 && $slots[$index - 1]['end'] > $slot['start']) {
                    action_error('Slot jadwal dalam satu pengajuan tidak boleh saling bertumpuk.', 'new_booking');
                }
            }
            $start = $slots[0]['start'];
            $end = $slots[count($slots) - 1]['end'];

            $toolsWanted = [];
            $postedTools = $_POST['jumlah_alat'] ?? [];
            if (!is_array($postedTools)) {
                action_error('Data alat tidak valid.', 'new_booking');
            }
            foreach ($postedTools as $id => $quantity) {
                $toolId = filter_var($id, FILTER_VALIDATE_INT);
                $qty = filter_var($quantity, FILTER_VALIDATE_INT);
                if ($toolId === false || $qty === false || $qty < 0 || $qty > 100) {
                    action_error('Jumlah alat tidak valid.', 'new_booking');
                }
                if ($qty > 0) {
                    $toolsWanted[(int) $toolId] = (int) $qty;
                }
            }
            $postedRooms = $_POST['id_ruangan'] ?? [];
            if (!is_array($postedRooms)) {
                action_error('Data ruangan tidak valid.', 'new_booking');
            }
            $roomIds = [];
            foreach ($postedRooms as $roomValue) {
                $roomId = filter_var($roomValue, FILTER_VALIDATE_INT);
                if ($roomId === false || $roomId < 1) {
                    action_error('Pilihan ruangan tidak valid.', 'new_booking');
                }
                $roomIds[] = (int) $roomId;
            }
            $roomIds = array_values(array_unique($roomIds));
            if (!$toolsWanted && !$roomIds) {
                action_error('Pilih setidaknya satu alat atau satu ruangan.', 'new_booking');
            }

            $pdo->beginTransaction();
            $transactionStarted = true;
            $roomLabIds = [];
            foreach ($roomIds as $roomId) {
                $roomCheck = $pdo->prepare("SELECT id_ruangan, id_lab FROM ruangan WHERE id_ruangan = :id AND status_ruangan = 'Tersedia' FOR UPDATE");
                $roomCheck->execute(['id' => $roomId]);
                $room = $roomCheck->fetch();
                if (!$room) {
                    throw new DomainException('Ruangan yang dipilih belum dinyatakan tersedia oleh pengelola.');
                }
                $roomLabIds[] = (int) $room['id_lab'];
                foreach ($slots as $slot) {
                    $overlap = $pdo->prepare(
                        "SELECT COUNT(*)
                         FROM booking b
                         JOIN pemesanan_ruangan pr ON pr.id_booking = b.id_booking
                         LEFT JOIN booking_jadwal saved_slot ON saved_slot.id_booking = b.id_booking
                         WHERE pr.id_ruangan = :room_id
                           AND b.status_booking IN ('Menunggu konfirmasi Aslab', 'Menunggu persetujuan SE', 'Disetujui', 'Dipinjam')
                           AND (
                               (saved_slot.id_jadwal IS NULL
                                AND b.tanggal_mulai < :legacy_end AND b.tanggal_selesai > :legacy_start)
                               OR
                               (saved_slot.id_jadwal IS NOT NULL
                                AND saved_slot.tanggal_mulai < :slot_end AND saved_slot.tanggal_selesai > :slot_start)
                           )"
                    );
                    $overlap->execute([
                        'room_id' => $roomId,
                        'legacy_end' => $slot['end']->format('Y-m-d H:i:s'),
                        'legacy_start' => $slot['start']->format('Y-m-d H:i:s'),
                        'slot_end' => $slot['end']->format('Y-m-d H:i:s'),
                        'slot_start' => $slot['start']->format('Y-m-d H:i:s'),
                    ]);
                    if ((int) $overlap->fetchColumn() > 0) {
                        throw new DomainException('Ruangan sudah memiliki booking pada salah satu jadwal tersebut.');
                    }
                }
            }
            $roomLabIds = array_values(array_unique($roomLabIds));
            $toolLabIds = [];
            foreach ($toolsWanted as $toolId => $quantity) {
                $toolCheck = $pdo->prepare('SELECT stok_tersedia, id_lab FROM alat WHERE id_alat = :id FOR UPDATE');
                $toolCheck->execute(['id' => $toolId]);
                $tool = $toolCheck->fetch();
                if (!$tool || (int) $tool['stok_tersedia'] < $quantity) {
                    throw new DomainException('Salah satu alat tidak tersedia atau stoknya tidak cukup.');
                }
                if ($roomLabIds && !in_array((int) $tool['id_lab'], $roomLabIds, true)) {
                    throw new DomainException('Alat yang dipilih harus berasal dari laboratorium ruangan yang dipilih.');
                }
                $toolLabIds[] = (int) $tool['id_lab'];
            }
            $bookingLabIds = array_values(array_unique(array_merge($roomLabIds, $toolLabIds)));
            if (count($bookingLabIds) !== 1) {
                throw new DomainException('Satu pengajuan booking hanya dapat berisi ruangan dan alat dari satu laboratorium.');
            }
            $aslabCheck = $pdo->prepare(
                "SELECT id_pengguna, id_lab
                 FROM pengguna
                 WHERE id_pengguna = :id AND role = 'aslab'
                 FOR UPDATE"
            );
            $aslabCheck->execute(['id' => $aslabId]);
            $aslab = $aslabCheck->fetch();
            if (!$aslab || (int) $aslab['id_lab'] !== $bookingLabIds[0]) {
                throw new DomainException('Pilih Aslab yang bertugas di laboratorium fasilitas yang dibooking.');
            }
            $insertBooking = $pdo->prepare(
                "INSERT INTO booking
                    (tanggal_pengajuan, tanggal_mulai, tanggal_selesai, status_booking, keperluan,
                     id_pengguna_pemohon, id_pengguna_penanggung_jawab, kontak_whatsapp, konfirmasi_kontak)
                 VALUES (NOW(), :start_time, :end_time, 'Menunggu konfirmasi Aslab', :purpose,
                         :student_id, :aslab_id, :contact, 1)"
            );
            $insertBooking->execute([
                'start_time' => $start->format('Y-m-d H:i:s'),
                'end_time' => $end->format('Y-m-d H:i:s'),
                'purpose' => $purpose,
                'student_id' => $user['id_pengguna'],
                'aslab_id' => $aslabId,
                'contact' => $contact,
            ]);
            $bookingId = (int) $pdo->lastInsertId();
            $insertSlot = $pdo->prepare(
                'INSERT INTO booking_jadwal (id_booking, tanggal_mulai, tanggal_selesai)
                 VALUES (:booking_id, :start_time, :end_time)'
            );
            foreach ($slots as $slot) {
                $insertSlot->execute([
                    'booking_id' => $bookingId,
                    'start_time' => $slot['start']->format('Y-m-d H:i:s'),
                    'end_time' => $slot['end']->format('Y-m-d H:i:s'),
                ]);
            }
            $insertTool = $pdo->prepare(
                'INSERT INTO pemesanan_alat (jumlah, id_booking, id_alat) VALUES (:quantity, :booking_id, :tool_id)'
            );
            foreach ($toolsWanted as $toolId => $quantity) {
                $insertTool->execute(['quantity' => $quantity, 'booking_id' => $bookingId, 'tool_id' => $toolId]);
            }
            $insertRoom = $pdo->prepare(
                'INSERT INTO pemesanan_ruangan (id_booking, id_ruangan) VALUES (:booking_id, :room_id)'
            );
            foreach ($roomIds as $roomId) {
                $insertRoom->execute(['booking_id' => $bookingId, 'room_id' => $roomId]);
            }
            $pdo->commit();
            $transactionStarted = false;
            set_flash('success', 'Pengajuan booking terkirim ke Aslab.');
            redirect_dashboard('bookings');
        }

        if ($action === 'review_aslab') {
            require_role($user, ['aslab']);
            $bookingId = post_int('id_booking');
            $decision = (string) ($_POST['decision'] ?? '');
            $reason = trim((string) ($_POST['alasan'] ?? ''));
            $aslabNote = trim((string) ($_POST['catatan_aslab'] ?? ''));
            if ($bookingId < 1 || !in_array($decision, ['forward', 'reject'], true)) {
                throw new DomainException('Keputusan booking tidak valid.');
            }
            if (mb_strlen($reason) > 1000 || mb_strlen($aslabNote) > 5000) {
                throw new DomainException('Catatan keputusan melebihi batas karakter.');
            }
            if ($decision === 'reject' && $reason === '') {
                throw new DomainException('Alasan penolakan wajib diisi.');
            }
            $pdo->beginTransaction();
            $transactionStarted = true;
            $query = $pdo->prepare(
                "SELECT id_booking FROM booking
                 WHERE id_booking = :id AND id_pengguna_penanggung_jawab = :aslab_id
                   AND status_booking = 'Menunggu konfirmasi Aslab'
                 FOR UPDATE"
            );
            $query->execute(['id' => $bookingId, 'aslab_id' => $user['id_pengguna']]);
            if (!$query->fetchColumn()) {
                throw new DomainException('Pengajuan tidak ditemukan atau sudah diproses.');
            }
            $status = $decision === 'forward' ? 'Menunggu persetujuan SE' : 'Ditolak Aslab';
            $decisionText = $decision === 'forward' ? 'Diteruskan ke SE' : 'Ditolak Aslab';
            $update = $pdo->prepare('UPDATE booking SET status_booking = :status, catatan_aslab = :note WHERE id_booking = :id');
            $update->execute(['status' => $status, 'note' => $decision === 'forward' ? ($aslabNote ?: null) : null, 'id' => $bookingId]);
            $approval = $pdo->prepare(
                'INSERT INTO persetujuan (keputusan, alasan_penolakan, tanggal_keputusan, id_pengguna, id_booking)
                 VALUES (:decision, :reason, NOW(), :user_id, :booking_id)'
            );
            $approval->execute([
                'decision' => $decisionText,
                'reason' => $decision === 'reject' ? $reason : null,
                'user_id' => $user['id_pengguna'],
                'booking_id' => $bookingId,
            ]);
            $pdo->commit();
            $transactionStarted = false;
            set_flash('success', $decision === 'forward' ? 'Pengajuan diteruskan ke SE.' : 'Pengajuan booking ditolak.');
            redirect_dashboard('requests');
        }

        if ($action === 'review_se') {
            require_role($user, ['se']);
            $bookingId = post_int('id_booking');
            $decision = (string) ($_POST['decision'] ?? '');
            $reason = trim((string) ($_POST['alasan'] ?? ''));
            if ($bookingId < 1 || !in_array($decision, ['approve', 'reject'], true)) {
                throw new DomainException('Keputusan booking tidak valid.');
            }
            if (mb_strlen($reason) > 1000) {
                throw new DomainException('Alasan penolakan maksimal 1000 karakter.');
            }
            if ($decision === 'reject' && $reason === '') {
                throw new DomainException('Alasan penolakan wajib diisi.');
            }
            $pdo->beginTransaction();
            $transactionStarted = true;
            $query = $pdo->prepare(
                "SELECT id_booking FROM booking
                 WHERE id_booking = :id AND status_booking = 'Menunggu persetujuan SE'
                 FOR UPDATE"
            );
            $query->execute(['id' => $bookingId]);
            if (!$query->fetchColumn()) {
                throw new DomainException('Pengajuan tidak ditemukan atau sudah diproses.');
            }
            if ($decision === 'approve') {
                $stockQuery = $pdo->prepare(
                    'SELECT a.id_alat, a.stok_tersedia, pa.jumlah, a.nama_alat
                     FROM pemesanan_alat pa JOIN alat a ON a.id_alat = pa.id_alat
                     WHERE pa.id_booking = :booking_id FOR UPDATE'
                );
                $stockQuery->execute(['booking_id' => $bookingId]);
                foreach ($stockQuery->fetchAll() as $item) {
                    if ((int) $item['stok_tersedia'] < (int) $item['jumlah']) {
                        throw new DomainException('Stok ' . $item['nama_alat'] . ' tidak cukup untuk menyetujui booking.');
                    }
                    $deduct = $pdo->prepare(
                        "UPDATE alat
                         SET stok_tersedia = stok_tersedia - :quantity_to_deduct,
                             status_alat = IF(stok_tersedia = 0, 'Habis', 'Tersedia')
                         WHERE id_alat = :id AND stok_tersedia >= :minimum_stock"
                    );
                    $deduct->execute([
                        'quantity_to_deduct' => $item['jumlah'],
                        'minimum_stock' => $item['jumlah'],
                        'id' => $item['id_alat'],
                    ]);
                    if ($deduct->rowCount() !== 1) {
                        throw new DomainException('Stok berubah saat diproses. Muat ulang dan periksa inventori.');
                    }
                }
            }
            $status = $decision === 'approve' ? 'Disetujui' : 'Ditolak SE';
            $update = $pdo->prepare('UPDATE booking SET status_booking = :status WHERE id_booking = :id');
            $update->execute(['status' => $status, 'id' => $bookingId]);
            $approval = $pdo->prepare(
                'INSERT INTO persetujuan (keputusan, alasan_penolakan, tanggal_keputusan, id_pengguna, id_booking)
                 VALUES (:decision, :reason, NOW(), :user_id, :booking_id)'
            );
            $approval->execute([
                'decision' => $decision === 'approve' ? 'Disetujui' : 'Ditolak',
                'reason' => $decision === 'reject' ? $reason : null,
                'user_id' => $user['id_pengguna'],
                'booking_id' => $bookingId,
            ]);
            $pdo->commit();
            $transactionStarted = false;
            set_flash('success', $decision === 'approve' ? 'Booking disetujui dan stok alat dicadangkan.' : 'Booking ditolak.');
            redirect_dashboard('approvals');
        }

        if ($action === 'handover') {
            require_role($user, ['aslab']);
            $bookingId = post_int('id_booking');
            $pdo->beginTransaction();
            $transactionStarted = true;
            $booking = $pdo->prepare(
                "SELECT id_booking, id_pengguna_pemohon FROM booking
                 WHERE id_booking = :id AND id_pengguna_penanggung_jawab = :aslab_id
                   AND status_booking = 'Disetujui'
                 FOR UPDATE"
            );
            $booking->execute(['id' => $bookingId, 'aslab_id' => $user['id_pengguna']]);
            $row = $booking->fetch();
            if (!$row) {
                throw new DomainException('Booking tidak ditemukan atau belum disetujui.');
            }
            $exists = $pdo->prepare('SELECT id_peminjaman FROM peminjaman WHERE id_booking = :id');
            $exists->execute(['id' => $bookingId]);
            if ($exists->fetchColumn()) {
                throw new DomainException('Serah terima booking ini sudah dicatat.');
            }
            $loan = $pdo->prepare(
                "INSERT INTO peminjaman
                    (kondisi_saat_kembali, waktu_ambil_aktual, waktu_kembali_aktual, status_peminjaman,
                     keterangan_pengembalian, id_pengguna, id_booking)
                 VALUES (NULL, NOW(), NULL, 'Dipinjam', NULL, :student_id, :booking_id)"
            );
            $loan->execute(['student_id' => $row['id_pengguna_pemohon'], 'booking_id' => $bookingId]);
            $pdo->prepare("UPDATE booking SET status_booking = 'Dipinjam' WHERE id_booking = :id")
                ->execute(['id' => $bookingId]);
            $pdo->commit();
            $transactionStarted = false;
            set_flash('success', 'Serah terima alat/ruangan berhasil dicatat.');
            redirect_dashboard('loans');
        }

        if ($action === 'return_loan') {
            require_role($user, ['aslab']);
            $bookingId = post_int('id_booking');
            $returnRaw = trim((string) ($_POST['waktu_kembali'] ?? ''));
            $returnedAt = DateTime::createFromFormat('Y-m-d\TH:i', $returnRaw);
            $postedConditions = $_POST['kondisi_alat'] ?? [];
            $aslabNotes = trim((string) ($_POST['catatan_aslab'] ?? ''));
            $studentExplanation = trim((string) ($_POST['penjelasan_mahasiswa'] ?? ''));
            $roomCondition = trim((string) ($_POST['kondisi_ruangan'] ?? ''));
            $followupPlan = trim((string) ($_POST['rencana_tindak_lanjut'] ?? ''));
            if (!$returnedAt || $returnedAt->format('Y-m-d\TH:i') !== $returnRaw ||
                $returnedAt > (new DateTime())->modify('+5 minutes') ||
                !is_array($postedConditions) || mb_strlen($aslabNotes) > 5000 ||
                mb_strlen($studentExplanation) > 5000 || mb_strlen($roomCondition) > 2000 ||
                mb_strlen($followupPlan) > 2000) {
                throw new DomainException('Data pemeriksaan pengembalian tidak valid.');
            }
            $pdo->beginTransaction();
            $transactionStarted = true;
            $query = $pdo->prepare(
                "SELECT b.id_booking, p.id_peminjaman
                 FROM booking b JOIN peminjaman p ON p.id_booking = b.id_booking
                 WHERE b.id_booking = :id AND b.id_pengguna_penanggung_jawab = :aslab_id
                   AND b.status_booking = 'Dipinjam' AND p.status_peminjaman = 'Dipinjam'
                 FOR UPDATE"
            );
            $query->execute(['id' => $bookingId, 'aslab_id' => $user['id_pengguna']]);
            $row = $query->fetch();
            if (!$row) {
                throw new DomainException('Data peminjaman tidak ditemukan atau sudah dikembalikan.');
            }
            $itemsQuery = $pdo->prepare(
                'SELECT a.id_alat, a.nama_alat, pa.jumlah
                 FROM pemesanan_alat pa JOIN alat a ON a.id_alat = pa.id_alat
                 WHERE pa.id_booking = :booking_id FOR UPDATE'
            );
            $itemsQuery->execute(['booking_id' => $bookingId]);
            $items = $itemsQuery->fetchAll();
            $returnItems = [];
            $hasIssues = false;
            foreach ($items as $item) {
                $toolId = (int) $item['id_alat'];
                $counts = $postedConditions[$toolId] ?? null;
                if (!is_array($counts)) {
                    throw new DomainException('Isi pemeriksaan untuk setiap alat yang dipinjam.');
                }
                $good = filter_var($counts['baik'] ?? null, FILTER_VALIDATE_INT);
                $damaged = filter_var($counts['rusak'] ?? null, FILTER_VALIDATE_INT);
                $lost = filter_var($counts['hilang'] ?? null, FILTER_VALIDATE_INT);
                if ($good === false || $damaged === false || $lost === false ||
                    $good < 0 || $damaged < 0 || $lost < 0 ||
                    $good + $damaged + $lost !== (int) $item['jumlah']) {
                    throw new DomainException('Jumlah baik, rusak, dan hilang harus sama dengan jumlah yang dipinjam untuk setiap alat.');
                }
                $returnItems[$toolId] = ['baik' => $good, 'rusak' => $damaged, 'hilang' => $lost];
                $hasIssues = $hasIssues || $damaged > 0 || $lost > 0;
            }
            if (count($postedConditions) !== count($items) || $roomCondition === '' ||
                ($hasIssues && ($aslabNotes === '' || $studentExplanation === '' || $followupPlan === ''))) {
                throw new DomainException('Lengkapi kondisi ruangan. Jika ada alat bermasalah, isi catatan Aslab, penjelasan mahasiswa, dan rencana tindak lanjut.');
            }
            $issue = $pdo->prepare(
                'INSERT INTO kerusakan_kehilangan
                    (jenis, tindak_lanjut, tanggal_catat, deskripsi, status_penanganan,
                     id_pengguna_pencatat, id_pengguna_pendamping, id_peminjaman, id_alat)
                 VALUES (:type, NULL, NOW(), :description, :status, :reporter, :companion, :loan_id, :tool_id)'
            );
            $summaryLines = [];
            foreach ($items as $item) {
                $toolId = (int) $item['id_alat'];
                $counts = $returnItems[$toolId];
                $summaryLines[] = $item['nama_alat'] . ': baik ' . $counts['baik'] .
                    ', rusak ' . $counts['rusak'] . ', hilang ' . $counts['hilang'];
                if ($counts['hilang'] > 0) {
                    $restore = $pdo->prepare(
                        "UPDATE alat
                         SET jumlah_total = GREATEST(0, jumlah_total - :quantity)
                         WHERE id_alat = :id"
                    );
                    $restore->execute(['quantity' => $counts['hilang'], 'id' => $toolId]);
                }
                if ($counts['baik'] > 0) {
                    $pdo->prepare(
                        "UPDATE alat
                         SET stok_tersedia = LEAST(jumlah_total, stok_tersedia + :quantity)
                         WHERE id_alat = :id"
                    )->execute(['quantity' => $counts['baik'], 'id' => $toolId]);
                }
                if ($counts['rusak'] > 0) {
                    $pdo->prepare(
                        "UPDATE alat SET kondisi = 'Perlu pemeriksaan', status_alat = 'Perlu pemeriksaan'
                         WHERE id_alat = :id"
                    )->execute(['id' => $toolId]);
                    $issue->execute([
                        'type' => 'Kerusakan',
                        'description' => 'Jumlah terdampak: ' . $counts['rusak'] . "\n" .
                            'Catatan Aslab: ' . $aslabNotes . "\nPenjelasan mahasiswa: " . $studentExplanation .
                            "\nKondisi ruangan: " . $roomCondition . "\nRencana tindak lanjut: " . $followupPlan,
                        'status' => 'Menunggu tindak lanjut',
                        'reporter' => $user['id_pengguna'],
                        'companion' => $user['id_pengguna'],
                        'loan_id' => $row['id_peminjaman'],
                        'tool_id' => $toolId,
                    ]);
                }
                if ($counts['hilang'] > 0) {
                    $issue->execute([
                        'type' => 'Kehilangan',
                        'description' => 'Jumlah terdampak: ' . $counts['hilang'] . "\n" .
                            'Catatan Aslab: ' . $aslabNotes . "\nPenjelasan mahasiswa: " . $studentExplanation .
                            "\nKondisi ruangan: " . $roomCondition . "\nRencana tindak lanjut: " . $followupPlan,
                        'status' => 'Menunggu tindak lanjut',
                        'reporter' => $user['id_pengguna'],
                        'companion' => $user['id_pengguna'],
                        'loan_id' => $row['id_peminjaman'],
                        'tool_id' => $toolId,
                    ]);
                }
                $pdo->prepare(
                    "UPDATE alat
                     SET status_alat = CASE
                         WHEN kondisi IN ('Belum diperiksa', 'Perlu pemeriksaan') THEN 'Perlu pemeriksaan'
                         WHEN stok_tersedia = 0 THEN 'Habis'
                         ELSE 'Tersedia'
                     END
                     WHERE id_alat = :id AND kondisi <> 'Perlu pemeriksaan'"
                )->execute(['id' => $toolId]);
            }
            $description = 'Catatan Aslab: ' . ($aslabNotes !== '' ? $aslabNotes : 'Tidak ada catatan tambahan.') .
                "\nPenjelasan mahasiswa: " . ($studentExplanation !== '' ? $studentExplanation : 'Tidak ada laporan kerusakan.') .
                "\nKondisi ruangan: " . $roomCondition . "\nPemeriksaan alat:\n- " . implode("\n- ", $summaryLines) .
                ($followupPlan !== '' ? "\nRencana tindak lanjut: " . $followupPlan : '');
            $condition = $hasIssues ? 'Perlu tindak lanjut' : 'Baik';
            $loanUpdate = $pdo->prepare(
                "UPDATE peminjaman
                 SET kondisi_saat_kembali = :condition, waktu_kembali_aktual = :returned_at,
                     status_peminjaman = 'Dikembalikan', keterangan_pengembalian = :description
                 WHERE id_peminjaman = :id"
            );
            $loanUpdate->execute([
                'condition' => $condition,
                'returned_at' => $returnedAt->format('Y-m-d H:i:s'),
                'description' => $description !== '' ? $description : null,
                'id' => $row['id_peminjaman'],
            ]);
            $pdo->prepare("UPDATE booking SET status_booking = 'Dikembalikan' WHERE id_booking = :id")
                ->execute(['id' => $bookingId]);
            $pdo->commit();
            $transactionStarted = false;
            set_flash('success', !$hasIssues
                ? 'Pengembalian dicatat dan stok alat dikembalikan.'
                : 'Pengembalian dan laporan kondisi berhasil dicatat untuk tindak lanjut SE.');
            redirect_dashboard('loans');
        }

        if ($action === 'add_lab') {
            require_role($user, ['se']);
            $name = trim((string) ($_POST['nama_lab'] ?? ''));
            $function = trim((string) ($_POST['fungsi_lab'] ?? ''));
            if ($name === '' || mb_strlen($name) > 100) {
                throw new DomainException('Nama laboratorium wajib diisi (maksimal 100 karakter).');
            }
            $statement = $pdo->prepare('INSERT INTO laboratorium (nama_lab, fungsi_lab) VALUES (:name, :function)');
            $statement->execute(['name' => $name, 'function' => $function !== '' ? $function : null]);
            set_flash('success', 'Laboratorium berhasil ditambahkan.');
            redirect_dashboard('inventory');
        }

        if ($action === 'add_tool') {
            require_role($user, ['se']);
            $name = trim((string) ($_POST['nama_alat'] ?? ''));
            $labId = post_int('id_lab');
            $total = post_int('jumlah_total');
            if ($name === '' || mb_strlen($name) > 100 || $labId < 1 || $total < 1) {
                throw new DomainException('Nama alat, laboratorium, dan jumlah minimal satu wajib diisi.');
            }
            $statement = $pdo->prepare(
                'INSERT INTO alat (stok_tersedia, kondisi, nama_alat, status_alat, jumlah_total, id_lab)
                 VALUES (:stock, :condition, :name, :status, :total, :lab_id)'
            );
            $statement->execute([
                'stock' => $total,
                'condition' => 'Baik',
                'name' => $name,
                'status' => 'Tersedia',
                'total' => $total,
                'lab_id' => $labId,
            ]);
            set_flash('success', 'Alat berhasil ditambahkan ke inventori.');
            redirect_dashboard('inventory');
        }

        if ($action === 'add_room') {
            require_role($user, ['se']);
            $name = trim((string) ($_POST['nama_ruangan'] ?? ''));
            $labId = post_int('id_lab');
            $capacity = post_int('kapasitas');
            if ($name === '' || mb_strlen($name) > 100 || $labId < 1 || $capacity < 1) {
                throw new DomainException('Nama ruangan, laboratorium, dan kapasitas minimal satu wajib diisi.');
            }
            $statement = $pdo->prepare(
                'INSERT INTO ruangan (status_ruangan, kapasitas, nama_ruangan, id_lab)
                 VALUES (:status, :capacity, :name, :lab_id)'
            );
            $statement->execute([
                'status' => 'Tersedia',
                'capacity' => $capacity,
                'name' => $name,
                'lab_id' => $labId,
            ]);
            set_flash('success', 'Ruangan berhasil ditambahkan ke inventori.');
            redirect_dashboard('inventory');
        }

        if ($action === 'restock_tool') {
            require_role($user, ['se']);
            $toolId = post_int('id_alat');
            $quantity = post_int('quantity');
            if ($toolId < 1 || $quantity < 1) {
                throw new DomainException('Pilih alat dan jumlah penambahan stok minimal satu.');
            }
            $statement = $pdo->prepare(
                "UPDATE alat
                 SET jumlah_total = jumlah_total + :total_quantity,
                     stok_tersedia = stok_tersedia + :available_quantity,
                     status_alat = 'Tersedia'
                 WHERE id_alat = :id"
            );
            $statement->execute([
                'total_quantity' => $quantity,
                'available_quantity' => $quantity,
                'id' => $toolId,
            ]);
            if ($statement->rowCount() !== 1) {
                throw new DomainException('Alat tidak ditemukan.');
            }
            set_flash('success', 'Stok alat berhasil diperbarui.');
            redirect_dashboard('inventory');
        }

        if ($action === 'update_tool') {
            require_role($user, ['se']);
            $toolId = post_int('id_alat');
            $total = post_int('jumlah_total');
            $available = post_int('stok_tersedia');
            $condition = (string) ($_POST['kondisi'] ?? '');
            if ($toolId < 1 || $total < 0 || $available < 0 || $available > $total ||
                !in_array($condition, ['Belum diperiksa', 'Perlu pemeriksaan', 'Baik', 'Rusak'], true) ||
                (in_array($condition, ['Belum diperiksa', 'Rusak'], true) && $available !== 0)) {
                throw new DomainException('Jumlah dan kondisi inventori alat tidak valid.');
            }
            $pdo->beginTransaction();
            $transactionStarted = true;
            $current = $pdo->prepare('SELECT id_alat FROM alat WHERE id_alat = :id FOR UPDATE');
            $current->execute(['id' => $toolId]);
            if (!$current->fetchColumn()) {
                throw new DomainException('Alat tidak ditemukan.');
            }
            $reservedQuery = $pdo->prepare(
                "SELECT COALESCE(SUM(pa.jumlah), 0)
                 FROM pemesanan_alat pa
                 JOIN booking b ON b.id_booking = pa.id_booking
                 WHERE pa.id_alat = :tool_id
                   AND b.status_booking IN ('Disetujui', 'Dipinjam')"
            );
            $reservedQuery->execute(['tool_id' => $toolId]);
            $reserved = (int) $reservedQuery->fetchColumn();
            if ($total < $reserved || $available > $total - $reserved) {
                throw new DomainException('Jumlah baru tidak boleh mengurangi unit yang sedang dipesan atau dipinjam.');
            }
            $status = in_array($condition, ['Belum diperiksa', 'Perlu pemeriksaan'], true)
                ? 'Perlu pemeriksaan'
                : ($condition === 'Rusak' ? 'Perlu perbaikan' : ($available === 0 ? 'Habis' : 'Tersedia'));
            $update = $pdo->prepare(
                'UPDATE alat
                 SET jumlah_total = :total, stok_tersedia = :available, kondisi = :condition, status_alat = :status
                 WHERE id_alat = :id'
            );
            $update->execute([
                'total' => $total,
                'available' => $available,
                'condition' => $condition,
                'status' => $status,
                'id' => $toolId,
            ]);
            $pdo->commit();
            $transactionStarted = false;
            set_flash('success', 'Jumlah dan kondisi inventori alat berhasil diperbarui.');
            redirect_dashboard('inventory');
        }

        if ($action === 'update_room') {
            require_role($user, ['se']);
            $roomId = post_int('id_ruangan');
            $capacity = post_int('kapasitas');
            $status = (string) ($_POST['status_ruangan'] ?? '');
            if ($roomId < 1 || $capacity < 0 ||
                !in_array($status, ['Belum diperiksa', 'Tersedia', 'Tidak tersedia'], true)) {
                throw new DomainException('Kapasitas atau status ruangan tidak valid.');
            }
            $exists = $pdo->prepare('SELECT id_ruangan FROM ruangan WHERE id_ruangan = :id');
            $exists->execute(['id' => $roomId]);
            if (!$exists->fetchColumn()) {
                throw new DomainException('Ruangan tidak ditemukan.');
            }
            $update = $pdo->prepare(
                'UPDATE ruangan SET kapasitas = :capacity, status_ruangan = :status WHERE id_ruangan = :id'
            );
            $update->execute(['capacity' => $capacity, 'status' => $status, 'id' => $roomId]);
            set_flash('success', 'Data kapasitas dan status ruangan berhasil diperbarui.');
            redirect_dashboard('inventory');
        }

        if ($action === 'followup_issue') {
            require_role($user, ['se']);
            $issueId = post_int('id_kasus');
            $followup = trim((string) ($_POST['tindak_lanjut'] ?? ''));
            $status = (string) ($_POST['status_penanganan'] ?? '');
            $restoredQuantity = post_int('jumlah_diperbaiki');
            if ($issueId < 1 || $followup === '' || mb_strlen($followup) > 5000 ||
                !in_array($status, ['Dalam proses', 'Selesai'], true) || $restoredQuantity < 0 ||
                ($restoredQuantity > 0 && $status !== 'Selesai')) {
                throw new DomainException('Isi tindak lanjut dan pilih status penanganan yang valid.');
            }
            $pdo->beginTransaction();
            $transactionStarted = true;
            $exists = $pdo->prepare(
                'SELECT id_kasus, id_alat, jenis, deskripsi, status_penanganan
                 FROM kerusakan_kehilangan WHERE id_kasus = :id FOR UPDATE'
            );
            $exists->execute(['id' => $issueId]);
            $issueRow = $exists->fetch();
            if (!$issueRow) {
                throw new DomainException('Laporan kondisi tidak ditemukan.');
            }
            if ($issueRow['status_penanganan'] === 'Selesai') {
                throw new DomainException('Laporan ini sudah selesai ditangani.');
            }
            if ($restoredQuantity > 0 || ($status === 'Selesai' && $issueRow['jenis'] === 'Kerusakan')) {
                if ($issueRow['jenis'] !== 'Kerusakan' ||
                    !preg_match('/^Jumlah terdampak:\s*(\d+)/', (string) $issueRow['deskripsi'], $matches)) {
                    throw new DomainException('Jumlah alat terdampak tidak ditemukan pada laporan.');
                }
                $affectedCount = (int) $matches[1];
                if ($restoredQuantity > $affectedCount) {
                    throw new DomainException('Jumlah alat yang dipulihkan melebihi jumlah yang rusak.');
                }
                $stockQuery = $pdo->prepare(
                    'SELECT stok_tersedia, jumlah_total FROM alat WHERE id_alat = :tool_id FOR UPDATE'
                );
                $stockQuery->execute(['tool_id' => $issueRow['id_alat']]);
                $stock = $stockQuery->fetch();
                $unavailable = $stock ? (int) $stock['jumlah_total'] - (int) $stock['stok_tersedia'] : 0;
                if (!$stock || $unavailable < $affectedCount) {
                    throw new DomainException('Stok alat berubah sejak laporan dibuat. Periksa inventori sebelum menyelesaikan kasus.');
                }
                $disposeCount = $status === 'Selesai' ? $affectedCount - $restoredQuantity : 0;
                if ($restoredQuantity > 0) {
                    $pdo->prepare(
                        "UPDATE alat
                         SET stok_tersedia = stok_tersedia + :quantity,
                             kondisi = 'Baik',
                             status_alat = 'Tersedia'
                         WHERE id_alat = :tool_id"
                    )->execute(['quantity' => $restoredQuantity, 'tool_id' => $issueRow['id_alat']]);
                }
                if ($disposeCount > 0) {
                    $pdo->prepare(
                        "UPDATE alat
                         SET jumlah_total = jumlah_total - :quantity,
                             kondisi = 'Baik',
                             status_alat = IF(stok_tersedia = 0, 'Habis', 'Tersedia')
                         WHERE id_alat = :tool_id"
                    )->execute(['quantity' => $disposeCount, 'tool_id' => $issueRow['id_alat']]);
                }
            }
            $statement = $pdo->prepare(
                'UPDATE kerusakan_kehilangan
                 SET tindak_lanjut = :followup, status_penanganan = :status
                 WHERE id_kasus = :id'
            );
            $statement->execute(['followup' => $followup, 'status' => $status, 'id' => $issueId]);
            $pdo->commit();
            $transactionStarted = false;
            set_flash('success', 'Tindak lanjut laporan berhasil disimpan.');
            redirect_dashboard('incidents');
        }

        if ($action === 'update_aslab_lab') {
            require_role($user, ['se']);
            $aslabId = post_int('id_pengguna_aslab');
            $labId = post_int('id_lab');
            $aslabCheck = $pdo->prepare("SELECT id_pengguna FROM pengguna WHERE id_pengguna = :id AND role = 'aslab'");
            $aslabCheck->execute(['id' => $aslabId]);
            if (!$aslabCheck->fetchColumn()) {
                throw new DomainException('Akun Aslab tidak ditemukan.');
            }
            $labCheck = $pdo->prepare('SELECT id_lab FROM laboratorium WHERE id_lab = :id');
            $labCheck->execute(['id' => $labId]);
            if (!$labCheck->fetchColumn()) {
                throw new DomainException('Laboratorium yang dipilih tidak ditemukan.');
            }
            $update = $pdo->prepare("UPDATE pengguna SET id_lab = :lab_id WHERE id_pengguna = :id AND role = 'aslab'");
            $update->execute(['lab_id' => $labId, 'id' => $aslabId]);
            set_flash('success', 'Laboratorium Aslab berhasil diperbarui.');
            redirect_dashboard('staff');
        }

        if ($action === 'create_aslab') {
            require_role($user, ['se']);
            $name = trim((string) ($_POST['nama'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $password = (string) ($_POST['password'] ?? '');
            $labId = post_int('id_lab');
            if ($name === '' || mb_strlen($name) > 100 ||
                !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100 ||
                strlen($password) < 10 || $labId < 1) {
                throw new DomainException('Isi nama, email, password minimal 10 karakter, dan laboratorium yang valid.');
            }
            $labCheck = $pdo->prepare('SELECT id_lab FROM laboratorium WHERE id_lab = :id');
            $labCheck->execute(['id' => $labId]);
            if (!$labCheck->fetchColumn()) {
                throw new DomainException('Laboratorium yang dipilih tidak ditemukan.');
            }
            $statement = $pdo->prepare(
                'INSERT INTO pengguna (email, password, role, id_lab, nama, nim_pengguna)
                 VALUES (:email, :password, :role, :lab_id, :name, NULL)'
            );
            $statement->execute([
                'email' => $email,
                'password' => password_hash($password, PASSWORD_DEFAULT),
                'role' => 'aslab',
                'lab_id' => $labId,
                'name' => $name,
            ]);
            set_flash('success', 'Akun Aslab berhasil dibuat.');
            redirect_dashboard('staff');
        }

        action_error('Aksi tidak dikenali.', $section);
    } catch (DomainException $exception) {
        if ($transactionStarted && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        action_error($exception->getMessage(), $section);
    } catch (PDOException $exception) {
        if ($transactionStarted && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('IndLab+ dashboard action failed: ' . $exception->getMessage());
        $message = $exception->getCode() === '23000'
            ? 'Data tidak dapat disimpan karena email atau relasi data sudah digunakan.'
            : 'Aksi gagal disimpan ke database. Periksa input dan coba lagi.';
        action_error($message, $section);
    }
}

$flash = take_flash();
$labs = $pdo->query('SELECT id_lab, nama_lab, fungsi_lab FROM laboratorium ORDER BY nama_lab')->fetchAll();
$tools = $pdo->query(
    'SELECT a.*, l.nama_lab FROM alat a JOIN laboratorium l ON l.id_lab = a.id_lab ORDER BY a.nama_alat'
)->fetchAll();
$rooms = $pdo->query(
    'SELECT r.*, l.nama_lab FROM ruangan r JOIN laboratorium l ON l.id_lab = r.id_lab ORDER BY r.nama_ruangan'
)->fetchAll();
$aslabs = $pdo->query(
    'SELECT p.id_pengguna, p.nama, p.email, p.id_lab, l.nama_lab
     FROM pengguna p
     LEFT JOIN laboratorium l ON l.id_lab = p.id_lab
     WHERE p.role = \'aslab\'
     ORDER BY p.nama'
)->fetchAll();
$bookingAslabs = array_values(array_filter($aslabs, static fn (array $aslab): bool =>
    $aslab['id_lab'] !== null));
$bookings = booking_query($role, (int) $user['id_pengguna']);
$selectedBookingId = filter_var($_GET['booking_id'] ?? 0, FILTER_VALIDATE_INT);
$selectedBookingId = $selectedBookingId === false ? 0 : (int) $selectedBookingId;
$selectedBooking = null;
foreach ($bookings as $booking) {
    if ((int) $booking['id_booking'] === $selectedBookingId) {
        $selectedBooking = $booking;
        break;
    }
}
$aslabQueue = array_values(array_filter($bookings, static fn (array $booking): bool =>
    $booking['status_booking'] === 'Menunggu konfirmasi Aslab'));
$approvalQueue = array_values(array_filter($bookings, static fn (array $booking): bool =>
    $booking['status_booking'] === 'Menunggu persetujuan SE'));

$incidentSql = "SELECT k.*, a.nama_alat, p.nama AS pencatat_nama, b.id_booking
                FROM kerusakan_kehilangan k
                JOIN alat a ON a.id_alat = k.id_alat
                JOIN pengguna p ON p.id_pengguna = k.id_pengguna_pencatat
                JOIN peminjaman loan ON loan.id_peminjaman = k.id_peminjaman
                JOIN booking b ON b.id_booking = loan.id_booking";
if ($role === 'aslab') {
    $incidentSql .= ' WHERE k.id_pengguna_pencatat = ' . (int) $user['id_pengguna'] .
        ' OR k.id_pengguna_pendamping = ' . (int) $user['id_pengguna'];
}
$incidentSql .= ' ORDER BY k.tanggal_catat DESC, k.id_kasus DESC';
$incidents = $pdo->query($incidentSql)->fetchAll();
$toolStats = $pdo->query(
    "SELECT a.id_alat,
            (SELECT COALESCE(SUM(pa.jumlah), 0)
             FROM pemesanan_alat pa JOIN booking b ON b.id_booking = pa.id_booking
             WHERE pa.id_alat = a.id_alat AND b.status_booking = 'Dipinjam') AS jumlah_dipinjam,
            (SELECT COALESCE(SUM(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(k.deskripsi, CHAR(10), 1), ': ', -1) AS UNSIGNED)), 0)
             FROM kerusakan_kehilangan k
             WHERE k.id_alat = a.id_alat AND k.jenis = 'Kerusakan' AND k.status_penanganan <> 'Selesai') AS jumlah_rusak,
            (SELECT COALESCE(SUM(CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(k.deskripsi, CHAR(10), 1), ': ', -1) AS UNSIGNED)), 0)
             FROM kerusakan_kehilangan k
             WHERE k.id_alat = a.id_alat AND k.jenis = 'Kehilangan' AND k.status_penanganan <> 'Selesai') AS jumlah_hilang
     FROM alat a"
)->fetchAll();
$toolStatsById = [];
foreach ($toolStats as $stats) {
    $toolStatsById[(int) $stats['id_alat']] = $stats;
}
foreach ($tools as &$tool) {
    $stats = $toolStatsById[(int) $tool['id_alat']] ?? [];
    $tool['jumlah_dipinjam'] = (int) ($stats['jumlah_dipinjam'] ?? 0);
    $tool['jumlah_rusak'] = (int) ($stats['jumlah_rusak'] ?? 0);
    $tool['jumlah_hilang'] = (int) ($stats['jumlah_hilang'] ?? 0);
}
unset($tool);

$counts = [
    'total' => count($bookings),
    'waiting' => count(array_filter($bookings, static fn (array $item): bool =>
        in_array($item['status_booking'], $role === 'mahasiswa'
            ? ['Menunggu konfirmasi Aslab', 'Menunggu persetujuan SE']
            : [$role === 'aslab' ? 'Menunggu konfirmasi Aslab' : 'Menunggu persetujuan SE'], true))),
    'active' => count(array_filter($bookings, static fn (array $item): bool => $item['status_booking'] === 'Dipinjam')),
];
$sectionTitle = $sections[$role][$section];
$roleNames = ['mahasiswa' => 'Mahasiswa', 'aslab' => 'Asisten Laboratorium', 'se' => 'Student Employment'];
$dayNames = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
$monthNames = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$todayLabel = $dayNames[((int) date('N')) - 1] . ', ' . date('d') . ' ' . $monthNames[((int) date('n')) - 1] . ' ' . date('Y') . ' · ' . date('H:i') . ' WIB';
$pageDescriptions = [
    'home' => 'Ringkasan aktivitas dan peminjaman laboratorium Anda.',
    'catalog' => 'Temukan alat dan ruangan dari katalog laboratorium.',
    'schedule' => 'Lihat jadwal laboratorium minggu ini.',
    'bookings' => 'Pantau alur dan status setiap pengajuan.',
    'new_booking' => 'Pilih kebutuhan, waktu, dan Aslab untuk pengajuan Anda.',
    'contact' => 'Kontak Aslab yang terdaftar untuk koordinasi peminjaman.',
    'guide' => 'Ikuti alur pengajuan, pemeriksaan, dan pengembalian.',
    'requests' => 'Konfirmasi pengajuan dan koordinasikan serah terima.',
    'loans' => 'Catat serah terima, kondisi alat, dan pengembalian.',
    'approvals' => 'Tinjau pengajuan yang sudah dikonfirmasi Aslab.',
    'inventory' => 'Kelola stok, kondisi alat, dan informasi ruangan.',
    'incidents' => 'Tinjau laporan kerusakan dan tindak lanjut.',
    'staff' => 'Kelola akun Asisten Laboratorium.',
];
$catalogSearch = trim((string) ($_GET['q'] ?? ''));
$catalogLabId = filter_var($_GET['lab_id'] ?? 0, FILTER_VALIDATE_INT);
$catalogLabId = $catalogLabId === false ? 0 : (int) $catalogLabId;
$catalogType = (string) ($_GET['type'] ?? 'all');
if (!in_array($catalogType, ['all', 'tool', 'room'], true)) {
    $catalogType = 'all';
}
$matchesCatalog = static function (array $item) use ($catalogSearch, $catalogLabId): bool {
    $matchesName = $catalogSearch === '' ||
        mb_stripos((string) $item['nama_alat'], $catalogSearch) !== false ||
        mb_stripos((string) $item['nama_lab'], $catalogSearch) !== false;
    return $matchesName && ($catalogLabId === 0 || (int) $item['id_lab'] === $catalogLabId);
};
$catalogTools = $catalogType === 'room' ? [] : array_values(array_filter($tools, $matchesCatalog));
$catalogRooms = $catalogType === 'tool' ? [] : array_values(array_filter($rooms, static function (array $item) use ($catalogSearch, $catalogLabId): bool {
    $matchesName = $catalogSearch === '' ||
        mb_stripos((string) $item['nama_ruangan'], $catalogSearch) !== false ||
        mb_stripos((string) $item['nama_lab'], $catalogSearch) !== false;
    return $matchesName && ($catalogLabId === 0 || (int) $item['id_lab'] === $catalogLabId);
}));
$selectedToolId = filter_var($_GET['tool_id'] ?? 0, FILTER_VALIDATE_INT);
$selectedToolId = $selectedToolId === false ? 0 : (int) $selectedToolId;
$selectedRoomId = filter_var($_GET['room_id'] ?? 0, FILTER_VALIDATE_INT);
$selectedRoomId = $selectedRoomId === false ? 0 : (int) $selectedRoomId;
$selectedTool = null;
foreach ($catalogTools as $item) {
    if (($selectedToolId > 0 && (int) $item['id_alat'] === $selectedToolId) ||
        ($selectedToolId === 0 && $selectedRoomId === 0 && $selectedTool === null)) {
        $selectedTool = $item;
        if ($selectedToolId > 0) {
            break;
        }
    }
}
$selectedRoom = null;
foreach ($catalogRooms as $item) {
    if (($selectedRoomId > 0 && (int) $item['id_ruangan'] === $selectedRoomId) ||
        ($selectedRoomId === 0 && $selectedToolId === 0 && $selectedRoom === null)) {
        $selectedRoom = $item;
        if ($selectedRoomId > 0) {
            break;
        }
    }
}
$weekTimeZone = new DateTimeZone('Asia/Jakarta');
$requestedWeek = trim((string) ($_GET['week_start'] ?? ''));
$parsedWeek = $requestedWeek !== ''
    ? DateTimeImmutable::createFromFormat('!Y-m-d', $requestedWeek, $weekTimeZone)
    : false;
$weekStart = $parsedWeek &&
    $parsedWeek->format('Y-m-d') === $requestedWeek &&
    $parsedWeek->format('N') === '1'
        ? $parsedWeek
        : (new DateTimeImmutable('monday this week', $weekTimeZone))->setTime(0, 0);
$weekEnd = $weekStart->modify('+5 days');
$scheduleSql = "SELECT b.id_booking, b.keperluan, b.status_booking, p.nama AS pemohon_nama,
                       COALESCE(slot.tanggal_mulai, b.tanggal_mulai) AS slot_mulai,
                       COALESCE(slot.tanggal_selesai, b.tanggal_selesai) AS slot_selesai
                FROM booking b
                JOIN pengguna p ON p.id_pengguna = b.id_pengguna_pemohon
                LEFT JOIN booking_jadwal slot ON slot.id_booking = b.id_booking
                WHERE b.status_booking IN ('Menunggu konfirmasi Aslab', 'Menunggu persetujuan SE', 'Disetujui', 'Dipinjam')
                  AND COALESCE(slot.tanggal_mulai, b.tanggal_mulai) >= :week_start
                  AND COALESCE(slot.tanggal_mulai, b.tanggal_mulai) < :week_end";
$scheduleSql .= ' ORDER BY slot_mulai';
$scheduleQuery = $pdo->prepare($scheduleSql);
$scheduleParams = [
    'week_start' => $weekStart->format('Y-m-d H:i:s'),
    'week_end' => $weekEnd->format('Y-m-d H:i:s'),
];
$scheduleQuery->execute($scheduleParams);
$scheduleEvents = $scheduleQuery->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($sectionTitle) ?> | IndLab+</title>
    <link rel="stylesheet" href="dashboard.css?v=<?= (int) filemtime(__DIR__ . '/dashboard.css') ?>">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <a class="brand-mark" href="dashboard.php">IndLab<span>+</span></a>
        <div class="role-label">RUANG KERJA<br><strong><?= e($roleNames[$role]) ?></strong></div>
        <nav class="side-nav" aria-label="Navigasi utama">
            <?php foreach ($sections[$role] as $key => $label): ?>
                <?php if (in_array($key, ['contact', 'guide', 'new_booking', 'staff'], true)) { continue; } ?>
                <a class="<?= $section === $key ? 'active' : '' ?>" href="dashboard.php?section=<?= e($key) ?>">
                    <span class="nav-dot"></span><?= e($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <section class="sidebar-hours" aria-label="Jam operasional">
            <span class="clock-icon" aria-hidden="true">◷</span>
            <strong>Jam Operasional</strong>
            <small>Senin–Jumat</small>
            <small>08.00–16.00 WIB</small>
        </section>
        <nav class="sidebar-resources" aria-label="Bantuan">
            <a href="dashboard.php?section=guide">ⓘ Panduan Peminjaman</a>
            <?php if (isset($sections[$role]['contact'])): ?>
                <a href="dashboard.php?section=contact">↗ Hubungi Aslab</a>
            <?php endif; ?>
            <?php if ($role === 'se'): ?>
                <a href="dashboard.php?section=staff">♙ Akun Aslab</a>
            <?php endif; ?>
        </nav>
        <div class="sidebar-logos">
            <img src="assets/logo-industri.png" alt="Teknik Industri">
            <img src="assets/logo-uny.png" alt="Universitas Negeri Yogyakarta">
            <span>Universitas Negeri Yogyakarta</span>
        </div>
    </aside>

    <main class="main-panel">
        <header class="topbar">
            <div class="topbar-date"><?= e($todayLabel) ?></div>
            <div class="topbar-profile">
                <span class="notification-icon" aria-hidden="true">♧</span>
                <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['nama'], 0, 1))) ?></span>
                <span class="profile-copy"><strong><?= e($user['nama']) ?></strong><small><?= e($roleNames[$role]) ?></small></span>
                <a class="topbar-logout" href="logout.php" aria-label="Keluar dari akun"><span aria-hidden="true">↪</span><span>Keluar</span></a>
            </div>
        </header>

        <div class="page-content">
        <div class="page-heading">
            <div><h1><?= e($sectionTitle) ?></h1><p><?= e($pageDescriptions[$section] ?? '') ?></p></div>
            <span class="data-badge">● Data tersinkron</span>
        </div>

        <?php if ($flash): ?>
            <div class="notice notice-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <?php if ($role === 'mahasiswa' && $section === 'home'): ?>
            <section class="welcome-banner">
                <div><p class="eyebrow">LITTLE TOOLS, BIG IDEAS</p><h2>Selamat datang, <?= e($user['nama']) ?>!</h2>
                    <p>Temukan alat dan ruang kerja untuk mendukung kegiatan laboratorium Anda.</p></div>
                <a class="button button-dark" href="dashboard.php?section=new_booking">+ Ajukan booking</a>
            </section>
            <section class="stats-grid">
                <article class="stat-card"><span>Total pengajuan</span><strong><?= e($counts['total']) ?></strong><small>Semua pengajuan Anda</small></article>
                <article class="stat-card"><span>Menunggu keputusan</span><strong><?= e($counts['waiting']) ?></strong><small>Dalam konfirmasi Aslab atau SE</small></article>
                <article class="stat-card"><span>Sedang dipinjam</span><strong><?= e($counts['active']) ?></strong><small>Perlu dikembalikan sesuai jadwal</small></article>
            </section>
            <div class="home-grid">
                <section class="content-card">
                    <div class="section-heading"><div><p class="eyebrow">PENGAJUAN TERBARU</p><h2>Pengajuan saya</h2></div><a class="text-link" href="dashboard.php?section=bookings">Lihat semua →</a></div>
                    <?php if ($bookings): foreach (array_slice($bookings, 0, 2) as $booking): render_booking_card($booking, $role); endforeach;
                    else: ?><div class="empty-state"><strong>Belum ada pengajuan.</strong><p>Mulai dengan memilih alat atau ruangan di katalog.</p></div><?php endif; ?>
                </section>
                <section class="content-card">
                    <div class="section-heading"><div><p class="eyebrow">MINGGU INI</p><h2>Jadwal laboratorium</h2></div><a class="text-link" href="dashboard.php?section=schedule">Buka jadwal →</a></div>
                    <?php
                    $todayEvents = array_values(array_filter($scheduleEvents, static fn (array $event): bool =>
                        date('Y-m-d', strtotime($event['slot_mulai'])) === date('Y-m-d')));
                    if ($todayEvents):
                        foreach ($todayEvents as $event): ?>
                            <div class="today-event"><span class="event-time"><?= e(date('H:i', strtotime($event['slot_mulai']))) ?></span>
                                <div><strong><?= e($event['keperluan']) ?></strong><small>BK-<?= e($event['id_booking']) ?> · <?= e($event['status_booking']) ?></small></div></div>
                        <?php endforeach;
                    else: ?><div class="empty-state"><strong>Belum ada jadwal hari ini.</strong><p>Jam layanan laboratorium 08.00–16.00 WIB.</p></div><?php endif; ?>
                </section>
            </div>
            <section class="content-card quick-links">
                <a href="dashboard.php?section=catalog"><span>01</span><div><strong>Jelajahi alat & ruangan</strong><small>Lihat foto, stok, dan kapasitas fasilitas</small></div><b>→</b></a>
                <a href="dashboard.php?section=new_booking"><span>02</span><div><strong>Ajukan peminjaman</strong><small>Pilih beberapa jadwal dan kebutuhan</small></div><b>→</b></a>
                <a href="dashboard.php?section=guide"><span>03</span><div><strong>Panduan layanan</strong><small>Pelajari alur sebelum mengirim booking</small></div><b>→</b></a>
            </section>
        <?php elseif ($role === 'mahasiswa' && $section === 'catalog'): ?>
            <form method="get" class="catalog-filter">
                <input type="hidden" name="section" value="catalog">
                <label class="search-field">Cari alat atau ruangan<input type="search" name="q" value="<?= e($catalogSearch) ?>" placeholder="Nama fasilitas"></label>
                <label>Laboratorium<select name="lab_id"><option value="0">Semua laboratorium</option><?php foreach ($labs as $lab): ?>
                    <option value="<?= e($lab['id_lab']) ?>" <?= $catalogLabId === (int) $lab['id_lab'] ? 'selected' : '' ?>><?= e(lab_code($lab['nama_lab'])) ?> · <?= e($lab['nama_lab']) ?></option>
                <?php endforeach; ?></select></label>
                <label>Jenis<select name="type"><option value="all" <?= $catalogType === 'all' ? 'selected' : '' ?>>Alat & ruangan</option><option value="tool" <?= $catalogType === 'tool' ? 'selected' : '' ?>>Alat</option><option value="room" <?= $catalogType === 'room' ? 'selected' : '' ?>>Ruangan</option></select></label>
                <button class="button button-primary" type="submit">Terapkan</button>
            </form>
            <script>
            (() => {
                const form = document.querySelector('.catalog-filter');
                if (!form) return;
                const scrollKey = 'indlab-catalog-filter-scroll';
                const savedScroll = sessionStorage.getItem(scrollKey);
                if (savedScroll !== null) {
                    sessionStorage.removeItem(scrollKey);
                    requestAnimationFrame(() => window.scrollTo(0, Number(savedScroll)));
                }
                form.querySelectorAll('select').forEach(select => {
                    select.addEventListener('change', () => {
                        sessionStorage.setItem(scrollKey, String(window.scrollY));
                        form.requestSubmit();
                    });
                });
            })();
            </script>
            <div class="catalog-layout">
                <div class="catalog-lists">
                    <section class="content-card catalog-table-card">
                        <div class="section-heading"><div><p class="eyebrow">INVENTORI ALAT</p><h2>Alat laboratorium</h2></div><span class="count-badge"><?= e(count($catalogTools)) ?> jenis</span></div>
                        <?php if ($catalogTools): ?><div class="table-wrap"><table class="catalog-table"><thead><tr><th>Nama alat</th><th>Laboratorium</th><th>Stok</th><th>Kondisi</th></tr></thead><tbody>
                            <?php foreach ($catalogTools as $tool): ?>
                                <tr class="<?= $selectedTool && (int) $selectedTool['id_alat'] === (int) $tool['id_alat'] ? 'selected-row' : '' ?>">
                                    <td><a href="dashboard.php?section=catalog&amp;tool_id=<?= e($tool['id_alat']) ?>&amp;q=<?= e(rawurlencode($catalogSearch)) ?>&amp;lab_id=<?= e($catalogLabId) ?>&amp;type=<?= e($catalogType) ?>"><?= e($tool['nama_alat']) ?></a></td>
                                    <td><span class="lab-code"><?= e(lab_code($tool['nama_lab'])) ?></span></td>
                                    <td><?= (int) $tool['stok_tersedia'] > 0
                                        ? e($tool['stok_tersedia']) . ' tersedia / ' . e($tool['jumlah_total']) . ' total'
                                        : ((int) $tool['jumlah_total'] > 0 ? '0 / ' . e($tool['jumlah_total']) . ' · perlu pemeriksaan' : 'Stok belum diisi') ?></td>
                                    <td><span class="status-pill"><?= e($tool['kondisi']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody></table></div><?php else: ?><div class="empty-state"><strong>Alat tidak ditemukan.</strong><p>Coba ubah kata kunci atau filter laboratorium.</p></div><?php endif; ?>
                    </section>
                    <section class="content-card catalog-table-card">
                        <div class="section-heading"><div><p class="eyebrow">FASILITAS RUANG</p><h2>Ruangan laboratorium</h2></div><span class="count-badge"><?= e(count($catalogRooms)) ?> ruangan</span></div>
                        <?php if ($catalogRooms): ?><div class="table-wrap"><table class="catalog-table"><thead><tr><th>Nama ruangan</th><th>Laboratorium</th><th>Kapasitas</th><th>Status</th></tr></thead><tbody>
                            <?php foreach ($catalogRooms as $room): ?>
                                <tr class="<?= $selectedRoom && (int) $selectedRoom['id_ruangan'] === (int) $room['id_ruangan'] ? 'selected-row' : '' ?>">
                                    <td><a href="dashboard.php?section=catalog&amp;room_id=<?= e($room['id_ruangan']) ?>&amp;q=<?= e(rawurlencode($catalogSearch)) ?>&amp;lab_id=<?= e($catalogLabId) ?>&amp;type=<?= e($catalogType) ?>"><?= e($room['nama_ruangan']) ?></a></td>
                                    <td><span class="lab-code"><?= e(lab_code($room['nama_lab'])) ?></span></td>
                                    <td><?= (int) $room['kapasitas'] > 0 ? e($room['kapasitas']) . ' orang' : 'Belum diisi' ?></td>
                                    <td><span class="status-pill"><?= e($room['status_ruangan']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody></table></div><?php else: ?><div class="empty-state"><strong>Ruangan tidak ditemukan.</strong><p>Coba ubah kata kunci atau filter laboratorium.</p></div><?php endif; ?>
                    </section>
                </div>
                <aside class="catalog-detail">
                    <?php if ($selectedTool): ?>
                        <div class="detail-photo detail-photo-equipment"><?php if (!empty($selectedTool['foto'])): ?><img src="<?= e($selectedTool['foto']) ?>" alt="<?= e($selectedTool['nama_alat']) ?>"><?php else: ?><span>Foto belum tersedia</span><?php endif; ?></div>
                        <div class="detail-body"><span class="lab-code"><?= e(lab_code($selectedTool['nama_lab'])) ?></span><h2><?= e($selectedTool['nama_alat']) ?></h2><p><?= e($selectedTool['nama_lab']) ?></p>
                            <div class="detail-stats"><span><small>Total tercatat</small><strong><?= (int) $selectedTool['jumlah_total'] > 0 ? e($selectedTool['jumlah_total']) . ' unit' : 'Stok belum diisi' ?></strong></span><span><small>Tersedia untuk booking</small><strong><?= (int) $selectedTool['stok_tersedia'] > 0 ? e($selectedTool['stok_tersedia']) . ' unit' : 'Belum diverifikasi' ?></strong></span></div>
                            <p class="detail-note">Data jumlah dan kondisi mengikuti inventori Student Employment. Hubungi Aslab jika membutuhkan konfirmasi lebih lanjut.</p>
                            <a class="button button-dark" href="dashboard.php?section=new_booking&amp;tool_id=<?= e($selectedTool['id_alat']) ?>">Tambah ke booking →</a>
                        </div>
                    <?php elseif ($selectedRoom): ?>
                        <div class="detail-photo detail-photo-room"><?php if (!empty($selectedRoom['foto'])): ?><img src="<?= e($selectedRoom['foto']) ?>" alt="<?= e($selectedRoom['nama_ruangan']) ?>"><?php else: ?><span>Foto belum tersedia</span><?php endif; ?></div>
                        <div class="detail-body"><span class="lab-code"><?= e(lab_code($selectedRoom['nama_lab'])) ?></span><h2><?= e($selectedRoom['nama_ruangan']) ?></h2><p><?= e($selectedRoom['nama_lab']) ?></p>
                            <div class="detail-stats"><span><small>Kapasitas</small><strong><?= (int) $selectedRoom['kapasitas'] > 0 ? e($selectedRoom['kapasitas']) . ' orang' : 'Belum diisi' ?></strong></span><span><small>Status</small><strong><?= e($selectedRoom['status_ruangan']) ?></strong></span></div>
                            <a class="button button-dark" href="dashboard.php?section=new_booking&amp;room_id=<?= e($selectedRoom['id_ruangan']) ?>">Tambah ke booking →</a>
                        </div>
                    <?php else: ?><div class="empty-state"><strong>Katalog belum tersedia.</strong><p>Fasilitas yang cocok dengan filter akan ditampilkan di sini.</p></div><?php endif; ?>
                </aside>
            </div>
        <?php elseif ($role === 'mahasiswa' && $section === 'bookings'): ?>
            <section class="content-card"><div class="section-heading"><div><p class="eyebrow">RIWAYAT & STATUS</p><h2>Perjalanan pengajuan</h2></div><a class="button button-dark" href="dashboard.php?section=new_booking">+ Ajukan booking</a></div>
                <?php if ($bookings): foreach ($bookings as $booking): render_booking_card($booking, $role); endforeach;
                    else: ?><div class="empty-state"><strong>Belum ada pengajuan.</strong><p>Pilih fasilitas di katalog lalu buat pengajuan booking.</p></div><?php endif; ?>
            </section>
        <?php elseif ($role === 'mahasiswa' && $section === 'new_booking'): ?>
            <?php if (!$labs): ?>
                <section class="content-card"><div class="empty-state"><strong>Katalog belum tersedia.</strong><p>Pengelola perlu menambahkan data laboratorium terlebih dahulu.</p></div></section>
            <?php elseif (!$bookingAslabs): ?>
                <section class="content-card"><div class="empty-state"><strong>Aslab belum ditugaskan ke laboratorium.</strong><p>Student Employment perlu menetapkan lab pada menu Akun Aslab sebelum pengajuan dapat dibuat.</p></div></section>
            <?php else: ?>
                <div class="booking-layout">
                    <section class="content-card booking-form-card">
                        <div class="section-heading"><div><p class="eyebrow">FORMULIR PEMINJAMAN</p><h2>1. Kebutuhan peminjaman</h2></div><span class="step-badge">01 / 03</span></div>
                        <form method="post" class="form-grid booking-create-form">
                            <?= csrf_input() ?><input type="hidden" name="action" value="create_booking">
                            <label class="field-wide">Tujuan peminjaman<textarea name="keperluan" rows="3" maxlength="5000" required placeholder="Jelaskan kegiatan, mata kuliah, atau tujuan penggunaan fasilitas"></textarea></label>
                            <fieldset class="field-wide selection-group"><legend>Ruangan yang dibutuhkan</legend>
                                <?php if ($rooms): foreach ($rooms as $room): ?>
                                    <label class="check-option booking-room-option <?= $room['status_ruangan'] !== 'Tersedia' ? 'is-disabled' : '' ?>">
                                        <input type="checkbox" name="id_ruangan[]" value="<?= e($room['id_ruangan']) ?>" data-lab-id="<?= e($room['id_lab']) ?>" <?= $selectedRoomId === (int) $room['id_ruangan'] && $room['status_ruangan'] === 'Tersedia' ? 'checked' : '' ?> <?= $room['status_ruangan'] !== 'Tersedia' ? 'disabled' : '' ?>>
                                        <span><?= e($room['nama_ruangan']) ?><small><?= e(lab_code($room['nama_lab'])) ?> · kapasitas <?= (int) $room['kapasitas'] > 0 ? e($room['kapasitas']) . ' orang' : 'belum diisi' ?> · <?= e($room['status_ruangan']) ?></small></span>
                                    </label>
                                <?php endforeach; else: ?><p class="muted">Belum ada ruangan di inventori.</p><?php endif; ?>
                            </fieldset>
                            <fieldset class="field-wide selection-group"><legend>Alat yang dibutuhkan</legend>
                                <p class="muted tool-filter-note" id="booking-tool-filter-note">Satu pengajuan hanya boleh berisi fasilitas dari satu laboratorium.</p>
                                <p class="muted tool-choice-note">Klik kartu alat untuk memilih atau membatalkan pilihan, lalu atur jumlahnya.</p>
                                <?php if ($tools): ?><div class="tool-lab-groups" id="booking-tool-groups">
                                    <?php foreach ($labs as $lab):
                                        $labTools = array_values(array_filter($tools, static fn (array $tool): bool =>
                                            (int) $tool['id_lab'] === (int) $lab['id_lab']));
                                        if (!$labTools) {
                                            continue;
                                        }
                                    ?>
                                        <section class="tool-lab-group" data-lab-id="<?= e($lab['id_lab']) ?>">
                                            <header><span class="lab-code"><?= e(lab_code($lab['nama_lab'])) ?></span><strong><?= e($lab['nama_lab']) ?></strong><small><?= e(count($labTools)) ?> jenis alat</small></header>
                                            <?php foreach ($labTools as $tool): ?>
                                                <label class="tool-option <?= (int) $tool['stok_tersedia'] === 0 ? 'is-disabled' : '' ?>">
                                                    <span><strong><?= e($tool['nama_alat']) ?></strong><small>Total <?= (int) $tool['jumlah_total'] > 0 ? e($tool['jumlah_total']) : 'belum diisi' ?> · <?= e($tool['kondisi']) ?></small></span>
                                                    <input type="number" name="jumlah_alat[<?= e($tool['id_alat']) ?>]" min="0" max="<?= e($tool['stok_tersedia']) ?>" data-has-stock="<?= (int) $tool['stok_tersedia'] > 0 ? '1' : '0' ?>" value="<?= $selectedToolId === (int) $tool['id_alat'] && (int) $tool['stok_tersedia'] > 0 ? '1' : '0' ?>" aria-label="Jumlah <?= e($tool['nama_alat']) ?>" <?= (int) $tool['stok_tersedia'] === 0 ? 'disabled' : '' ?>>
                                                </label>
                                            <?php endforeach; ?>
                                        </section>
                                    <?php endforeach; ?>
                                </div><p class="empty-state tool-filter-empty" id="booking-tool-filter-empty" hidden>Tidak ada alat yang terdaftar untuk laboratorium ruangan ini.</p>
                                <?php else: ?><p class="muted">Belum ada alat di inventori.</p><?php endif; ?>
                            </fieldset>
                            <fieldset class="field-wide selection-group schedule-slots">
                                <legend>2. Pilih tanggal dan waktu</legend>
                                <div id="slot-list">
                                    <div class="slot-row">
                                        <label>Tanggal mulai<input type="date" data-schedule-date="start" required></label>
                                        <label>Jam mulai (WIB)<input type="time" data-schedule-time="start" min="08:00" max="16:00" step="60" required></label>
                                        <input type="hidden" name="jadwal[0][tanggal_mulai]">
                                        <label>Tanggal selesai<input type="date" data-schedule-date="end" required></label>
                                        <label>Jam selesai (WIB)<input type="time" data-schedule-time="end" min="08:00" max="16:00" step="60" required></label>
                                        <input type="hidden" name="jadwal[0][tanggal_selesai]">
                                    </div>
                                </div>
                                <button class="button button-outline" id="add-slot" type="button">+ Tambah jadwal lain</button>
                                <small class="muted">Pilih jam dengan kontrol waktu (WIB). Maksimal 10 slot per pengajuan. Satu pengajuan hanya boleh untuk satu laboratorium; jadwal yang bentrok di ruangan yang sama akan ditolak.</small>
                            </fieldset>
                            <div class="field-wide booking-contact">
                                <div class="section-heading"><div><p class="eyebrow">3. KOORDINASI & KONTAK</p><h2>Konfirmasi dengan Aslab</h2></div></div>
                                <label>Aslab penanggung jawab<select id="booking-aslab" name="id_aslab" required><option value="">Pilih Aslab sesuai laboratorium</option>
                                    <?php foreach ($bookingAslabs as $aslab): ?><option value="<?= e($aslab['id_pengguna']) ?>" data-lab-id="<?= e($aslab['id_lab']) ?>"><?= e($aslab['nama']) ?> · <?= e(lab_code($aslab['nama_lab'])) ?> · <?= e($aslab['email']) ?></option><?php endforeach; ?>
                                </select></label>
                                <p class="muted booking-lab-note" id="booking-lab-note">Pilih alat atau ruangan untuk menampilkan Aslab dari laboratorium yang sesuai.</p>
                                <label>Nomor WhatsApp Anda<input type="tel" name="kontak_whatsapp" required pattern="\+?[0-9\s()\-]{8,20}" placeholder="+62 812 3456 7890"></label>
                                <label class="contact-confirm"><input type="checkbox" name="konfirmasi_kontak" value="1" required><span>Saya telah mengoordinasikan kebutuhan dan jadwal dengan Aslab sebelum mengirim pengajuan.</span></label>
                                <p class="muted">Nomor WhatsApp Aslab belum tersedia di data akun; silakan minta kontak langsung kepada laboratorium.</p>
                            </div>
                            <div class="field-wide form-actions"><button class="button button-primary" type="submit">Kirim pengajuan →</button><span class="muted">Alur: Mahasiswa → Aslab → Student Employment</span></div>
                        </form>
                    </section>
                    <aside class="content-card booking-summary"><p class="eyebrow">RINGKASAN</p><h2>Booking Anda</h2><p>Pilih alat dan ruangan dari satu laboratorium, lalu tentukan slot waktu pengajuan.</p>
                        <div class="summary-step"><span>1</span><div><strong>Kebutuhan</strong><small>Alat dan ruangan tersedia</small></div></div>
                        <div class="summary-step"><span>2</span><div><strong>Jadwal</strong><small>Satu pengajuan dapat memiliki beberapa slot</small></div></div>
                        <div class="summary-step"><span>3</span><div><strong>Konfirmasi</strong><small>Aslab meninjau sebelum diteruskan ke SE</small></div></div>
                        <div class="summary-note">Pengajuan belum menyimpan atau mengurangi stok. Stok baru dicadangkan setelah persetujuan SE.</div>
                    </aside>
                </div>
            <?php endif; ?>
            <script>
            (() => {
                const roomInputs = document.querySelectorAll('input[name="id_ruangan[]"]:not(:disabled)');
                const toolGroups = document.querySelectorAll('.tool-lab-group');
                const filterNote = document.getElementById('booking-tool-filter-note');
                const emptyTools = document.getElementById('booking-tool-filter-empty');
                const aslabSelect = document.getElementById('booking-aslab');
                const labNote = document.getElementById('booking-lab-note');
                const getSelectedLabState = () => {
                    const roomLabIds = new Set([...roomInputs].filter(input => input.checked).map(input => input.dataset.labId));
                    const toolLabIds = new Set([...document.querySelectorAll('.tool-lab-group input[type="number"]')]
                        .filter(input => Number(input.value) > 0)
                        .map(input => input.closest('.tool-lab-group').dataset.labId));
                    const roomLabId = roomLabIds.size === 1 ? [...roomLabIds][0] : '';
                    const toolLabId = toolLabIds.size === 1 ? [...toolLabIds][0] : '';
                    const hasConflict = roomLabIds.size > 1 || toolLabIds.size > 1 ||
                        (roomLabId && toolLabId && roomLabId !== toolLabId);
                    return { labId: roomLabId || toolLabId, hasConflict };
                };
                const updateBookingLab = () => {
                    const state = getSelectedLabState();
                    let visibleGroupCount = 0;
                    toolGroups.forEach(group => {
                        const isVisible = !state.labId || group.dataset.labId === state.labId;
                        group.hidden = !isVisible;
                        if (isVisible) visibleGroupCount++;
                        group.querySelectorAll('input[type="number"]').forEach(input => {
                            if (!isVisible) {
                                input.value = '0';
                                input.disabled = true;
                            } else {
                                input.disabled = input.dataset.hasStock !== '1';
                            }
                            input.closest('.tool-option').classList.toggle('is-selected', Number(input.value) > 0);
                        });
                    });
                    if (filterNote) {
                        filterNote.textContent = state.labId
                            ? 'Pilihan alat dibatasi ke laboratorium fasilitas yang dipilih.'
                            : 'Pilih alat atau ruangan dari satu laboratorium untuk memulai.';
                    }
                    if (emptyTools) emptyTools.hidden = !state.labId || visibleGroupCount > 0;
                    let availableAslabCount = 0;
                    if (aslabSelect) {
                        [...aslabSelect.options].forEach(option => {
                            if (!option.dataset.labId) return;
                            const isAvailable = !state.labId || option.dataset.labId === state.labId;
                            option.hidden = !isAvailable;
                            option.disabled = !isAvailable;
                            if (isAvailable) availableAslabCount++;
                        });
                        if (aslabSelect.selectedOptions[0] && aslabSelect.selectedOptions[0].disabled) {
                            aslabSelect.value = '';
                        }
                    }
                    if (labNote) {
                        labNote.textContent = state.hasConflict
                            ? 'Satu pengajuan hanya boleh menggunakan alat dan ruangan dari satu laboratorium.'
                            : state.labId && availableAslabCount
                                ? 'Aslab yang ditampilkan bertugas di laboratorium fasilitas yang dipilih.'
                                : state.labId
                                    ? 'Belum ada Aslab yang ditugaskan ke laboratorium ini. Hubungi Student Employment.'
                                    : 'Pilih alat atau ruangan untuk menampilkan Aslab dari laboratorium yang sesuai.';
                        labNote.classList.toggle('notice-error', state.hasConflict);
                    }
                    const submitButton = document.querySelector('.booking-create-form button[type="submit"]');
                    if (submitButton) submitButton.disabled = state.hasConflict;
                };
                document.querySelectorAll('.tool-option').forEach(option => {
                    const quantity = option.querySelector('input[type="number"]');
                    if (!quantity) return;
                    option.addEventListener('click', event => {
                        if (event.target.closest('input') || quantity.disabled) return;
                        quantity.value = Number(quantity.value) > 0 ? '0' : '1';
                        quantity.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                    quantity.addEventListener('input', updateBookingLab);
                });
                roomInputs.forEach(input => input.addEventListener('change', () => {
                    if (input.checked) {
                        roomInputs.forEach(otherRoom => {
                            if (otherRoom !== input && otherRoom.dataset.labId !== input.dataset.labId) {
                                otherRoom.checked = false;
                            }
                        });
                        toolGroups.forEach(group => {
                            if (group.dataset.labId !== input.dataset.labId) {
                                group.querySelectorAll('input[type="number"]').forEach(quantity => {
                                    quantity.value = '0';
                                });
                            }
                        });
                    }
                    updateBookingLab();
                }));
                updateBookingLab();

                const list = document.getElementById('slot-list');
                const add = document.getElementById('add-slot');
                if (!list || !add) return;
                let nextSlotIndex = list.querySelectorAll('.slot-row').length;
                const bookingForm = document.querySelector('.booking-create-form');
                bookingForm.addEventListener('submit', () => {
                    list.querySelectorAll('.slot-row').forEach(row => {
                        ['start', 'end'].forEach(edge => {
                            const date = row.querySelector(`[data-schedule-date="${edge}"]`).value;
                            const time = row.querySelector(`[data-schedule-time="${edge}"]`).value;
                            const hiddenName = edge === 'start' ? 'tanggal_mulai' : 'tanggal_selesai';
                            row.querySelector(`input[type="hidden"][name$="[${hiddenName}]"]`).value =
                                date && time ? `${date}T${time}` : '';
                        });
                    });
                });
                add.addEventListener('click', () => {
                    if (list.querySelectorAll('.slot-row').length >= 10) return;
                    const index = nextSlotIndex++;
                    const row = document.createElement('div');
                    row.className = 'slot-row';
                    row.innerHTML = `<label>Tanggal mulai<input type="date" data-schedule-date="start" required></label><label>Jam mulai (WIB)<input type="time" data-schedule-time="start" min="08:00" max="16:00" step="60" required></label><input type="hidden" name="jadwal[${index}][tanggal_mulai]"><label>Tanggal selesai<input type="date" data-schedule-date="end" required></label><label>Jam selesai (WIB)<input type="time" data-schedule-time="end" min="08:00" max="16:00" step="60" required></label><input type="hidden" name="jadwal[${index}][tanggal_selesai]"><button class="remove-slot" type="button" aria-label="Hapus jadwal">Hapus</button>`;
                    row.querySelector('.remove-slot').addEventListener('click', () => row.remove());
                    list.appendChild(row);
                });
            })();
            </script>
        <?php elseif ($section === 'schedule'): ?>
            <section class="content-card schedule-card">
                <div class="section-heading schedule-heading">
                    <div><p class="eyebrow">JADWAL MINGGUAN · WAKTU WIB</p><h2><?= e($weekStart->format('d')) ?>–<?= e($weekEnd->modify('-1 day')->format('d')) ?> <?= e($monthNames[((int) $weekStart->format('n')) - 1]) ?> <?= e($weekStart->format('Y')) ?></h2></div>
                    <div class="schedule-actions">
                        <nav class="schedule-week-nav" aria-label="Navigasi minggu jadwal">
                            <a class="button button-outline" href="dashboard.php?section=schedule&amp;week_start=<?= e($weekStart->modify('-7 days')->format('Y-m-d')) ?>" aria-label="Minggu sebelumnya">←</a>
                            <a class="button button-outline" href="dashboard.php?section=schedule" aria-label="Minggu ini">Minggu ini</a>
                            <a class="button button-outline" href="dashboard.php?section=schedule&amp;week_start=<?= e($weekStart->modify('+7 days')->format('Y-m-d')) ?>" aria-label="Minggu berikutnya">→</a>
                        </nav>
                        <?php if ($role === 'mahasiswa'): ?><a class="button button-dark" href="dashboard.php?section=new_booking">+ Ajukan booking</a><?php endif; ?>
                    </div>
                </div>
                <div class="week-calendar">
                    <?php for ($dayIndex = 0; $dayIndex < 5; $dayIndex++):
                        $dayDate = $weekStart->modify('+' . $dayIndex . ' days');
                        $dayEvents = array_values(array_filter($scheduleEvents, static fn (array $event): bool =>
                            date('Y-m-d', strtotime($event['slot_mulai'])) === $dayDate->format('Y-m-d')));
                    ?>
                        <article class="calendar-day">
                            <header><strong><?= e($dayNames[$dayIndex]) ?></strong><small><?= e($dayDate->format('d M')) ?></small></header>
                            <div class="day-hours"><span>08.00</span><span>12.00</span><span>16.00 WIB</span></div>
                            <?php if ($dayEvents): foreach ($dayEvents as $event): ?>
                                <a class="calendar-event status-<?= e(strtolower(str_replace(' ', '-', $event['status_booking']))) ?>" href="dashboard.php?section=<?= e($role === 'mahasiswa' ? 'bookings' : ($role === 'aslab' ? 'requests' : 'approvals')) ?>">
                                    <small><?= e(date('H:i', strtotime($event['slot_mulai']))) ?>–<?= e(date('H:i', strtotime($event['slot_selesai']))) ?></small>
                                    <strong><?= e($event['keperluan']) ?></strong><span>BK-<?= e($event['id_booking']) ?> · <?= e($event['status_booking']) ?></span>
                                </a>
                            <?php endforeach; else: ?><div class="calendar-free">08.00–16.00<br><strong>Belum ada jadwal</strong></div><?php endif; ?>
                        </article>
                    <?php endfor; ?>
                </div>
                <div class="calendar-legend"><span><i class="legend-booking"></i>Booking aktif</span><span><i class="legend-free"></i>Slot kosong</span><small>Jadwal alat dipastikan kembali berdasarkan stok saat pengajuan disetujui.</small></div>
            </section>
        <?php elseif ($section === 'contact' && isset($sections[$role]['contact'])): ?>
            <section class="contact-grid">
                <?php if ($aslabs): foreach ($aslabs as $aslab): ?>
                    <article class="contact-card"><span class="contact-avatar"><?= e(mb_strtoupper(mb_substr($aslab['nama'], 0, 1))) ?></span>
                        <div><p class="eyebrow">ASISTEN LABORATORIUM · <?= $aslab['nama_lab'] ? e(lab_code($aslab['nama_lab'])) : 'LAB BELUM DITENTUKAN' ?></p><h2><?= e($aslab['nama']) ?></h2><p><?= $aslab['nama_lab'] ? e($aslab['nama_lab']) : 'Laboratorium belum ditentukan' ?> · Koordinasi jadwal, persiapan, serah terima, dan pengembalian.</p>
                            <a class="button button-outline" href="mailto:<?= e($aslab['email']) ?>">✉ <?= e($aslab['email']) ?></a></div>
                    </article>
                <?php endforeach; else: ?><div class="content-card empty-state"><strong>Belum ada kontak Aslab.</strong><p>Hubungi Student Employment untuk informasi penanggung jawab laboratorium.</p></div><?php endif; ?>
            </section>
            <section class="content-card notice-info"><strong>Sebelum mengirim booking</strong><p>Pastikan kebutuhan dan seluruh jadwal telah dikoordinasikan dengan Aslab. Nomor WhatsApp belum tercatat pada data akun.</p></section>
        <?php elseif ($section === 'guide'): ?>
            <section class="guide-grid">
                <?php
                $guideSteps = $role === 'mahasiswa'
                    ? [['01', 'Jelajahi katalog', 'Periksa foto, laboratorium, kondisi alat, stok terverifikasi, dan kapasitas ruangan.'], ['02', 'Koordinasikan jadwal', 'Hubungi Aslab untuk menyepakati fasilitas dan waktu sebelum mengirim pengajuan.'], ['03', 'Kirim pengajuan', 'Isi tujuan, pilih beberapa slot waktu, fasilitas, kontak WhatsApp, lalu kirim.'], ['04', 'Tunggu keputusan', 'Aslab memeriksa kebutuhan; Student Employment memberikan persetujuan akhir.'], ['05', 'Serah terima & kembali', 'Temui Aslab pada jadwal yang disetujui dan laporkan kondisi saat pengembalian.']]
                    : ($role === 'aslab'
                        ? [['01', 'Periksa pengajuan', 'Pastikan fasilitas, stok, tujuan, dan jadwal sesuai koordinasi awal.'], ['02', 'Teruskan ke SE', 'Konfirmasi formal Aslab meneruskan pengajuan; keputusan akhir tetap oleh SE.'], ['03', 'Serah terima', 'Setelah disetujui, catat waktu penyerahan dan penerima.'], ['04', 'Periksa pengembalian', 'Catat jumlah baik, rusak, atau hilang beserta penjelasan dan kondisi ruang.'], ['05', 'Tindak lanjut', 'Kirim laporan kerusakan atau kehilangan untuk ditangani Student Employment.']]
                        : [['01', 'Lengkapi inventori', 'Periksa jumlah, kondisi alat, kapasitas, status ruangan, dan foto sebelum tersedia.'], ['02', 'Tinjau antrian', 'Hanya pengajuan yang sudah dikonfirmasi Aslab masuk ke antrian persetujuan.'], ['03', 'Putuskan booking', 'Setujui atau tolak dengan alasan yang jelas; stok dicadangkan saat disetujui.'], ['04', 'Tindak lanjuti laporan', 'Catat perbaikan atau penggantian alat berdasarkan laporan Aslab.']]);
                foreach ($guideSteps as $step): ?>
                    <article class="guide-step"><span><?= e($step[0]) ?></span><div><h2><?= e($step[1]) ?></h2><p><?= e($step[2]) ?></p></div></article>
                <?php endforeach; ?>
            </section>
        <?php elseif ($role === 'aslab' && $section === 'requests'): ?>
            <section class="stats-grid">
                <article class="stat-card"><span>Pengajuan ditugaskan</span><strong><?= e($counts['total']) ?></strong><small>Booking dengan Anda sebagai Aslab</small></article>
                <article class="stat-card"><span>Perlu diperiksa</span><strong><?= e($counts['waiting']) ?></strong><small>Konfirmasi awal Aslab</small></article>
                <article class="stat-card"><span>Sedang dipinjam</span><strong><?= e($counts['active']) ?></strong><small>Menunggu pengembalian</small></article>
            </section>
            <div class="request-board">
                <div class="request-queue-column">
                    <section class="content-card"><div class="section-heading"><div><p class="eyebrow">ANTRIAN MASUK</p><h2>Perlu konfirmasi</h2></div><span class="count-badge"><?= e(count($aslabQueue)) ?> pengajuan</span></div>
                        <?php if ($aslabQueue):
                            $queueSelection = $selectedBooking && $selectedBooking['status_booking'] === 'Menunggu konfirmasi Aslab'
                                ? (int) $selectedBooking['id_booking']
                                : (int) $aslabQueue[0]['id_booking'];
                            foreach ($aslabQueue as $queueBooking):
                                render_booking_queue_item($queueBooking, 'requests', $queueSelection === (int) $queueBooking['id_booking']);
                            endforeach;
                        else: ?><div class="empty-state"><strong>Tidak ada pengajuan baru.</strong><p>Pengajuan mahasiswa akan muncul di sini setelah dikirim.</p></div><?php endif; ?>
                    </section>
                    <section class="content-card"><div class="section-heading"><div><p class="eyebrow">TUGAS BERIKUTNYA</p><h2>Serah terima & pengembalian</h2></div></div>
                        <?php
                        $nextTasks = array_values(array_filter($bookings, static fn (array $booking): bool =>
                            in_array($booking['status_booking'], ['Disetujui', 'Dipinjam'], true)));
                        if ($nextTasks): foreach (array_slice($nextTasks, 0, 3) as $task): ?>
                            <div class="next-task"><span class="status-pill"><?= e($task['status_booking']) ?></span><strong>BK-<?= e($task['id_booking']) ?> · <?= e($task['pemohon_nama']) ?></strong><small><?= e(date('d M Y · H:i', strtotime($task['tanggal_mulai']))) ?></small>
                                <a class="button button-outline" href="dashboard.php?section=loans">Buka pemeriksaan</a></div>
                        <?php endforeach; else: ?><div class="empty-state"><strong>Belum ada tugas berikutnya.</strong><p>Booking yang disetujui akan tampil di sini.</p></div><?php endif; ?>
                    </section>
                </div>
                <section class="content-card request-detail"><div class="section-heading"><div><p class="eyebrow">DETAIL PENGAJUAN</p><h2>Konfirmasi formal Aslab</h2></div></div>
                    <?php
                    $bookingToReview = $selectedBooking && $selectedBooking['status_booking'] === 'Menunggu konfirmasi Aslab'
                        ? $selectedBooking
                        : ($aslabQueue[0] ?? null);
                    if ($bookingToReview): render_booking_card($bookingToReview, $role);
                    else: ?><div class="empty-state"><strong>Pilih pengajuan dari antrian.</strong><p>Detail dan tindakan konfirmasi akan tampil di panel ini.</p></div><?php endif; ?>
                </section>
            </div>
        <?php elseif ($role === 'aslab' && $section === 'loans'): ?>
            <section class="content-card"><div class="section-heading"><div><p class="eyebrow">SERAH TERIMA & PENGEMBALIAN</p><h2>Daftar peminjaman</h2></div></div>
                <?php
                $loanBookings = array_values(array_filter($bookings, static fn (array $item): bool =>
                    in_array($item['status_booking'], ['Disetujui', 'Dipinjam'], true)));
                if ($loanBookings):
                    foreach ($loanBookings as $booking):
                        render_booking_card($booking, 'mahasiswa');
                        if ($booking['status_booking'] === 'Disetujui'): ?>
                            <form method="post" class="action-strip"><?= csrf_input() ?><input type="hidden" name="action" value="handover">
                                <input type="hidden" name="id_booking" value="<?= e($booking['id_booking']) ?>">
                                <span>Catat waktu penyerahan alat/ruangan kepada pemohon.</span><button class="button button-primary" type="submit">Catat serah terima</button></form>
                        <?php else: ?>
                            <?php $bookingTools = booking_tool_list((int) $booking['id_booking']); ?>
                            <form method="post" class="return-form"><?= csrf_input() ?><input type="hidden" name="action" value="return_loan">
                                <input type="hidden" name="id_booking" value="<?= e($booking['id_booking']) ?>">
                                <h4>Pemeriksaan pengembalian · BK-<?= e($booking['id_booking']) ?></h4>
                                <label>Waktu aktual<input type="datetime-local" name="waktu_kembali" value="<?= e(date('Y-m-d\TH:i')) ?>" required></label>
                                <?php if ($bookingTools): ?><div class="table-wrap return-items-wrap"><table class="return-items"><thead><tr><th>Alat</th><th>Dipinjam</th><th>Baik</th><th>Rusak</th><th>Hilang</th></tr></thead><tbody>
                                    <?php foreach ($bookingTools as $bookingTool): ?>
                                        <tr><td><?= e($bookingTool['nama_alat']) ?></td><td><?= e($bookingTool['jumlah']) ?></td>
                                            <?php foreach (['baik', 'rusak', 'hilang'] as $conditionName): ?>
                                                <td><input type="number" name="kondisi_alat[<?= e($bookingTool['id_alat']) ?>][<?= e($conditionName) ?>]" min="0" max="<?= e($bookingTool['jumlah']) ?>" value="<?= $conditionName === 'baik' ? e($bookingTool['jumlah']) : '0' ?>" aria-label="<?= e($conditionName) ?> <?= e($bookingTool['nama_alat']) ?>" required></td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody></table></div><?php else: ?><p class="muted">Tidak ada alat pada booking ini.</p><?php endif; ?>
                                <label>Catatan pemeriksaan Aslab<textarea name="catatan_aslab" rows="2" maxlength="5000" placeholder="Catatan kondisi dan pemeriksaan"></textarea></label>
                                <label>Penjelasan mahasiswa<textarea name="penjelasan_mahasiswa" rows="2" maxlength="5000" placeholder="Keterangan dari peminjam"></textarea></label>
                                <label>Kondisi ruangan<textarea name="kondisi_ruangan" rows="2" maxlength="2000" required placeholder="Contoh: bersih dan semua fasilitas kembali ke posisi semula"></textarea></label>
                                <label>Rencana tindak lanjut<textarea name="rencana_tindak_lanjut" rows="2" maxlength="2000" placeholder="Wajib diisi jika ada alat rusak atau hilang"></textarea></label>
                                <button class="button button-primary" type="submit">Simpan pengembalian</button>
                            </form>
                        <?php endif;
                    endforeach;
                else: ?><div class="empty-state"><strong>Tidak ada peminjaman aktif.</strong><p>Booking yang sudah disetujui akan tampil di sini.</p></div><?php endif; ?>
            </section>
        <?php elseif ($role === 'se' && $section === 'approvals'): ?>
            <section class="stats-grid">
                <article class="stat-card"><span>Total pengajuan</span><strong><?= e($counts['total']) ?></strong><small>Booking semua mahasiswa</small></article>
                <article class="stat-card"><span>Menunggu persetujuan</span><strong><?= e($counts['waiting']) ?></strong><small>Sudah diperiksa Aslab</small></article>
                <article class="stat-card"><span>Laporan kondisi aktif</span><strong><?= e(count(array_filter($incidents, static fn (array $item): bool => $item['status_penanganan'] !== 'Selesai'))) ?></strong><small>Perlu ditindaklanjuti</small></article>
            </section>
            <div class="notice notice-info">Hanya pengajuan yang telah dikonfirmasi Aslab masuk ke antrian ini. Student Employment tidak dapat melewati tahap konfirmasi Aslab.</div>
            <div class="request-board">
                <section class="content-card request-queue-column"><div class="section-heading"><div><p class="eyebrow">ANTRIAN KEPUTUSAN</p><h2>Menunggu keputusan</h2></div><span class="count-badge"><?= e(count($approvalQueue)) ?> pengajuan</span></div>
                    <?php if ($approvalQueue):
                        $queueSelection = $selectedBooking && $selectedBooking['status_booking'] === 'Menunggu persetujuan SE'
                            ? (int) $selectedBooking['id_booking']
                            : (int) $approvalQueue[0]['id_booking'];
                        foreach ($approvalQueue as $queueBooking):
                            render_booking_queue_item($queueBooking, 'approvals', $queueSelection === (int) $queueBooking['id_booking']);
                        endforeach;
                    else: ?><div class="empty-state"><strong>Belum ada pengajuan untuk diputuskan.</strong><p>Booking yang diteruskan Aslab akan tampil di sini.</p></div><?php endif; ?>
                    <?php $decisionHistory = array_values(array_filter($bookings, static fn (array $booking): bool =>
                        !in_array($booking['status_booking'], ['Menunggu konfirmasi Aslab', 'Menunggu persetujuan SE'], true)));
                    if ($decisionHistory): ?><div class="decision-history"><h3>Keputusan terakhir</h3><?php foreach (array_slice($decisionHistory, 0, 3) as $history): ?>
                        <div><span class="status-pill"><?= e($history['status_booking']) ?></span><strong>BK-<?= e($history['id_booking']) ?> · <?= e($history['pemohon_nama']) ?></strong></div>
                    <?php endforeach; ?></div><?php endif; ?>
                </section>
                <section class="content-card request-detail"><div class="section-heading"><div><p class="eyebrow">DETAIL & KEPUTUSAN</p><h2>Persetujuan booking</h2></div></div>
                    <?php
                    $bookingToReview = $selectedBooking && $selectedBooking['status_booking'] === 'Menunggu persetujuan SE'
                        ? $selectedBooking
                        : ($approvalQueue[0] ?? null);
                    if ($bookingToReview): render_booking_card($bookingToReview, $role);
                    else: ?><div class="empty-state"><strong>Pilih pengajuan dari antrian.</strong><p>Detail fasilitas dan keputusan akan tampil di panel ini.</p></div><?php endif; ?>
                </section>
            </div>
        <?php elseif ($role === 'se' && $section === 'inventory'): ?>
            <section class="content-card"><div class="section-heading"><div><p class="eyebrow">PENGELOLAAN FASILITAS</p><h2>Inventori laboratorium</h2></div></div>
                <div class="inventory-forms">
                    <form method="post" class="mini-form"><?= csrf_input() ?><input type="hidden" name="action" value="add_lab">
                        <h3>Tambah laboratorium</h3><label>Nama laboratorium<input name="nama_lab" maxlength="100" required></label>
                        <label>Fungsi / deskripsi<textarea name="fungsi_lab" rows="2"></textarea></label><button class="button button-primary" type="submit">Simpan laboratorium</button></form>
                    <form method="post" class="mini-form"><?= csrf_input() ?><input type="hidden" name="action" value="add_tool">
                        <h3>Tambah alat</h3><label>Nama alat<input name="nama_alat" maxlength="100" required></label>
                        <label>Laboratorium<select name="id_lab" required><option value="">Pilih laboratorium</option><?php foreach ($labs as $lab): ?><option value="<?= e($lab['id_lab']) ?>"><?= e($lab['nama_lab']) ?></option><?php endforeach; ?></select></label>
                        <label>Jumlah total<input type="number" name="jumlah_total" min="1" required></label><button class="button button-primary" type="submit">Simpan alat</button></form>
                    <form method="post" class="mini-form"><?= csrf_input() ?><input type="hidden" name="action" value="add_room">
                        <h3>Tambah ruangan</h3><label>Nama ruangan<input name="nama_ruangan" maxlength="100" required></label>
                        <label>Laboratorium<select name="id_lab" required><option value="">Pilih laboratorium</option><?php foreach ($labs as $lab): ?><option value="<?= e($lab['id_lab']) ?>"><?= e($lab['nama_lab']) ?></option><?php endforeach; ?></select></label>
                        <label>Kapasitas<input type="number" name="kapasitas" min="1" required></label><button class="button button-primary" type="submit">Simpan ruangan</button></form>
                </div>
            </section>
            <section class="content-card"><div class="section-heading"><div><p class="eyebrow">DAFTAR ALAT</p><h2>Stok dan kondisi alat</h2></div><span class="count-badge"><?= e(count($tools)) ?> jenis</span></div>
                <?php if ($tools): ?><div class="table-wrap"><table class="inventory-table"><thead><tr><th>Nama alat</th><th>Lab</th><th>Total</th><th>Tersedia</th><th>Dipinjam</th><th>Rusak</th><th>Hilang</th><th>Kondisi & pembaruan</th></tr></thead><tbody>
                    <?php foreach ($tools as $tool): ?><tr>
                        <td><strong><?= e($tool['nama_alat']) ?></strong><small><?= e($tool['status_alat']) ?></small></td>
                        <td><span class="lab-code"><?= e(lab_code($tool['nama_lab'])) ?></span></td>
                        <td><?= e($tool['jumlah_total']) ?></td><td><?= e($tool['stok_tersedia']) ?></td><td><?= e($tool['jumlah_dipinjam']) ?></td><td><?= e($tool['jumlah_rusak']) ?></td><td><?= e($tool['jumlah_hilang']) ?></td>
                        <td><form method="post" class="inventory-edit-form"><?= csrf_input() ?><input type="hidden" name="action" value="update_tool"><input type="hidden" name="id_alat" value="<?= e($tool['id_alat']) ?>">
                            <input type="number" name="jumlah_total" min="0" value="<?= e($tool['jumlah_total']) ?>" aria-label="Jumlah total <?= e($tool['nama_alat']) ?>" required>
                            <input type="number" name="stok_tersedia" min="0" max="<?= e($tool['jumlah_total']) ?>" value="<?= e($tool['stok_tersedia']) ?>" aria-label="Jumlah tersedia <?= e($tool['nama_alat']) ?>" required>
                            <select name="kondisi" aria-label="Kondisi <?= e($tool['nama_alat']) ?>"><option <?= $tool['kondisi'] === 'Belum diperiksa' ? 'selected' : '' ?>>Belum diperiksa</option><option <?= $tool['kondisi'] === 'Perlu pemeriksaan' ? 'selected' : '' ?>>Perlu pemeriksaan</option><option <?= $tool['kondisi'] === 'Baik' ? 'selected' : '' ?>>Baik</option><option <?= $tool['kondisi'] === 'Rusak' ? 'selected' : '' ?>>Rusak</option></select>
                            <button class="button button-small" type="submit">Simpan</button>
                        </form></td>
                    </tr><?php endforeach; ?>
                    </tbody></table></div><?php else: ?><div class="empty-state"><strong>Inventori alat masih kosong.</strong><p>Tambahkan laboratorium terlebih dahulu, lalu daftarkan alat.</p></div><?php endif; ?>
            </section>
            <section class="content-card"><div class="section-heading"><div><p class="eyebrow">DAFTAR RUANGAN</p><h2>Ruangan laboratorium</h2></div></div>
                <?php if ($rooms): ?><div class="table-wrap"><table class="inventory-table"><thead><tr><th>Nama</th><th>Laboratorium</th><th>Kapasitas (orang)</th><th>Status & pembaruan</th></tr></thead><tbody><?php foreach ($rooms as $room): ?><tr>
                    <td><strong><?= e($room['nama_ruangan']) ?></strong></td><td><span class="lab-code"><?= e(lab_code($room['nama_lab'])) ?></span></td>
                    <td><?= (int) $room['kapasitas'] > 0 ? e($room['kapasitas']) : 'Belum diisi' ?></td>
                    <td><form method="post" class="inventory-edit-form room-edit-form"><?= csrf_input() ?><input type="hidden" name="action" value="update_room"><input type="hidden" name="id_ruangan" value="<?= e($room['id_ruangan']) ?>">
                        <input type="number" name="kapasitas" min="0" value="<?= e($room['kapasitas']) ?>" aria-label="Kapasitas <?= e($room['nama_ruangan']) ?>" required>
                        <select name="status_ruangan" aria-label="Status <?= e($room['nama_ruangan']) ?>"><option <?= $room['status_ruangan'] === 'Belum diperiksa' ? 'selected' : '' ?>>Belum diperiksa</option><option <?= $room['status_ruangan'] === 'Tersedia' ? 'selected' : '' ?>>Tersedia</option><option <?= $room['status_ruangan'] === 'Tidak tersedia' ? 'selected' : '' ?>>Tidak tersedia</option></select>
                        <button class="button button-small" type="submit">Simpan</button>
                    </form></td>
                </tr><?php endforeach; ?></tbody></table></div>
                    <?php else: ?><div class="empty-state"><strong>Belum ada ruangan terdaftar.</strong><p>Gunakan formulir di atas untuk menambahkan ruangan.</p></div><?php endif; ?>
            </section>
        <?php elseif ($section === 'incidents'): ?>
            <section class="content-card"><div class="section-heading"><div><p class="eyebrow">LAPORAN KONDISI</p><h2>Kerusakan & kehilangan</h2></div></div>
                <?php if ($incidents): foreach ($incidents as $incident): ?>
                    <article class="incident-card"><div class="booking-heading"><div><span class="booking-id">Kasus #<?= e($incident['id_kasus']) ?> · Booking #<?= e($incident['id_booking']) ?></span>
                        <h3><?= e($incident['jenis']) ?> — <?= e($incident['nama_alat']) ?></h3></div><span class="status-pill"><?= e($incident['status_penanganan']) ?></span></div>
                        <p><?= e($incident['deskripsi'] ?? '') ?></p><small>Dicatat oleh <?= e($incident['pencatat_nama']) ?> · <?= e(date('d M Y, H:i', strtotime($incident['tanggal_catat']))) ?></small>
                        <?php if ($role === 'se' && $incident['status_penanganan'] !== 'Selesai'): ?><form method="post" class="followup-form"><?= csrf_input() ?><input type="hidden" name="action" value="followup_issue"><input type="hidden" name="id_kasus" value="<?= e($incident['id_kasus']) ?>">
                            <label>Tindak lanjut<textarea name="tindak_lanjut" rows="2" required maxlength="5000"><?= e($incident['tindak_lanjut'] ?? '') ?></textarea></label>
                            <label>Status<select name="status_penanganan"><option value="Dalam proses">Dalam proses</option><option value="Selesai" <?= $incident['status_penanganan'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option></select></label>
                            <?php if ($incident['jenis'] === 'Kerusakan'): ?><label>Jumlah alat yang dipulihkan<input type="number" name="jumlah_diperbaiki" min="0" value="0"><small>Saat kasus selesai, jumlah rusak yang tidak dipulihkan dikeluarkan dari total.</small></label><?php endif; ?>
                            <button class="button button-primary" type="submit">Simpan tindak lanjut</button></form>
                        <?php elseif ($incident['tindak_lanjut']): ?><p class="followup-note"><b>Tindak lanjut SE:</b> <?= e($incident['tindak_lanjut']) ?></p><?php endif; ?>
                    </article>
                <?php endforeach; else: ?><div class="empty-state"><strong>Belum ada laporan kondisi.</strong><p>Laporan rusak/hilang akan muncul setelah Aslab mencatat pengembalian.</p></div><?php endif; ?>
            </section>
        <?php elseif ($role === 'se' && $section === 'staff'): ?>
            <section class="content-card"><div class="section-heading"><div><p class="eyebrow">MANAJEMEN AKUN</p><h2>Tambah akun Aslab</h2></div></div>
                <form method="post" class="form-grid staff-form"><?= csrf_input() ?><input type="hidden" name="action" value="create_aslab">
                    <label>Nama<input name="nama" maxlength="100" required></label>
                    <label>Email<input type="email" name="email" maxlength="100" required></label>
                    <label>Laboratorium<select name="id_lab" required><option value="">Pilih laboratorium</option><?php foreach ($labs as $lab): ?><option value="<?= e($lab['id_lab']) ?>"><?= e($lab['nama_lab']) ?></option><?php endforeach; ?></select></label>
                    <label>Password (minimal 10 karakter)<span class="password-wrapper">
                        <input id="aslab-password" type="password" name="password" minlength="10" required autocomplete="new-password">
                        <button class="password-toggle" type="button" data-password-toggle aria-controls="aslab-password" aria-label="Tampilkan password" aria-pressed="false">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"></path><circle cx="12" cy="12" r="2.5"></circle><path data-eye-slash d="m4 4 16 16" hidden></path></svg>
                        </button>
                    </span></label>
                    <div class="form-actions"><button class="button button-primary" type="submit">Buat akun Aslab</button></div>
                </form>
            </section>
            <section class="content-card"><div class="section-heading"><div><p class="eyebrow">AKUN AKTIF</p><h2>Asisten laboratorium</h2></div></div>
                <?php if ($aslabs): ?><div class="table-wrap"><table><thead><tr><th>Nama</th><th>Laboratorium penugasan</th><th>Role</th></tr></thead><tbody><?php foreach ($aslabs as $aslab): ?><tr>
                    <td><?= e($aslab['nama']) ?></td>
                    <td><form method="post" class="aslab-lab-form"><?= csrf_input() ?><input type="hidden" name="action" value="update_aslab_lab"><input type="hidden" name="id_pengguna_aslab" value="<?= e($aslab['id_pengguna']) ?>">
                        <select name="id_lab" aria-label="Laboratorium untuk <?= e($aslab['nama']) ?>" required><option value="">Pilih laboratorium</option><?php foreach ($labs as $lab): ?><option value="<?= e($lab['id_lab']) ?>" <?= (int) $aslab['id_lab'] === (int) $lab['id_lab'] ? 'selected' : '' ?>><?= e($lab['nama_lab']) ?></option><?php endforeach; ?></select>
                        <button class="button button-small" type="submit">Simpan</button>
                    </form></td><td>Asisten Laboratorium</td>
                </tr><?php endforeach; ?></tbody></table></div>
                    <?php else: ?><div class="empty-state"><strong>Belum ada akun Aslab.</strong><p>Buat akun pertama agar mahasiswa dapat menunjuk penanggung jawab booking.</p></div><?php endif; ?>
            </section>
        <?php endif; ?>

        <footer class="app-footer">IndLab+ · Laboratorium Teknik Industri, Universitas Negeri Yogyakarta</footer>
        </div>
    </main>
</div>
<script src="assets/password-toggle.js?v=<?= (int) filemtime(__DIR__ . '/assets/password-toggle.js') ?>" defer></script>
</body>
</html>
